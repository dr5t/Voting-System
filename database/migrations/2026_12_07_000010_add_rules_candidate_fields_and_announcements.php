<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('elections', function (Blueprint $table) {
            $table->text('rules')->nullable()->after('description');
        });

        Schema::table('candidates', function (Blueprint $table) {
            $table->string('photo_path', 255)->nullable()->after('photo_url');
            $table->text('key_points')->nullable()->after('manifesto');
        });

        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('election_id')->nullable()->constrained('elections')->nullOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->string('title', 160);
            $table->text('body');
            $table->boolean('is_published')->default(true)->index();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->index(['election_id', 'is_published']);
        });

        Schema::create('announcement_reads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('announcement_id')->constrained('announcements')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('read_at')->useCurrent();

            $table->unique(['announcement_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('announcement_reads');
        Schema::dropIfExists('announcements');

        Schema::table('candidates', function (Blueprint $table) {
            $table->dropColumn(['photo_path', 'key_points']);
        });

        Schema::table('elections', function (Blueprint $table) {
            $table->dropColumn('rules');
        });
    }
};
