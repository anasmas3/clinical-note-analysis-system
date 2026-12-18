<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Accounts (SDD 4.2): roles and users, plus Laravel's password_reset_tokens and sessions.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->tinyIncrements('id');
            $table->string('name', 20)->unique();
            $table->dateTime('created_at')->useCurrent();
        });

        // The four roles are part of the system, not demo data, so the migration adds them.
        $now = now();
        DB::table('roles')->insert([
            ['id' => 1, 'name' => 'admin', 'created_at' => $now],
            ['id' => 2, 'name' => 'doctor', 'created_at' => $now],
            ['id' => 3, 'name' => 'nurse', 'created_at' => $now],
            ['id' => 4, 'name' => 'patient', 'created_at' => $now],
        ]);

        Schema::create('users', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedTinyInteger('role_id');
            $table->string('full_name', 100);
            $table->string('email', 150)->unique();
            $table->string('phone', 20)->nullable();
            $table->char('national_id', 14)->nullable();      // patients only
            $table->date('date_of_birth')->nullable();         // patients only
            $table->string('password_hash', 255);              // bcrypt (NFR-01)
            $table->enum('status', ['pending_email', 'pending_approval', 'active', 'suspended'])
                ->default('pending_email');
            $table->dateTime('email_verified_at')->nullable();
            $table->unsignedTinyInteger('failed_login_count')->default(0); // FR-04
            $table->dateTime('locked_until')->nullable();                  // FR-04
            $table->dateTime('last_login')->nullable();
            $table->rememberToken();
            $table->dateTime('created_at')->useCurrent();

            $table->foreign('role_id')->references('id')->on('roles');
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('users');
        Schema::dropIfExists('roles');
    }
};
