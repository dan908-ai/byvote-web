<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->string('organizer');
            $table->string('location');
            $table->text('description');
            $table->text('rules')->nullable();
            $table->string('theme', 16)->default('blue'); // blue | pink | navy (warna banner)
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('start_at');
            $table->timestamp('end_at');
            $table->timestamp('announced_at')->nullable();
            $table->boolean('is_published')->default(true);
            $table->timestamps();

            $table->index(['start_at', 'end_at']);
        });

        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->string('slug');
            $table->string('name');
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();

            $table->unique(['event_id', 'slug']);
        });

        Schema::create('candidates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('number');
            $table->string('name');
            $table->string('origin');
            $table->string('photo')->nullable();
            $table->text('bio')->nullable();
            // Cache total suara; sumber kebenaran tetap tabel votes.
            $table->unsignedBigInteger('votes_count')->default(0)->index();
            $table->timestamps();

            $table->unique(['category_id', 'number']);
        });

        Schema::create('votes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('candidate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('amount');
            $table->string('message', 100)->nullable();
            $table->boolean('is_anonymous')->default(false);
            $table->boolean('is_hidden')->default(false); // dimoderasi admin
            $table->timestamp('created_at')->useCurrent()->index();

            $table->index(['user_id', 'category_id', 'created_at']);
            $table->index(['category_id', 'created_at']);
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 48)->index();
            $table->json('payload')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('votes');
        Schema::dropIfExists('candidates');
        Schema::dropIfExists('categories');
        Schema::dropIfExists('events');
    }
};
