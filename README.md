# Library Lending Management

A website to manage a library: books, copies, members, loans, users and roles.

| Folder     | What it is            | Made with           |
| ---------- | --------------------- | ------------------- |
| `Frontend` | The website           | React, Vite         |
| `backend`  | The API               | Laravel (PHP)       |
| Database   | `Library Lending Management` | SQL Server   |

## Start the project

Already installed? You only need this part. Open **two terminals** in this folder and keep both open.

**Terminal 1: backend**

```powershell
cd backend
php artisan serve
```

**Terminal 2: frontend**

```powershell
cd Frontend
npm run dev
```

Open <http://localhost:5173> and sign in with `admin@example.com`.
The first password is `SEED_PASSWORD` in `backend/.env` (`password` if you didn't change it).

To stop, press **Ctrl + C** in each terminal.

## Install (first time only)

### 1. Install these programs

- **PHP 8.4.1 or newer**, with these extensions turned on in `php.ini`:
  `curl`, `fileinfo`, `mbstring`, `openssl`, `zip`, `pdo_sqlsrv`, `sqlsrv`
  (the last two are the [Microsoft Drivers for PHP for SQL Server](https://learn.microsoft.com/sql/connect/php/download-drivers-php-sql-server))
- **[Composer](https://getcomposer.org)**
- **[Node.js](https://nodejs.org)** 22.12 or newer
- **SQL Server**, and the [ODBC Driver 18](https://learn.microsoft.com/sql/connect/odbc/download-odbc-driver-for-sql-server)

Check that they work:

```powershell
php -v
php -m
composer -V
node -v
```

### 2. Create the database

The server name here is `localhost\MSSQLDEV`. If yours is different, change it in these commands and in step 3.

```powershell
cd backend
sqlcmd -S "localhost\MSSQLDEV" -E -C -b -i LibraryLendingManagement.sql
sqlcmd -S "localhost\MSSQLDEV" -E -C -b -i SampleData.sql
```

The first file makes the tables. The second adds sample data.
No `sqlcmd`? Open each file in SSMS and press **F5**, in the same order.

### 3. Set up the backend

Still in the `backend` folder:

```powershell
composer install
copy .env.example .env
php artisan key:generate
```

Open `.env` and check `DB_HOST`. It must be your SQL Server name.
Leave `DB_USERNAME` and `DB_PASSWORD` empty to use your Windows login.

Then add the login table, the permissions and the admin password:

```powershell
php artisan migrate
php artisan db:seed --class=RolePermissionSeeder
php artisan db:seed --class=AdminUserSeeder
```

### 4. Set up the frontend

```powershell
cd ..\Frontend
npm install
```

Now go to [Start the project](#start-the-project).

## Share one database with a friend (Supabase)

GitHub shares the code, not the data. `localhost\MSSQLDEV` means "this computer", so everyone who clones the
project gets their own separate data. To see the **same** data, everyone connects to one Supabase database.
Supabase uses PostgreSQL. The app works with both SQL Server and PostgreSQL.

### Everyone: turn on PostgreSQL in PHP

Run `php --ini` to find your `php.ini`. Open it, remove the `;` in front of `extension=pdo_pgsql`, and save.
This command should then print `pdo_pgsql`:

```powershell
php -m | findstr pdo_pgsql
```

### Owner: do this once

1. At [supabase.com](https://supabase.com), create a project in a region near you. Save the database password.
2. Click **Connect** at the top and find the **Session pooler** details. Use these, not "Direct connection",
   which fails on many home networks.
3. In `backend/.env`, replace the `DB_` lines with the Supabase ones shown in `backend/.env.example`.
   Keep the single quotes around the password. Set `SEED_PASSWORD` to a strong password too.
4. Make the tables and sample data:

   ```powershell
   cd backend
   php artisan config:clear
   php artisan migrate --seed
   ```

5. Start the project and sign in as `admin@example.com` with your `SEED_PASSWORD`.

### Friend

1. Clone the project and [install the programs](#1-install-these-programs). Skip SQL Server, the ODBC driver, and
   the `sqlsrv` and `pdo_sqlsrv` extensions. Turn on `pdo_pgsql` as above.
2. Set up the backend:

   ```powershell
   cd backend
   composer install
   copy .env.example .env
   php artisan key:generate
   ```

3. In `backend/.env`, replace the `DB_` lines with the Supabase ones the owner sent you privately.
4. **Skip** the SQL files, `migrate` and `db:seed`. The owner already did that.
5. [Set up the frontend](#4-set-up-the-frontend), then [start the project](#start-the-project).

To look at the tables, the owner can invite you to the Supabase organization. Then open **Table Editor**.

### Rules for the shared database

- Everyone changes the same real data. Deleting a book deletes it for everybody.
- Never commit `.env` or put the password on GitHub.
- When code adds a new migration, only the owner runs `php artisan migrate`.
- Every new table needs row level security, or Supabase's public web API may show it. See the
  `prepare_postgres_database` migration.
- A free Supabase project pauses after about a week without use. The owner can restart it on the Supabase website.
- The tests need a local SQL Server. Put the local `DB_` lines back before running them.

## Run the tests

The backend tests use a separate, empty database, so they never touch your real data. Create it once:

```powershell
sqlcmd -S "localhost\MSSQLDEV" -E -C -Q "CREATE DATABASE LibraryLending"
```

```powershell
cd backend
php artisan test
```

```powershell
cd Frontend
npm test
```

## Problems

| You see | Do this |
| ------- | ------- |
| `php` is not recognized | Close the terminal and open a new one. If it still fails, add the PHP folder to your PATH. |
| Can't reach the backend | Start the backend (Terminal 1) and keep it open. |
| `could not find driver` | Turn on `pdo_sqlsrv` (SQL Server) or `pdo_pgsql` (Supabase) in `php.ini`. |
| Can't connect to SQL Server | Start the SQL Server service, then check `DB_HOST` in `backend/.env`. |
| Can't connect to Supabase | Check that the project isn't paused, and that you used the **Session pooler** host and username. |
| A sample user can't sign in | Sign in as admin, open **Users**, and give that user a password. |
