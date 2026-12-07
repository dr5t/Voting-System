<?php

namespace App\Http\Controllers\Voter;

use App\Exceptions\VoteRejectedException;
use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\AnnouncementRead;
use App\Models\Candidate;
use App\Models\Election;
use App\Models\ElectionVoter;
use App\Services\VotingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VoteController extends Controller
{
    public function show(Request $request, Election $election): View
    {
        $user = $request->user();

        if ($election->effectiveStatus() === 'draft') {
            abort(403, 'This election is not available.');
        }

        $participation = ElectionVoter::query()
            ->where('election_id', $election->id)
            ->where('user_id', $user->id)
            ->first();

        if (! $participation) {
            abort(403, 'You are not eligible to access this election.');
        }

        $election->load([
            'candidates',
            'announcements' => fn ($query) => $query->where('is_published', true)->with([
                'reads' => fn ($readQuery) => $readQuery->where('user_id', $user->id),
            ]),
        ])->loadCount('electionVoters');

        $effectiveStatus = $election->effectiveStatus();
        $voterStatus = $election->voterStatusFor($user, $participation);
        $canViewResults = $election->canViewResults($user);
        $results = $canViewResults ? $election->talliedResults() : null;

        return view('voter.elections.show', compact(
            'election',
            'participation',
            'effectiveStatus',
            'voterStatus',
            'canViewResults',
            'results'
        ));
    }

    public function results(Request $request, Election $election): View
    {
        $user = $request->user();

        if ($election->effectiveStatus() === 'draft') {
            abort(403, 'This election is not available.');
        }

        $participation = ElectionVoter::query()
            ->where('election_id', $election->id)
            ->where('user_id', $user->id)
            ->first();

        if (! $participation) {
            abort(403, 'You are not eligible to access this election.');
        }

        $election->loadCount(['candidates', 'electionVoters']);
        $canViewResults = $election->canViewResults($user);
        $results = $canViewResults ? $election->talliedResults() : null;

        return view('voter.elections.results', compact('election', 'canViewResults', 'results'));
    }

    public function store(Request $request, Election $election, VotingService $votingService): RedirectResponse
    {
        $validated = $request->validate([
            'candidate_id' => ['required', 'integer'],
        ], [
            'candidate_id.required' => 'Please select a candidate before submitting your ballot.',
        ]);

        $candidate = Candidate::query()
            ->where('election_id', $election->id)
            ->find($validated['candidate_id']);

        if (! $candidate) {
            return redirect()
                ->route('voter.elections.show', $election)
                ->withErrors(['candidate_id' => 'The selected candidate is invalid for this election.']);
        }

        try {
            $votingService->castVote($election, $candidate, $request->user());
        } catch (VoteRejectedException $exception) {
            return redirect()
                ->route('voter.elections.show', $election)
                ->withErrors(['vote' => $exception->getMessage()]);
        }

        return redirect()
            ->route('voter.elections.confirmation', $election)
            ->with('vote_recorded', true);
    }

    public function confirmation(Request $request, Election $election): View|RedirectResponse
    {
        $user = $request->user();

        $participation = ElectionVoter::query()
            ->where('election_id', $election->id)
            ->where('user_id', $user->id)
            ->first();

        if (! $participation) {
            abort(403, 'You are not eligible to access this election.');
        }

        if (! $participation->has_voted) {
            return redirect()->route('voter.elections.show', $election);
        }

        $canViewResults = $election->canViewResults($user);
        $receiptCode = 'CV-'.strtoupper(substr(hash_hmac('sha256', "e:{$election->id}|p:{$participation->id}", (string) config('app.key')), 0, 8));

        return view('voter.elections.confirmation', compact('election', 'canViewResults', 'receiptCode', 'participation'));
    }

    public function myVotes(Request $request): View
    {
        $user = $request->user();

        $participations = ElectionVoter::query()
            ->where('user_id', $user->id)
            ->whereHas('election', fn ($query) => $query->where('status', '!=', Election::STATUS_DRAFT))
            ->with('election')
            ->orderByDesc('updated_at')
            ->get();

        return view('voter.my-votes', compact('participations'));
    }

    public function markAnnouncementRead(Request $request, Announcement $announcement): RedirectResponse
    {
        $user = $request->user();

        abort_unless($announcement->is_published, 404);

        if ($announcement->election_id !== null) {
            $eligible = ElectionVoter::query()
                ->where('election_id', $announcement->election_id)
                ->where('user_id', $user->id)
                ->exists();

            abort_unless($eligible, 403);
        }

        AnnouncementRead::query()->firstOrCreate(
            ['announcement_id' => $announcement->id, 'user_id' => $user->id],
            ['read_at' => now()]
        );

        return back()->with('status', 'Announcement marked as read.');
    }
}
