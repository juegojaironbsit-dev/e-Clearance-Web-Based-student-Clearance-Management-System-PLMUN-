# Clearance: Web-Based Student Clearance Management System (PLMUN)

Pamantasan ng Lungsod ng Muntinlupa — PHP + MySQL.

## Setup
1. Copy this folder into `htdocs` (XAMPP) or your web root.
2. In phpMyAdmin, import `database/schema.sql` (creates the `plmun_clearance` database).
3. Optional: import `database/seed.sql` for sample accounts (all use password `password123`).
4. Check the DB settings at the top of `config.php` (default: host `127.0.0.1`, user `root`, no password).
5. Open `index.php`. If the users table is empty, an admin is created: `admin` / `admin123`. Change it.
6. Optional: put the school logo at `assets/plmun_logo.png`.

## Roles
| Role | Page | Does |
|---|---|---|
| Student | `student.php` | Sees office-by-office progress, prints the certificate when done |
| Signatory | `signatory.php` | Marks students Cleared / Deficient for their office |
| Professor | `professor.php` | Gives final approval to assigned students once all offices cleared |
| Admin | `admin.php` | Opens clearance periods (per semester), adds accounts, approves registrations (`requests.php`), reports (`report.php`) |

## Flow
Student registers → admin approves → signatories clear → professor gives final approval → certificate.

## Before going live
- Delete `check.php` (login diagnostic).
- Remove seed accounts and change the admin password.
