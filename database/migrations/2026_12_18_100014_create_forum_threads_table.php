<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** forum_threads (SDD 4.2). An attached note is shown anonymised. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('forum_threads', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('author_id');
            $table->string('title', 150);
            $table->text('body');
            $table->unsignedInteger('attached_note_id')->nullable();
            $table->enum('status', ['open', 'locked', 'hidden'])->default('open');
            $table->dateTime('created_at')->useCurrent();

            $table->foreign('author_id')->references('id')->on('users');
            $table->foreign('attached_note_id')->references('id')->on('clinical_notes')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('forum_threads');
    }
};
