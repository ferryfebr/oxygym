<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('visits', function (Blueprint $table) {
            $table->foreignId('cashier_id')->nullable()->change();
            $table->dateTime('checked_out_at')->nullable()->after('checked_in_at')->index();
        });

        Schema::table('packages', function (Blueprint $table) {
            $table->foreignId('trainer_id')
                ->nullable()
                ->after('type')
                ->constrained('trainers')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('packages', function (Blueprint $table) {
            $table->dropConstrainedForeignId('trainer_id');
        });

        Schema::table('visits', function (Blueprint $table) {
            $table->dropColumn('checked_out_at');
            $table->foreignId('cashier_id')->nullable(false)->change();
        });
    }
};
