<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('election_voters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('election_id')->constrained('elections')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->boolean('has_voted')->default(false);
            $table->timestamps();

            $table->unique(['election_id', 'user_id']);
            $table->index(['election_id', 'has_voted']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('election_voters');
    }
};
