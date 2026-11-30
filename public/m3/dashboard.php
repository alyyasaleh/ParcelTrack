<?php
// public/m3/dashboard.php  (M3) - ADMIN sees how many parcels are in each status
require __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../includes/m3_delivery.php';

$admin = require_role('admin');                           // P1: Admin only
page_header('Dashboard', $admin);
echo '<table><tr><th>Status</th><th>Parcels</th></tr>';
foreach (dashboard_counts() as $status => $n) {
    echo '<tr><td>' . e($status) . '</td><td>' . (int)$n . '</td></tr>';
}
echo '</table>';
page_footer();
