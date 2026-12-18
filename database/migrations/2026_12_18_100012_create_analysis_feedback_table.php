<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** analysis_feedback (SDD 4.2). One rating per user per note (FR-34). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('analysis_feedback', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('note_id');
            $table->unsignedInteger('user_id');
            $table->unsignedTinyInteger('accuracy_rating');     // 1-5
            $table->unsignedTinyInteger('usefulness_rating');   // 1-5
            $table->text('comment')->nullable();
            $table->dateTime('created_at')->useCurrent();

            $table->unique(['note_id', 'user_id']);
            $table->foreign('note_id')->references('id')->on('clinical_notes')->cascadeOnDelete();
            $table->foreign('user_id')->references('id')->on('users');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('analysis_feedback');
    }
};
