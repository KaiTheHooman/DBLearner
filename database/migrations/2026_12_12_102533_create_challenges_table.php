<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('challenges', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('difficulty'); // Beginner, Intermediate, Advanced
            $table->text('description');
            $table->text('erd_mermaid'); // Kod diagram ERD untuk dipaparkan
            $table->json('expected_schema'); // Skema jawapan yang betul
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('challenges');
    }
};