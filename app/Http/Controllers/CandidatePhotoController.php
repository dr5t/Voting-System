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
        $disk = Storage::disk('local');

        if (! $candidate->photo_path || ! $disk->exists($candidate->photo_path)) {
            abort(404);
        }

        if ($user && $user->isVoter() && $candidate->election->effectiveStatus() === 'draft') {
            abort(404);
        }

        return response()->file($disk->path($candidate->photo_path), [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
