<?php

namespace Khamarin\ApiDocs\Providers;

use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use Khamarin\ApiDocs\Livewire\ApiDocs;
use Khamarin\ApiDocs\Livewire\ApiDocIndex;

class ApiDocsServiceProvider extends ServiceProvider
{
    public function register()
    {
        $this->mergeConfigFrom(
            __DIR__.'/../../config/livewire-api-docs.php', 'livewire-api-docs'
        );
    }

    public function boot()
    {
        $this->loadViewsFrom(__DIR__.'/../../resources/views', 'api-docs');
        $this->loadMigrationsFrom(__DIR__.'/../../database/migrations');
        $this->loadRoutesFrom(__DIR__.'/../../routes/web.php');

        Livewire::component('api-docs', ApiDocs::class);
        Livewire::component('api-doc-index', ApiDocIndex::class);

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../../config/livewire-api-docs.php' => config_path('livewire-api-docs.php'),
            ], 'config');

            $this->publishes([
                __DIR__.'/../../resources/views' => resource_path('views/vendor/api-docs'),
            ], 'views');

            $this->publishes([
                __DIR__.'/../../database/migrations/' => database_path('migrations')
            ], 'migrations');
        }
    }
}
