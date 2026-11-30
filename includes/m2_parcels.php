<?php
// includes/m2_parcels.php  (MODULE 2 - owner: Member 2)
// All SQL uses ? placeholders (prepared statements). Never join user text into SQL.

/** 'PT' + 20 random hex characters = 80 bits of randomness. random_bytes() is cryptographically secure. */
function new_tracking_number(): string
{
    return 'PT' . strtoupper(bin2hex(random_bytes(10)));
}

/** Saves the parcel and its first history row together. Returns the tracking number. */
function create_parcel(int $sellerId, string $name, string $phone, string $address, float $weight): string
{
    $pdo = db();
    for ($try = 0; $try < 5; $try++) {
        $tn = new_tracking_number();
        try {
            $pdo->beginTransaction();
            $pdo->prepare(
                'INSERT INTO parcels (tracking_number, seller_id, recipient_name, recipient_phone, recipient_address, weight_kg, current_status)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            )->execute([$tn, $sellerId, $name, $phone, $address, $weight, 'Registered']);
            $parcelId = (int)$pdo->lastInsertId();
            $pdo->prepare('INSERT INTO parcel_status_history (parcel_id, status, changed_by) VALUES (?, ?, ?)')
                ->execute([$parcelId, 'Registered', $sellerId]);
            $pdo->commit();
            log_event('PARCEL_REGISTERED', $sellerId, 'parcel ' . $parcelId);   // id only, no personal data (P3, P5)
            return $tn;
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            if ($e->getCode() !== '23000') { throw $e; }   // 23000 = duplicate tracking number: try again
        }
    }
    throw new RuntimeException('Could not create a unique tracking number');
}

/** Validates the form on the SERVER. Returns [errorMessage|null, cleanData|null]. */
function validate_parcel_input(array $in): array
{
    $name    = trim((string)($in['recipient_name'] ?? ''));
    $address = trim((string)($in['recipient_address'] ?? ''));
    $phone   = clean_phone((string)($in['recipient_phone'] ?? ''));
    $weight  = clean_weight($in['weight_kg'] ?? '');

    if (mb_strlen($name) < 2 || mb_strlen($name) > 100)       { return ['Recipient name must be 2 to 100 characters.', null]; }
    if ($phone === null)                                       { return ['Please enter a valid phone number (9 to 13 digits).', null]; }
    if (mb_strlen($address) < 5 || mb_strlen($address) > 255) { return ['Address must be 5 to 255 characters.', null]; }
    if ($weight === null)                                      { return ['Weight must be a number above 0 and up to 100 kg.', null]; }
    return [null, ['name' => $name, 'phone' => $phone, 'address' => $address, 'weight' => $weight]];
}

/** Ownership is checked IN THE SQL: a parcel that is not yours simply is not found. */
function get_own_parcel(int $parcelId, int $sellerId): ?array
{
    $st = db()->prepare(
        'SELECT parcel_id, tracking_number, recipient_name, recipient_phone, recipient_address, weight_kg, current_status
         FROM parcels WHERE parcel_id = ? AND seller_id = ?'
    );
    $st->execute([$parcelId, $sellerId]);
    return $st->fetch() ?: null;
}

/** Status history of one parcel. Call it ONLY after get_own_parcel() returned the parcel. */
function parcel_history(int $parcelId): array
{
    $st = db()->prepare('SELECT status, changed_at FROM parcel_status_history WHERE parcel_id = ? ORDER BY changed_at, history_id');
    $st->execute([$parcelId]);
    return $st->fetchAll();
}

/** The seller's own parcels, newest first. An empty search shows everything of theirs. */
function search_own_parcels(int $sellerId, string $term = ''): array
{
    $term = trim($term);
    if ($term === '') {
        $st = db()->prepare(
            'SELECT parcel_id, tracking_number, recipient_name, current_status
             FROM parcels WHERE seller_id = ? ORDER BY parcel_id DESC LIMIT 100'
        );
        $st->execute([$sellerId]);
        return $st->fetchAll();
    }
    $like = '%' . addcslashes($term, '%_\\') . '%';   // a typed % or _ is treated as a normal character
    $st = db()->prepare(
        'SELECT parcel_id, tracking_number, recipient_name, current_status
         FROM parcels
         WHERE seller_id = ? AND (tracking_number LIKE ? OR recipient_name LIKE ?)
         ORDER BY parcel_id DESC LIMIT 100'
    );
    $st->execute([$sellerId, $like, $like]);
    return $st->fetchAll();
}

/**
 * Public tracking. Returns a list of [status, changed_at] rows, or null if nothing was found.
 * Note what is NOT selected: no name, phone, address, rider or user.
 */
function public_track(string $input): ?array
{
    $tn = strtoupper(trim($input));
    if (preg_match('/^PT[0-9A-F]{20}$/', $tn) !== 1) { return null; }   // wrong shape: do not even query
    $st = db()->prepare(
        'SELECT h.status, h.changed_at
         FROM parcel_status_history h
         JOIN parcels p ON p.parcel_id = h.parcel_id
         WHERE p.tracking_number = ?
         ORDER BY h.changed_at, h.history_id'
    );
    $st->execute([$tn]);
    $rows = $st->fetchAll();
    return $rows ?: null;
}
