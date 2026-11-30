# ParcelTrack Lite – Stage 1: Setup on Windows + XAMPP  (owner: SHARED)

Requirement: shared database design and common functions (case study §4.4, rubric 1b). No module features yet.
**Goal of this stage:** open `http://localhost/parceltrack/public/setup_check.php` and see all ticks.

## What to know first
* **Apache** = the web server that runs your PHP. **MySQL** (XAMPP's is MariaDB, which works the same here) = the database. **phpMyAdmin** = a web page to manage the database.
* Only the `public` folder is meant to be opened by a browser. `includes`, `storage`, `database`, `docs` hold private things; the `.htaccess` files inside block web access (Apache must be running to enforce them).
* PHP does not work from a Windows terminal unless XAMPP's folder is on PATH – you do **not** need the terminal for this project.

## Steps
1. **Unzip** this ZIP. You get a folder `parceltrack`.
2. **Copy the whole `parceltrack` folder** into `C:\xampp\htdocs\`. You should now have `C:\xampp\htdocs\parceltrack\public\index.php`.
3. Open **XAMPP Control Panel** → click **Start** next to **Apache** and **MySQL** (both turn green). If Apache will not start, another program uses port 80 (often Skype or IIS): click Config → change port, or stop that program.
4. Open **http://localhost/phpmyadmin** in Chrome.
5. Click **Import** (top menu) → **Choose file** → `C:\xampp\htdocs\parceltrack\database\schema.sql` → **Import** (bottom). A database `parceltrack` with 4 tables appears on the left.
   *Warning: schema.sql deletes and recreates the tables. Run it again only when you want to wipe the data.*
6. Click **Import** again → choose `database\seed_test_data.sql` → Import. (Fake test users and parcels; password for all test users: `Test#Pass12345`.)
7. Create the limited database user: open `database\create_app_user.sql` in **VS Code**, replace `PUT_YOUR_PASSWORD_HERE` with your own password (letters and numbers, no quote marks), copy everything, then in phpMyAdmin click **SQL** (top menu), paste, **Go**.
8. In VS Code open the folder `C:\xampp\htdocs\parceltrack`. Copy `includes\config.example.php` and name the copy **`config.local.php`** (same folder). Put the same password in `db_pass`. Leave `base_url` as `/parceltrack/public`.
9. Open **http://localhost/parceltrack/public/setup_check.php**.

## Expected result
Every line has a green ✔ and the last line says "All checks passed". If a line has ✘, the grey text under it says what to do. Common fixes:
| Problem | Fix |
|---|---|
| `pdo_mysql`/`fileinfo` off | XAMPP → Apache **Config** → `php.ini` → delete the `;` before `extension=fileinfo`; Stop and Start Apache |
| Database connection fails | MySQL not started, wrong password, or step 7 not run |
| base_url wrong | Edit `base_url` to what the page tells you |
| 404 on the page | The folder is not exactly `htdocs\parceltrack\public` |

Then open **http://localhost/parceltrack/public/index.php** – you should see the welcome page and menu.

## Checklist
- [ ] Apache and MySQL green
- [ ] 4 tables + 6 users imported
- [ ] `config.local.php` created (it is in `.gitignore`; never upload it)
- [ ] setup_check shows all ✔
- [ ] http://localhost/parceltrack/storage/logs/ is **refused** (try it: private folder)

## What is in this stage
| File | Owner | Purpose |
|---|---|---|
| `database/schema.sql`, `seed_test_data.sql`, `create_app_user.sql` | Shared | Tables, fake data, limited DB user |
| `includes/bootstrap.php`, `db.php`, `helpers.php`, `layout.php` | Shared | Error handling (no technical errors shown), PDO prepared statements, `e()` output encoding, logging, menu |
| `includes/auth.php` | M1 (used by all) | Secure session + `require_role()` – foundation, M1 finishes login in Stage 2 |
| `public/setup_check.php` | Shared | Delete before cloud deployment |

## Limits (honest)
Tested here: PHP syntax and the setup-check page on PHP 8.3 **without** a database. Not tested here: MySQL/MariaDB on Windows/XAMPP – that is what step 9 checks for you. Send me a screenshot of the page (or the first ✘) and I will diagnose.

## Next: Stage 2 – M1 Login and User Management
Register seller, login/logout with lockout, admin creates riders, change password.
