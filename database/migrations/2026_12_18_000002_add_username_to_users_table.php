<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 50)->nullable()->unique()->after('name');
        });

        $used = [];

        foreach (DB::table('users')->where('role', 'member')->whereNull('username')->orderBy('id')->get() as $user) {
            $base = strtolower(substr((string) $user->email, 0, (int) strpos((string) $user->email, '@')));
            $base = preg_replace('/[^a-z0-9._-]/', '', $base) ?: 'member'.$user->id;
            $base = substr($base, 0, 40) ?: 'member'.$user->id;
            $candidate = $base;
            $suffix = 1;

            while (isset($used[$candidate]) || DB::table('users')->where('username', $candidate)->exists()) {
                $candidate = substr($base, 0, 40).$suffix;
                $suffix++;
            }

            $used[$candidate] = true;
            DB::table('users')->where('id', $user->id)->update(['username' => $candidate]);
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropColumn('username');
        });
    }
};
