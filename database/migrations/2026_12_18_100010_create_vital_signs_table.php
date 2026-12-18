<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** vital_signs (SDD 4.2). From a note, or entered directly by a nurse (note_id NULL). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vital_signs', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('patient_id');
            $table->unsignedInteger('note_id')->nullable();
            $table->enum('type', ['bp', 'hr', 'temp', 'spo2', 'rr', 'glucose']);
            $table->string('value', 15);                 // e.g. 165/100
            $table->string('unit', 10);                  // mmHg, bpm, °C, %, /min, mg/dL
            $table->boolean('is_abnormal')->default(false);
            $table->unsignedInteger('recorded_by');
            $table->dateTime('recorded_at');
            $table->dateTime('created_at')->useCurrent();

            $table->foreign('patient_id')->references('id')->on('patients');
            $table->foreign('note_id')->references('id')->on('clinical_notes')->cascadeOnDelete();
            $table->foreign('recorded_by')->references('id')->on('users');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vital_signs');
    }
};
