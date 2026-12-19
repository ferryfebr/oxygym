<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('members', function (Blueprint $table) {
            $table->string('phone', 20)->nullable()->change();
            $table->unsignedTinyInteger('age')->nullable()->after('phone');
        });

        Schema::create('member_registrations', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->index();
            $table->string('phone', 20)->nullable();
            $table->unsignedTinyInteger('age')->nullable();
            $table->string('username', 50)->index();
            $table->string('password');
            $table->string('status', 20)->default('pending')->index();
            $table->foreignId('member_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('reviewed_at')->nullable();
            $table->string('rejection_reason', 255)->nullable();
            $table->timestamps();

            $table->index(['status', 'username']);
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
        Schema::dropIfExists('member_registrations');

        Schema::table('members', function (Blueprint $table) {
            $table->dropColumn('age');
            $table->string('phone', 20)->nullable(false)->change();
        });
    }
};
