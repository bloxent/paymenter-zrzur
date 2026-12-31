<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ext_bloxent_zrzur_people', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            // The same person of Zrzur is never two customers.
            $table->string('zrzur_id', 26)->unique();
            $table->string('name', 60)->nullable();
            $table->string('locale', 10)->nullable();
            $table->boolean('direct')->default(false);
            $table->dateTime('looked_at')->nullable();
            $table->string('problem', 200)->nullable();
            $table->timestamps();
        });
        Schema::create('ext_bloxent_zrzur_places', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 100);
            $table->json('events');
            $table->string('channel', 26);
            $table->string('mention', 26)->nullable();
            $table->boolean('who')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('ext_bloxent_zrzur_roles', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 100);
            $table->string('role', 26);
            $table->json('products')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('ext_bloxent_zrzur_letters', function (Blueprint $table): void {
            $table->id();
            $table->string('mark', 80)->unique();
            $table->string('event', 30);
            $table->foreignId('place_id')->nullable()->constrained('ext_bloxent_zrzur_places')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->foreignId('about_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->json('body');
            $table->string('state', 10)->default('waiting');
            $table->unsignedTinyInteger('tries')->default(0);
            $table->dateTime('next_at');
            $table->string('error', 200)->nullable();
            $table->timestamps();
            $table->index(['state', 'next_at']);
        });
    }

    public function down(): void
    {
        foreach (['letters', 'roles', 'places', 'people'] as $one) {
            Schema::dropIfExists("ext_bloxent_zrzur_$one");
        }
    }
};
