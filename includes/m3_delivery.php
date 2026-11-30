<?php
// includes/m3_delivery.php  (MODULE 3 - owner: Member 3)

const STATUSES = ['Registered', 'Assigned', 'Out for Delivery', 'Delivered', 'Failed'];
const RIDER_NEXT = [                       // what a rider may do from each status
    'Assigned'         => ['Out for Delivery'],
    'Out for Delivery' => ['Delivered', 'Failed'],
];

function rider_transition_allowed(string $from, string $to): bool
{
    return in_array($to, RIDER_NEXT[$from] ?? [], true);
}

/** Admin assigns a Registered parcel to an active rider. Returns null or a user-safe message. */
function assign_parcel(int $parcelId, int $riderId, int $adminId): ?string
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare('SELECT current_status FROM parcels WHERE parcel_id = ? FOR UPDATE');
        $st->execute([$parcelId]);
        $p = $st->fetch();
        if (!$p || $p['current_status'] !== 'Registered') { $pdo->rollBack(); return 'This parcel cannot be assigned.'; }

        $st = $pdo->prepare("SELECT user_id FROM users WHERE user_id = ? AND role = 'rider' AND is_active = 1");
        $st->execute([$riderId]);
        if (!$st->fetch()) { $pdo->rollBack(); return 'Please choose an active rider.'; }

        $pdo->prepare("UPDATE parcels SET rider_id = ?, current_status = 'Assigned' WHERE parcel_id = ?")
            ->execute([$riderId, $parcelId]);
        $pdo->prepare("INSERT INTO parcel_status_history (parcel_id, status, changed_by) VALUES (?, 'Assigned', ?)")
            ->execute([$parcelId, $adminId]);
        $pdo->commit();
    } catch (Throwable $t) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        throw $t;
    }
    log_event('STATUS_CHANGE', $adminId, "parcel $parcelId -> Assigned (rider $riderId)");
    return null;
}

/** The rider's list: only parcels assigned to THIS rider. */
function rider_parcels(int $riderId): array
{
    $st = db()->prepare(
        'SELECT parcel_id, tracking_number, recipient_name, recipient_phone, recipient_address, weight_kg, current_status
         FROM parcels WHERE rider_id = ? ORDER BY parcel_id DESC'
    );
    $st->execute([$riderId]);
    return $st->fetchAll();
}

/**
 * Checks an uploaded photo by looking at the file CONTENT, not its name.
 * Returns ['ext' => 'jpg'|'png'] or null when the file is not acceptable.
 */
function validate_image(string $tmpPath, int $size): ?array
{
    if ($size <= 0 || $size > 2 * 1024 * 1024) { return null; }               // max 2 MB
    $mime  = (new finfo(FILEINFO_MIME_TYPE))->file($tmpPath);                 // what the bytes really are
    $types = ['image/jpeg' => 'jpg', 'image/png' => 'png'];
    if (!isset($types[$mime])) { return null; }
    $info = @getimagesize($tmpPath);                                           // must parse as a real image
    if ($info === false || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG], true)) { return null; }
    if ($info[0] > 10000 || $info[1] > 10000) { return null; }
    return ['ext' => $types[$mime]];
}

function check_upload(array $f): ?array
{
    if (($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) { return null; }
    return validate_image($f['tmp_name'], (int)$f['size']);
}

/** Moves the upload to storage/uploads under a random name. The client's file name is never used. */
function store_proof_file(string $tmpPath, string $ext): string
{
    $name = bin2hex(random_bytes(16)) . '.' . $ext;
    if (!move_uploaded_file($tmpPath, UPLOAD_DIR . '/' . $name)) { throw new RuntimeException('Could not store upload'); }
    chmod(UPLOAD_DIR . '/' . $name, 0640);
    return $name;
}

/**
 * Rider updates a parcel. 'Delivered' needs a photo; 'Failed' may have one (confirm with lecturer, Q4).
 * Returns null on success or a user-safe message.
 */
function rider_update_status(int $parcelId, int $riderId, string $newStatus, ?array $upload = null): ?string
{
    if (!in_array($newStatus, ['Out for Delivery', 'Delivered', 'Failed'], true)) { return 'That status change is not allowed.'; }

    $image   = null;
    $hasFile = $upload !== null && ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
    if ($newStatus === 'Delivered' && !$hasFile) { return 'A JPG or PNG proof photo is required.'; }
    if ($hasFile) {
        $image = $newStatus === 'Out for Delivery' ? null : check_upload($upload);
        if ($image === null) {
            log_event('UPLOAD_REJECTED', $riderId, "parcel $parcelId");
            return 'Please upload a real JPG or PNG photo (maximum 2 MB).';
        }
    }

    $pdo   = db();
    $saved = null;
    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare('SELECT current_status, rider_id FROM parcels WHERE parcel_id = ? FOR UPDATE');
        $st->execute([$parcelId]);
        $p = $st->fetch();
        if (!$p || (int)$p['rider_id'] !== $riderId) {          // not found, or assigned to someone else
            $pdo->rollBack();
            log_event('ACCESS_DENIED', $riderId, "parcel $parcelId");
            return 'Parcel not found.';                           // same message in both cases
        }
        if (!rider_transition_allowed($p['current_status'], $newStatus)) {
            $pdo->rollBack();
            return 'That status change is not allowed.';
        }
        $pdo->prepare('UPDATE parcels SET current_status = ? WHERE parcel_id = ?')->execute([$newStatus, $parcelId]);
        $pdo->prepare('INSERT INTO parcel_status_history (parcel_id, status, changed_by) VALUES (?, ?, ?)')
            ->execute([$parcelId, $newStatus, $riderId]);
        if ($image !== null) {
            $saved = store_proof_file($upload['tmp_name'], $image['ext']);
            $pdo->prepare('INSERT INTO delivery_proofs (parcel_id, stored_filename, file_type, file_size) VALUES (?, ?, ?, ?)')
                ->execute([$parcelId, $saved, $image['ext'], (int)$upload['size']]);
        }
        $pdo->commit();
    } catch (Throwable $t) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        if ($saved !== null) { @unlink(UPLOAD_DIR . '/' . $saved); }
        throw $t;
    }
    log_event('STATUS_CHANGE', $riderId, "parcel $parcelId -> $newStatus");
    return null;
}

/** Admin dashboard: number of parcels per status (every status is shown, even when 0). */
function dashboard_counts(): array
{
    $counts = array_fill_keys(STATUSES, 0);
    foreach (db()->query('SELECT current_status, COUNT(*) AS c FROM parcels GROUP BY current_status') as $r) {
        $counts[$r['current_status']] = (int)$r['c'];
    }
    return $counts;
}

/** Registered parcels waiting for a rider (Admin assign page). Only what the Admin needs to choose. */
function registered_parcels(): array
{
    return db()->query(
        "SELECT parcel_id, tracking_number, recipient_name, weight_kg FROM parcels
         WHERE current_status = 'Registered' ORDER BY parcel_id"
    )->fetchAll();
}

/** Active riders for the drop-down. Disabled riders (policy P1) are never listed. */
function active_riders(): array
{
    return db()->query("SELECT user_id, full_name FROM users WHERE role = 'rider' AND is_active = 1 ORDER BY full_name")->fetchAll();
}

/** One parcel, only if it is assigned to THIS rider (owner checked in the SQL). */
function rider_get_parcel(int $parcelId, int $riderId): ?array
{
    $st = db()->prepare(
        'SELECT parcel_id, tracking_number, recipient_name, recipient_phone, recipient_address, weight_kg, current_status
         FROM parcels WHERE parcel_id = ? AND rider_id = ?'
    );
    $st->execute([$parcelId, $riderId]);
    return $st->fetch() ?: null;
}
