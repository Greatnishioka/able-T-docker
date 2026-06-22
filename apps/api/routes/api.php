<?php

use App\Http\Actions\Auth\CurrentUserAction;
use App\Http\Actions\Auth\LoginAction;
use App\Http\Actions\Auth\LogoutAction;
use App\Http\Actions\Auth\RegisterAction;
use App\Http\Actions\Auth\SendEmailVerificationNotificationAction;
use App\Http\Actions\Auth\VerifyEmailAction;
use App\Http\Actions\CustomTables\DestroyCustomColumnAction;
use App\Http\Actions\CustomTables\DestroyCustomRowAction;
use App\Http\Actions\CustomTables\DestroyCustomTableAction;
use App\Http\Actions\CustomTables\DestroyCustomTableMemberAction;
use App\Http\Actions\CustomTables\IndexCustomColumnsAction;
use App\Http\Actions\CustomTables\IndexCustomColumnTypesAction;
use App\Http\Actions\CustomTables\IndexCustomRowsAction;
use App\Http\Actions\CustomTables\IndexCustomTableMembersAction;
use App\Http\Actions\CustomTables\IndexCustomTablesAction;
use App\Http\Actions\CustomTables\SearchCustomRowsAction;
use App\Http\Actions\CustomTables\ShowCustomColumnAction;
use App\Http\Actions\CustomTables\ShowCustomRowAction;
use App\Http\Actions\CustomTables\ShowCustomTableAction;
use App\Http\Actions\CustomTables\StoreCustomColumnAction;
use App\Http\Actions\CustomTables\StoreCustomRowAction;
use App\Http\Actions\CustomTables\StoreCustomTableAction;
use App\Http\Actions\CustomTables\UpdateCustomCellAction;
use App\Http\Actions\CustomTables\UpdateCustomColumnAction;
use App\Http\Actions\CustomTables\UpdateCustomRowAction;
use App\Http\Actions\CustomTables\UpdateCustomTableAction;
use App\Http\Actions\CustomTables\UpsertCustomTableMemberAction;
use App\Http\Actions\Dashboards\DestroyDashboardAction;
use App\Http\Actions\Dashboards\DestroyDashboardMemberAction;
use App\Http\Actions\Dashboards\DestroyWidgetAction;
use App\Http\Actions\Dashboards\IndexDashboardMembersAction;
use App\Http\Actions\Dashboards\IndexDashboardsAction;
use App\Http\Actions\Dashboards\IndexWidgetsAction;
use App\Http\Actions\Dashboards\PublicDashboardAction;
use App\Http\Actions\Dashboards\PublicDashboardDataAction;
use App\Http\Actions\Dashboards\ShowDashboardAction;
use App\Http\Actions\Dashboards\ShowDashboardDataAction;
use App\Http\Actions\Dashboards\StoreDashboardAction;
use App\Http\Actions\Dashboards\StoreWidgetAction;
use App\Http\Actions\Dashboards\UpdateDashboardAction;
use App\Http\Actions\Dashboards\UpdateWidgetAction;
use App\Http\Actions\Dashboards\UpsertDashboardMemberAction;
use App\Http\Actions\HealthAction;
use Illuminate\Support\Facades\Route;

// URL構造として成立しない値を弾く。
// UUIDが採用されているAPIを新規追加した場合は、こちらに追記してください。
$uuidPattern = '[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}';
foreach (['columnUuid', 'dashboardUuid', 'rowUuid', 'shareToken', 'tableUuid', 'userUuid', 'widgetUuid'] as $uuidParameter) {
    Route::pattern($uuidParameter, $uuidPattern);
}

Route::get('/health', HealthAction::class);

// 公開ダッシュボード（未認証）。visibility=unlisted/public のみ share_token で到達可能。
Route::get('/public/dashboards/{shareToken}', PublicDashboardAction::class);
Route::get('/public/dashboards/{shareToken}/data', PublicDashboardDataAction::class);

Route::middleware('web')->group(function (): void {
    Route::middleware('guest')->post('/login', LoginAction::class)->name('login');
    Route::middleware('guest')->post('/register', RegisterAction::class)->name('register');

    Route::middleware('auth')->group(function (): void {
        Route::get('/user', CurrentUserAction::class)->name('user.current');
        Route::post('/logout', LogoutAction::class)->name('logout');
        Route::get('/email/verify/{id}/{hash}', VerifyEmailAction::class)
            ->middleware('signed')
            ->name('verification.verify');
        Route::post('/email/verification-notification', SendEmailVerificationNotificationAction::class)
            ->middleware('throttle:6,1')
            ->name('verification.send');

        Route::get('/custom-column-types', IndexCustomColumnTypesAction::class);

        Route::get('/custom-tables', IndexCustomTablesAction::class);
        Route::post('/custom-tables', StoreCustomTableAction::class);
        Route::get('/custom-tables/{tableUuid}', ShowCustomTableAction::class);
        Route::patch('/custom-tables/{tableUuid}', UpdateCustomTableAction::class);
        Route::delete('/custom-tables/{tableUuid}', DestroyCustomTableAction::class);

        Route::get('/custom-tables/{tableUuid}/members', IndexCustomTableMembersAction::class);
        Route::post('/custom-tables/{tableUuid}/members', UpsertCustomTableMemberAction::class);
        Route::patch('/custom-tables/{tableUuid}/members', UpsertCustomTableMemberAction::class);
        Route::delete('/custom-tables/{tableUuid}/members/{userUuid}', DestroyCustomTableMemberAction::class);

        Route::get('/custom-tables/{tableUuid}/columns', IndexCustomColumnsAction::class);
        Route::post('/custom-tables/{tableUuid}/columns', StoreCustomColumnAction::class);
        Route::get('/custom-tables/{tableUuid}/columns/{columnUuid}', ShowCustomColumnAction::class);
        Route::patch('/custom-tables/{tableUuid}/columns/{columnUuid}', UpdateCustomColumnAction::class);
        Route::delete('/custom-tables/{tableUuid}/columns/{columnUuid}', DestroyCustomColumnAction::class);

        Route::get('/custom-tables/{tableUuid}/rows', IndexCustomRowsAction::class);
        Route::post('/custom-tables/{tableUuid}/rows/search', SearchCustomRowsAction::class);
        Route::post('/custom-tables/{tableUuid}/rows', StoreCustomRowAction::class);
        Route::get('/custom-tables/{tableUuid}/rows/{rowUuid}', ShowCustomRowAction::class);
        Route::patch('/custom-tables/{tableUuid}/rows/{rowUuid}', UpdateCustomRowAction::class);
        Route::patch('/custom-tables/{tableUuid}/rows/{rowUuid}/cells/{columnUuid}', UpdateCustomCellAction::class);
        Route::delete('/custom-tables/{tableUuid}/rows/{rowUuid}', DestroyCustomRowAction::class);

        Route::get('/dashboards', IndexDashboardsAction::class);
        Route::post('/dashboards', StoreDashboardAction::class);
        Route::get('/dashboards/{dashboardUuid}', ShowDashboardAction::class);
        Route::get('/dashboards/{dashboardUuid}/data', ShowDashboardDataAction::class);
        Route::patch('/dashboards/{dashboardUuid}', UpdateDashboardAction::class);
        Route::delete('/dashboards/{dashboardUuid}', DestroyDashboardAction::class);

        Route::get('/dashboards/{dashboardUuid}/members', IndexDashboardMembersAction::class);
        Route::post('/dashboards/{dashboardUuid}/members', UpsertDashboardMemberAction::class);
        Route::patch('/dashboards/{dashboardUuid}/members', UpsertDashboardMemberAction::class);
        Route::delete('/dashboards/{dashboardUuid}/members/{userUuid}', DestroyDashboardMemberAction::class);

        Route::get('/dashboards/{dashboardUuid}/widgets', IndexWidgetsAction::class);
        Route::post('/dashboards/{dashboardUuid}/widgets', StoreWidgetAction::class);
        Route::patch('/dashboards/{dashboardUuid}/widgets/{widgetUuid}', UpdateWidgetAction::class);
        Route::delete('/dashboards/{dashboardUuid}/widgets/{widgetUuid}', DestroyWidgetAction::class);
    });
});
