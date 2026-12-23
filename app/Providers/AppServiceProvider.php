<?php

namespace App\Providers;

use App\Models\JuiceProductionReport;
use Illuminate\Support\Facades\Auth;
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
        // Cloche de notifications du comptable : observations du service Jus à traiter
        View::composer('layouts.app', function ($view) {
            $user = Auth::user();
            if (!$user || !in_array($user->role, ['comptable', 'admin'], true)) {
                return;
            }

            try {
                $query = JuiceProductionReport::observationsATraiter();
                $view->with('notifObservationsJus', [
                    'count' => (clone $query)->count(),
                    'latest' => (clone $query)->with('lines', 'user')
                        ->orderByDesc('observations_signalees_le')
                        ->orderByDesc('id')
                        ->limit(5)
                        ->get(),
                ]);
            } catch (\Throwable $e) {
                // Migration pas encore appliquée (pendant un déploiement) : pas de notifications
                report($e);
            }
        });
    }
}
