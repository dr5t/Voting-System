<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Election;
use App\Models\ElectionVoter;
use App\Support\CsvHelper;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    public function eligibility(Request $request): StreamedResponse
    {
        $validated = $request->validate([
            'election_id' => ['nullable', 'integer', 'exists:elections,id'],
        ]);

        $electionId = $validated['election_id'] ?? null;

        AuditLog::record(
            $request->user(),
            'export.eligibility_csv',
            $electionId ? "Exported eligibility CSV for election #{$electionId}" : 'Exported eligibility CSV for all elections',
            Election::class,
            $electionId ? (int) $electionId : null,
            [],
            $request->ip()
        );

        $filename = $electionId ? "campusvote-eligibility-election-{$electionId}.csv" : 'campusvote-eligibility.csv';

        return response()->streamDownload(function () use ($electionId): void {
            $handle = fopen('php://output', 'w');

            fputcsv($handle, [
                'Election',
                'Voter Name',
                'Student ID',
                'Institutional Email',
                'CampusVote Voter ID',
                'Account Status',
                'Participation Status',
            ]);

            ElectionVoter::query()
                ->with([
                    'election:id,title',
                    'user:id,name,student_id,email,voter_card_number,is_approved',
                ])
                ->when($electionId !== null, fn ($query) => $query->where('election_id', $electionId))
                ->orderBy('id')
                ->chunkById(200, function ($rows) use ($handle): void {
                    foreach ($rows as $row) {
                        fputcsv($handle, [
                            CsvHelper::sanitizeCell($row->election?->title),
                            CsvHelper::sanitizeCell($row->user?->name),
                            CsvHelper::sanitizeCell($row->user?->student_id ?? ''),
                            CsvHelper::sanitizeCell($row->user?->email),
                            CsvHelper::sanitizeCell($row->user?->is_approved ? ($row->user?->voter_card_number ?? '') : ''),
                            CsvHelper::sanitizeCell($row->user?->is_approved ? 'Approved' : 'Pending / Revoked'),
                            CsvHelper::sanitizeCell($row->has_voted ? 'Voted' : 'Not Voted'),
                        ]);
                    }
                });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function turnout(Request $request): StreamedResponse
    {
        $validated = $request->validate([
            'election_id' => ['nullable', 'integer', 'exists:elections,id'],
        ]);

        $electionId = $validated['election_id'] ?? null;

        AuditLog::record(
            $request->user(),
            'export.turnout_csv',
            $electionId ? "Exported aggregate turnout CSV for election #{$electionId}" : 'Exported aggregate turnout CSV for all elections',
            Election::class,
            $electionId ? (int) $electionId : null,
            [],
            $request->ip()
        );

        $filename = $electionId ? "campusvote-turnout-election-{$electionId}.csv" : 'campusvote-turnout.csv';

        return response()->streamDownload(function () use ($electionId): void {
            $handle = fopen('php://output', 'w');

            fputcsv($handle, [
                'Election',
                'Status',
                'Start Time (IST)',
                'End Time (IST)',
                'Eligible Voters',
                'Participation Recorded',
                'Turnout (%)',
                'Results Released',
            ]);

            Election::query()
                ->withCount([
                    'electionVoters',
                    'electionVoters as participated_count' => fn ($query) => $query->where('has_voted', true),
                ])
                ->when($electionId !== null, fn ($query) => $query->where('id', $electionId))
                ->orderBy('id')
                ->chunkById(100, function ($elections) use ($handle): void {
                    foreach ($elections as $election) {
                        $eligible = (int) $election->election_voters_count;
                        $participated = (int) $election->participated_count;
                        $turnout = $eligible > 0 ? number_format(($participated / $eligible) * 100, 1, '.', '') : '0.0';

                        fputcsv($handle, [
                            CsvHelper::sanitizeCell($election->title),
                            CsvHelper::sanitizeCell($election->statusLabel()),
                            CsvHelper::sanitizeCell(Election::formatIst($election->starts_at)),
                            CsvHelper::sanitizeCell(Election::formatIst($election->ends_at)),
                            CsvHelper::sanitizeCell($eligible),
                            CsvHelper::sanitizeCell($participated),
                            CsvHelper::sanitizeCell($turnout),
                            CsvHelper::sanitizeCell($election->results_released_at ? Election::formatIst($election->results_released_at) : 'Not Released'),
                        ]);
                    }
                });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
