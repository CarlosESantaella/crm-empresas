<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('callbacks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('phone_id')->constrained()->cascadeOnDelete();
            $table->dateTime('scheduled_at');
            $table->string('notes', 500)->nullable();
            $table->dateTime('reminded_at')->nullable();
            $table->dateTime('completed_at')->nullable();
            $table->timestamps();

            $table->index(['scheduled_at']);
            $table->index(['phone_id', 'completed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('callbacks');
    }
};
