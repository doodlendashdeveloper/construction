<?php

use App\Http\Controllers\Access\PermissionController;
use App\Http\Controllers\Access\RoleController;
use App\Http\Controllers\ApprovalController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\DailyLogController;
use App\Http\Controllers\DailyReportController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DemandController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SelectOptionsController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\SiteController;
use App\Http\Controllers\SiteRequestController;
use App\Http\Controllers\StageController;
use App\Http\Controllers\TimelineController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\UtilizationController;
use Illuminate\Support\Facades\Route;

// ----- AUTHENTICATION -----//

Route::controller(AuthController::class)->group(function (): void {
    Route::get('/', 'login')->name('login');
    Route::post('/redirect/login', 'loginPost')->name('login.post');
    Route::post('/redirect/logout', 'logout')->name('logout');
});

// ----- DASHBOARD -----//

Route::middleware('auth')->group(function (): void {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::prefix('projects')->name('projects.')->middleware('module.access')->group(function (): void {
        Route::get('/', [ProjectController::class, 'index'])->name('index');
        Route::get('/create', [ProjectController::class, 'create'])->name('create');
        Route::post('/', [ProjectController::class, 'store'])->name('store');
        Route::get('/{id}', [ProjectController::class, 'show'])->whereNumber('id')->name('show');
        Route::get('/{id}/edit', [ProjectController::class, 'edit'])->whereNumber('id')->name('edit');
        Route::put('/{id}', [ProjectController::class, 'update'])->whereNumber('id')->name('update');
        Route::delete('/{id}', [ProjectController::class, 'destroy'])->whereNumber('id')->name('destroy');
        Route::post('/{id}/sites', [ProjectController::class, 'storeSite'])->whereNumber('id')->name('sites.store');
        Route::post('/{id}/sites/{siteId}/assign-manager', [ProjectController::class, 'assignSiteManager'])->whereNumber('id')->whereNumber('siteId')->name('sites.assign-manager');
    });

    Route::prefix('sites')->name('sites.')->middleware('module.access')->group(function (): void {
        Route::get('/', [SiteController::class, 'index'])->name('index');
        Route::get('/{id}', [SiteController::class, 'show'])->whereNumber('id')->name('show');
        Route::get('/{id}/edit', [SiteController::class, 'edit'])->whereNumber('id')->name('edit');
        Route::put('/{id}', [SiteController::class, 'update'])->whereNumber('id')->name('update');
        Route::post('/{id}/team', [SiteController::class, 'syncTeam'])->whereNumber('id')->name('team');
        Route::post('/{id}/assign-manager', [SiteController::class, 'assignManager'])->whereNumber('id')->name('assign-manager');
    });

    Route::prefix('daily-logs')->name('daily-logs.')->middleware('module.access')->group(function (): void {
        Route::get('/', [DailyLogController::class, 'index'])->name('index');
        Route::get('/create', [DailyLogController::class, 'create'])->name('create');
        Route::post('/', [DailyLogController::class, 'store'])->name('store');
        Route::get('/{id}', [DailyLogController::class, 'show'])->whereNumber('id')->name('show');
        Route::get('/{id}/edit', [DailyLogController::class, 'edit'])->whereNumber('id')->name('edit');
        Route::put('/{id}', [DailyLogController::class, 'update'])->whereNumber('id')->name('update');
        Route::delete('/{id}', [DailyLogController::class, 'destroy'])->whereNumber('id')->name('destroy');
        Route::post('/{id}/verify', [DailyLogController::class, 'verify'])->whereNumber('id')->name('verify');
        Route::post('/{id}/return', [DailyLogController::class, 'returnForCorrection'])->whereNumber('id')->name('return');
    });

    Route::prefix('media')->name('media.')->middleware('module.access')->group(function (): void {
        Route::get('/', [MediaController::class, 'index'])->name('index');
        Route::post('/', [MediaController::class, 'store'])->name('store');
        Route::get('/{id}/file', [MediaController::class, 'file'])->whereNumber('id')->name('file');
        Route::get('/{id}/download', [MediaController::class, 'download'])->whereNumber('id')->name('download');
        Route::delete('/{id}', [MediaController::class, 'destroy'])->whereNumber('id')->name('destroy');
    });

    Route::prefix('stages')->name('stages.')->middleware('module.access')->group(function (): void {
        Route::get('/', [StageController::class, 'index'])->name('index');
        Route::post('/update', [StageController::class, 'update'])->name('update');
        Route::post('/quick', [StageController::class, 'quickUpdate'])->name('quick');
        Route::post('/{id}/acknowledge-delay', [StageController::class, 'acknowledgeDelay'])->whereNumber('id')->name('acknowledge-delay');
    });

    Route::prefix('timelines')->name('timelines.')->middleware('module.access')->group(function (): void {
        Route::get('/', [TimelineController::class, 'index'])->name('index');
        Route::get('/create', [TimelineController::class, 'create'])->name('create');
        Route::post('/', [TimelineController::class, 'store'])->name('store');
        Route::get('/{id}/edit', [TimelineController::class, 'edit'])->whereNumber('id')->name('edit');
        Route::put('/{id}', [TimelineController::class, 'update'])->whereNumber('id')->name('update');
        Route::delete('/{id}', [TimelineController::class, 'destroy'])->whereNumber('id')->name('destroy');
    });

    Route::prefix('requests')->name('requests.')->middleware('module.access')->group(function (): void {
        Route::get('/', [SiteRequestController::class, 'index'])->name('index');
        Route::get('/create', [SiteRequestController::class, 'create'])->name('create');
        Route::post('/', [SiteRequestController::class, 'store'])->name('store');
        Route::get('/{id}', [SiteRequestController::class, 'show'])->whereNumber('id')->name('show');
        Route::get('/{id}/edit', [SiteRequestController::class, 'edit'])->whereNumber('id')->name('edit');
        Route::put('/{id}', [SiteRequestController::class, 'update'])->whereNumber('id')->name('update');
        Route::delete('/{id}', [SiteRequestController::class, 'destroy'])->whereNumber('id')->name('destroy');
        Route::post('/{id}/review', [SiteRequestController::class, 'review'])->whereNumber('id')->name('review');
    });

    Route::prefix('demands')->name('demands.')->middleware('module.access')->group(function (): void {
        Route::get('/', [DemandController::class, 'index'])->name('index');
        Route::get('/ledger', [DemandController::class, 'ledger'])->name('ledger')->middleware('module.access');
        Route::get('/create', [DemandController::class, 'create'])->name('create');
        Route::post('/', [DemandController::class, 'store'])->name('store');
        Route::get('/{id}', [DemandController::class, 'show'])->whereNumber('id')->name('show');
        Route::get('/{id}/edit', [DemandController::class, 'edit'])->whereNumber('id')->name('edit');
        Route::put('/{id}', [DemandController::class, 'update'])->whereNumber('id')->name('update');
        Route::delete('/{id}', [DemandController::class, 'destroy'])->whereNumber('id')->name('destroy');
        Route::post('/{id}/review', [DemandController::class, 'review'])->whereNumber('id')->name('review');
        Route::get('/{id}/details', [DemandController::class, 'details'])->whereNumber('id')->name('details');
    });

    Route::prefix('utilizations')->name('utilizations.')->middleware('module.access')->group(function (): void {
        Route::get('/', [UtilizationController::class, 'index'])->name('index');
        Route::get('/ledger', [UtilizationController::class, 'ledger'])->name('ledger')->middleware('module.access');
        Route::get('/create', [UtilizationController::class, 'create'])->name('create');
        Route::post('/', [UtilizationController::class, 'store'])->name('store');
        Route::get('/{id}', [UtilizationController::class, 'show'])->whereNumber('id')->name('show');
        Route::get('/{id}/edit', [UtilizationController::class, 'edit'])->whereNumber('id')->name('edit');
        Route::put('/{id}', [UtilizationController::class, 'update'])->whereNumber('id')->name('update');
        Route::delete('/{id}', [UtilizationController::class, 'destroy'])->whereNumber('id')->name('destroy');
        Route::post('/{id}/review', [UtilizationController::class, 'review'])->whereNumber('id')->name('review');
    });

    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index')->middleware('module.access');
    Route::get('/reports/progress', [ReportController::class, 'progress'])->name('reports.progress')->middleware('module.access');
    Route::get('/reports/daily', [DailyReportController::class, 'index'])->name('reports.daily')->middleware('module.access');
    Route::get('/reports/daily/pdf', [DailyReportController::class, 'pdf'])->name('reports.daily.pdf')->middleware('module.access');
    Route::get('/reports/pdf', [ExportController::class, 'pdf'])->name('reports.pdf')->middleware('module.access');
    Route::get('/export/{type}', [ExportController::class, 'csv'])
        ->whereIn('type', ['daily-logs', 'daily-report', 'demands', 'utilizations', 'requests', 'timelines', 'sites', 'projects', 'progress'])
        ->name('export.csv')->middleware('module.access');

    Route::prefix('approvals')->name('approvals.')->middleware('module.access')->group(function (): void {
        Route::get('/', [ApprovalController::class, 'index'])->name('index');
        Route::get('/history', [ApprovalController::class, 'history'])->name('history');
    });

    Route::get('/documents', [DocumentController::class, 'index'])->name('documents.index')->middleware('module.access');

    Route::prefix('settings')->name('settings.')->middleware('module.access')->group(function (): void {
        Route::get('/', [SettingController::class, 'index'])->name('index');
        Route::put('/', [SettingController::class, 'update'])->name('update');
        Route::post('/reset-theme', [SettingController::class, 'resetTheme'])->name('reset-theme');
        Route::get('/asset/{type?}', [SettingController::class, 'asset'])->whereIn('type', ['logo', 'dark', 'placeholder', 'loader'])->name('asset');
    });

    Route::prefix('profile')->name('profile.')->group(function (): void {
        Route::get('/', [ProfileController::class, 'show'])->name('show');
        Route::put('/', [ProfileController::class, 'update'])->name('update');
        Route::put('/password', [ProfileController::class, 'password'])->name('password');
    });

    Route::get('/select-options/{type}', [SelectOptionsController::class, 'index'])
        ->whereIn('type', ['sites', 'demands', 'projects'])->name('select-options');

    Route::get('/search', [SearchController::class, 'index'])->name('search');

    Route::prefix('users')->name('users.')->middleware('module.access')->group(function (): void {
        Route::get('/', [UserController::class, 'index'])->name('index');
        Route::get('/create', [UserController::class, 'create'])->name('create');
        Route::post('/', [UserController::class, 'store'])->name('store');
        Route::get('/{id}', [UserController::class, 'show'])->whereNumber('id')->name('show');
        Route::get('/{id}/edit', [UserController::class, 'edit'])->whereNumber('id')->name('edit');
        Route::put('/{id}', [UserController::class, 'update'])->whereNumber('id')->name('update');
        Route::delete('/{id}', [UserController::class, 'destroy'])->whereNumber('id')->name('destroy');
        Route::post('/{id}/impersonate', [UserController::class, 'impersonate'])->whereNumber('id')->name('impersonate');
    });

    Route::post('/impersonation/leave', [UserController::class, 'leaveImpersonation'])->name('impersonation.leave');

    Route::prefix('roles')->name('roles.')->middleware('module.access')->group(function (): void {
        Route::get('/', [RoleController::class, 'index'])->name('index');
        Route::get('/create', [RoleController::class, 'create'])->name('create');
        Route::post('/', [RoleController::class, 'store'])->name('store');
        Route::get('/{role}/edit', [RoleController::class, 'edit'])->name('edit');
        Route::put('/{role}', [RoleController::class, 'update'])->name('update');
        Route::delete('/{role}', [RoleController::class, 'destroy'])->name('destroy');
    });

    Route::get('/permissions', [PermissionController::class, 'index'])->name('permissions.index')->middleware('module.access');

    Route::get('/run-migrations', function () {
        Artisan::call('migrate', ['--force' => true]);

        return nl2br(Artisan::output());
    });

    // Route::get('/fresh-migrations', function () {
    //     Artisan::call('migrate:fresh', ['--force' => true]);

    //     return nl2br(Artisan::output());
    // });

    Route::get('/run-seeders', function () {
        Artisan::call('db:seed', ['--force' => true]);

        return nl2br(Artisan::output());
    });

    Route::get('/storage-link', function () {
        $target = storage_path('app/public');
        $link = public_path('storage');

        if (file_exists($link)) {
            return 'Storage link or directory already exists.';
        }

        if (! File::exists($target)) {
            return 'Storage target directory does not exist.';
        }

        Artisan::call('storage:link');

        return nl2br(Artisan::output());
    });

    Route::get('/optimize-app', function () {
        Artisan::call('optimize');

        return nl2br(Artisan::output());
    });

});
