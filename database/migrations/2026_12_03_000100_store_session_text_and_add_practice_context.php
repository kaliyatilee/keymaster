<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Each typing session now stores the exact text it served, so the server
     * can replay any attempt against precisely what the learner saw (even
     * for generated practice text and custom text), and adds a "practice"
     * context for free practice modes.
     */
    public function up(): void
    {
        Schema::table('typing_sessions', function (Blueprint $table) {
            $table->string('mode', 30)->nullable()->after('context_id');
            $table->text('content_body')->after('content_checksum');
        });

        if (DB::getDriverName() === 'mysql') {
            foreach (['typing_sessions', 'typing_attempts'] as $table) {
                DB::statement("ALTER TABLE `{$table}`
                    MODIFY `context_type` ENUM('test','practice','lesson','challenge','assignment','competition') NOT NULL,
                    MODIFY `content_id` BIGINT UNSIGNED NULL");
            }
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            foreach (['typing_sessions', 'typing_attempts'] as $table) {
                DB::statement("DELETE FROM `{$table}` WHERE `context_type` = 'practice'");
                DB::statement("UPDATE `{$table}` SET `content_id` = 0 WHERE `content_id` IS NULL");
                DB::statement("ALTER TABLE `{$table}`
                    MODIFY `context_type` ENUM('test','lesson','challenge','assignment','competition') NOT NULL,
                    MODIFY `content_id` BIGINT UNSIGNED NOT NULL");
            }
        }

        Schema::table('typing_sessions', function (Blueprint $table) {
            $table->dropColumn(['mode', 'content_body']);
        });
    }
};
