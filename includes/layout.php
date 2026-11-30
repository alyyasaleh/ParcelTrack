<?php
// includes/layout.php  (shared layout; the menu depends on the role)
function page_header(string $title, ?array $user = null): void
{
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1">'; // needed for rider phones
    echo '<title>' . e($title) . ' - ParcelTrack Lite</title>';
    echo '<link rel="stylesheet" href="' . e(url('/assets/style.css')) . '"></head><body><nav>';
    echo '<a href="' . e(url('/track.php')) . '">Track a parcel</a>';
    if ($user === null) {
        echo ' <a href="' . e(url('/login.php')) . '">Login</a> <a href="' . e(url('/register.php')) . '">Register as seller</a>';
    } else {
        if ($user['role'] === 'seller') {
            echo ' <a href="' . e(url('/m2/parcels.php')) . '">My parcels</a> <a href="' . e(url('/m2/parcel_new.php')) . '">Register parcel</a>';
        } elseif ($user['role'] === 'rider') {
            echo ' <a href="' . e(url('/m3/deliveries.php')) . '">My deliveries</a>';
        } elseif ($user['role'] === 'admin') {
            echo ' <a href="' . e(url('/m3/assign.php')) . '">Assign parcels</a> <a href="' . e(url('/m3/dashboard.php')) . '">Dashboard</a>'
               . ' <a href="' . e(url('/admin/users.php')) . '">Users</a>';
        }
        echo ' <a href="' . e(url('/change_password.php')) . '">Change password</a> <a href="' . e(url('/logout.php')) . '">Logout (' . e($user['name']) . ')</a>';
    }
    echo '</nav><main><h1>' . e($title) . '</h1>';
}

function page_footer(): void
{
    echo '</main></body></html>';
}
