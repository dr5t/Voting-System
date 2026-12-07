<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('elections', function (Blueprint $table) {
            $table->timestamp('results_released_at')->nullable()->after('closed_at');
        });

        Schema::table('candidates', function (Blueprint $table) {
            $table->string('photo_url', 500)->nullable()->after('department');
        });
    }

    public function down(): void
    {
        Schema::table('elections', function (Blueprint $table) {
            $table->dropColumn('results_released_at');
        });

        Schema::table('candidates', function (Blueprint $table) {
            $table->dropColumn('photo_url');
        });
    }
};
