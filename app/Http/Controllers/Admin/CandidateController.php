<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Candidate;
use App\Models\Election;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class CandidateController extends Controller
{
    public function store(Request $request, Election $election): RedirectResponse
    {
        if (! $election->canEditSettingsOrCandidates()) {
            return redirect()
                ->route('admin.elections.show', $election)
                ->withErrors(['candidate' => 'Candidates cannot be added after voting has started.']);
        }

        Gate::authorize('create', [Candidate::class, $election]);

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:120',
                Rule::unique('candidates', 'name')->where('election_id', $election->id),
            ],
            'department' => ['nullable', 'string', 'max:120'],
            'photo_url' => ['nullable', 'url:http,https', 'max:500'],
            'manifesto' => ['nullable', 'string', 'max:1000'],
            'display_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);

        $candidate = $election->candidates()->create([
            'name' => $validated['name'],
            'department' => $validated['department'] ?? null,
            'photo_url' => $validated['photo_url'] ?? null,
            'manifesto' => $validated['manifesto'] ?? null,
            'display_order' => $validated['display_order'] ?? ($election->candidates()->count() + 1),
        ]);

        AuditLog::record(
            $request->user(),
            'candidate.added',
            "Added candidate #{$candidate->id} to election #{$election->id}",
            Candidate::class,
            $candidate->id,
            ['election_id' => $election->id],
            $request->ip()
        );

        return redirect()
            ->route('admin.elections.show', $election)
            ->with('status', 'Candidate added.');
    }

    public function update(Request $request, Election $election, Candidate $candidate): RedirectResponse
    {
        abort_if($candidate->election_id !== $election->id, 404);

        if (! $election->canEditSettingsOrCandidates()) {
            return redirect()
                ->route('admin.elections.show', $election)
                ->withErrors(['candidate' => 'Candidates cannot be edited after voting has started.']);
        }

        Gate::authorize('update', $candidate);

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:120',
                Rule::unique('candidates', 'name')
                    ->where('election_id', $election->id)
                    ->ignore($candidate->id),
            ],
            'department' => ['nullable', 'string', 'max:120'],
            'photo_url' => ['nullable', 'url:http,https', 'max:500'],
            'manifesto' => ['nullable', 'string', 'max:1000'],
            'display_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);

        $candidate->update([
            'name' => $validated['name'],
            'department' => $validated['department'] ?? null,
            'photo_url' => $validated['photo_url'] ?? null,
            'manifesto' => $validated['manifesto'] ?? null,
            'display_order' => $validated['display_order'] ?? $candidate->display_order,
        ]);

        AuditLog::record(
            $request->user(),
            'candidate.updated',
            "Updated candidate #{$candidate->id} in election #{$election->id}",
            Candidate::class,
            $candidate->id,
            ['election_id' => $election->id],
            $request->ip()
        );

        return redirect()
            ->route('admin.elections.show', $election)
            ->with('status', 'Candidate updated.');
    }

    public function destroy(Request $request, Election $election, Candidate $candidate): RedirectResponse
    {
        abort_if($candidate->election_id !== $election->id, 404);

        if (! $election->canEditSettingsOrCandidates() || $candidate->ballots()->exists()) {
            return redirect()
                ->route('admin.elections.show', $election)
                ->withErrors(['candidate' => 'Candidates cannot be removed after voting has started.']);
        }

        Gate::authorize('delete', $candidate);

        $candidateId = $candidate->id;
        $candidate->delete();

        AuditLog::record(
            $request->user(),
            'candidate.removed',
            "Removed candidate #{$candidateId} from election #{$election->id}",
            Election::class,
            $election->id,
            [],
            $request->ip()
        );

        return redirect()
            ->route('admin.elections.show', $election)
            ->with('status', 'Candidate removed.');
    }
}
