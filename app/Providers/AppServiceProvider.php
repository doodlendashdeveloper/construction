<?php

namespace App\Providers;

use App\Models\DailyLog;
use App\Models\Demand;
use App\Models\PhaseTimeline;
use App\Models\SiteRequest;
use App\Models\Utilization;
use App\Support\StageDelayAlert;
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
        View::composer('layouts.app', function ($view): void {
            if (! auth()->check()) {
                $view->with('pendingRequestsBadge', 0);
                $view->with('pendingApprovalsBadge', 0);
                $view->with('topbarNotifications', collect());

                return;
            }

            $user = auth()->user();
            $siteIds = $user->seesAllSites() ? null : ($user->visibleSites()->modelKeys() ?: [0]);
            $scope = fn ($q) => $siteIds === null ? $q : $q->whereIn('site_id', $siteIds);

            $view->with('pendingRequestsBadge', $scope(SiteRequest::where('status', 'pending'))->count());

            $view->with('pendingApprovalsBadge', $user->canApproveOperationally()
                ? $scope(SiteRequest::where('status', 'pending'))->count()
                    + $scope(Demand::where('status', 'pending'))->count()
                    + $scope(Utilization::where('status', 'pending'))->count()
                : 0);

            $notifications = collect();

            $scope(SiteRequest::with('site')
                ->where('status', 'pending')
                ->latest('submitted_at')
                ->limit(3))
                ->get()
                ->each(function (SiteRequest $request) use ($notifications): void {
                    $notifications->push([
                        'tone' => 'warning',
                        'title' => 'Pending approval: '.$request->title,
                        'text' => ($request->site?->name ?? 'Site').' · '.$request->category,
                        'action' => 'Review request',
                        'url' => route('requests.show', $request->id),
                    ]);
                });

            $delayedPhases = $scope(PhaseTimeline::with('site'))
                ->get()
                ->filter(fn (PhaseTimeline $phase): bool => $phase->delay_days > 0)
                ->sortByDesc('delay_days')
                ->take(2);

            if ($delayedPhases->isNotEmpty()) {
                $worst = $delayedPhases->first();
                $notifications->push([
                    'tone' => 'danger',
                    'title' => $delayedPhases->count().' phase'.($delayedPhases->count() > 1 ? 's' : '').' delayed',
                    'text' => $worst->phase_name.' · '.$worst->site_name.' (+'.$worst->delay_days.'d)',
                    'action' => 'View timelines',
                    'url' => route('timelines.index'),
                ]);
            }

            $todayLogs = $scope(DailyLog::whereDate('report_date', today()))->count();
            if ($todayLogs > 0) {
                $notifications->push([
                    'tone' => 'info',
                    'title' => $todayLogs.' daily log'.($todayLogs > 1 ? 's' : '').' submitted today',
                    'text' => 'Field progress reported across active sites',
                    'action' => 'View logs',
                    'url' => route('daily-logs.index'),
                ]);
            }

            // Stage delay alerts
            $delayAlerts = StageDelayAlert::forUser(auth()->user());
            if ($delayAlerts->isNotEmpty()) {
                $notifications->push([
                    'tone' => 'danger',
                    'title' => $delayAlerts->count().' stage'.($delayAlerts->count() > 1 ? 's' : '').' delayed',
                    'text' => $delayAlerts->first()->site->name.' · '.$delayAlerts->first()->label.' (+'.$delayAlerts->first()->delay_days.'d)',
                    'action' => 'Acknowledge delay',
                    'url' => route('stages.index'),
                ]);
            }

            $view->with('topbarNotifications', $notifications->take(5)->values());
        });
    }
}
