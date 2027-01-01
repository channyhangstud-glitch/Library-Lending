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
        if (Schema::hasTable('book_authors')) {
            return;
        }

        Schema::create('book_authors', function (Blueprint $table) {
            $table->unsignedInteger('book_id');
            $table->unsignedInteger('author_id');
            $table->primary(['book_id', 'author_id']);
            $table->foreign('book_id')->references('book_id')->on('books');
            $table->foreign('author_id')->references('author_id')->on('authors');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('book_authors');
    }
};
