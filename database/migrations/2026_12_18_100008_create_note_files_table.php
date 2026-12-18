<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** note_files (SDD 4.2). Uploaded files live on the private disk, never under public/. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('note_files', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('note_id');
            $table->string('original_name', 255);                  // name shown to users
            $table->string('mime_type', 100);                      // checked with finfo (NFR-07)
            $table->unsignedInteger('size_bytes');
            $table->string('stored_path', 255);                    // random file name
            $table->boolean('ocr_used')->default(false);
            $table->decimal('ocr_confidence', 5, 2)->nullable();   // 0-100
            $table->dateTime('created_at')->useCurrent();

            $table->foreign('note_id')->references('id')->on('clinical_notes')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('note_files');
    }
};
