<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Classes, members, announcements, assignments and submissions,
     * competitions and participants. Also lets school-managed accounts be
     * forced to choose their own password after first sign-in.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('password_change_required')->default(false)->after('password');
            $table->foreignId('school_id')->nullable()->after('account_type')->constrained()->nullOnDelete();
        });

        // Per-attempt missed keys, for each student's weakest keys.
        Schema::table('typing_attempts', function (Blueprint $table) {
            $table->json('missed_keys')->nullable()->after('validation_flags');
        });

        Schema::create('classes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('teacher_id')->constrained('users')->restrictOnDelete();
            $table->string('name', 100);
            $table->string('description', 500)->nullable();
            $table->string('grade_level', 30)->nullable();
            $table->char('join_code', 8)->unique();
            $table->boolean('join_enabled')->default(true);
            $table->timestamp('join_code_expires_at')->nullable();
            // Used for due dates and class analytics.
            $table->string('timezone', 64)->default('UTC');
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['teacher_id', 'archived_at']);
        });

        Schema::create('class_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->enum('role', ['student', 'co_teacher'])->default('student');
            $table->enum('status', ['active', 'removed'])->default('active');
            $table->timestamp('joined_at')->useCurrent();
            $table->timestamp('removed_at')->nullable();

            $table->unique(['class_id', 'user_id']);
            $table->index(['user_id', 'status']);
        });

        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('author_id')->constrained('users')->restrictOnDelete();
            $table->text('body');
            $table->timestamps();

            $table->index(['class_id', 'created_at']);
        });

        Schema::create('assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->string('title', 150);
            $table->text('instructions')->nullable();
            $table->foreignId('lesson_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('text_passage_id')->nullable()->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('time_limit_seconds')->nullable();
            $table->unsignedSmallInteger('target_wpm')->default(0);
            $table->decimal('min_accuracy', 5, 2)->default(90);
            $table->unsignedSmallInteger('max_attempts')->nullable();
            $table->timestamp('opens_at');
            $table->timestamp('due_at');
            $table->boolean('allow_late')->default(true);
            $table->enum('status', ['draft', 'published', 'closed'])->default('draft');
            $table->timestamps();

            $table->index(['class_id', 'status', 'due_at']);
        });

        Schema::create('assignment_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assignment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('best_typing_attempt_id')->nullable()->constrained('typing_attempts')->nullOnDelete();
            $table->unsignedInteger('attempts_count')->default(0);
            $table->decimal('best_net_wpm', 6, 2)->nullable();
            $table->decimal('best_accuracy', 5, 2)->nullable();
            $table->enum('status', ['attempted', 'met_target', 'late'])->default('attempted');
            $table->timestamp('met_target_at')->nullable();
            $table->timestamp('first_submitted_at')->nullable();
            $table->timestamp('last_submitted_at')->nullable();
            $table->timestamps();

            $table->unique(['assignment_id', 'user_id']);
        });

        Schema::create('competitions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->string('title', 150);
            $table->string('description', 500)->nullable();
            $table->enum('format', ['best_in_window'])->default('best_in_window');
            $table->foreignId('text_passage_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('duration_seconds');
            $table->decimal('min_accuracy', 5, 2)->default(90);
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->enum('status', ['scheduled', 'finished', 'cancelled'])->default('scheduled');
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->index(['class_id', 'starts_at']);
        });

        Schema::create('competition_participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('competition_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('best_typing_attempt_id')->nullable()->constrained('typing_attempts')->nullOnDelete();
            $table->decimal('score', 8, 2)->nullable();
            $table->decimal('accuracy', 5, 2)->nullable();
            $table->timestamp('achieved_at', 3)->nullable();
            $table->unsignedInteger('attempts_count')->default(0);
            $table->unsignedInteger('final_rank')->nullable();
            $table->timestamps();

            $table->unique(['competition_id', 'user_id']);
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE assignments ADD CONSTRAINT chk_assignments_content CHECK (lesson_id IS NOT NULL OR text_passage_id IS NOT NULL)');
            DB::statement('ALTER TABLE assignments ADD CONSTRAINT chk_assignments_window CHECK (due_at > opens_at)');
            DB::statement('ALTER TABLE assignments ADD CONSTRAINT chk_assignments_accuracy CHECK (min_accuracy BETWEEN 0 AND 100)');
            DB::statement('ALTER TABLE competitions ADD CONSTRAINT chk_competitions_window CHECK (ends_at > starts_at)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('competition_participants');
        Schema::dropIfExists('competitions');
        Schema::dropIfExists('assignment_submissions');
        Schema::dropIfExists('assignments');
        Schema::dropIfExists('announcements');
        Schema::dropIfExists('class_members');
        Schema::dropIfExists('classes');

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('school_id');
            $table->dropColumn('password_change_required');
        });

        Schema::table('typing_attempts', function (Blueprint $table) {
            $table->dropColumn('missed_keys');
        });
    }
};
