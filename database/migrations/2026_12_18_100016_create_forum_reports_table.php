<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** forum_reports (SDD 4.2). A report on a thread or on a post: one of the two is set. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('forum_reports', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('thread_id')->nullable();
            $table->unsignedInteger('post_id')->nullable();
            $table->unsignedInteger('reporter_id');
            $table->unsignedInteger('handled_by')->nullable();
            $table->string('reason', 255);
            $table->enum('status', ['open', 'resolved'])->default('open');
            $table->dateTime('created_at')->useCurrent();

            $table->foreign('thread_id')->references('id')->on('forum_threads')->cascadeOnDelete();
            $table->foreign('post_id')->references('id')->on('forum_posts')->cascadeOnDelete();
            $table->foreign('reporter_id')->references('id')->on('users');
            $table->foreign('handled_by')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('forum_reports');
    }
};
