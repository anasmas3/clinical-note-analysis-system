<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** medical_terms (SDD 4.2). The dictionary the analysis engine matches against. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('medical_terms', function (Blueprint $table) {
            $table->increments('id');
            $table->string('term', 150)->index();
            $table->enum('category', ['symptom', 'diagnosis', 'medication', 'procedure', 'body_part']);
            $table->string('icd10_code', 10)->nullable();
            $table->boolean('is_critical')->default(false);   // raises an alert when found (FR-28)
            $table->dateTime('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('medical_terms');
    }
};
