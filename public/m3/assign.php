<?php
// public/m3/assign.php  (M3) - ADMIN assigns a Registered parcel to an active rider
require __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../includes/m3_delivery.php';

$admin   = require_role('admin');                       // P1: Admin only
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $message = assign_parcel((int)($_POST['parcel_id'] ?? 0), (int)($_POST['rider_id'] ?? 0), $admin['id']) ?? 'Parcel assigned.';
}
$parcels = registered_parcels();
$riders  = active_riders();

page_header('Assign parcels', $admin);
if ($message !== '') { echo '<p>' . e($message) . '</p>'; }
if (!$parcels) {
    echo '<p>No parcels are waiting for a rider.</p>';
} elseif (!$riders) {
    echo '<p>There is no active rider. Create a rider on the Users page first.</p>';
} else {
    echo '<table><tr><th>Tracking number</th><th>Recipient</th><th>Weight (kg)</th><th>Assign to</th></tr>';
    foreach ($parcels as $p) {
        echo '<tr><td>' . e($p['tracking_number']) . '</td><td>' . e($p['recipient_name']) . '</td><td>' . e((string)$p['weight_kg']) . '</td><td>';
        echo '<form method="post" action="">' . csrf_field() . '<input type="hidden" name="parcel_id" value="' . (int)$p['parcel_id'] . '">';
        echo '<select name="rider_id">';
        foreach ($riders as $r) { echo '<option value="' . (int)$r['user_id'] . '">' . e($r['full_name']) . '</option>'; }
        echo '</select> <button type="submit">Assign</button></form></td></tr>';
    }
    echo '</table>';
}
page_footer();
