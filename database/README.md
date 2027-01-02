# Database

`pechverhelping.sql` contains the full schema plus test data. It is the same structure as the live
Combell database `ID497918_eindproject`.

## Connect to the live Combell database

1. Copy `.env.example` to `.env` (in the project root).
2. Fill in `DB_PASSWORD`. Get it privately from a teammate. Never put it in Git, Info.txt or a group chat.
3. Test the connection: `php test-db.php` (with XAMPP: `C:\xampp\php\php.exe test-db.php`).
   It should print `Databaseverbinding geslaagd.`
4. Optional, VS Code: install the **Database Client** extension (cweijan), trust the folder
   (bottom left "Restricted Mode" → Trust), and add a MySQL connection with the same host, port, user and database.

## Run it locally instead (XAMPP)

1. In phpMyAdmin (http://localhost/phpmyadmin), create an empty database `pechverhelping`.
2. Import `database/pechverhelping.sql`.
3. In `.env`, use the "Local XAMPP" values from `.env.example`.

## Update a database that already exists

`pechverhelping.sql` is only for an empty database. If you already have one, run the files in `database/migrations/`
that you haven't run yet, oldest first:

1. In phpMyAdmin, choose your database, then **Export** to make a backup.
2. Open the **SQL** tab, paste the content of the file and click **Go** (Starten).
3. Run each file once.

| File | What it adds |
|---|---|
| `2026-12-27-technicians-columns.sql` | `created_by`, `availability`, `last_lat` and `last_lng` on `technicians` |

One person runs a file on the live Combell database and tells the team when it is done. Do this before publishing code
that uses the new columns.

## Tables

| Table | What it stores |
|---|---|
| `users` | Everyone who logs in: role `customer`, `technician` or `admin`, username, email, password hash, name, phone |
| `customers` | Billing address per customer (street, house number, postal code, city, country) |
| `regions`, `region_postal_codes` | Regions, and which postal codes belong to which region |
| `technicians` | Mechanics: created by the company, one region each, paid €100 per handled call. Also who created them, their availability and last location |
| `vehicles` | A customer's vehicles (license plate, brand, model) |
| `memberships` | One year per vehicle: €200 excl. VAT, 15% discount from the 2nd vehicle, 3 free calls |
| `breakdown_calls` | The call (dossier): location, problem, status, call number in the year, €80 fee from the 4th call |
| `call_status_history` | Every status change of a call, and who made it |
| `payments` | Simulated payments for memberships and extra calls |

## Test logins (password `Test1234!` for all)

Only for your own local database. This password is public, so no account on the live site may use it.

- Admin: `admin@example.com`
- Technicians: `jan.peeters@example.com` (Antwerpen), `sofie.janssens@example.com` (Gent), `pieter.maes@example.com` (Brussel), `an.willems@example.com` (Leuven), `koen.claes@example.com` (Brugge)
- Customers: `emma.desmet@example.com` (2 vehicles, already used 4 calls this year), `lars.mertens@example.com`, … `arne.pauwels@example.com` (users 7 to 18)
