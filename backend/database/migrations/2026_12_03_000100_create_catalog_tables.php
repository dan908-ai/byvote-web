<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('type', 16)->index(); // kartu | paket | ballot
            $table->string('slug')->unique();
            $table->string('name');
            $table->unsignedInteger('price'); // dalam Rupiah
            $table->unsignedInteger('vote_reward'); // selalu >= 2
            $table->string('quota_label')->nullable(); // mis. "25 GB"
            $table->unsignedSmallInteger('validity_days')->nullable();
            $table->json('features')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('code', 26)->unique(); // ULID, dipakai di URL
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('total');
            $table->unsignedInteger('vote_reward');
            $table->string('payment_method', 24);
            $table->string('status', 16)->default('pending')->index(); // pending | paid | failed
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        Schema::create('vote_credits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->string('source', 16); // kartu | paket | ballot | bonus
            $table->string('label');
            $table->unsignedInteger('amount');
            $table->unsignedInteger('remaining');
            $table->timestamp('expires_at')->index();
            $table->timestamps();

            $table->index(['user_id', 'expires_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vote_credits');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('products');
    }
};
