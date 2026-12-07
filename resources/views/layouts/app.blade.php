<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'CampusVote — College Election & Voting System')</title>
    <link rel="icon" type="image/webp" href="{{ asset('images/campusvote-mascot.webp') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/campusvote-mascot.webp') }}">
    <link rel="stylesheet" href="{{ asset('css/campusvote.css') }}">
</head>
<body>
<a href="#main-content" class="skip-link">Skip to main content</a>

@auth
    <div class="mobile-bar">
        <a href="{{ route('home') }}" class="brand-box" style="padding: 0.45rem 0.65rem;">
            <img src="{{ asset('images/campusvote-mascot.webp') }}" alt="CampusVote mascot" class="brand-logo brand-logo-sm">
            <span class="brand-title">CampusVote</span>
        </a>
        <div class="actions-row">
            <button type="button" class="btn btn-cream btn-sm" data-sound-toggle aria-pressed="false">
                <span data-sound-label>Sound: Off</span>
            </button>
            <button type="button" class="btn btn-yellow btn-sm" data-mobile-menu-btn aria-expanded="false" aria-controls="mobile-nav-drawer">
                Menu
            </button>
        </div>
    </div>

    <div id="mobile-nav-drawer" class="mobile-drawer" data-mobile-drawer>
        <nav class="sidebar-nav" style="margin-top: 0;" aria-label="Mobile Navigation">
            @if(auth()->user()->isAdmin())
                <a href="{{ route('admin.dashboard') }}" class="nav-pill {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">Dashboard</a>
                <a href="{{ route('admin.elections.create') }}" class="nav-pill {{ request()->routeIs('admin.elections.create') ? 'active' : '' }}">New Election</a>
                <a href="{{ route('admin.voters.index') }}" class="nav-pill {{ request()->routeIs('admin.voters.*') ? 'active' : '' }}">Voters &amp; Approvals</a>
                <a href="{{ route('admin.announcements.index') }}" class="nav-pill {{ request()->routeIs('admin.announcements.*') ? 'active' : '' }}">Announcements</a>
                <a href="{{ route('admin.audit-logs.index') }}" class="nav-pill {{ request()->routeIs('admin.audit-logs.*') ? 'active' : '' }}">Audit Log</a>
            @else
                <a href="{{ route('voter.dashboard') }}" class="nav-pill {{ request()->routeIs('voter.dashboard') || request()->routeIs('voter.elections.*') ? 'active' : '' }}">Elections</a>
                <a href="{{ route('voter.card.show') }}" class="nav-pill {{ request()->routeIs('voter.card.*') ? 'active' : '' }}">My Voter ID</a>
                <a href="{{ route('voter.my-votes') }}" class="nav-pill {{ request()->routeIs('voter.my-votes') ? 'active' : '' }}">My Votes</a>
            @endif
            <a href="{{ route('home') }}" class="nav-pill {{ request()->routeIs('home') ? 'active' : '' }}">Public Home</a>
        </nav>
        <div class="profile-card" style="margin-top: 0.85rem;">
            <div class="profile-name">{{ auth()->user()->name }}</div>
            <div class="profile-meta">{{ ucfirst(auth()->user()->role) }} · {{ auth()->user()->email }}</div>
            <form method="POST" action="{{ route('logout') }}" style="margin-top: 0.65rem;">
                @csrf
                <button type="submit" class="btn btn-dark btn-sm" style="width: 100%;">Logout</button>
            </form>
        </div>
    </div>

    <div class="app-shell">
        <aside class="sidebar">
            <div>
                <a href="{{ route('home') }}" class="brand-box">
                    <img src="{{ asset('images/campusvote-mascot.webp') }}" alt="CampusVote mascot" class="brand-logo">
                    <div>
                        <div class="brand-title">CampusVote</div>
                        <div class="brand-sub">College Elections</div>
                    </div>
                </a>

                <nav class="sidebar-nav" aria-label="Primary Navigation">
                    @if(auth()->user()->isAdmin())
                        <a href="{{ route('admin.dashboard') }}" class="nav-pill {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">Dashboard</a>
                        <a href="{{ route('admin.elections.create') }}" class="nav-pill {{ request()->routeIs('admin.elections.create') ? 'active' : '' }}">New Election</a>
                        <a href="{{ route('admin.voters.index') }}" class="nav-pill {{ request()->routeIs('admin.voters.*') ? 'active' : '' }}">Voters &amp; Approvals</a>
                        <a href="{{ route('admin.announcements.index') }}" class="nav-pill {{ request()->routeIs('admin.announcements.*') ? 'active' : '' }}">Announcements</a>
                        <a href="{{ route('admin.audit-logs.index') }}" class="nav-pill {{ request()->routeIs('admin.audit-logs.*') ? 'active' : '' }}">Audit Log</a>
                    @else
                        <a href="{{ route('voter.dashboard') }}" class="nav-pill {{ request()->routeIs('voter.dashboard') || request()->routeIs('voter.elections.*') ? 'active' : '' }}">Elections</a>
                        <a href="{{ route('voter.card.show') }}" class="nav-pill {{ request()->routeIs('voter.card.*') ? 'active' : '' }}">My Voter ID</a>
                        <a href="{{ route('voter.my-votes') }}" class="nav-pill {{ request()->routeIs('voter.my-votes') ? 'active' : '' }}">My Votes</a>
                    @endif
                    <a href="{{ route('home') }}" class="nav-pill {{ request()->routeIs('home') ? 'active' : '' }}">Public Home</a>
                </nav>
            </div>

            <div class="sidebar-footer">
                <button type="button" class="btn btn-cream btn-sm sound-toggle" data-sound-toggle aria-pressed="false">
                    <span data-sound-label>Sound: Off</span>
                    <span>Click FX</span>
                </button>

                <div class="profile-card">
                    <div class="profile-name">{{ auth()->user()->name }}</div>
                    <div class="profile-meta">
                        {{ ucfirst(auth()->user()->role) }}
                        @if(auth()->user()->student_id)
                            · {{ auth()->user()->student_id }}
                        @endif
                        <br>{{ auth()->user()->email }}
                    </div>
                    <form method="POST" action="{{ route('logout') }}" style="margin-top: 0.7rem;">
                        @csrf
                        <button type="submit" class="btn btn-dark btn-sm" style="width: 100%;">Logout</button>
                    </form>
                </div>
            </div>
        </aside>

        <main id="main-content" class="main-area" tabindex="-1">
            <div class="top-status-bar no-print">
                <div class="top-status-context">
                    <span class="badge badge-lime">CampusVote Portal</span>
                </div>
                @include('partials.top-clock')
            </div>

            @if(session('status'))
                <div class="alert alert-success" role="status" aria-live="polite">{{ session('status') }}</div>
            @endif

            @if($errors->any())
                <div class="alert alert-danger" role="alert" aria-live="assertive">
                    <strong>Please check the following:</strong>
                    <ul>
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
@else
    <div class="public-wrap">
        <header class="public-header">
            <a href="{{ route('home') }}" class="brand-box">
                <img src="{{ asset('images/campusvote-mascot.webp') }}" alt="CampusVote mascot" class="brand-logo">
                <div>
                    <div class="brand-title">CampusVote</div>
                    <div class="brand-sub">College Election &amp; Voting System</div>
                </div>
            </a>

            <div class="actions-row public-header-right">
                @include('partials.top-clock')
                <button type="button" class="btn btn-cream btn-sm" data-sound-toggle aria-pressed="false">
                    <span data-sound-label>Sound: Off</span>
                </button>
                <a href="{{ route('login') }}" class="btn btn-yellow btn-sm">Sign In</a>
                @if(config('campusvote.allow_registration'))
                    <a href="{{ route('register') }}" class="btn btn-lime btn-sm">Register as Voter</a>
                @endif
            </div>
        </header>

        <main id="main-content" tabindex="-1">
            @if(session('status'))
                <div class="alert alert-success" role="status" aria-live="polite">{{ session('status') }}</div>
            @endif

            @if($errors->any())
                <div class="alert alert-danger" role="alert" aria-live="assertive">
                    <strong>Please check the following:</strong>
                    <ul>
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
@endauth

<div id="cv-confirm-modal" class="modal-backdrop" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="cv-modal-title">
    <div class="modal-card">
        <h2 id="cv-modal-title" data-modal-title>Confirm Action</h2>
        <p class="muted" data-modal-body style="color: var(--ink); margin-bottom: 1.25rem;"></p>
        <div class="actions-row" style="justify-content: flex-end;">
            <button type="button" class="btn btn-cream" data-modal-cancel>Cancel</button>
            <button type="button" class="btn btn-lime" data-modal-confirm>Confirm</button>
        </div>
    </div>
</div>

<script src="{{ asset('js/campusvote.js') }}" defer></script>
</body>
</html>
