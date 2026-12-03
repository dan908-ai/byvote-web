<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60);
            // Nomor by.U (MSISDN) dalam format 62xxxxxxxxxx. Tidak pernah ditampilkan publik.
            $table->string('msisdn', 16)->unique();
            $table->string('role', 16)->default('user')->index(); // user | panitia | admin
            $table->boolean('hide_name')->default(false);
            $table->string('avatar')->nullable();
            $table->boolean('is_blocked')->default(false);
            $table->boolean('welcome_bonus_claimed')->default(false);
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('otp_codes', function (Blueprint $table) {
            $table->id();
            $table->string('msisdn', 16)->index();
            $table->string('code_hash');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('expires_at');
            $table->timestamp('consumed_at')->nullable();
            $table->timestamps();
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
        Schema::dropIfExists('otp_codes');
        Schema::dropIfExists('users');
    }
};
