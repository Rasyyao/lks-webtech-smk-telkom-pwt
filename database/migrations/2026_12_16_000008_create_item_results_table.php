<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('item_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('submission_id')->constrained()->cascadeOnDelete();
            $table->foreignId('test_item_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('passed_checks')->default(0);
            $table->json('checks');
            $table->timestamps();

            $table->unique(['submission_id', 'test_item_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('item_results');
    }
};
