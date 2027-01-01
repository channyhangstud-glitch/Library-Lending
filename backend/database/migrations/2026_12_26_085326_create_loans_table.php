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
        if (Schema::hasTable('loans')) {
            return;
        }

        Schema::create('loans', function (Blueprint $table) {
            $table->increments('loan_id');
            $table->unsignedInteger('copy_id');
            $table->unsignedInteger('member_id');
            $table->unsignedInteger('processed_by_user_id');
            $table->date('issue_date');
            $table->date('due_date');
            $table->date('return_date')->nullable();
            $table->string('loan_status', 20);
            $table->foreign('copy_id')->references('copy_id')->on('book_copies');
            $table->foreign('member_id')->references('member_id')->on('members');
            $table->foreign('processed_by_user_id')->references('user_id')->on('users');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('loans');
    }
};
