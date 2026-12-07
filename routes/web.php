<?php

use App\Http\Controllers\Admin\AnnouncementController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\CandidateController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\ElectionController;
use App\Http\Controllers\Admin\ExportController;
use App\Http\Controllers\Admin\VoterController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CandidatePhotoController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\Voter\DashboardController as VoterDashboardController;
use App\Http\Controllers\Voter\VoteController;
use App\Http\Controllers\Voter\VoterCardController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicController::class, 'index'])->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])
        ->middleware('throttle:10,1')
        ->name('register.submit');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::get('/candidates/{candidate}/photo', [CandidatePhotoController::class, 'show'])
    ->middleware('auth')
    ->name('candidates.photo');

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'role:admin'])
    ->group(function () {
        Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');

        Route::get('/elections/create', [ElectionController::class, 'create'])->name('elections.create');
        Route::post('/elections', [ElectionController::class, 'store'])->name('elections.store');
        Route::get('/elections/{election}', [ElectionController::class, 'show'])->name('elections.show');
        Route::get('/elections/{election}/results', [ElectionController::class, 'results'])->name('elections.results');
        Route::get('/elections/{election}/edit', [ElectionController::class, 'edit'])->name('elections.edit');
        Route::put('/elections/{election}', [ElectionController::class, 'update'])->name('elections.update');
        Route::post('/elections/{election}/open', [ElectionController::class, 'open'])->name('elections.open');
        Route::post('/elections/{election}/close', [ElectionController::class, 'close'])->name('elections.close');
        Route::post('/elections/{election}/release-results', [ElectionController::class, 'releaseResults'])->name('elections.release-results');

        Route::post('/elections/{election}/candidates', [CandidateController::class, 'store'])->name('candidates.store');
        Route::put('/elections/{election}/candidates/{candidate}', [CandidateController::class, 'update'])->name('candidates.update');
        Route::delete('/elections/{election}/candidates/{candidate}', [CandidateController::class, 'destroy'])->name('candidates.destroy');

        Route::post('/elections/{election}/voters', [VoterController::class, 'assign'])->name('elections.voters.assign');
        Route::delete('/elections/{election}/voters/{electionVoter}', [VoterController::class, 'remove'])->name('elections.voters.remove');

        Route::get('/voters', [VoterController::class, 'index'])->name('voters.index');
        Route::post('/voters', [VoterController::class, 'store'])->name('voters.store');
        Route::post('/voters/{voter}/approve', [VoterController::class, 'approve'])->name('voters.approve');
        Route::post('/voters/{voter}/revoke', [VoterController::class, 'revoke'])->name('voters.revoke');

        Route::get('/announcements', [AnnouncementController::class, 'index'])->name('announcements.index');
        Route::post('/announcements', [AnnouncementController::class, 'store'])->name('announcements.store');
        Route::put('/announcements/{announcement}', [AnnouncementController::class, 'update'])->name('announcements.update');
        Route::delete('/announcements/{announcement}', [AnnouncementController::class, 'destroy'])->name('announcements.destroy');

        Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');

        Route::get('/exports/eligibility', [ExportController::class, 'eligibility'])->name('exports.eligibility');
        Route::get('/exports/turnout', [ExportController::class, 'turnout'])->name('exports.turnout');
    });

Route::prefix('voter')
    ->name('voter.')
    ->middleware(['auth', 'role:voter'])
    ->group(function () {
        Route::get('/', [VoterDashboardController::class, 'index'])->name('dashboard');
        Route::get('/voter-id', [VoterCardController::class, 'show'])->name('card.show');
        Route::get('/voter-id/print', [VoterCardController::class, 'print'])->name('card.print');
        Route::get('/my-votes', [VoteController::class, 'myVotes'])->name('my-votes');
        Route::post('/announcements/{announcement}/read', [VoteController::class, 'markAnnouncementRead'])->name('announcements.read');
        Route::get('/elections/{election}', [VoteController::class, 'show'])->name('elections.show');
        Route::get('/elections/{election}/results', [VoteController::class, 'results'])->name('elections.results');
        Route::post('/elections/{election}/vote', [VoteController::class, 'store'])->name('elections.vote');
        Route::get('/elections/{election}/confirmation', [VoteController::class, 'confirmation'])->name('elections.confirmation');
    });
