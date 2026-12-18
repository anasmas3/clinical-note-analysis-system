<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** allergies (SDD 4.2). Used by the drug-allergy alert (SDD 5.3). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('allergies', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('patient_id');
            $table->string('substance', 100);
            $table->enum('severity', ['mild', 'moderate', 'severe']);
            $table->dateTime('created_at')->useCurrent();

            $table->foreign('patient_id')->references('id')->on('patients')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('allergies');
    }
};
