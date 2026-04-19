<?php

namespace App\Providers;

use App\Services\CinepassDataService;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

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
        View::composer('layouts.site', function ($view) {
            try {
                $data = app(CinepassDataService::class);
                $view->with('navGenres', $data->allGenres());
                $view->with('headerRaps', $data->lichchieuUsesRapBranch() ? $data->allPublicRaps() : []);
                $view->with('selectedRap', $data->lichchieuUsesRapBranch() ? $data->resolveSelectedRap(request()) : null);
            } catch (\Throwable) {
                $view->with('navGenres', []);
                $view->with('headerRaps', []);
                $view->with('selectedRap', null);
            }
        });
    }
}
