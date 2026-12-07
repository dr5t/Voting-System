<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Ballot;
use App\Models\Candidate;
use App\Models\Election;
use App\Models\ElectionVoter;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class CampusVoteTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(string $email = 'admin@campus.edu', ?string $secret = null): User
    {
        $admin = User::factory()->create([
            'email' => $email,
            'password' => $secret ?? Str::password(16),
            'is_approved' => true,
        ]);
        $admin->role = User::ROLE_ADMIN;
        $admin->save();

        return $admin;
    }

    private function makeVoter(string $email = 'voter@campus.edu', bool $approved = true, ?string $secret = null): User
    {
        $voter = User::factory()->create([
            'email' => $email,
            'password' => $secret ?? Str::password(16),
            'is_approved' => $approved,
        ]);
        $voter->role = User::ROLE_VOTER;
        $voter->save();

        return $voter;
    }

    public function test_create_admin_artisan_command_enforces_6_to_10_char_password(): void
    {
        $validSecret = Str::password(10);
        $shortSecret = Str::random(5);
        $longSecret = Str::random(11);

        $this->artisan('campusvote:create-admin', [
            '--name' => 'Short Pass',
            '--email' => 'short@campus.edu',
            '--password' => $shortSecret,
        ])->assertExitCode(1);

        $this->artisan('campusvote:create-admin', [
            '--name' => 'Long Pass Officer',
            '--email' => 'longceo@campus.edu',
            '--password' => $longSecret,
        ])->assertExitCode(1);

        $this->assertDatabaseCount('users', 0);

        $this->artisan('campusvote:create-admin', [
            '--name' => 'Chief Election Officer',
            '--email' => 'ceo@campus.edu',
            '--password' => $validSecret,
        ])->assertExitCode(0);

        $this->assertDatabaseHas('users', [
            'email' => 'ceo@campus.edu',
            'role' => User::ROLE_ADMIN,
            'is_approved' => true,
        ]);
    }

    public function test_admin_setup_command_does_not_prompt_or_create_when_admin_exists(): void
    {
        $this->makeAdmin();

        $this->artisan('campusvote:create-admin')
            ->expectsOutput('Administrator already exists. Sign in through CampusVote.')
            ->assertExitCode(0);

        $this->artisan('campusvote:create-admin', [
            '--name' => 'Second Admin',
            '--email' => 'second@campus.edu',
            '--password' => Str::password(8),
        ])
            ->expectsOutput('Administrator already exists. Sign in through CampusVote.')
            ->assertExitCode(0);

        $this->assertDatabaseCount('users', 1);
    }

    public function test_normal_startup_configs_do_not_invoke_admin_creation_or_demo_seeding(): void
    {
        $composer = json_decode(file_get_contents(base_path('composer.json')), true);
        $railway = json_decode(file_get_contents(base_path('railway.json')), true);

        $devScripts = implode(' ', $composer['scripts']['dev'] ?? []);
        $setupScripts = implode(' ', $composer['scripts']['setup'] ?? []);
        $railwayStart = (string) ($railway['deploy']['startCommand'] ?? '');
        $railwayPreDeploy = implode(' ', $railway['deploy']['preDeployCommand'] ?? []);

        foreach ([$devScripts, $setupScripts, $railwayStart, $railwayPreDeploy] as $commandText) {
            $this->assertStringNotContainsString('campusvote:create-admin', $commandText);
            $this->assertStringNotContainsString('DemoSeeder', $commandText);
            $this->assertStringNotContainsString('db:seed', $commandText);
        }
    }

    public function test_password_policy_enforces_6_to_10_characters_and_allows_legacy_login(): void
    {
        $admin = $this->makeAdmin();
        $tooShort = Str::random(5);
        $minimum = Str::random(6);
        $maximum = Str::random(10);
        $tooLong = Str::random(11);

        $this->post('/register', [
            'name' => 'Too Short',
            'email' => 'tooshort@campus.edu',
            'password' => $tooShort,
            'password_confirmation' => $tooShort,
        ])->assertSessionHasErrors('password');

        $this->post('/register', [
            'name' => 'Minimum Password',
            'email' => 'minimum@campus.edu',
            'password' => $minimum,
            'password_confirmation' => $minimum,
        ])->assertRedirect(route('login'));

        $this->post('/register', [
            'name' => 'Too Long',
            'email' => 'registerlong@campus.edu',
            'password' => $tooLong,
            'password_confirmation' => $tooLong,
        ])->assertSessionHasErrors('password');

        $this->actingAs($admin)
            ->post('/admin/voters', [
                'name' => 'Too Short Voter',
                'email' => 'shortvoter@campus.edu',
                'password' => $tooShort,
            ])
            ->assertSessionHasErrors('password');

        $this->actingAs($admin)
            ->post('/admin/voters', [
                'name' => 'Maximum Password Voter',
                'email' => 'maximumvoter@campus.edu',
                'password' => $maximum,
            ])
            ->assertRedirect(route('admin.voters.index'));

        $this->actingAs($admin)
            ->post('/admin/voters', [
                'name' => 'Too Long Voter',
                'email' => 'longvoter@campus.edu',
                'password' => $tooLong,
            ])
            ->assertSessionHasErrors('password');

        $this->assertDatabaseHas('users', ['email' => 'minimum@campus.edu']);
        $this->assertDatabaseHas('users', ['email' => 'maximumvoter@campus.edu']);

        $legacySecret = Str::random(8);
        $legacyVoter = $this->makeVoter('legacy@campus.edu', true, $legacySecret);

        $this->post('/logout');

        $this->post('/login', [
            'email' => $legacyVoter->email,
            'password' => $legacySecret,
        ])->assertRedirect(route('voter.dashboard'));
        $this->assertAuthenticatedAs($legacyVoter);
    }

    public function test_self_registered_voter_requires_admin_approval_before_login(): void
    {
        $admin = $this->makeAdmin();
        $voterSecret = Str::password(10);

        $this->post('/register', [
            'name' => 'Pending Student',
            'student_id' => 'CV-2026-99',
            'email' => 'pending@campus.edu',
            'password' => $voterSecret,
            'password_confirmation' => $voterSecret,
        ])->assertRedirect(route('login'));

        $voter = User::query()->where('email', 'pending@campus.edu')->firstOrFail();
        $this->assertFalse($voter->is_approved);

        $this->post('/login', [
            'email' => 'pending@campus.edu',
            'password' => $voterSecret,
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->actingAs($admin)
            ->post("/admin/voters/{$voter->id}/approve")
            ->assertRedirect(route('admin.voters.index'));

        $this->assertTrue($voter->fresh()->is_approved);

        $this->post('/logout');

        $this->post('/login', [
            'email' => 'pending@campus.edu',
            'password' => $voterSecret,
        ])->assertRedirect(route('voter.dashboard'));
        $this->assertAuthenticatedAs($voter);

        $this->post('/logout');

        $this->actingAs($admin)
            ->post("/admin/voters/{$voter->id}/revoke")
            ->assertRedirect(route('admin.voters.index'));

        $this->actingAs($voter->fresh())
            ->get('/voter')
            ->assertRedirect(route('login'));
    }

    public function test_login_throttling_and_role_protection(): void
    {
        $correctSecret = Str::password(16);
        $wrongSecret = Str::password(16);
        $voter = $this->makeVoter('student1@campus.edu', true, $correctSecret);
        $admin = $this->makeAdmin('admin1@campus.edu');

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'email' => 'student1@campus.edu',
                'password' => $wrongSecret,
            ])->assertSessionHasErrors('email');
        }

        $throttled = $this->post('/login', [
            'email' => 'student1@campus.edu',
            'password' => $correctSecret,
        ]);
        $throttled->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->actingAs($voter)->get('/admin')->assertForbidden();
        $this->actingAs($admin)->get('/voter')->assertForbidden();
    }

    public function test_admin_can_manage_election_before_voting_and_cannot_edit_after_open(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)->post('/admin/elections', [
            'title' => 'Senate Election 2026',
            'description' => 'Vote for senate.',
            'starts_at' => now()->addHours(2)->format('Y-m-d\TH:i'),
            'ends_at' => now()->addDays(2)->format('Y-m-d\TH:i'),
            'result_visibility' => Election::VISIBILITY_AFTER_CLOSE,
        ])->assertRedirect();

        $election = Election::query()->firstOrFail();
        $this->assertSame('draft', $election->effectiveStatus());

        $this->actingAs($admin)->post("/admin/elections/{$election->id}/candidates", [
            'name' => 'Alice <script>alert(1)</script>',
            'department' => 'CSE',
            'manifesto' => 'Open labs.',
        ])->assertRedirect();

        $candidate = Candidate::query()->firstOrFail();

        $this->actingAs($admin)->get("/admin/elections/{$election->id}")
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertSee('IST');

        $this->actingAs($admin)->post("/admin/elections/{$election->id}/open", [
            'immediate' => 1,
        ])->assertRedirect();

        $election->refresh();
        $this->assertSame('open', $election->effectiveStatus());

        $this->actingAs($admin)->put("/admin/elections/{$election->id}", [
            'title' => 'Tampered Title',
            'description' => 'Updated',
            'starts_at' => now()->format('Y-m-d\TH:i'),
            'ends_at' => now()->addDays(3)->format('Y-m-d\TH:i'),
            'result_visibility' => Election::VISIBILITY_AFTER_CLOSE,
        ])->assertSessionHasErrors('election');

        $this->actingAs($admin)->put("/admin/elections/{$election->id}/candidates/{$candidate->id}", [
            'name' => 'Changed Name',
        ])->assertSessionHasErrors('candidate');

        $this->actingAs($admin)->delete("/admin/elections/{$election->id}/candidates/{$candidate->id}")
            ->assertSessionHasErrors('candidate');

        $this->assertDatabaseHas('elections', ['id' => $election->id, 'title' => 'Senate Election 2026']);
        $this->assertDatabaseHas('candidates', ['id' => $candidate->id, 'name' => 'Alice <script>alert(1)</script>']);
    }

    public function test_ballot_privacy_my_votes_and_manual_result_release(): void
    {
        $admin = $this->makeAdmin();
        $eligibleVoter = $this->makeVoter('eligible@campus.edu');
        $ineligibleVoter = $this->makeVoter('other@campus.edu');

        $election = Election::query()->create([
            'title' => 'Sports Secretary',
            'description' => 'Campus sports secretary vote.',
            'starts_at' => now()->subMinute(),
            'ends_at' => now()->addHour(),
            'status' => Election::STATUS_ACTIVE,
            'result_visibility' => Election::VISIBILITY_MANUAL_AFTER_CLOSE,
            'created_by' => $admin->id,
        ]);

        $candA = Candidate::query()->create([
            'election_id' => $election->id,
            'name' => 'Candidate Alpha',
            'display_order' => 1,
        ]);

        $candB = Candidate::query()->create([
            'election_id' => $election->id,
            'name' => 'Candidate Beta',
            'display_order' => 2,
        ]);

        $this->actingAs($admin)->post("/admin/elections/{$election->id}/voters", [
            'user_ids' => [$eligibleVoter->id],
        ])->assertRedirect();

        $this->assertFalse(Schema::hasColumn('ballots', 'user_id'));
        $this->assertFalse(Schema::hasColumn('ballots', 'created_at'));

        $this->actingAs($ineligibleVoter)
            ->get("/voter/elections/{$election->id}")
            ->assertForbidden();

        $this->actingAs($ineligibleVoter)
            ->post("/voter/elections/{$election->id}/vote", ['candidate_id' => $candA->id])
            ->assertSessionHasErrors('vote');

        $this->actingAs($eligibleVoter)
            ->post("/voter/elections/{$election->id}/vote", ['candidate_id' => $candA->id])
            ->assertRedirect("/voter/elections/{$election->id}/confirmation");

        $this->actingAs($eligibleVoter)
            ->get("/voter/elections/{$election->id}/confirmation")
            ->assertOk()
            ->assertSee('Your Vote Has Been Recorded')
            ->assertSee('CV-')
            ->assertDontSee('Candidate Alpha');

        $this->actingAs($eligibleVoter)
            ->get('/voter/my-votes')
            ->assertOk()
            ->assertSee('Sports Secretary')
            ->assertSee('Vote Recorded')
            ->assertDontSee('Candidate Alpha');

        $this->actingAs($eligibleVoter)
            ->post("/voter/elections/{$election->id}/vote", ['candidate_id' => $candB->id])
            ->assertSessionHasErrors('vote');

        $this->assertSame(1, Ballot::query()->where('election_id', $election->id)->count());

        $this->actingAs($admin)
            ->post("/admin/elections/{$election->id}/close")
            ->assertRedirect();

        $this->actingAs($eligibleVoter)
            ->get("/voter/elections/{$election->id}")
            ->assertOk()
            ->assertSee('Results have not been released');

        $this->actingAs($admin)
            ->post("/admin/elections/{$election->id}/release-results")
            ->assertRedirect();

        $this->actingAs($eligibleVoter)
            ->get("/voter/elections/{$election->id}")
            ->assertOk()
            ->assertSee('100.0%')
            ->assertSee('Candidate Alpha');

        $auditSummaryDump = AuditLog::query()->pluck('summary')->implode(' ');
        $this->assertStringNotContainsString('Candidate Alpha', $auditSummaryDump);
        $this->assertDatabaseHas('audit_logs', ['action' => 'election.results_released']);

        $this->expectException(QueryException::class);
        $candA->delete();
    }
}
