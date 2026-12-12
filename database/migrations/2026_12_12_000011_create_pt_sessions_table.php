<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pt_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trainer_id')->constrained()->restrictOnDelete();
            $table->foreignId('member_id')->constrained()->restrictOnDelete();
            $table->foreignId('membership_id')->nullable()->constrained()->nullOnDelete();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->string('status', 15);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['trainer_id', 'starts_at']);
            $table->index(['member_id', 'starts_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pt_sessions');
    }
};
