<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stage_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('submission_id')->constrained()->cascadeOnDelete();
            $table->string('stage');
            $table->string('status');
            $table->unsignedInteger('duration_ms')->nullable();
            $table->string('log_path')->nullable();
            $table->timestamps();

            $table->unique(['submission_id', 'stage']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stage_results');
    }
};
