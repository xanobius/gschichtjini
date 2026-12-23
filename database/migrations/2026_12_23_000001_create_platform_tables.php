<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_admin')->default(false);
            $table->timestamp('invited_at')->nullable();
        });

        // Separate from password resets: invitations live longer and must not be overwritten by them.
        Schema::create('invitation_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('audiobooks', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('author')->nullable();
            $table->string('narrator')->nullable();
            $table->text('description')->nullable();
            $table->string('cover_path')->nullable();
            $table->boolean('published')->default(false);
            $table->timestamps();
        });

        Schema::create('chapters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('audiobook_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->unsignedInteger('sort')->default(0);
            $this->audioColumns($table);
            $table->timestamps();
            $table->index(['audiobook_id', 'sort']);
        });

        Schema::create('audiobook_user', function (Blueprint $table) {
            $table->foreignId('audiobook_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->primary(['audiobook_id', 'user_id']);
        });

        Schema::create('playback_positions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('audiobook_id')->constrained()->cascadeOnDelete();
            $table->foreignId('chapter_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('position_seconds')->default(0);
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'audiobook_id']);
        });

        Schema::create('calendars', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('subdomain', 63);
            $table->unsignedSmallInteger('year');
            $table->string('theme')->default('classic');
            $table->json('settings')->nullable();
            $table->string('background_path')->nullable();
            $table->boolean('published')->default(false);
            $table->timestamps();
            $table->unique(['subdomain', 'year']);
        });

        Schema::create('calendar_doors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('calendar_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('day');
            $table->string('title')->nullable();
            $table->text('text')->nullable();
            $table->string('image_path')->nullable();
            $this->audioColumns($table);
            $table->timestamps();
            $table->unique(['calendar_id', 'day']);
        });
    }

    private function audioColumns(Blueprint $table): void
    {
        $table->string('audio_path')->nullable();
        $table->string('audio_mime', 50)->nullable();
        $table->unsignedBigInteger('audio_size')->nullable();
        $table->unsignedInteger('duration_seconds')->nullable();
    }

    public function down(): void
    {
        foreach (['calendar_doors', 'calendars', 'playback_positions', 'audiobook_user', 'chapters', 'audiobooks', 'invitation_tokens'] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['is_admin', 'invited_at']));
    }
};
