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
        if (Schema::hasTable('members')) {
            return;
        }

        Schema::create('members', function (Blueprint $table) {
            $table->increments('member_id');
            $table->unsignedInteger('user_id');
            $table->string('full_name', 150);
            $table->string('email', 100)->nullable();
            $table->string('phone', 20)->nullable();
            $table->string('member_type', 20);
            $table->string('status', 20);
            $table->foreign('user_id')->references('user_id')->on('users');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('members');
    }
};
