<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * XP rules, achievements, streaks, challenges and leaderboards.
     *
     * user_achievements and challenge_attempts are append-only for the
     * runtime database account (see config/keymaster.php).
     */
    public function up(): void
    {
        Schema::create('xp_rules', function (Blueprint $table) {
            $table->id();
            $table->string('key', 64)->unique();
            $table->string('description', 255);
            $table->unsignedInteger('xp_amount');
            // Most XP this rule can give one user per local day; null = no cap.
            $table->unsignedInteger('daily_cap')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('achievements', function (Blueprint $table) {
            $table->id();
            $table->string('key', 64)->unique();
            $table->string('name', 100);
            $table->string('description', 255);
            $table->string('icon', 50)->default('award');
            $table->json('criteria');
            $table->unsignedInteger('xp_reward')->default(0);
            $table->boolean('is_secret')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('user_achievements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('achievement_id')->constrained()->restrictOnDelete();
            $table->foreignId('source_attempt_id')->nullable()->constrained('typing_attempts')->restrictOnDelete();
            $table->timestamp('unlocked_at')->useCurrent();

            $table->unique(['user_id', 'achievement_id']);
        });

        Schema::create('user_streaks', function (Blueprint $table) {
            $table->foreignId('user_id')->primary()->constrained()->cascadeOnDelete();
            $table->unsignedInteger('current_length')->default(0);
            $table->unsignedInteger('longest_length')->default(0);
            $table->date('last_practice_date')->nullable();
            $table->date('current_started_on')->nullable();
            $table->timestamps();
        });

        Schema::create('practice_days', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // The day in the user's own timezone.
            $table->date('local_date');
            $table->unsignedInteger('practice_ms')->default(0);
            $table->boolean('qualified')->default(false);
            $table->timestamps();

            $table->primary(['user_id', 'local_date']);
        });

        Schema::create('challenges', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 100)->unique();
            $table->string('title', 150);
            $table->string('description', 255)->nullable();
            $table->enum('category', ['daily', 'weekly', 'monthly']);
            $table->unsignedTinyInteger('difficulty')->default(2);
            $table->foreignId('text_passage_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('duration_seconds');
            $table->decimal('min_accuracy', 5, 2)->default(90);
            $table->unsignedInteger('xp_reward')->default(25);
            $table->timestamp('active_from');
            $table->timestamp('expires_at');
            $table->enum('status', ['scheduled', 'active', 'archived'])->default('active');
            $table->timestamps();

            $table->index(['category', 'active_from', 'expires_at']);
        });

        Schema::create('challenge_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('challenge_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('typing_attempt_id')->unique()->constrained()->restrictOnDelete();
            $table->boolean('qualified');
            $table->timestamp('created_at')->useCurrent();

            $table->index(['challenge_id', 'user_id']);
        });

        Schema::create('leaderboards', function (Blueprint $table) {
            $table->id();
            $table->string('key', 64)->unique();
            $table->string('title', 100);
            $table->enum('scope', ['global', 'class', 'challenge', 'competition']);
            $table->enum('period', ['daily', 'weekly', 'monthly', 'all_time', 'none']);
            $table->enum('metric', ['net_wpm', 'xp'])->default('net_wpm');
            $table->decimal('min_accuracy', 5, 2)->default(90);
            $table->json('eligible_contexts');
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('leaderboard_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('leaderboard_id')->constrained()->cascadeOnDelete();
            // Class, challenge or competition id; 0 for global boards.
            $table->unsignedBigInteger('scope_id')->default(0);
            // e.g. 2026-12-03, 2026-W49, 2026-12, all
            $table->string('period_key', 10);
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->decimal('score', 8, 2);
            $table->decimal('accuracy', 5, 2);
            $table->timestamp('achieved_at', 3);
            $table->foreignId('typing_attempt_id')->constrained()->restrictOnDelete();
            $table->timestamps();

            $table->unique(['leaderboard_id', 'scope_id', 'period_key', 'user_id'], 'leaderboard_entries_unique_user');
            $table->index(['user_id']);
        });

        if (DB::getDriverName() === 'mysql') {
            // Ranking order: score desc, accuracy desc, earliest first.
            DB::statement('CREATE INDEX leaderboard_entries_ranking ON leaderboard_entries
                (leaderboard_id, scope_id, period_key, score DESC, accuracy DESC, achieved_at ASC)');
            DB::statement('ALTER TABLE challenges ADD CONSTRAINT chk_challenges_window CHECK (expires_at > active_from)');
            DB::statement('ALTER TABLE challenges ADD CONSTRAINT chk_challenges_accuracy CHECK (min_accuracy BETWEEN 0 AND 100)');
            DB::statement('ALTER TABLE leaderboard_entries ADD CONSTRAINT chk_leaderboard_entries_accuracy CHECK (accuracy BETWEEN 0 AND 100)');
        } else {
            Schema::table('leaderboard_entries', function (Blueprint $table) {
                $table->index(['leaderboard_id', 'scope_id', 'period_key', 'score'], 'leaderboard_entries_ranking');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('leaderboard_entries');
        Schema::dropIfExists('leaderboards');
        Schema::dropIfExists('challenge_attempts');
        Schema::dropIfExists('challenges');
        Schema::dropIfExists('practice_days');
        Schema::dropIfExists('user_streaks');
        Schema::dropIfExists('user_achievements');
        Schema::dropIfExists('achievements');
        Schema::dropIfExists('xp_rules');
    }
};
