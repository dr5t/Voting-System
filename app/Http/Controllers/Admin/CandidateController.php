<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Candidate;
use App\Models\Election;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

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

        $validated = $this->validateCandidate($request, $election);
        $photoPath = $this->storeVerifiedPhoto($request);

        try {
            DB::transaction(function () use ($request, $election, $validated, $photoPath): void {
                $candidate = $election->candidates()->create([
                    'name' => $validated['name'],
                    'department' => $validated['department'] ?? null,
                    'photo_url' => $validated['photo_url'] ?? null,
                    'photo_path' => $photoPath,
                    'manifesto' => $validated['manifesto'] ?? null,
                    'key_points' => $validated['key_points'] ?? null,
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
            });
        } catch (\Throwable $exception) {
            if ($photoPath) {
                Storage::disk('local')->delete($photoPath);
            }
            throw $exception;
        }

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

        $validated = $this->validateCandidate($request, $election, $candidate);
        $oldPhotoPath = $candidate->photo_path;
        $newPhotoPath = $this->storeVerifiedPhoto($request) ?? $oldPhotoPath;

        try {
            DB::transaction(function () use ($request, $election, $candidate, $validated, $newPhotoPath): void {
                $candidate->update([
                    'name' => $validated['name'],
                    'department' => $validated['department'] ?? null,
                    'photo_url' => $validated['photo_url'] ?? null,
                    'photo_path' => $newPhotoPath,
                    'manifesto' => $validated['manifesto'] ?? null,
                    'key_points' => $validated['key_points'] ?? null,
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
            });
        } catch (\Throwable $exception) {
            if ($newPhotoPath && $newPhotoPath !== $oldPhotoPath) {
                Storage::disk('local')->delete($newPhotoPath);
            }
            throw $exception;
        }

        if ($request->hasFile('photo') && $oldPhotoPath && $oldPhotoPath !== $newPhotoPath) {
            Storage::disk('local')->delete($oldPhotoPath);
        }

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

        $photoPath = $candidate->photo_path;

        DB::transaction(function () use ($request, $election, $candidate): void {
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
        });

        if ($photoPath) {
            Storage::disk('local')->delete($photoPath);
        }

        return redirect()
            ->route('admin.elections.show', $election)
            ->with('status', 'Candidate removed.');
    }

    private function validateCandidate(Request $request, Election $election, ?Candidate $ignore = null): array
    {
        $uniqueName = Rule::unique('candidates', 'name')->where('election_id', $election->id);
        if ($ignore) {
            $uniqueName->ignore($ignore->id);
        }

        return $request->validate([
            'name' => ['required', 'string', 'max:120', $uniqueName],
            'department' => ['nullable', 'string', 'max:120'],
            'photo' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'dimensions:max_width=4096,max_height=4096', 'max:2048'],
            'photo_url' => ['nullable', 'url:http,https', 'max:500'],
            'manifesto' => ['nullable', 'string', 'max:1000'],
            'key_points' => ['nullable', 'string', 'max:1500'],
            'display_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);
    }

    private function storeVerifiedPhoto(Request $request): ?string
    {
        if (! $request->hasFile('photo')) {
            return null;
        }

        $file = $request->file('photo');
        $imageInfo = @getimagesize($file->getRealPath());
        $allowedTypes = [
            IMAGETYPE_JPEG => 'jpg',
            IMAGETYPE_PNG => 'png',
            IMAGETYPE_WEBP => 'webp',
        ];

        if (! is_array($imageInfo) || ! isset($imageInfo[2]) || ! isset($allowedTypes[$imageInfo[2]])) {
            throw ValidationException::withMessages([
                'photo' => 'Uploaded file must be a valid JPG, PNG, or WebP raster image.',
            ]);
        }

        return $file->storeAs(
            'candidates',
            bin2hex(random_bytes(16)).'.'.$allowedTypes[$imageInfo[2]],
            'local'
        );
    }
}
