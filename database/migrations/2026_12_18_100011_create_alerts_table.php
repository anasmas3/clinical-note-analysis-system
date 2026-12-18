<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** alerts (SDD 4.2 and 5.3). Open until a clinician acknowledges them (FR-32). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('alerts', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('note_id');
            $table->unsignedInteger('patient_id');
            $table->string('alert_type', 40);    // high_bp, low_spo2, fever, abnormal_hr, drug_allergy, critical_term
            $table->enum('severity', ['low', 'medium', 'high']);
            $table->string('message', 255);
            $table->unsignedInteger('acknowledged_by')->nullable();
            $table->dateTime('acknowledged_at')->nullable();
            $table->dateTime('created_at')->useCurrent();

            // Open-alerts list. The SDD's index names "is_acknowledged"; acknowledged_at plays that part.
            $table->index(['acknowledged_at', 'severity']);
            $table->foreign('note_id')->references('id')->on('clinical_notes')->cascadeOnDelete();
            $table->foreign('patient_id')->references('id')->on('patients');
            $table->foreign('acknowledged_by')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alerts');
    }
};
