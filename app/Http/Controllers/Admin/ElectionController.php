<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Election;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ElectionController extends Controller
{
    public function create(): View
    {
        Gate::authorize('create', Election::class);

        return view('admin.elections.create', [
            'visibilityOptions' => Election::visibilityOptions(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Election::class);

        $validated = $this->validateElection($request);

        $election = DB::transaction(function () use ($request, $validated): Election {
            $election = Election::query()->create([
                ...$validated,
                'status' => Election::STATUS_DRAFT,
                'created_by' => $request->user()->id,
            ]);

            AuditLog::record(
                $request->user(),
                'election.created',
                "Created election #{$election->id}: {$election->title}",
                Election::class,
                $election->id,
                ['result_visibility' => $election->result_visibility],
                $request->ip()
            );

            return $election;
        });

        return redirect()
            ->route('admin.elections.show', $election)
            ->with('status', 'Election created in Draft status. Add candidates and eligible voters before opening.');
    }

    public function show(Request $request, Election $election): View
    {
        Gate::authorize('view', $election);

        $election->load([
            'candidates',
            'electionVoters.user',
            'announcements',
        ])->loadCount('ballots');

        $assignedUserIds = $election->electionVoters->pluck('user_id');

        $availableVoters = User::query()
            ->where('role', User::ROLE_VOTER)
            ->where('is_approved', true)
            ->whereNotIn('id', $assignedUserIds)
            ->orderBy('name')
            ->get();

        $canViewResults = $election->canViewResults($request->user());
        $results = $canViewResults ? $election->talliedResults() : null;
        $health = $election->healthChecks();

        return view('admin.elections.show', [
            'election' => $election,
            'availableVoters' => $availableVoters,
            'canViewResults' => $canViewResults,
            'results' => $results,
            'health' => $health,
            'votedCount' => $election->electionVoters->where('has_voted', true)->count(),
        ]);
    }

    public function results(Request $request, Election $election): View
    {
        Gate::authorize('view', $election);

        $election->loadCount(['candidates', 'electionVoters']);
        $canViewResults = $election->canViewResults($request->user());
        $results = $canViewResults ? $election->talliedResults() : null;

        return view('admin.elections.results', compact('election', 'canViewResults', 'results'));
    }

    public function edit(Election $election): View|RedirectResponse
    {
        if (! $election->canEditSettingsOrCandidates()) {
            return redirect()
                ->route('admin.elections.show', $election)
                ->withErrors(['election' => 'Election settings cannot be edited after voting has started.']);
        }

        Gate::authorize('update', $election);

        return view('admin.elections.edit', [
            'election' => $election,
            'visibilityOptions' => Election::visibilityOptions(),
        ]);
    }

    public function update(Request $request, Election $election): RedirectResponse
    {
        if (! $election->canEditSettingsOrCandidates()) {
            return redirect()
                ->route('admin.elections.show', $election)
                ->withErrors(['election' => 'Election settings cannot be edited after voting has started.']);
        }

        Gate::authorize('update', $election);

        $validated = $this->validateElection($request);

        DB::transaction(function () use ($request, $election, $validated): void {
            $election->update($validated);

            AuditLog::record(
                $request->user(),
                'election.updated',
                "Updated election #{$election->id}: {$election->title}",
                Election::class,
                $election->id,
                ['result_visibility' => $election->result_visibility],
                $request->ip()
            );
        });

        return redirect()
            ->route('admin.elections.show', $election)
            ->with('status', 'Election settings updated.');
    }

    public function open(Request $request, Election $election): RedirectResponse
    {
        Gate::authorize('open', $election);

        if ($election->candidates()->count() < 1) {
            return redirect()
                ->route('admin.elections.show', $election)
                ->withErrors(['election' => 'Add at least one candidate before opening the election.']);
        }

        if (now()->gte($election->ends_at)) {
            return redirect()
                ->route('admin.elections.show', $election)
                ->withErrors(['election' => 'End time must be in the future before opening the election.']);
        }

        $immediate = $request->boolean('immediate');

        DB::transaction(function () use ($request, $election, $immediate): void {
            $locked = Election::query()->whereKey($election->id)->lockForUpdate()->firstOrFail();

            if ($immediate && now()->lt($locked->starts_at)) {
                $locked->starts_at = now();
            }

            $locked->status = Election::STATUS_ACTIVE;
            $locked->closed_at = null;
            $locked->save();

            $effective = $locked->effectiveStatus();

            AuditLog::record(
                $request->user(),
                $effective === 'open' ? 'election.opened' : 'election.scheduled',
                "Set election #{$locked->id} status to {$locked->statusLabel()}",
                Election::class,
                $locked->id,
                ['effective_status' => $effective],
                $request->ip()
            );
        });

        $election->refresh();

        return redirect()
            ->route('admin.elections.show', $election)
            ->with('status', "Election is now {$election->statusLabel()}.");
    }

    public function close(Request $request, Election $election): RedirectResponse
    {
        Gate::authorize('close', $election);

        DB::transaction(function () use ($request, $election): void {
            $locked = Election::query()->whereKey($election->id)->lockForUpdate()->firstOrFail();
            $locked->status = Election::STATUS_CLOSED;
            $locked->closed_at = now();

            if ($locked->result_visibility === Election::VISIBILITY_AFTER_CLOSE && $locked->results_released_at === null) {
                $locked->results_released_at = now();
            }

            $locked->save();

            AuditLog::record(
                $request->user(),
                'election.closed',
                "Closed election #{$locked->id}: {$locked->title}",
                Election::class,
                $locked->id,
                ['results_released' => $locked->results_released_at !== null],
                $request->ip()
            );
        });

        return redirect()
            ->route('admin.elections.show', $election)
            ->with('status', 'Election has been closed.');
    }

    public function releaseResults(Request $request, Election $election): RedirectResponse
    {
        Gate::authorize('releaseResults', $election);

        DB::transaction(function () use ($request, $election): void {
            $locked = Election::query()->whereKey($election->id)->lockForUpdate()->firstOrFail();
            $locked->results_released_at = now();
            $locked->save();

            AuditLog::record(
                $request->user(),
                'election.results_released',
                "Released results for election #{$locked->id}: {$locked->title}",
                Election::class,
                $locked->id,
                [],
                $request->ip()
            );
        });

        return redirect()
            ->route('admin.elections.show', $election)
            ->with('status', 'Election results have been released.');
    }

    private function validateElection(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'description' => ['required', 'string', 'max:2000'],
            'rules' => ['nullable', 'string', 'max:2000'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'result_visibility' => ['required', 'string', Rule::in(array_keys(Election::visibilityOptions()))],
        ]);
    }
}
