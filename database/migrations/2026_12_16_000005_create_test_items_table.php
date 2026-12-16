<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('test_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('module_id')->constrained()->cascadeOnDelete();
            $table->string('part');
            $table->string('code');
            $table->string('name');
            $table->string('hint')->nullable();
            $table->decimal('weight', 6, 2)->default(0);
            $table->unsignedInteger('expected_checks')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['module_id', 'code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('test_items');
    }
};
