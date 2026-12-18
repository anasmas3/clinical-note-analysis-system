<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * appointments (SDD 4.2, final phase).
 * No double booking (FR-53): the unique key on doctor, date, start time and slot_lock.
 * slot_lock is 1 for a live booking and NULL once cancelled, and a unique key allows
 * many NULLs, so cancelled rows stay in history while the slot can be booked again.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointments', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('doctor_id');
            $table->unsignedInteger('patient_user_id')->nullable();   // booked online
            $table->unsignedInteger('patient_id')->nullable();        // set once linked, or for walk-ins
            $table->date('appt_date');
            $table->time('start_time');
            $table->string('reason', 255);
            $table->enum('status', ['confirmed', 'cancelled', 'completed', 'no_show'])->default('confirmed');
            $table->unsignedTinyInteger('slot_lock')->nullable()->default(1);
            $table->unsignedInteger('booked_by');
            $table->dateTime('cancelled_at')->nullable();
            $table->dateTime('created_at')->useCurrent();

            $table->unique(['doctor_id', 'appt_date', 'start_time', 'slot_lock'], 'appointments_no_double_booking');
            $table->index(['doctor_id', 'appt_date']);
            $table->foreign('doctor_id')->references('id')->on('users');
            $table->foreign('patient_user_id')->references('id')->on('users')->nullOnDelete();
            $table->foreign('patient_id')->references('id')->on('patients')->nullOnDelete();
            $table->foreign('booked_by')->references('id')->on('users');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointments');
    }
};
