<?php

namespace App\Providers;

use App\Services\Grading\WorkerStatusService;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Throwable;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Queue::looping(function (): void {
            try {
                if (Schema::hasTable('settings')) {
                    app(WorkerStatusService::class)->recordHeartbeat();
                }
            } catch (Throwable) {
                // Never crash the queue worker loop on a transient DB hiccup
            }
        });
    }
}
