<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('module_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('module_version')->nullable();
            $table->boolean('is_module_check')->default(false);
            $table->boolean('is_late')->default(false);
            $table->string('backend_path')->nullable();
            $table->string('frontend_path')->nullable();
            $table->string('status')->default('queued');
            $table->string('current_stage')->nullable();
            $table->text('status_message')->nullable();
            $table->decimal('backend_score', 5, 2)->nullable();
            $table->decimal('frontend_auto_score', 5, 2)->nullable();
            $table->unsignedTinyInteger('design_rating')->nullable();
            $table->string('connection_status')->nullable();
            $table->decimal('backend_override', 5, 2)->nullable();
            $table->decimal('frontend_override', 5, 2)->nullable();
            $table->text('override_reason')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('submissions');
    }
};
