<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** clinician_observations (SDD 4.2). A clinician's own notes on an analysis. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clinician_observations', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('note_id');
            $table->unsignedInteger('patient_id');
            $table->unsignedInteger('author_id');
            $table->text('observation');
            $table->text('recommendation')->nullable();
            $table->dateTime('created_at')->useCurrent();

            $table->foreign('note_id')->references('id')->on('clinical_notes')->cascadeOnDelete();
            $table->foreign('patient_id')->references('id')->on('patients');
            $table->foreign('author_id')->references('id')->on('users');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clinician_observations');
    }
};
