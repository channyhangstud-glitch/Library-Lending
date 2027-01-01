<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Columns where "Harry" and "harry" are the same value, as they are in SQL Server.
     */
    private const CASE_INSENSITIVE = [
        'users' => ['username' => 50, 'email' => 100],
        'members' => ['email' => 100],
        'roles' => ['role_name' => 50],
        'authors' => ['full_name' => 150],
        'publishers' => ['publisher_name' => 150],
        'categories' => ['category_name' => 100],
        'books' => ['isbn' => 20],
        'book_copies' => ['barcode' => 50],
    ];

    private const TABLES = [
        'publishers', 'roles', 'permissions', 'role_permissions', 'users', 'members', 'authors', 'categories',
        'books', 'book_copies', 'book_authors', 'book_categories', 'loans', 'personal_access_tokens', 'migrations',
    ];

    /**
     * Run the migrations. Only PostgreSQL (Supabase) needs this; SQL Server is left alone.
     */
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('create extension if not exists citext with schema public');

        foreach (self::CASE_INSENSITIVE as $table => $columns) {
            foreach (array_keys($columns) as $column) {
                DB::statement("alter table {$table} alter column {$column} type citext");
            }
        }

        // Supabase also serves tables through a public web API. With row level security on and no policies,
        // that API can read nothing. Laravel is not affected because it owns the tables.
        foreach (self::TABLES as $table) {
            DB::statement("alter table {$table} enable row level security");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        foreach (self::TABLES as $table) {
            DB::statement("alter table {$table} disable row level security");
        }

        foreach (self::CASE_INSENSITIVE as $table => $columns) {
            foreach ($columns as $column => $length) {
                DB::statement("alter table {$table} alter column {$column} type varchar({$length})");
            }
        }
    }
};
