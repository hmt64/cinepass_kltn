<?php

namespace App\Providers;

use App\Services\Site\MovieService;
use App\Services\Site\RapService;
use Illuminate\Support\Facades\URL;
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
        $appUrl = (string) config('app.url');
        if (
            str_starts_with($appUrl, 'https://')
            || filter_var(env('FORCE_HTTPS', false), FILTER_VALIDATE_BOOLEAN)
        ) {
            URL::forceScheme('https');
        }

        View::composer('layouts.site', function ($view) {
            try {
                $raps = app(RapService::class);
                $movies = app(MovieService::class);
                $view->with('navGenres', $movies->allGenres());
                $view->with('headerRaps', $raps->lichchieuUsesRapBranch() ? $raps->allPublic() : []);
                $view->with('selectedRap', $raps->lichchieuUsesRapBranch() ? $raps->resolveSelected(request()) : null);
            } catch (\Throwable) {
                $view->with('navGenres', []);
                $view->with('headerRaps', []);
                $view->with('selectedRap', null);
            }
        });
    }
}
