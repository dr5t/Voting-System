<?php

namespace App\Http\Controllers;

use App\Models\Candidate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class CandidatePhotoController extends Controller
{
    public function show(Request $request, Candidate $candidate): BinaryFileResponse
    {
        $user = $request->user();
        $path = $candidate->photo_path;
        $disk = Storage::disk('local');

        if (
            ! $user
            || ! $path
            || ! str_starts_with($path, 'candidates/')
            || str_contains($path, '..')
            || ! $disk->exists($path)
        ) {
            abort(404);
        }

        if ($user->isVoter()) {
            $election = $candidate->election;

            if (
                ! $user->isApproved()
                || $election->effectiveStatus() === 'draft'
                || ! $election->electionVoters()->where('user_id', $user->id)->exists()
            ) {
                abort(404);
            }
        } elseif (! $user->isAdmin()) {
            abort(404);
        }

        $fullPath = $disk->path($path);
        $imageInfo = @getimagesize($fullPath);
        $mime = is_array($imageInfo) && isset($imageInfo['mime']) ? $imageInfo['mime'] : null;

        if (! in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            abort(404);
        }

        return response()->file($fullPath, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }
}
