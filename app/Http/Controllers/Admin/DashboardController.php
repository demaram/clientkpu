<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\DashboardStatsService;
use App\Services\RecapRoleService;
use App\Services\SppdDashboardStatsService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    /**
     * Show the admin dashboard.
     *
     * Lembur and Piket status counts are scoped to rows the logged-in user
     * can actually approve (same rule as LemburDatatable/PiketDatatable) and
     * to the selected month/year filter (defaults to the current month).
     * These status cards are hidden entirely for recap users, who approve
     * nothing and only care about the total-pay charts below.
     *
     * Five monthly charts always cover a fixed trailing 12-month window,
     * independent of the month/year filter, and are each shown only to users
     * relevant to that layer: step-1 approvers, step-2 approvers, and (the
     * two total-pay charts plus the per-pekerjaan breakdown) recap users.
     *
     * The SPPD status card counts every SPPD of the user's clients departing in
     * the selected month (the same SPPD the e-SPPD list shows), split into On
     * Process / Waiting Approval / Approved / Rejected; hidden for recap users too.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Services\DashboardStatsService  $stats
     * @param  \App\Services\SppdDashboardStatsService  $sppdStats
     * @return \Illuminate\View\View
     */
    public function index(Request $request, DashboardStatsService $stats, SppdDashboardStatsService $sppdStats)
    {
        $user      = Auth::user();
        $clientIds = $user?->accessibleClientIds() ?? [];

        [$month, $periodStart, $periodEnd] = $this->resolvePeriod($request);

        $lemburCounts = $stats->statusCounts('lembur', $clientIds, $user, $periodStart, $periodEnd);
        $piketCounts  = $stats->statusCounts('piket', $clientIds, $user, $periodStart, $periodEnd);

        // --- Layer 1 / Layer 2 charts (step approvers only) ---
        $isStep1Approver = $stats->isApproverAtStep(1, $clientIds, $user);
        $chartLayer1Data = $isStep1Approver ? $stats->layerSubmissionSeries(1, $clientIds, $user) : null;

        $isStep2Approver = $stats->isApproverAtStep(2, $clientIds, $user);
        $chartLayer2Data = $isStep2Approver ? $stats->layerSubmissionSeries(2, $clientIds, $user) : null;

        // --- Layer 3 charts: total pay per month (recap users only) ---
        $recapRoles      = app(RecapRoleService::class);
        $isRecapUser     = $recapRoles->isPerekapLembur();
        $isSppdRecapUser = $recapRoles->isPerekapSppd();
        $chartData       = ($isRecapUser && $clientIds) ? $stats->totalPaySeries($clientIds, 'lembur') : null;
        $chartPiketData  = ($isRecapUser && $clientIds) ? $stats->totalPaySeries($clientIds, 'piket') : null;

        // Same lembur money as $chartData, split per jenis pekerjaan. Null (card
        // hidden) when there is nothing to plot — an empty line chart renders as
        // a bare grid with no legend, which reads as a bug rather than as "no data".
        $chartPekerjaanData = ($isRecapUser && $clientIds)
            ? $stats->totalPayByPekerjaanSeries($clientIds, 'lembur')
            : null;

        if ($chartPekerjaanData && empty($chartPekerjaanData['datasets'])) {
            $chartPekerjaanData = null;
        }

        // --- SPPD card: same SPPD as the e-SPPD list, by tanggal berangkat in the period ---
        $sppdCounts = $sppdStats->statusCounts($clientIds, $periodStart, $periodEnd);

        return view('admin.dashboard', compact(
            'user',
            'month',
            'lemburCounts',
            'piketCounts',
            'isStep1Approver',
            'chartLayer1Data',
            'isStep2Approver',
            'chartLayer2Data',
            'isRecapUser',
            'isSppdRecapUser',
            'chartData',
            'chartPiketData',
            'chartPekerjaanData',
            'sppdCounts'
        ));
    }

    /**
     * Parse the `month` (Y-m) request filter used to scope the status cards,
     * defaulting to and falling back to the current month — same convention
     * as LemburRekapController::form().
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array{0: string, 1: \Carbon\Carbon, 2: \Carbon\Carbon}
     */
    private function resolvePeriod(Request $request): array
    {
        $month = $request->input('month', Carbon::now()->format('Y-m'));

        try {
            $periodStart = Carbon::createFromFormat('Y-m', $month)->startOfMonth();
            $periodEnd   = Carbon::createFromFormat('Y-m', $month)->endOfMonth();
        } catch (\Exception $e) {
            $periodStart = Carbon::now()->startOfMonth();
            $periodEnd   = Carbon::now()->endOfMonth();
            $month       = $periodStart->format('Y-m');
        }

        return [$month, $periodStart, $periodEnd];
    }
}
