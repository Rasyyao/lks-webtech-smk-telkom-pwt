<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('submission_code_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('submission_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('part', 20); // backend | frontend
            $table->string('file_path');
            $table->unsignedInteger('line_number');
            $table->text('body');
            $table->timestamps();

            $table->index(['submission_id', 'part', 'file_path']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('submission_code_comments');
    }
};
