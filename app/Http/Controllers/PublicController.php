<?php

namespace App\Http\Controllers;

use App\Models\Election;
use Illuminate\View\View;

class PublicController extends Controller
{
    public function index(): View
    {
        $elections = Election::query()
            ->where('status', '!=', Election::STATUS_DRAFT)
            ->withCount('candidates')
            ->orderByDesc('starts_at')
            ->get(['id', 'title', 'description', 'starts_at', 'ends_at', 'status', 'closed_at']);

        return view('landing', compact('elections'));
    }
}
