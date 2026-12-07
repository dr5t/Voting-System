<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\Candidate;
use App\Models\Election;
use App\Models\ElectionVoter;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(string $email = 'secadmin@campus.edu'): User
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

    private function makeVoter(string $email = 'secvoter@campus.edu', bool $approved = true): User
    {
        $voter = User::factory()->create([
            'email' => $email,
            'password' => Str::password(16),
            'is_approved' => $approved,
        ]);
        $voter->role = User::ROLE_VOTER;
        $voter->save();

        return $voter;
    }

    public function test_sql_like_inputs_are_bound_safely_and_never_bypass_auth_or_filters(): void
    {
        $admin = $this->makeAdmin();
        $voter = $this->makeVoter('legit@campus.edu');
        $sqliPayload = "' OR '1'='1";
        $sqliDrop = "'; DROP TABLE users; --";

        $this->post('/login', [
            'email' => $sqliPayload,
            'password' => Str::password(12),
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        $regSecret = Str::password(10);
        $this->post('/register', [
            'name' => $sqliDrop,
            'student_id' => $sqliPayload,
            'email' => 'sqli-safe@campus.edu',
            'password' => $regSecret,
            'password_confirmation' => $regSecret,
        ])->assertRedirect(route('login'));

        $this->assertDatabaseHas('users', [
            'email' => 'sqli-safe@campus.edu',
            'name' => $sqliDrop,
            'role' => User::ROLE_VOTER,
            'is_approved' => false,
        ]);
        $this->assertDatabaseHas('users', ['id' => $voter->id]);

        $this->actingAs($admin)
            ->get('/admin/audit-logs?action='.urlencode($sqliPayload))
            ->assertOk()
            ->assertSee('No audit entries match the current filter.');

        $this->actingAs($admin)
            ->get('/admin/voters?verify_card='.urlencode($sqliPayload))
            ->assertSessionHasErrors('verify_card');

        $this->actingAs($admin)
            ->get('/admin/exports/turnout?election_id='.urlencode($sqliPayload))
            ->assertSessionHasErrors('election_id');
    }

    public function test_stored_xss_is_escaped_and_dangerous_photo_urls_are_rejected(): void
    {
        $admin = $this->makeAdmin();
        $voter = $this->makeVoter();
        $xss = "<script>alert('xss')</script>";
        $imgXss = '<img src=x onerror=alert(1)>';

        $election = Election::query()->create([
            'title' => "Council {$xss}",
            'description' => "Desc {$imgXss}",
            'rules' => "Rules {$xss}",
            'starts_at' => now()->addHour(),
            'ends_at' => now()->addDays(2),
            'status' => Election::STATUS_DRAFT,
            'result_visibility' => Election::VISIBILITY_MANUAL_AFTER_CLOSE,
            'created_by' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->post("/admin/elections/{$election->id}/candidates", [
                'name' => 'Bad Scheme Candidate',
                'photo_url' => 'javascript:alert(1)',
            ])
            ->assertSessionHasErrors('photo_url');

        $this->actingAs($admin)
            ->post("/admin/elections/{$election->id}/candidates", [
                'name' => "Cand {$xss}",
                'manifesto' => "Manifesto {$imgXss}",
                'key_points' => "Point {$xss}",
            ])
            ->assertRedirect();

        $this->actingAs($admin)
            ->post("/admin/elections/{$election->id}/open", ['immediate' => 1])
            ->assertRedirect();

        ElectionVoter::query()->create([
            'election_id' => $election->id,
            'user_id' => $voter->id,
            'has_voted' => false,
        ]);

        $this->actingAs($admin)
            ->post('/admin/announcements', [
                'election_id' => $election->id,
                'title' => "Notice {$xss}",
                'body' => "Body {$imgXss}",
                'is_published' => 1,
            ])
            ->assertRedirect();

        $response = $this->actingAs($voter)->get("/voter/elections/{$election->id}");
        $response->assertOk()
            ->assertDontSee($xss, false)
            ->assertDontSee($imgXss, false)
            ->assertSee('&lt;script&gt;alert(&#039;xss&#039;)&lt;/script&gt;', false);
    }

    public function test_mass_assignment_idor_and_private_photo_access_are_blocked(): void
    {
        Storage::fake('local');
        $admin = $this->makeAdmin();
        $eligibleVoter = $this->makeVoter('eligible-sec@campus.edu');
        $ineligibleVoter = $this->makeVoter('ineligible-sec@campus.edu');

        $regSecret = Str::password(10);
        $this->post('/register', [
            'name' => 'Mass Assign Attacker',
            'email' => 'attacker@campus.edu',
            'password' => $regSecret,
            'password_confirmation' => $regSecret,
            'role' => 'admin',
            'is_approved' => 1,
            'voter_card_number' => 'CV-FAKE-0000-0000',
        ])->assertRedirect(route('login'));

        $attacker = User::query()->where('email', 'attacker@campus.edu')->firstOrFail();
        $this->assertSame(User::ROLE_VOTER, $attacker->role);
        $this->assertFalse($attacker->is_approved);
        $this->assertNull($attacker->voter_card_number);

        $election = Election::query()->create([
            'title' => 'Private Photo Election',
            'description' => 'Testing photo access.',
            'starts_at' => now()->addHour(),
            'ends_at' => now()->addDays(2),
            'status' => Election::STATUS_DRAFT,
            'result_visibility' => Election::VISIBILITY_MANUAL_AFTER_CLOSE,
            'created_by' => $admin->id,
        ]);

        $disguisedPhp = UploadedFile::fake()->createWithContent('evil.jpg', '<?php echo "pwn"; ?>');

        $this->actingAs($admin)
            ->post("/admin/elections/{$election->id}/candidates", [
                'name' => 'Fake Image Candidate',
                'photo' => $disguisedPhp,
            ])
            ->assertSessionHasErrors('photo');

        $realImage = UploadedFile::fake()->image('real.png', 100, 100);
        $this->actingAs($admin)
            ->post("/admin/elections/{$election->id}/candidates", [
                'name' => 'Real Image Candidate',
                'photo' => $realImage,
            ])
            ->assertRedirect();

        $candidate = Candidate::query()->firstOrFail();

        $this->actingAs($admin)
            ->post("/admin/elections/{$election->id}/open", ['immediate' => 1])
            ->assertRedirect();

        ElectionVoter::query()->create([
            'election_id' => $election->id,
            'user_id' => $eligibleVoter->id,
            'has_voted' => false,
        ]);

        $this->actingAs($ineligibleVoter)
            ->get("/candidates/{$candidate->id}/photo")
            ->assertNotFound();

        $this->actingAs($eligibleVoter)
            ->get("/candidates/{$candidate->id}/photo")
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $announcement = Announcement::query()->create([
            'election_id' => $election->id,
            'created_by' => $admin->id,
            'title' => 'Eligible Only Notice',
            'body' => 'Details.',
            'is_published' => true,
            'published_at' => now(),
        ]);

        $this->actingAs($ineligibleVoter)
            ->post("/voter/announcements/{$announcement->id}/read")
            ->assertForbidden();

        $ownCard = $eligibleVoter->ensureVoterCardNumber();
        $otherCard = $ineligibleVoter->ensureVoterCardNumber();

        $this->actingAs($eligibleVoter)
            ->get('/voter/voter-id?user_id='.$ineligibleVoter->id)
            ->assertOk()
            ->assertSee($ownCard)
            ->assertDontSee($otherCard)
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Content-Security-Policy');
    }
}
