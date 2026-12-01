<?php
// includes/layout.php  (shared layout; the menu depends on the role)

/** One menu link. The link of the page you are on gets class "active". */
function nav_link(string $path, string $label, string $extraClass = ''): string
{
    $script = $_SERVER['SCRIPT_NAME'] ?? '';
    $active = str_ends_with($script, $path);
    $class  = trim($extraClass . ($active ? ' active' : ''));
    return ' <a href="' . e(url($path)) . '"' . ($class !== '' ? ' class="' . e($class) . '"' : '')
         . ($active ? ' aria-current="page"' : '') . '>' . e($label) . '</a>';
}

function page_header(string $title, ?array $user = null, string $bodyClass = ''): void
{
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1">'; // needed for rider phones
    echo '<title>' . e($title) . ' - ParcelTrack Lite</title>';
    echo '<link rel="stylesheet" href="' . e(url('/assets/style.css')) . '">';
    echo '<script src="' . e(url('/assets/app.js')) . '" defer></script></head>';
    echo '<body' . ($bodyClass !== '' ? ' class="' . e($bodyClass) . '"' : '') . '><nav>';
    echo '<a class="brand" href="' . e(url('/index.php')) . '">ParcelTrack <span>Lite</span></a>';
    echo nav_link('/track.php', 'Track a parcel');
    if ($user === null) {
        echo nav_link('/login.php', 'Login', 'push') . nav_link('/register.php', 'Register as seller');
    } else {
        if ($user['role'] === 'seller') {
            echo nav_link('/m2/parcels.php', 'My parcels') . nav_link('/m2/parcel_new.php', 'Register parcel');
        } elseif ($user['role'] === 'rider') {
            echo nav_link('/m3/deliveries.php', 'My deliveries');
        } elseif ($user['role'] === 'admin') {
            echo nav_link('/m3/assign.php', 'Assign parcels') . nav_link('/m3/dashboard.php', 'Dashboard')
               . nav_link('/admin/users.php', 'Users');
        }
        echo nav_link('/change_password.php', 'Change password', 'push')
           . nav_link('/logout.php', 'Logout (' . $user['name'] . ')');
    }
    echo '</nav><main><h1>' . e($title) . '</h1>';
}

function page_footer(): void
{
    echo '</main><footer>ParcelTrack Lite &middot; RapidExpress Sdn. Bhd.</footer></body></html>';
}
