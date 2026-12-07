<?php

namespace Tests\Feature;

use App\Models\Ballot;
use App\Models\Candidate;
use App\Models\Election;
use App\Models\ElectionVoter;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class VoterCardTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role, bool $approved, string $email): User
    {
        $user = User::factory()->create([
            'email' => $email,
            'student_id' => $role === User::ROLE_VOTER ? 'ST-'.random_int(1000, 9999) : null,
            'password' => Str::password(16),
            'is_approved' => $approved,
        ]);
        $user->role = $role;
        $user->save();

        return $user;
    }

    public function test_approved_voter_receives_stable_unique_card_and_can_view_and_print(): void
    {
        $voter = $this->makeUser(User::ROLE_VOTER, true, 'cardvoter@campus.edu');
        $otherVoter = $this->makeUser(User::ROLE_VOTER, true, 'othervoter@campus.edu');

        $dashboard = $this->actingAs($voter)->get('/voter');
        $dashboard->assertOk()->assertSee('View Voter ID');

        $voter->refresh();
        $this->assertNotNull($voter->voter_card_number);
        $this->assertMatchesRegularExpression('/^CV-[2-9A-HJ-NP-Z]{4}-[2-9A-HJ-NP-Z]{4}-[2-9A-HJ-NP-Z]{4}$/', $voter->voter_card_number);

        $firstCardNumber = $voter->voter_card_number;

        $cardPage = $this->actingAs($voter)->get('/voter/voter-id');
        $cardPage->assertOk()
            ->assertSee('CampusVote Voter ID')
            ->assertSee($voter->name)
            ->assertSee($firstCardNumber)
            ->assertSee($voter->email)
            ->assertSee('Not an official government or university identity document')
            ->assertDontSee($otherVoter->email);

        $printPage = $this->actingAs($voter)->get('/voter/voter-id/print');
        $printPage->assertOk()
            ->assertSee('CampusVote Voter ID')
            ->assertSee($firstCardNumber)
            ->assertSee($voter->name);

        $this->actingAs($voter)->get('/voter/voter-id')->assertOk();
        $this->assertSame($firstCardNumber, $voter->fresh()->voter_card_number);

        $otherCardNumber = $otherVoter->ensureVoterCardNumber();
        $this->assertNotSame($firstCardNumber, $otherCardNumber);
    }

    public function test_unapproved_revoked_and_admin_accounts_cannot_access_voter_card(): void
    {
        $pendingVoter = $this->makeUser(User::ROLE_VOTER, false, 'pendingcard@campus.edu');
        $admin = $this->makeUser(User::ROLE_ADMIN, true, 'admincard@campus.edu');

        $this->assertNull($pendingVoter->ensureVoterCardNumber());
        $this->assertNull($admin->ensureVoterCardNumber());
        $this->assertNull($pendingVoter->fresh()->voter_card_number);

        $this->get('/voter/voter-id')->assertRedirect('/login');
        $this->get('/voter/voter-id/print')->assertRedirect('/login');

        $this->actingAs($pendingVoter)->get('/voter/voter-id')->assertRedirect('/login');
        $this->actingAs($pendingVoter)->get('/voter/voter-id/print')->assertRedirect('/login');

        $this->actingAs($admin)->get('/voter/voter-id')->assertForbidden();
        $this->actingAs($admin)->get('/voter/voter-id/print')->assertForbidden();
    }

    public function test_voter_card_never_exposes_ballots_or_election_choices_and_admin_can_verify_card(): void
    {
        $admin = $this->makeUser(User::ROLE_ADMIN, true, 'verifier@campus.edu');
        $voter = $this->makeUser(User::ROLE_VOTER, true, 'ballotprivacy@campus.edu');
        $cardNumber = $voter->ensureVoterCardNumber();

        $election = Election::query()->create([
            'title' => 'Secret Council Election',
            'description' => 'Council vote.',
            'starts_at' => now()->subMinute(),
            'ends_at' => now()->addHour(),
            'status' => Election::STATUS_ACTIVE,
            'result_visibility' => Election::VISIBILITY_AFTER_CLOSE,
            'created_by' => $admin->id,
        ]);

        $candidate = Candidate::query()->create([
            'election_id' => $election->id,
            'name' => 'Secret Choice Candidate',
            'display_order' => 1,
        ]);

        ElectionVoter::query()->create([
            'election_id' => $election->id,
            'user_id' => $voter->id,
            'has_voted' => true,
        ]);

        Ballot::query()->create([
            'election_id' => $election->id,
            'candidate_id' => $candidate->id,
        ]);

        $this->actingAs($voter)->get('/voter/voter-id')
            ->assertOk()
            ->assertDontSee('Secret Council Election')
            ->assertDontSee('Secret Choice Candidate');

        $this->actingAs($voter)->get('/voter/voter-id/print')
            ->assertOk()
            ->assertDontSee('Secret Council Election')
            ->assertDontSee('Secret Choice Candidate');

        $this->actingAs($admin)
            ->get('/admin/voters?verify_card='.$cardNumber)
            ->assertOk()
            ->assertSee('Valid CampusVote Voter ID')
            ->assertSee($voter->name);

        $this->actingAs($admin)
            ->post("/admin/voters/{$voter->id}/revoke")
            ->assertRedirect(route('admin.voters.index'));

        $this->actingAs($admin)
            ->get('/admin/voters?verify_card='.$cardNumber)
            ->assertOk()
            ->assertSee('No active approved CampusVote Voter ID matched');

        $this->actingAs($voter->fresh())
            ->get('/voter/voter-id')
            ->assertRedirect('/login');
    }
}
