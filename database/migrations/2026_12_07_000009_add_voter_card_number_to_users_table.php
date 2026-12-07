<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('voter_card_number', 32)->nullable()->unique()->after('student_id');
            $table->timestamp('voter_card_issued_at')->nullable()->after('voter_card_number');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['voter_card_number']);
            $table->dropColumn(['voter_card_number', 'voter_card_issued_at']);
        });
    }
};
