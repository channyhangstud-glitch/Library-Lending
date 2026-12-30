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
The test password is in `backend/database/seeders/AdminUserSeeder.php`. Change it before other people use the app.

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
| `could not find driver` | Turn on `pdo_sqlsrv` in `php.ini`. |
| Can't connect to SQL Server | Start the SQL Server service, then check `DB_HOST` in `backend/.env`. |
| A sample user can't sign in | Sign in as admin, open **Users**, and give that user a password. |
