<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The pairing, encrypted. One row.
        Schema::create('bridge_pair', function (Blueprint $table): void {
            $table->unsignedTinyInteger('id')->primary();
            $table->text('data');
        });
        // Which person of the shop is which person here.
        Schema::create('bridge_people', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('person')->unique();
            $table->unsignedInteger('user_id')->unique();
            $table->string('how', 10);
            $table->timestamps();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });
        Schema::create('bridge_services', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('service')->unique();
            $table->unsignedBigInteger('person')->index();
            $table->unsignedInteger('server_id')->nullable()->unique();
            // Whom the server was made for. The shop shows it to nobody when it belongs to somebody else later.
            $table->unsignedInteger('owner_id')->nullable()->index();
            $table->string('state', 10);
            $table->boolean('ours')->default(false);
            $table->json('paid')->nullable();
            $table->timestamps();
        });
        // Links that count once and for a moment. Only their fingerprint is kept.
        Schema::create('bridge_tickets', function (Blueprint $table): void {
            $table->char('mark', 64)->primary();
            $table->string('kind', 10);
            $table->text('data');
            $table->unsignedBigInteger('ends')->index();
        });
    }

    public function down(): void
    {
        foreach (['tickets', 'services', 'people', 'pair'] as $one) {
            Schema::dropIfExists("bridge_$one");
        }
    }
};
