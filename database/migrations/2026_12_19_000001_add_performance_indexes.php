<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('members', function (Blueprint $table) {
            $table->index('joined_at');
        });

        Schema::table('cashier_shifts', function (Blueprint $table) {
            $table->index('opened_at');
            $table->index(['cashier_id', 'closed_at']);
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->index(['status', 'paid_at']);
            $table->index(['cashier_id', 'paid_at']);
        });

        Schema::table('memberships', function (Blueprint $table) {
            $table->index(['status', 'end_date']);
        });

        Schema::table('visits', function (Blueprint $table) {
            $table->index(['member_id', 'checked_in_at']);
            $table->index(['checked_in_at', 'checked_out_at']);
        });

        Schema::table('promos', function (Blueprint $table) {
            $table->index(['is_active', 'start_date']);
        });

        Schema::table('announcements', function (Blueprint $table) {
            $table->index(['is_active', 'published_at']);
        });

        Schema::table('activity_logs', function (Blueprint $table) {
            $table->index(['category', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::table('activity_logs', function (Blueprint $table) {
            $table->dropIndex(['category', 'created_at']);
        });

        Schema::table('announcements', function (Blueprint $table) {
            $table->dropIndex(['is_active', 'published_at']);
        });

        Schema::table('promos', function (Blueprint $table) {
            $table->dropIndex(['is_active', 'start_date']);
        });

        Schema::table('visits', function (Blueprint $table) {
            $table->dropIndex(['member_id', 'checked_in_at']);
            $table->dropIndex(['checked_in_at', 'checked_out_at']);
        });

        Schema::table('memberships', function (Blueprint $table) {
            $table->dropIndex(['status', 'end_date']);
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->dropIndex(['status', 'paid_at']);
            $table->dropIndex(['cashier_id', 'paid_at']);
        });

        Schema::table('cashier_shifts', function (Blueprint $table) {
            $table->dropIndex(['opened_at']);
            $table->dropIndex(['cashier_id', 'closed_at']);
        });

        Schema::table('members', function (Blueprint $table) {
            $table->dropIndex(['joined_at']);
        });
    }
};
