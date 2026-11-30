<?php
// includes/config.example.php
// STEP: copy this file to  includes/config.local.php  and edit the COPY.
// config.local.php holds your database password, so it must never be uploaded to GitHub (policy P4).
return [
    'db_host'  => '127.0.0.1',
    'db_name'  => 'parceltrack',
    'db_user'  => 'pt_app',               // the limited account created by database/create_app_user.sql
    'db_pass'  => 'PUT_YOUR_PASSWORD_HERE',
    // The web address of the "public" folder, with NO slash at the end.
    // XAMPP on your laptop, project folder named parceltrack:  '/parceltrack/public'
    'base_url' => '/parceltrack/public',
];
