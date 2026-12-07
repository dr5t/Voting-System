<?php

namespace App\Http\Controllers\Voter;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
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
            ->with([
                'electionVoters' => fn ($query) => $query->where('user_id', $user->id),
            ])
            ->withCount('candidates')
            ->orderByDesc('starts_at')
            ->get()
            ->map(function (Election $election) use ($user): array {
                $participation = $election->electionVoters->first();

                return [
                    'election' => $election,
                    'participation' => $participation,
                    'voterStatus' => $election->voterStatusFor($user, $participation),
                ];
            });

        $eligibleElectionIds = $elections
            ->filter(fn (array $item) => $item['participation'] !== null)
            ->map(fn (array $item) => $item['election']->id)
            ->values();

        $announcements = Announcement::query()
            ->where('is_published', true)
            ->where(function ($query) use ($eligibleElectionIds): void {
                $query->whereNull('election_id');
                if ($eligibleElectionIds->isNotEmpty()) {
                    $query->orWhereIn('election_id', $eligibleElectionIds);
                }
            })
            ->with([
                'election:id,title',
                'reads' => fn ($query) => $query->where('user_id', $user->id),
            ])
            ->latest('published_at')
            ->latest('id')
            ->limit(10)
            ->get();

        return view('voter.dashboard', compact('elections', 'announcements'));
    }
}
