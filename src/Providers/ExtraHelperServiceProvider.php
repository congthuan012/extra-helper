<?php

namespace Thuan\ExtraHelper\Providers;

use Illuminate\Support\ServiceProvider;

class ExtraHelperServiceProvider extends ServiceProvider
{
    public function register()
    {
        // Merge config
        $this->mergeConfigFrom(
            __DIR__.'/../Config/config.php', 'extrahelper'
        );
    }

    public function boot()
    {
        // Publish config
        $this->publishes([
            __DIR__.'/../Config/config.php' => config_path('extrahelper.php'),
        ], 'config');
        // Register command
        if ($this->app->runningInConsole()) {
            $this->commands([
                \Thuan\ExtraHelper\Console\MakeRepositoresCommand::class,
            ]);
        }
    }
}
