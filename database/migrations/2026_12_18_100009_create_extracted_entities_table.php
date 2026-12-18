<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** extracted_entities (SDD 4.2). What the analysis engine found in a note. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('extracted_entities', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('note_id');
            $table->unsignedInteger('term_id')->nullable();
            $table->enum('source', ['rules', 'ml'])->default('rules');
            $table->string('entity_text', 150);                     // text as found in the note
            $table->enum('category', ['symptom', 'diagnosis', 'medication', 'vital', 'procedure', 'body_part', 'treatment_plan', 'history']);
            $table->enum('section', ['history', 'medications', 'exam', 'assessment', 'plan', 'none'])->default('none');
            $table->unsignedInteger('start_pos');                   // character positions for highlighting
            $table->unsignedInteger('end_pos');
            $table->boolean('is_negated')->default(false);
            $table->string('value', 50)->nullable();                // medication dose details
            $table->string('unit', 20)->nullable();
            $table->string('frequency', 30)->nullable();
            $table->decimal('confidence', 4, 3)->default(1);        // 1.000 for rules
            $table->unsignedInteger('verified_by')->nullable();
            $table->dateTime('created_at')->useCurrent();

            $table->index('note_id');
            $table->index(['category', 'term_id']);
            $table->foreign('note_id')->references('id')->on('clinical_notes')->cascadeOnDelete();
            $table->foreign('term_id')->references('id')->on('medical_terms')->nullOnDelete();
            $table->foreign('verified_by')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('extracted_entities');
    }
};
