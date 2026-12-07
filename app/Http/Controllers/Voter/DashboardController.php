<?php

namespace App\Http\Controllers\Voter;

use App\Http\Controllers\Controller;
use App\Models\Election;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        if ($user->canAccessVoterCard()) {
            $user->ensureVoterCardNumber();
        }

        $elections = Election::query()
            ->where('status', '!=', Election::STATUS_DRAFT)
            ->whereHas('electionVoters', fn ($query) => $query->where('user_id', $user->id))
            ->with([
                'electionVoters' => fn ($query) => $query->where('user_id', $user->id),
            ])
            ->withCount('candidates')
            ->orderByDesc('starts_at')
            ->get();

        return view('voter.dashboard', compact('elections'));
    }
}
