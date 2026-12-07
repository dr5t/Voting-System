<?php

namespace Database\Seeders;

use App\Models\AuditLog;
use App\Models\Ballot;
use App\Models\Candidate;
use App\Models\Election;
use App\Models\ElectionVoter;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->error('DemoSeeder is disabled in production.');

            return;
        }

        $admin = User::query()->where('role', User::ROLE_ADMIN)->first();

        if (! $admin) {
            $this->command?->warn('No admin account found. Run "php artisan campusvote:create-admin" first, then re-run DemoSeeder.');

            return;
        }

        $demoVoters = [
            ['name' => 'Aarav Sharma', 'student_id' => 'CS2026-001', 'email' => 'aarav.sharma@campusvote.local'],
            ['name' => 'Priya Nair', 'student_id' => 'EC2026-014', 'email' => 'priya.nair@campusvote.local'],
            ['name' => 'Rohan Verma', 'student_id' => 'ME2026-022', 'email' => 'rohan.verma@campusvote.local'],
        ];

        $voterUsers = collect();

        foreach ($demoVoters as $entry) {
            $existing = User::query()->where('email', $entry['email'])->first();

            if ($existing) {
                $voterUsers->push($existing);
                continue;
            }

            $generatedPassword = Str::password(12, true, true, false, false);

            $voter = new User([
                'name' => $entry['name'],
                'student_id' => $entry['student_id'],
                'email' => $entry['email'],
                'password' => $generatedPassword,
            ]);
            $voter->role = User::ROLE_VOTER;
            $voter->is_approved = true;
            $voter->email_verified_at = now();
            $voter->save();

            $voterUsers->push($voter);
            $this->command?->info("[DEMO VOTER] {$voter->email} | Temporary Password: {$generatedPassword}");
        }

        $openElection = Election::query()->firstOrCreate(
            ['title' => 'Student Council President 2026 (Demo)'],
            [
                'description' => 'Annual election for the Student Council President representing all undergraduate departments.',
                'starts_at' => now()->subHour(),
                'ends_at' => now()->addDays(2),
                'status' => Election::STATUS_ACTIVE,
                'result_visibility' => Election::VISIBILITY_AFTER_CLOSE,
                'created_by' => $admin->id,
            ]
        );

        if ($openElection->candidates()->count() === 0) {
            Candidate::query()->create([
                'election_id' => $openElection->id,
                'name' => 'Ananya Mehta',
                'department' => 'Computer Science · Year 3',
                'manifesto' => '24/7 library access during finals, transparent club funding, and peer mentorship.',
                'display_order' => 1,
            ]);
            Candidate::query()->create([
                'election_id' => $openElection->id,
                'name' => 'Kabir Joshi',
                'department' => 'Mechanical Engineering · Year 4',
                'manifesto' => 'Better campus shuttle schedules, lab equipment upgrades, and inter-college hackathons.',
                'display_order' => 2,
            ]);
        }

        foreach ($voterUsers as $voter) {
            ElectionVoter::query()->firstOrCreate(
                ['election_id' => $openElection->id, 'user_id' => $voter->id],
                ['has_voted' => false]
            );
        }

        $closedElection = Election::query()->firstOrCreate(
            ['title' => 'Cultural Fest Committee Lead (Demo Closed)'],
            [
                'description' => 'Completed demo election with published results.',
                'starts_at' => now()->subDays(5),
                'ends_at' => now()->subDays(2),
                'status' => Election::STATUS_CLOSED,
                'closed_at' => now()->subDays(2),
                'result_visibility' => Election::VISIBILITY_AFTER_CLOSE,
                'created_by' => $admin->id,
            ]
        );

        if ($closedElection->candidates()->count() === 0) {
            $c1 = Candidate::query()->create([
                'election_id' => $closedElection->id,
                'name' => 'Meera Kulkarni',
                'department' => 'Architecture · Year 3',
                'manifesto' => 'Open-air stage nights and student art showcases.',
                'display_order' => 1,
            ]);
            $c2 = Candidate::query()->create([
                'election_id' => $closedElection->id,
                'name' => 'Dev Patel',
                'department' => 'Business Administration · Year 3',
                'manifesto' => 'Sponsor partnerships and zero-waste fest logistics.',
                'display_order' => 2,
            ]);

            foreach ($voterUsers as $index => $voter) {
                $voted = $index < 2;
                ElectionVoter::query()->firstOrCreate(
                    ['election_id' => $closedElection->id, 'user_id' => $voter->id],
                    ['has_voted' => $voted]
                );

                if ($voted) {
                    Ballot::query()->create([
                        'election_id' => $closedElection->id,
                        'candidate_id' => $index === 0 ? $c1->id : $c2->id,
                    ]);
                }
            }
        }

        AuditLog::record(
            $admin,
            'demo.seeded',
            'Seeded demo elections and sample voters for local testing',
            null,
            null
        );
    }
}
