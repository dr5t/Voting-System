<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Ballot;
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

        $totalEligibleAssignments = ElectionVoter::query()->count();
        $totalVotedAssignments = ElectionVoter::query()->where('has_voted', true)->count();
        $turnoutRate = $totalEligibleAssignments > 0
            ? round(($totalVotedAssignments / $totalEligibleAssignments) * 100, 1)
            : 0.0;

        $stats = [
            'elections' => $elections->count(),
            'open_elections' => $elections->filter(fn (Election $e) => $e->effectiveStatus() === 'open')->count(),
            'voters' => User::query()->where('role', User::ROLE_VOTER)->count(),
            'pending_approvals' => User::query()->where('role', User::ROLE_VOTER)->where('is_approved', false)->count(),
            'ballots' => Ballot::query()->count(),
            'turnout_rate' => $turnoutRate,
        ];

        $auditLogs = AuditLog::query()
            ->with('actor')
            ->latest('id')
            ->limit(15)
            ->get();

        return view('admin.dashboard', compact('elections', 'stats', 'auditLogs'));
    }
}
