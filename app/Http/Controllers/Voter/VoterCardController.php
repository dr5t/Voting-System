<?php

namespace App\Http\Controllers\Voter;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VoterCardController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();

        abort_unless(
            $user && $user->canAccessVoterCard(),
            403,
            'Administrator approval is required to view your CampusVote Voter ID.'
        );

        $cardNumber = $user->ensureVoterCardNumber();

        return view('voter.card.show', [
            'voter' => $user,
            'cardNumber' => $cardNumber,
        ]);
    }

    public function print(Request $request): View
    {
        $user = $request->user();

        abort_unless(
            $user && $user->canAccessVoterCard(),
            403,
            'Administrator approval is required to print your CampusVote Voter ID.'
        );

        $cardNumber = $user->ensureVoterCardNumber();

        return view('voter.card.print', [
            'voter' => $user,
            'cardNumber' => $cardNumber,
        ]);
    }
}
