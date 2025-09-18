<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Services\ExpenseWorkflowService;
use App\Services\Bitrix24Service;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(ExpenseWorkflowService::class, function ($app) {
            return new ExpenseWorkflowService($app->make(Bitrix24Service::class));
        });

        $this->app->singleton(Bitrix24Service::class, function ($app) {
            return new Bitrix24Service(
                config('bitrix24.domain', 'localhost.bitrix24.com'),
                config('bitrix24.access_token', 'test_token')
            );
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
