<?php

namespace Modules\Sign\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class ModuleServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');
        Route::middleware(['web', 'module.active:Sign', 'auth', 'can:access Sign'])
            ->prefix('modules/sign')->name('modules.sign.')
            ->group(__DIR__.'/../Routes/workflow.php');
    }
}
