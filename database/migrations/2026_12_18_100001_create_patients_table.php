<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** patients (SDD 4.2). Clinic records; a patient account links to one (FR-47). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patients', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('user_id')->nullable()->unique();   // one linked account
            $table->string('mrn', 10)->unique();                        // random 6-digit number
            $table->char('national_id', 14)->nullable()->unique();
            $table->string('first_name', 60);
            $table->string('last_name', 60);
            $table->enum('gender', ['male', 'female']);
            $table->date('date_of_birth');
            $table->string('blood_type', 3)->nullable();
            $table->unsignedInteger('created_by');
            $table->dateTime('created_at')->useCurrent();

            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
            $table->foreign('created_by')->references('id')->on('users');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patients');
    }
};
