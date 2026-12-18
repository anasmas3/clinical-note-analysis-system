<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** clinical_notes (SDD 4.2). Deleting a note deletes its files and analysis rows. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clinical_notes', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('patient_id');
            $table->unsignedInteger('author_id');
            $table->unsignedInteger('appointment_id')->nullable();
            $table->enum('note_type', ['progress', 'admission', 'discharge', 'nursing']);
            $table->mediumText('raw_text');
            $table->text('summary')->nullable();                      // NULL until analysed
            $table->enum('status', ['draft', 'analyzed', 'reviewed', 'failed'])->default('draft');
            $table->unsignedInteger('analysis_ms')->nullable();       // processing time, for analytics
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();

            $table->index(['patient_id', 'created_at']);              // patient timeline
            $table->foreign('patient_id')->references('id')->on('patients');
            $table->foreign('author_id')->references('id')->on('users');
            $table->foreign('appointment_id')->references('id')->on('appointments')->nullOnDelete();
        });

        // Keyword search (FR-36). SQLite, used by the tests, has no FULLTEXT.
        if (in_array(Schema::getConnection()->getDriverName(), ['mysql', 'mariadb'])) {
            Schema::table('clinical_notes', fn (Blueprint $table) => $table->fullText('raw_text'));
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('clinical_notes');
    }
};
