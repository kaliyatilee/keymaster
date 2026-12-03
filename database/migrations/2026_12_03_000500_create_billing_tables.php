<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 7: schools with teachers, plans with 1/3/12-month prepaid prices,
 * subscriptions for a user or a school, payments (PayPal, Paynow, manual)
 * and verified typing certificates.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            $table->foreignId('owner_id')->nullable()->after('id')->constrained('users')->nullOnDelete();
            $table->string('phone', 30)->nullable()->after('contact_email');
            $table->string('city', 100)->nullable()->after('country');
        });

        Schema::create('school_users', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->enum('role', ['admin', 'teacher'])->default('teacher');
            $table->enum('status', ['active', 'removed'])->default('active');
            $table->timestamps();

            $table->unique(['school_id', 'user_id']);
            $table->index(['user_id', 'status']);
        });

        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('key', 40)->unique();
            $table->string('name', 80);
            $table->enum('audience', ['individual', 'school']);
            $table->string('description', 300)->nullable();
            // null = unlimited. Keys: max_classes, max_students_per_class,
            // max_students_total, max_teachers, managed_accounts, ad_free.
            $table->json('limits');
            $table->boolean('is_free')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('plan_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plan_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('period_months');
            $table->unsignedInteger('amount_cents');
            $table->char('currency', 3)->default('USD');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['plan_id', 'period_months', 'currency']);
        });

        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            // Exactly one of user_id / school_id (CHECK below). MySQL does not
            // allow cascading foreign keys on columns used in a CHECK.
            $table->foreignId('user_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('school_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('plan_id')->constrained()->restrictOnDelete();
            $table->enum('status', ['active', 'expired', 'cancelled'])->default('active');
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->timestamp('reminded_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['school_id', 'status']);
            $table->index(['status', 'ends_at']);
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('school_id')->nullable()->constrained()->nullOnDelete();
            $table->enum('purpose', ['subscription', 'certificate']);
            $table->foreignId('plan_price_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('typing_attempt_id')->nullable()->constrained()->restrictOnDelete();
            $table->enum('gateway', ['paypal', 'paynow', 'manual']);
            $table->string('gateway_reference', 100)->nullable();
            $table->string('poll_url', 500)->nullable();
            $table->unsignedInteger('amount_cents');
            $table->char('currency', 3)->default('USD');
            $table->enum('status', ['pending', 'paid', 'failed', 'cancelled'])->default('pending');
            $table->string('description', 200);
            $table->string('failure_reason', 300)->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('applied_at')->nullable();
            $table->timestamps();

            $table->unique(['gateway', 'gateway_reference']);
            $table->index(['user_id', 'created_at']);
            $table->index(['status', 'created_at']);
        });

        Schema::create('certificates', function (Blueprint $table) {
            $table->id();
            $table->char('code', 10)->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('typing_attempt_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('payment_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 150);
            $table->decimal('net_wpm', 6, 2);
            $table->decimal('accuracy', 5, 2);
            $table->unsignedSmallInteger('duration_seconds');
            $table->timestamp('issued_at');
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE subscriptions ADD CONSTRAINT chk_subscriptions_owner CHECK ((user_id IS NULL) <> (school_id IS NULL))');
            DB::statement('ALTER TABLE subscriptions ADD CONSTRAINT chk_subscriptions_window CHECK (ends_at > starts_at)');
            DB::statement('ALTER TABLE plan_prices ADD CONSTRAINT chk_plan_prices_period CHECK (period_months IN (1, 3, 12))');
            DB::statement("ALTER TABLE payments ADD CONSTRAINT chk_payments_target CHECK ((purpose = 'subscription' AND plan_price_id IS NOT NULL) OR (purpose = 'certificate' AND typing_attempt_id IS NOT NULL))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('certificates');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('subscriptions');
        Schema::dropIfExists('plan_prices');
        Schema::dropIfExists('plans');
        Schema::dropIfExists('school_users');

        Schema::table('schools', function (Blueprint $table) {
            $table->dropConstrainedForeignId('owner_id');
            $table->dropColumn(['phone', 'city']);
        });
    }
};
