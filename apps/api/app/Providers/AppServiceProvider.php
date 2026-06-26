<?php

namespace App\Providers;

use App\Application\Auth\Port\AuthenticatedUserRepository;
use App\Application\Auth\Port\EmailVerificationNotificationRepository;
use App\Application\Auth\Port\EmailVerificationRepository;
use App\Application\Auth\Port\RegisteredUserRepository;
use App\Application\Auth\Port\SessionRepository;
use App\Application\Common\Transaction\TransactionManager;
use App\Application\CustomTables\Port\CurrentCustomTableUserRepository;
use App\Application\CustomTables\Port\CustomTableRepository;
use App\Application\Dashboards\Port\CurrentDashboardUserRepository;
use App\Application\Dashboards\Port\DashboardRepository;
use App\Infrastructure\Auth\DbEloquentAuthenticatedUserInfrastructure;
use App\Infrastructure\Auth\LaravelSessionRepository;
use App\Infrastructure\Common\Transaction\DbTransactionManager;
use App\Infrastructure\CustomTables\AuthCustomTableUserProvider;
use App\Infrastructure\CustomTables\DbEloquentCustomTableInfrastructure;
use App\Infrastructure\Dashboards\AuthDashboardUserProvider;
use App\Infrastructure\Dashboards\DbEloquentDashboardInfrastructure;
use BeyondCode\QueryDetector\Events\QueryDetected;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use RuntimeException;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(TransactionManager::class, DbTransactionManager::class);
        $this->app->bind(AuthenticatedUserRepository::class, DbEloquentAuthenticatedUserInfrastructure::class);
        $this->app->bind(RegisteredUserRepository::class, DbEloquentAuthenticatedUserInfrastructure::class);
        $this->app->bind(EmailVerificationRepository::class, DbEloquentAuthenticatedUserInfrastructure::class);
        $this->app->bind(EmailVerificationNotificationRepository::class, DbEloquentAuthenticatedUserInfrastructure::class);
        $this->app->bind(SessionRepository::class, LaravelSessionRepository::class);
        $this->app->bind(CurrentCustomTableUserRepository::class, AuthCustomTableUserProvider::class);
        $this->app->bind(CustomTableRepository::class, DbEloquentCustomTableInfrastructure::class);
        $this->app->bind(CurrentDashboardUserRepository::class, AuthDashboardUserProvider::class);
        $this->app->bind(DashboardRepository::class, DbEloquentDashboardInfrastructure::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Model::preventLazyLoading(config('app.env') !== 'production');

        if (! app()->environment('testing') || ! class_exists(QueryDetected::class)) {
            return;
        }

        Event::listen(QueryDetected::class, static function (QueryDetected $event): void {
            throw new RuntimeException('N+1 query detected: '.$event->getQueries()->toJson());
        });
    }
}
