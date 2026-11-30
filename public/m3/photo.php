<?php
// public/m3/photo.php  - shows a proof photo ONLY to an authorised user (M3)
require __DIR__ . '/../../includes/bootstrap.php';
$user     = require_role('admin', 'rider');
$parcelId = (int)($_GET['parcel_id'] ?? 0);

$sql  = 'SELECT d.stored_filename, d.file_type FROM delivery_proofs d
         JOIN parcels p ON p.parcel_id = d.parcel_id WHERE d.parcel_id = ?';
$args = [$parcelId];
if ($user['role'] === 'rider') {            // a rider may only see photos of his own parcels
    $sql   .= ' AND p.rider_id = ?';
    $args[] = $user['id'];
}
$st = db()->prepare($sql);
$st->execute($args);
$row = $st->fetch();
if (!$row) { http_response_code(404); echo 'Not found.'; exit; }

header('Content-Type: ' . ($row['file_type'] === 'png' ? 'image/png' : 'image/jpeg'));
header('X-Content-Type-Options: nosniff');
readfile(UPLOAD_DIR . '/' . basename($row['stored_filename']));   // basename() blocks path tricks
