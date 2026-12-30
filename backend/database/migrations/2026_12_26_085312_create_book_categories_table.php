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
        if (Schema::hasTable('book_categories')) {
            return;
        }

        Schema::create('book_categories', function (Blueprint $table) {
            $table->unsignedInteger('book_id');
            $table->unsignedInteger('category_id');
            $table->primary(['book_id', 'category_id']);
            $table->foreign('book_id')->references('book_id')->on('books');
            $table->foreign('category_id')->references('category_id')->on('categories');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('book_categories');
    }
};
