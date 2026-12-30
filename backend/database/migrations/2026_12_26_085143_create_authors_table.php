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
        if (Schema::hasTable('authors')) {
            return;
        }

        Schema::create('authors', function (Blueprint $table) {
            $table->increments('author_id');
            $table->string('full_name', 150);
            $table->text('biography')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('authors');
    }
};
