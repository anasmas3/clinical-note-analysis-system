<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** term_synonyms (SDD 4.2). Abbreviations and other names, e.g. SOB, HTN. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('term_synonyms', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('term_id');
            $table->string('synonym', 100)->unique();
            $table->dateTime('created_at')->useCurrent();

            $table->foreign('term_id')->references('id')->on('medical_terms')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('term_synonyms');
    }
};
