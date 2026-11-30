-- database/create_app_user.sql
-- Creates the LIMITED database account that the website uses (least privilege, policy P1).
-- The website never connects as "root". It can read and change rows, but cannot drop tables.
-- 1) Change the password below to your own long password.  2) Run it in phpMyAdmin > SQL tab.
-- 3) Put the SAME password in includes/config.local.php.
CREATE USER IF NOT EXISTS 'pt_app'@'localhost' IDENTIFIED BY 'PUT_YOUR_PASSWORD_HERE';
GRANT SELECT, INSERT, UPDATE ON parceltrack.* TO 'pt_app'@'localhost';
FLUSH PRIVILEGES;
