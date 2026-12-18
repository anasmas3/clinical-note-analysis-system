<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** forum_posts (SDD 4.2). Replies in a thread; moderation hides them. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('forum_posts', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('thread_id');
            $table->unsignedInteger('author_id');
            $table->text('body');
            $table->boolean('is_hidden')->default(false);
            $table->dateTime('edited_at')->nullable();
            $table->dateTime('created_at')->useCurrent();

            $table->foreign('thread_id')->references('id')->on('forum_threads')->cascadeOnDelete();
            $table->foreign('author_id')->references('id')->on('users');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('forum_posts');
    }
};
