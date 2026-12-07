<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\AuditLog;
use App\Models\Ballot;
use App\Models\Candidate;
use App\Models\Election;
use App\Models\ElectionVoter;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class CampusVoteEnhancementsTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(string $email = 'admin@campus.edu'): User
    {
        $admin = User::factory()->create([
            'email' => $email,
            'password' => Str::password(16),
            'is_approved' => true,
        ]);
        $admin->role = User::ROLE_ADMIN;
        $admin->save();

        return $admin;
    }

    private function makeVoter(string $email = 'voter@campus.edu', string $name = 'Campus Voter', bool $approved = true): User
    {
        $voter = User::factory()->create([
            'name' => $name,
            'email' => $email,
            'password' => Str::password(16),
            'is_approved' => $approved,
        ]);
        $voter->role = User::ROLE_VOTER;
        $voter->save();

        return $voter;
    }

    public function test_election_details_rules_and_server_eligibility_statuses(): void
    {
        $admin = $this->makeAdmin();
        $eligible = $this->makeVoter('eligible@campus.edu', 'Eligible Student');
        $ineligible = $this->makeVoter('ineligible@campus.edu', 'Other Student');

        $election = Election::query()->create([
            'title' => 'Tech Club Chair',
            'description' => 'Select the Tech Club Chair.',
            'rules' => 'One ballot per registered member.',
            'starts_at' => now()->subMinute(),
            'ends_at' => now()->addHour(),
            'status' => Election::STATUS_ACTIVE,
            'result_visibility' => Election::VISIBILITY_MANUAL_AFTER_CLOSE,
            'created_by' => $admin->id,
        ]);

        ElectionVoter::query()->create([
            'election_id' => $election->id,
            'user_id' => $eligible->id,
            'has_voted' => false,
        ]);

        $this->actingAs($eligible)
            ->get('/voter')
            ->assertOk()
            ->assertSee('Open · Ready to vote')
            ->assertSee('Vote now');

        $this->actingAs($ineligible)
            ->get('/voter')
            ->assertOk()
            ->assertSee('Not eligible / not assigned')
            ->assertDontSee('Vote now');

        $this->actingAs($ineligible)
            ->get("/voter/elections/{$election->id}/results")
            ->assertForbidden();

        $this->actingAs($eligible)
            ->get("/voter/elections/{$election->id}")
            ->assertOk()
            ->assertSee('One ballot per registered member.')
            ->assertSee('IST');
    }

    public function test_candidate_photo_upload_validation_and_key_points(): void
    {
        Storage::fake('local');
        $admin = $this->makeAdmin();
        $voter = $this->makeVoter();

        $election = Election::query()->create([
            'title' => 'Design Council',
            'description' => 'Design council vote.',
            'starts_at' => now()->addHour(),
            'ends_at' => now()->addDays(2),
            'status' => Election::STATUS_DRAFT,
            'result_visibility' => Election::VISIBILITY_MANUAL_AFTER_CLOSE,
            'created_by' => $admin->id,
        ]);

        $badFile = UploadedFile::fake()->create('exploit.php', 10, 'application/x-php');

        $this->actingAs($admin)
            ->post("/admin/elections/{$election->id}/candidates", [
                'name' => 'Bad Upload Candidate',
                'photo' => $badFile,
            ])
            ->assertSessionHasErrors('photo');

        $goodImage = UploadedFile::fake()->image('candidate.png', 200, 200);

        $this->actingAs($admin)
            ->post("/admin/elections/{$election->id}/candidates", [
                'name' => 'Maya Lin',
                'department' => 'Architecture',
                'manifesto' => 'Accessible studios for all.',
                'key_points' => "24h studio access\nNew plotter funding",
                'photo' => $goodImage,
            ])
            ->assertRedirect();

        $candidate = Candidate::query()->firstOrFail();
        $this->assertNotNull($candidate->photo_path);
        $this->assertTrue(Storage::disk('local')->exists($candidate->photo_path));

        $this->actingAs($admin)
            ->get("/candidates/{$candidate->id}/photo")
            ->assertOk();

        $this->actingAs($voter)
            ->get("/candidates/{$candidate->id}/photo")
            ->assertNotFound();

        $this->actingAs($admin)
            ->post("/admin/elections/{$election->id}/open", ['immediate' => 1])
            ->assertRedirect();

        ElectionVoter::query()->create([
            'election_id' => $election->id,
            'user_id' => $voter->id,
            'has_voted' => false,
        ]);

        $this->actingAs($voter)
            ->get("/voter/elections/{$election->id}")
            ->assertOk()
            ->assertSee('24h studio access')
            ->assertSee('New plotter funding');
    }

    public function test_results_stay_hidden_until_closed_and_released_and_detect_ties(): void
    {
        $admin = $this->makeAdmin();
        $voter1 = $this->makeVoter('v1@campus.edu', 'Voter One');
        $voter2 = $this->makeVoter('v2@campus.edu', 'Voter Two');

        $election = Election::query()->create([
            'title' => 'Music Society',
            'description' => 'Music society election.',
            'starts_at' => now()->subMinute(),
            'ends_at' => now()->addHour(),
            'status' => Election::STATUS_ACTIVE,
            'result_visibility' => Election::VISIBILITY_MANUAL_AFTER_CLOSE,
            'created_by' => $admin->id,
        ]);

        $c1 = Candidate::query()->create(['election_id' => $election->id, 'name' => 'Riya Sen', 'display_order' => 1]);
        $c2 = Candidate::query()->create(['election_id' => $election->id, 'name' => 'Arjun Rao', 'display_order' => 2]);

        ElectionVoter::query()->create(['election_id' => $election->id, 'user_id' => $voter1->id, 'has_voted' => true]);
        ElectionVoter::query()->create(['election_id' => $election->id, 'user_id' => $voter2->id, 'has_voted' => true]);

        Ballot::query()->create(['election_id' => $election->id, 'candidate_id' => $c1->id]);
        Ballot::query()->create(['election_id' => $election->id, 'candidate_id' => $c2->id]);

        $this->actingAs($voter1)
            ->get("/voter/elections/{$election->id}/results")
            ->assertOk()
            ->assertSee('Results Have Not Been Released')
            ->assertDontSee('50.0%');

        $this->actingAs($admin)->post("/admin/elections/{$election->id}/close")->assertRedirect();

        $this->actingAs($voter1)
            ->get("/voter/elections/{$election->id}/results")
            ->assertOk()
            ->assertSee('Results Have Not Been Released');

        $this->actingAs($admin)->post("/admin/elections/{$election->id}/release-results")->assertRedirect();

        $this->actingAs($voter1)
            ->get("/voter/elections/{$election->id}/results")
            ->assertOk()
            ->assertSee('Tie for First Place')
            ->assertSee('50.0%')
            ->assertSee('2 / 2')
            ->assertDontSee('v2@campus.edu');
    }

    public function test_announcements_workflow_and_voter_read_state(): void
    {
        $admin = $this->makeAdmin();
        $voter = $this->makeVoter();

        $this->actingAs($voter)
            ->post('/admin/announcements', [
                'title' => 'Unauthorized',
                'body' => 'Should fail.',
            ])
            ->assertForbidden();

        $this->actingAs($admin)
            ->post('/admin/announcements', [
                'title' => 'Polling Hours Extended',
                'body' => 'Polling closes at 5:00 PM IST.',
                'is_published' => 1,
            ])
            ->assertRedirect(route('admin.announcements.index'));

        $announcement = Announcement::query()->firstOrFail();

        $this->actingAs($voter)
            ->get('/voter')
            ->assertOk()
            ->assertSee('Polling Hours Extended')
            ->assertSee('Unread');

        $this->actingAs($voter)
            ->post("/voter/announcements/{$announcement->id}/read")
            ->assertRedirect();

        $this->actingAs($voter)
            ->get('/voter')
            ->assertOk()
            ->assertSee('Read');

        $this->assertDatabaseHas('audit_logs', ['action' => 'announcement.created']);
    }

    public function test_admin_audit_logs_and_csv_exports_prevent_formula_injection_and_protect_privacy(): void
    {
        $admin = $this->makeAdmin();
        $formulaVoter = $this->makeVoter('formula@campus.edu', '=CMD|"/C calc"!A0');
        $formulaVoter->ensureVoterCardNumber();

        $election = Election::query()->create([
            'title' => '+Formula Election',
            'description' => 'Audit and CSV test.',
            'starts_at' => now()->subMinute(),
            'ends_at' => now()->addHour(),
            'status' => Election::STATUS_ACTIVE,
            'result_visibility' => Election::VISIBILITY_MANUAL_AFTER_CLOSE,
            'created_by' => $admin->id,
        ]);

        $cand = Candidate::query()->create(['election_id' => $election->id, 'name' => 'Secret Candidate Name', 'display_order' => 1]);

        ElectionVoter::query()->create([
            'election_id' => $election->id,
            'user_id' => $formulaVoter->id,
            'has_voted' => true,
        ]);

        Ballot::query()->create(['election_id' => $election->id, 'candidate_id' => $cand->id]);

        $this->actingAs($formulaVoter)->get('/admin/audit-logs')->assertForbidden();
        $this->actingAs($formulaVoter)->get('/admin/exports/eligibility')->assertForbidden();
        $this->actingAs($formulaVoter)->get('/admin/exports/turnout')->assertForbidden();

        $this->actingAs($admin)->get('/admin/audit-logs')->assertOk();

        $eligibilityCsv = $this->actingAs($admin)
            ->get("/admin/exports/eligibility?election_id={$election->id}");
        $eligibilityCsv->assertOk();
        $eligibilityBody = $eligibilityCsv->streamedContent();

        $this->assertStringContainsString("'+Formula Election", $eligibilityBody);
        $this->assertStringContainsString("'=CMD|", $eligibilityBody);
        $this->assertStringNotContainsString('Secret Candidate Name', $eligibilityBody);

        $turnoutCsv = $this->actingAs($admin)
            ->get("/admin/exports/turnout?election_id={$election->id}");
        $turnoutCsv->assertOk();
        $turnoutBody = $turnoutCsv->streamedContent();

        $this->assertStringContainsString("'+Formula Election", $turnoutBody);
        $this->assertStringContainsString('100.0', $turnoutBody);
        $this->assertStringNotContainsString('Secret Candidate Name', $turnoutBody);
        $this->assertStringNotContainsString('formula@campus.edu', $turnoutBody);

        $this->actingAs($admin)
            ->get("/admin/elections/{$election->id}")
            ->assertOk()
            ->assertSee('Election Health')
            ->assertSee('1 / 1');

        $this->assertDatabaseHas('audit_logs', ['action' => 'export.eligibility_csv']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'export.turnout_csv']);
        $this->assertSame(0, AuditLog::query()->where('summary', 'like', '%Secret Candidate Name%')->count());
    }
}
