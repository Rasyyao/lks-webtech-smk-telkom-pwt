<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('event_name')->default('LKS Banyumas');
            $table->timestamp('event_at')->default('2027-01-17 17:00:00');
            $table->timestamp('final_deadline_at')->nullable();
            $table->text('announcement')->nullable();
            $table->timestamp('announcement_at')->nullable();
            $table->timestamp('worker_last_seen_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
