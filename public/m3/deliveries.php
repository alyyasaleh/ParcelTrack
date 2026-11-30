<?php
// public/m3/deliveries.php  (M3) - a RIDER sees only the parcels assigned to him/her
require __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../includes/m3_delivery.php';

$user = require_role('rider');
$rows = rider_parcels($user['id']);                      // WHERE rider_id = <me>

page_header('My deliveries', $user);
if (!$rows) {
    echo '<p>No parcels are assigned to you.</p>';
} else {
    echo '<table><tr><th>Tracking number</th><th>Recipient</th><th>Phone</th><th>Address</th><th>Weight</th><th>Status</th><th></th></tr>';
    foreach ($rows as $r) {
        echo '<tr><td>' . e($r['tracking_number']) . '</td><td>' . e($r['recipient_name']) . '</td><td>' . e($r['recipient_phone'])
           . '</td><td>' . e($r['recipient_address']) . '</td><td>' . e((string)$r['weight_kg']) . ' kg</td><td>' . e($r['current_status']) . '</td><td>';
        if (isset(RIDER_NEXT[$r['current_status']])) {
            echo '<a href="' . e(url('/m3/delivery_update.php?parcel_id=' . (int)$r['parcel_id'])) . '">Update</a>';
        } elseif ($r['current_status'] === 'Delivered' || $r['current_status'] === 'Failed') {
            echo '<a href="' . e(url('/m3/photo.php?parcel_id=' . (int)$r['parcel_id'])) . '">Photo</a>';
        }
        echo '</td></tr>';
    }
    echo '</table>';
}
page_footer();
