<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('packages', function (Blueprint $table) {
            $table->boolean('auto_register_member')->default(false)->after('is_active');
        });

        // Pertahankan perilaku lama: paket durasi minimal 30 hari otomatis
        // mendaftarkan member baru sampai owner mengubah pengaturannya.
        DB::table('packages')
            ->where('type', 'duration')
            ->where('duration_days', '>=', 30)
            ->update(['auto_register_member' => true]);
    }

    public function down(): void
    {
        Schema::table('packages', function (Blueprint $table) {
            $table->dropColumn('auto_register_member');
        });
    }
};
