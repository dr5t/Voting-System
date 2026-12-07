<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Election;
use App\Models\ElectionVoter;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $elections = Election::query()
            ->withCount(['candidates', 'electionVoters', 'ballots'])
            ->orderByDesc('created_at')
            ->get();

        $turnoutTotals = ElectionVoter::query()
            ->selectRaw('COUNT(*) as total, COALESCE(SUM(CASE WHEN has_voted = 1 THEN 1 ELSE 0 END), 0) as voted')
            ->first();

        $voterTotals = User::query()
            ->where('role', User::ROLE_VOTER)
            ->selectRaw('COUNT(*) as total, COALESCE(SUM(CASE WHEN is_approved = 0 THEN 1 ELSE 0 END), 0) as pending')
            ->first();

        $totalEligible = (int) ($turnoutTotals->total ?? 0);
        $totalVoted = (int) ($turnoutTotals->voted ?? 0);

        $stats = [
            'elections' => $elections->count(),
            'open_elections' => $elections->filter(fn (Election $e) => $e->effectiveStatus() === 'open')->count(),
            'voters' => (int) ($voterTotals->total ?? 0),
            'pending_approvals' => (int) ($voterTotals->pending ?? 0),
            'ballots' => $elections->sum('ballots_count'),
            'turnout_rate' => $totalEligible > 0 ? round(($totalVoted / $totalEligible) * 100, 1) : 0.0,
        ];

        $auditLogs = AuditLog::query()
            ->with('actor')
            ->latest('id')
            ->limit(15)
            ->get();

        return view('admin.dashboard', compact('elections', 'stats', 'auditLogs'));
    }
}
