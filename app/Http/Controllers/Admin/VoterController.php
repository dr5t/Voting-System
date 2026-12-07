<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Election;
use App\Models\ElectionVoter;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class VoterController extends Controller
{
    public function index(Request $request): View
    {
        $voters = User::query()
            ->where('role', User::ROLE_VOTER)
            ->withCount('electionParticipations')
            ->orderBy('is_approved')
            ->orderBy('name')
            ->get();

        $verifiedCardQuery = null;
        $verifiedVoter = null;

        if ($request->filled('verify_card')) {
            $validated = $request->validate([
                'verify_card' => ['required', 'string', 'max:32', 'regex:/^[A-Za-z0-9-]+$/'],
            ]);

            $verifiedCardQuery = Str::upper(trim($validated['verify_card']));

            $verifiedVoter = User::query()
                ->where('role', User::ROLE_VOTER)
                ->where('is_approved', true)
                ->where('voter_card_number', $verifiedCardQuery)
                ->first(['name', 'student_id', 'email', 'voter_card_number', 'voter_card_issued_at', 'is_approved']);
        }

        return view('admin.voters.index', compact('voters', 'verifiedCardQuery', 'verifiedVoter'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'student_id' => ['nullable', 'string', 'max:50', 'unique:users,student_id'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', Password::min(12)],
        ]);

        $voter = DB::transaction(function () use ($request, $validated): User {
            $voter = new User([
                'name' => trim($validated['name']),
                'student_id' => isset($validated['student_id']) && trim($validated['student_id']) !== '' ? trim($validated['student_id']) : null,
                'email' => Str::lower(trim($validated['email'])),
                'password' => $validated['password'],
            ]);
            $voter->role = User::ROLE_VOTER;
            $voter->is_approved = true;
            $voter->email_verified_at = now();
            $voter->save();
            $voter->ensureVoterCardNumber();

            AuditLog::record(
                $request->user(),
                'voter.registered',
                "Registered approved voter account #{$voter->id}",
                User::class,
                $voter->id,
                ['email' => $voter->email],
                $request->ip()
            );

            return $voter;
        });

        return redirect()
            ->route('admin.voters.index')
            ->with('status', "Voter account created and approved for {$voter->name}.");
    }

    public function approve(Request $request, User $voter): RedirectResponse
    {
        abort_unless($voter->isVoter(), 404);

        DB::transaction(function () use ($request, $voter): void {
            $voter->is_approved = true;
            $voter->email_verified_at ??= now();
            $voter->save();
            $voter->ensureVoterCardNumber();

            AuditLog::record(
                $request->user(),
                'voter.approved',
                "Approved voter account #{$voter->id}",
                User::class,
                $voter->id,
                ['email' => $voter->email],
                $request->ip()
            );
        });

        return redirect()
            ->route('admin.voters.index')
            ->with('status', "Approved {$voter->name} ({$voter->email}).");
    }

    public function revoke(Request $request, User $voter): RedirectResponse
    {
        abort_unless($voter->isVoter(), 404);

        DB::transaction(function () use ($request, $voter): void {
            $voter->is_approved = false;
            $voter->setRememberToken(Str::random(60));
            $voter->save();

            if (config('session.driver') === 'database') {
                DB::table(config('session.table', 'sessions'))
                    ->where('user_id', $voter->id)
                    ->delete();
            }

            AuditLog::record(
                $request->user(),
                'voter.approval_revoked',
                "Revoked approval for voter account #{$voter->id}",
                User::class,
                $voter->id,
                ['email' => $voter->email],
                $request->ip()
            );
        });

        return redirect()
            ->route('admin.voters.index')
            ->with('status', "Revoked approval for {$voter->name}.");
    }

    public function assign(Request $request, Election $election): RedirectResponse
    {
        Gate::authorize('manageVoters', $election);

        if ($election->effectiveStatus() === 'closed') {
            return redirect()
                ->route('admin.elections.show', $election)
                ->withErrors(['voter' => 'Cannot modify voter eligibility after an election has closed.']);
        }

        $validated = $request->validate([
            'user_ids' => ['required', 'array', 'min:1'],
            'user_ids.*' => ['integer', 'exists:users,id'],
        ]);

        $added = DB::transaction(function () use ($request, $election, $validated): int {
            $eligibleIds = User::query()
                ->where('role', User::ROLE_VOTER)
                ->where('is_approved', true)
                ->whereIn('id', $validated['user_ids'])
                ->pluck('id');

            $added = 0;

            foreach ($eligibleIds as $userId) {
                $record = ElectionVoter::query()->firstOrCreate(
                    ['election_id' => $election->id, 'user_id' => $userId],
                    ['has_voted' => false]
                );

                if ($record->wasRecentlyCreated) {
                    $added++;
                }
            }

            AuditLog::record(
                $request->user(),
                'voter.eligibility_added',
                "Added {$added} eligible voter(s) to election #{$election->id}",
                Election::class,
                $election->id,
                ['added_count' => $added],
                $request->ip()
            );

            return $added;
        });

        return redirect()
            ->route('admin.elections.show', $election)
            ->with('status', "{$added} approved voter(s) marked eligible for this election.");
    }

    public function remove(Request $request, Election $election, ElectionVoter $electionVoter): RedirectResponse
    {
        Gate::authorize('manageVoters', $election);
        abort_if($electionVoter->election_id !== $election->id, 404);

        if ($election->effectiveStatus() === 'closed' || $electionVoter->has_voted) {
            return redirect()
                ->route('admin.elections.show', $election)
                ->withErrors(['voter' => 'Cannot remove a voter who has already voted or from a closed election.']);
        }

        DB::transaction(function () use ($request, $election, $electionVoter): void {
            $userId = $electionVoter->user_id;
            $electionVoter->delete();

            AuditLog::record(
                $request->user(),
                'voter.eligibility_removed',
                "Removed eligibility for user #{$userId} in election #{$election->id}",
                Election::class,
                $election->id,
                ['user_id' => $userId],
                $request->ip()
            );
        });

        return redirect()
            ->route('admin.elections.show', $election)
            ->with('status', 'Voter eligibility removed.');
    }
}
