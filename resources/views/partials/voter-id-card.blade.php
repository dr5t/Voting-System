<article class="voter-id-card" aria-label="CampusVote Voter ID Card">
    <div class="voter-id-header">
        <div class="actions-row">
            <img src="{{ asset('images/campusvote-mascot.webp') }}" alt="CampusVote mascot" class="brand-logo">
            <div>
                <div class="voter-id-kicker">CampusVote</div>
                <h2 style="margin: 0;">CampusVote Voter ID</h2>
            </div>
        </div>
        <span class="badge badge-open">Approved</span>
    </div>

    <dl class="voter-id-grid">
        <div>
            <dt>Voter Name</dt>
            <dd class="voter-id-name">{{ $voter->name }}</dd>
        </div>
        <div>
            <dt>CampusVote Voter ID</dt>
            <dd class="voter-id-code">{{ $cardNumber }}</dd>
        </div>
        <div>
            <dt>Institutional Email</dt>
            <dd>{{ $voter->email }}</dd>
        </div>
        @if($voter->student_id)
            <div>
                <dt>Student ID</dt>
                <dd>{{ $voter->student_id }}</dd>
            </div>
        @endif
        <div>
            <dt>Account Status</dt>
            <dd>Approved Voter</dd>
        </div>
        @if($voter->voter_card_issued_at)
            <div>
                <dt>Issued On (IST)</dt>
                <dd>{{ \App\Models\Election::formatIst($voter->voter_card_issued_at) }}</dd>
            </div>
        @endif
    </dl>

    <p class="voter-id-disclaimer">
        CampusVote Voter ID for this college-project application. Not an official government or university identity document.
    </p>
</article>
