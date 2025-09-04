<?php
namespace Timesheet;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Blade;
include_once __DIR__ . '/Helpers/ak_helper.php';
include_once __DIR__ . '/Helpers/Helpers.php';
class TimesheetServiceProvider extends ServiceProvider
{
    protected $namespace = "Timesheet\\Application\\Http\\Controllers";
    public function boot()
    {
        $this->config()
            ->loadRoutes()           
            ->loadviews();
    }
    protected function loadviews()
    {
        $this->loadViewsFrom(__DIR__ . '/views', 'timesheet');
    }
    protected function loadRoutes()
    {
        Route::group([
            'middleware' => ['web'],
            'namespace' => $this->namespace
        ], function () {
            foreach ($this->getRoutes() as $routes) {
                $this->loadRoutesFrom($routes);
            }
        });

        Route::group([
            'prefix'     => 'api',
            'middleware' => ['api'],
            'namespace'  => $this->namespace,
        ], function () {
            foreach ($this->getRoutes() as $routes) {
                if (str_contains($routes, 'api.php')) {
                    $this->loadRoutesFrom($routes);
                }
            }
        });
        return $this;
    }
    public function getRoutes()
    {
        $routes = File::allFiles(__DIR__ . "/routes");
        return array_map(function ($route) {
            return $route->getPathName();
        }, $routes);
    }  
    public function config()
    {
        $this->mergeConfigFrom(__DIR__ . '/Config/timesheet.php', 'timesheet');
        return $this;
    }
}
