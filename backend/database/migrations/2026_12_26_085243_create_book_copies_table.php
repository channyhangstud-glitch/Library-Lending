<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations. Skipped when the table came from LibraryLendingManagement.sql.
     */
    public function up(): void
    {
        if (Schema::hasTable('book_copies')) {
            return;
        }

        Schema::create('book_copies', function (Blueprint $table) {
            $table->increments('copy_id');
            $table->unsignedInteger('book_id');
            $table->string('barcode', 50)->unique();
            $table->string('shelf_location', 50)->nullable();
            $table->string('status', 20);
            $table->foreign('book_id')->references('book_id')->on('books');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('book_copies');
    }
};
