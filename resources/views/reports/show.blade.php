
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Report Details · AirIN</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<style>
:root {
    --navy:#11182b;
    --blue:#3563f5;
    --bg:#f5f7fb;
    --ink:#192438;
    --muted:#818ba0;
    --line:#e8edf5;
}

* { box-sizing:border-box; }

body {
    margin:0;
    background:var(--bg);
    color:var(--ink);
    font:13px Inter,system-ui,sans-serif;
}

.app { display:flex; min-height:100vh; }

.sidebar {
    width:232px;
    flex-shrink:0;
    background:var(--navy);
    color:#b8c2d6;
    padding:22px 14px 16px;
    display:flex;
    flex-direction:column;
}

.brand {
    display:flex;
    align-items:center;
    gap:10px;
    color:#fff;
    font-size:17px;
    font-weight:800;
    padding:0 8px 28px;
}

.brandmark {
    width:30px;
    height:30px;
    border-radius:9px;
    background:#3d75ff;
    display:grid;
    place-items:center;
}

.switcher {
    border:1px solid #29334b;
    border-radius:9px;
    padding:12px;
    font-size:11px;
    color:#fff;
    margin-bottom:26px;
}

.switcher small {
    display:block;
    color:#8c97ae;
    margin-top:4px;
}

.nav-label {
    font-size:9px;
    color:#7e8aa4;
    letter-spacing:1px;
    padding:0 10px 10px;
}

.nav a {
    display:flex;
    align-items:center;
    gap:11px;
    padding:12px 11px;
    border-radius:7px;
    text-decoration:none;
    color:#aab4c8;
    margin-bottom:4px;
    font-size:12px;
}

.nav a.active {
    background:#315ef2;
    color:#fff;
    font-weight:600;
}

.nav .icon { width:16px; }

.bottom { margin-top:auto; }

.bottom a {
    display:block;
    padding:10px;
    color:#aab4c8;
    text-decoration:none;
    font-size:11px;
}

.profile {
    border-top:1px solid #29334b;
    margin-top:14px;
    padding:18px 7px 0;
    display:flex;
    gap:10px;
    align-items:center;
    flex-wrap:wrap;
}

.profile-info { min-width:0; flex:1; }
.logout-form { width:calc(100% - 40px); margin:8px 0 0 40px; }
.logout-button {
    display:inline-flex;
    align-items:center;
    justify-content:center;
    gap:8px;
    width:100%;
    padding:8px 10px;
    border:1px solid #29334b;
    border-radius:7px;
    background:#131d3b;
    color:#c5ccdc;
    font:inherit;
    font-size:11px;
    font-weight:600;
    cursor:pointer;
    transition:background .15s,border-color .15s,color .15s;
}
.logout-button:hover { border-color:#46536e; background:#1e2a49; color:#fff; }
.logout-button:focus-visible { outline:2px solid #60a5fa; outline-offset:2px; }
.logout-button svg { width:15px; height:15px; flex-shrink:0; }

.avatar {
    width:30px;
    height:30px;
    border-radius:50%;
    background:#35415c;
    color:#fff;
    display:grid;
    place-items:center;
    font-size:10px;
}

.profile strong {
    display:block;
    color:#fff;
    font-size:11px;
}

.profile small {
    display:block;
    color:#8b96ab;
    font-size:10px;
    margin-top:3px;
}

.main { flex:1; min-width:0; }

.topbar {
    height:58px;
    background:#fff;
    border-bottom:1px solid var(--line);
    display:flex;
    align-items:center;
    justify-content:space-between;
    padding:0 28px;
}

.crumb { font-size:11px; color:#8993a6; }
.crumb b { color:#28354a; }

.topright {
    display:flex;
    align-items:center;
    gap:18px;
}

.role {
    font-size:10px;
    color:#4166de;
    background:#eef2ff;
    border-radius:15px;
    padding:6px 11px;
}

.content {
    max-width:1300px;
    margin:auto;
    padding:28px 30px 50px;
}

.back {
    display:inline-block;
    color:#6f7d94;
    text-decoration:none;
    font-size:11px;
    margin-bottom:16px;
}

.title-row {
    display:flex;
    align-items:flex-start;
    justify-content:space-between;
    gap:15px;
    margin-bottom:20px;
}

.title-row h1 {
    margin:0 0 7px;
    font-size:22px;
    letter-spacing:-.6px;
}

.subtitle { color:#8791a4; font-size:11px; }

.pill {
    border-radius:14px;
    padding:6px 10px;
    font-size:10px;
    font-weight:600;
    white-space:nowrap;
}

.pending { background:#fff4dc; color:#c48724; }
.accepted { background:#e7f8ef; color:#238951; }
.rejected { background:#fff0f0; color:#d24747; }
.reopened { background:#fff0f1; color:#c73f48; }

.columns {
    display:grid;
    grid-template-columns:minmax(0,1.65fr) minmax(285px,.9fr);
    gap:16px;
}

.card {
    background:#fff;
    border:1px solid var(--line);
    border-radius:10px;
    overflow:hidden;
    margin-bottom:14px;
}

.card-head {
    padding:16px 17px;
    font-weight:700;
    font-size:12px;
    display:flex;
    justify-content:space-between;
    align-items:center;
}

.card-head small {
    font-weight:400;
    color:#8993a6;
    font-size:10px;
}

.photo {
    width:100%;
    height:290px;
    object-fit:cover;
    display:block;
    background:#edf1f7;
}

.photo-placeholder {
    height:290px;
    background:#f1f4f9;
    display:flex;
    flex-direction:column;
    justify-content:center;
    align-items:center;
    color:#8993a6;
    gap:8px;
    font-size:12px;
}

.photo-caption {
    padding:12px 16px;
    color:#7c8799;
    font-size:10px;
    border-top:1px solid #edf0f6;
}

.description { padding:0 17px 17px; }

.description h2 {
    font-size:15px;
    margin:0 0 9px;
}

.description p {
    color:#68758a;
    font-size:11px;
    line-height:1.7;
    margin:0 0 15px;
    white-space:pre-line;
}

.address {
    background:#f7f9fc;
    border-radius:7px;
    padding:12px;
    display:flex;
    gap:10px;
    color:#4e5e78;
    font-size:11px;
}

.address small {
    display:block;
    color:#8993a6;
    margin-top:4px;
}

.info { padding:0 17px 12px; }

.row {
    display:flex;
    justify-content:space-between;
    gap:15px;
    padding:11px 0;
    border-bottom:1px solid #edf0f6;
    font-size:10px;
}

.row:last-child { border-bottom:0; }

.row span { color:#8390a4; }

.row strong {
    text-align:right;
    color:#344057;
    font-size:10px;
    overflow-wrap:anywhere;
}

.timeline { padding:0 17px 17px; }

.timeline-line {
    display:flex;
    gap:10px;
    align-items:flex-start;
    color:#52617a;
    font-size:10px;
    margin-bottom:15px;
}

.timeline-line:last-child { margin-bottom:0; }

.check { color:#4776ff; font-size:15px; }

.timeline small {
    display:block;
    color:#8993a6;
    margin-top:5px;
}

.verify-copy {
    padding:0 16px 13px;
    color:#7d879b;
    font-size:10px;
    line-height:1.6;
}

.actions {
    display:flex;
    gap:8px;
    padding:0 16px 16px;
}

.btn {
    border:0;
    border-radius:7px;
    padding:11px 14px;
    font:inherit;
    font-size:11px;
    font-weight:600;
    cursor:pointer;
    display:inline-flex;
    align-items:center;
    justify-content:center;
    gap:6px;
    text-decoration:none;
}

.primary { background:var(--blue); color:#fff; }
.secondary { background:#fff; border:1px solid #dfe5ef; color:#536077; }
.danger { color:#d64d56; }

.notice {
    padding:12px 14px;
    border-radius:8px;
    margin-bottom:15px;
    font-size:11px;
}

.success { background:#e9f8ef; color:#21834d; }
.error { background:#fff0f0; color:#c73f48; }

.validation-errors {
    background:#fff0f0;
    color:#c73f48;
    padding:12px 14px;
    border-radius:8px;
    margin-bottom:15px;
    font-size:11px;
}

.validation-errors ul {
    margin:7px 0 0;
    padding-left:18px;
}

.modal-backdrop {
    display:none;
    position:fixed;
    inset:0;
    background:#18223780;
    z-index:10;
    align-items:center;
    justify-content:center;
    padding:20px;
}

.modal-backdrop.open { display:flex; }

.modal {
    background:white;
    width:min(100%,430px);
    border-radius:12px;
    padding:22px;
    box-shadow:0 20px 60px #11182b30;
}

.modal h2 {
    margin:0 0 7px;
    font-size:17px;
}

.accept-confirmation h2 { color:#21834d; }
.reject-confirmation h2 { color:#c73f48; }

.modal p {
    font-size:10px;
    color:#7c879b;
    margin:0 0 17px;
    line-height:1.5;
}

.report-summary {
    background:#f7f9fc;
    border-radius:7px;
    padding:12px;
    margin-bottom:16px;
    font-size:10px;
    color:#8190a5;
}

.report-summary strong {
    display:block;
    color:#29354a;
    margin-top:5px;
    font-size:11px;
}

.priority-option {
    display:flex;
    gap:10px;
    align-items:center;
    border:1px solid #e0e6f0;
    border-radius:8px;
    padding:12px;
    margin-bottom:8px;
    cursor:pointer;
}

.priority-option:has(input:checked) {
    border-color:#4b70f6;
    background:#f6f8ff;
}

.priority-option input { accent-color:#3563f5; }

.priority-option strong {
    display:block;
    font-size:11px;
}

.priority-option small {
    display:block;
    color:#8791a4;
    font-size:9px;
    margin-top:4px;
}

.modal-actions {
    display:flex;
    justify-content:flex-end;
    gap:8px;
    margin-top:16px;
}

.modal-label {
    font-size:10px;
    font-weight:600;
    display:block;
    margin-bottom:8px;
}

.modal textarea {
    width:100%;
    min-height:95px;
    border:1px solid #dfe5ef;
    border-radius:7px;
    padding:10px;
    font:inherit;
    font-size:11px;
    resize:vertical;
}

.muted {
    color:#8791a4;
    font-size:10px;
    margin-top:12px;
}

@media(max-width:850px) {
    .sidebar { width:190px; }
    .content { padding:22px 16px; }
    .columns { grid-template-columns:1fr; }
    .photo,.photo-placeholder { height:250px; }
}

@media(max-width:580px) {
    .sidebar { width:58px; padding:16px 7px; }
    .brand { padding:0 7px 25px; }

    .brand span:not(.brandmark),
    .switcher,
    .nav-label,
    .nav .navtext,
    .bottom,
    .profile div:not(.avatar) {
        display:none;
    }

    .nav a { justify-content:center; padding:13px 0; }
    .logout-form { width:100%; margin:10px 0 0; display:flex; justify-content:center; }
    .logout-button { width:42px; height:38px; padding:0; }
    .logout-button span { display:none; }
    .topbar { padding:0 14px; }
    .content { padding:20px 12px; }
    .title-row { flex-direction:column; }
    .role { display:none; }
    .actions { flex-wrap:wrap; }
}
</style>
</head>

<body>

@php
    $rawStatus = $report->status instanceof \App\Enums\ReportStatus
        ? $report->status->value
        : strtolower((string) $report->status);
    $status = $rawStatus === 'new' ? 'pending' : $rawStatus;

    $rejectionHistory = $report->statusHistories
        ->first(fn ($history) => $history->to_status === \App\Enums\ReportStatus::Rejected);

    $latestHistory = $report->statusHistories->sortByDesc('created_at')->first();

    $photoUrl = $report->photo_path
        ? \Illuminate\Support\Facades\Storage::url($report->photo_path)
        : null;
@endphp

<div class="app">

    <!-- SIDEBAR -->
    <aside class="sidebar">

        <div class="brand">
            <span class="brandmark">A</span>
            <span>AirIN</span>
        </div>

        <div class="switcher">
            ▣ &nbsp; AirIN Operations
            <small>Officer portal　⌄</small>
        </div>

        <div class="nav-label">MAIN MENU</div>

        <nav class="nav">
            <a href="{{ route('officer.dashboard') }}">
                <span class="icon">▦</span>
                <span class="navtext">Dashboard</span>
            </a>

            <a class="active" href="{{ route('officer.reports.index') }}">
                <span class="icon">▣</span>
                <span class="navtext">Verify Reports</span>
            </a>

            <a href="{{ route('officer.reports.index') }}">
                <span class="icon">⚒</span>
                <span class="navtext">Technician Assignments</span>
            </a>

            <a href="{{ route('officer.reports.index') }}">
                <span class="icon">◷</span>
                <span class="navtext">Report History</span>
            </a>

            <a href="{{ route('officer.reports.index') }}">
                <span class="icon">▤</span>
                <span class="navtext">Report Recap</span>
            </a>
        </nav>

        <div class="bottom">
            <a href="#">⚙　 Settings</a>
            <a href="#">ⓘ　 Help Center</a>
        </div>

        <div class="profile">
            <div class="avatar">
                {{ strtoupper(substr(auth()->user()->name ?? 'O', 0, 2)) }}
            </div>
            <div class="profile-info">
                <strong>{{ auth()->user()->name ?? 'Officer' }}</strong>
                <small>Officer</small>
            </div>
            @auth
            <form method="POST" action="{{ route('logout') }}" class="logout-form">
                @csrf
                <button type="submit" class="logout-button" title="Logout" aria-label="Logout">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M10 17l5-5-5-5"/><path d="M15 12H3"/><path d="M12 3h5a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-5"/>
                    </svg>
                    <span>Logout</span>
                </button>
            </form>
            @endauth
        </div>

    </aside>

    <!-- MAIN -->
    <main class="main">

        <header class="topbar">
            <div class="crumb">
                ▣ &nbsp; AirIN &nbsp;›&nbsp;
                <a href="{{ route('officer.reports.index') }}"
                   style="color:inherit;text-decoration:none">
                    Verify Reports
                </a>
            </div>

            <div class="topright">
                <span class="role">Officer</span>
                <span style="color:#7f8aa0">♧</span>
                <span class="avatar">
                    {{ strtoupper(substr(auth()->user()->name ?? 'O', 0, 2)) }}
                </span>
            </div>
        </header>

        <div class="content">

            <a class="back" href="{{ route('officer.reports.index') }}">
                ← &nbsp; Back to report queue
            </a>

            <!-- REPORT HEADING -->
            <div class="title-row">
                <div>
                    <h1>Report Details</h1>

                    <div class="subtitle">
                        {{ $report->ticket_number }}
                        · Received on {{ $report->created_at?->format('d F Y, H:i') }} WIB
                    </div>
                </div>

                <span class="pill {{ $status }}">
                    @if($status === 'pending')
                        ● Not yet verified
                    @else
                        {{ ucfirst(str_replace('_', ' ', $status)) }}
                        @if($report->priority)
                            · {{ ucfirst($report->priority) }} priority
                        @endif
                    @endif
                </span>
            </div>

            <!-- NOTIFICATIONS -->
            @if(session('success'))
                <div class="notice success">
                    ✓ &nbsp; {{ session('success') }}
                </div>
            @endif

            @if(session('error'))
                <div class="notice error">
                    {{ session('error') }}
                </div>
            @endif

            @if($errors->any())
                <div class="validation-errors">
                    Please check the following errors:
                    <ul>
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="columns">

                <!-- LEFT COLUMN -->
                <section>

                    <!-- PHOTO -->
                    <div class="card">
                        <div class="card-head">
                            Report Photo
                            <small>{{ $photoUrl ? 'Photo attached' : 'No photo attached' }}</small>
                        </div>

                        @if($photoUrl)
                            <img
                                class="photo"
                                src="{{ $photoUrl }}"
                                alt="Photo attached to report"
                            >
                        @else
                            <div class="photo-placeholder">
                                <span style="font-size:28px">▧</span>
                                No photo attached to this report
                            </div>
                        @endif

                        <div class="photo-caption">
                            ▧ &nbsp; Report photo
                        </div>
                    </div>

                    <!-- DESCRIPTION -->
                    <div class="card">
                        <div class="description">

                            <h2>Report Description</h2>

                            <p>{{ $report->description }}</p>

                            <div class="address">
                                <span style="color:#4b74ff">♧</span>

                                <div>
                                    <strong>{{ $report->address }}</strong>

                                    <small>
                                        {{ $report->region?->name ?? 'Region not specified' }}
                                    </small>
                                </div>
                            </div>

                        </div>
                    </div>

                </section>

                <!-- RIGHT COLUMN -->
                <aside>

                    <!-- REPORT INFORMATION -->
                    <div class="card">

                        <div class="card-head">
                            Report Information
                        </div>

                        <div class="info">

                            <div class="row">
                                <span>Ticket Number</span>
                                <strong>{{ $report->ticket_number }}</strong>
                            </div>

                            <div class="row">
                                <span>Category</span>
                                <strong>{{ $report->category?->name ?? '-' }}</strong>
                            </div>

                            <div class="row">
                                <span>Region</span>
                                <strong>{{ $report->region?->name ?? '-' }}</strong>
                            </div>

                            <div class="row">
                                <span>Reported by</span>
                                <strong>{{ $report->resident?->name ?? 'Unknown resident' }}</strong>
                            </div>

                            <div class="row">
                                <span>Received at</span>
                                <strong>
                                    {{ $report->created_at?->format('d M Y · H:i') }}
                                </strong>
                            </div>

                            @if($report->priority)
                                <div class="row">
                                    <span>Priority</span>
                                    <strong>{{ ucfirst($report->priority) }}</strong>
                                </div>
                            @endif

                            @if($rejectionHistory)
                                <div class="row">
                                    <span>Rejection reason</span>
                                    <strong>{{ $rejectionHistory->note }}</strong>
                                </div>
                            @endif

                        </div>

                        <!-- STATUS HISTORY -->
                        <div class="timeline">

                            <div class="timeline-line">
                                <span class="check">⊙</span>

                                <div>
                                    <strong>Report submitted</strong>
                                    <small>
                                        {{ $report->created_at?->format('d M Y · H:i') }}
                                    </small>
                                </div>
                            </div>

                            @foreach($report->statusHistories->sortBy('created_at') as $history)
                                <div class="timeline-line">
                                    <span class="check">✓</span>

                                    <div>
                                        <strong>
                                            {{ ucfirst(str_replace('_', ' ', $history->to_status->value)) }}
                                        </strong>

                                        <small>
                                            By {{ $history->changedBy?->name ?? 'Officer' }}
                                            · {{ $history->created_at?->format('d M Y · H:i') }}

                                            @if($history->note)
                                                <br>{{ $history->note }}
                                            @endif
                                        </small>
                                    </div>
                                </div>
                            @endforeach

                        </div>

                    </div>

                    <!-- VERIFICATION ACTIONS -->
                    <div class="card">

                        <div class="card-head">
                            Verify Reports
                        </div>

                        <div class="verify-copy">

                            @if($status === 'pending')
                                Check the photo, location, and description.
                                Accept with a priority or reject with a reason.

                            @elseif($status === 'reopened')
                                The resident reported that the problem is not resolved.
                                Review the report again and accept or reject it.

                            @elseif($status === 'accepted')
                                This report was accepted with
                                {{ ucfirst($report->priority ?? 'unassigned') }} priority.
                                It can now proceed to follow-up.

                            @elseif($status === 'rejected')
                                This report was rejected.
                                The reason has been recorded.

                            @else
                                This report has already been processed.
                            @endif

                        </div>

                        @if($report->canBeVerified())

                            <div class="actions">
                                <button
                                    type="button"
                                    class="btn primary"
                                    onclick="openModal('accept-modal')"
                                >
                                    ✓ &nbsp; Accept report
                                </button>

                                <button
                                    type="button"
                                    class="btn secondary danger"
                                    onclick="openModal('reject-modal')"
                                >
                                    × &nbsp; Reject
                                </button>
                            </div>

                        @else

                            <div class="actions">
                                <a
                                    class="btn primary"
                                    href="{{ route('officer.reports.index') }}"
                                >
                                    ← &nbsp; Back to report queue
                                </a>
                            </div>

                        @endif

                    </div>

                </aside>

            </div>

        </div>
    </main>
</div>

<!-- ACCEPT MODAL -->
<div
    class="modal-backdrop"
    id="accept-modal"
    role="dialog"
    aria-modal="true"
    aria-labelledby="accept-title"
>
    <div class="modal">

        <h2 id="accept-title">Choose Report Priority</h2>

        <p>
            Select a priority before confirming acceptance.
        </p>

        <div class="report-summary">
            {{ $report->ticket_number }}
            · {{ $report->region?->name ?? '-' }}

            <strong>
                {{ \Illuminate\Support\Str::limit($report->description, 100) }}
            </strong>
        </div>

        <form
            id="accept-report-form"
            data-verification-action
            method="POST"
            action="{{ route('officer.reports.accept', $report) }}"
        >
            @csrf

            <label class="priority-option">
                <input type="radio" name="priority" value="urgent" required>

                <span>
                    <strong>Urgent</strong>
                    <small>Requires immediate attention and action.</small>
                </span>
            </label>

            <label class="priority-option">
                <input type="radio" name="priority" value="high" required>

                <span>
                    <strong>High</strong>
                    <small>Widespread impact or immediate action required.</small>
                </span>
            </label>

            <label class="priority-option">
                <input type="radio" name="priority" value="medium" required>

                <span>
                    <strong>Medium</strong>
                    <small>Service disruption, but the situation is manageable.</small>
                </span>
            </label>

            <label class="priority-option">
                <input type="radio" name="priority" value="low" required>

                <span>
                    <strong>Low</strong>
                    <small>Minor issue with no direct impact on service.</small>
                </span>
            </label>

            <div class="muted">
                ⓘ &nbsp; Select a priority before confirming acceptance.
            </div>

            <div class="modal-actions">

                <button
                    type="button"
                    class="btn secondary"
                    onclick="closeModals()"
                >
                    Cancel
                </button>

                <button
                    class="btn primary"
                    type="button"
                    onclick="openConfirmation('accept-report-form', 'accept-confirmation-modal')"
                >
                    Accept Report
                </button>

            </div>
        </form>

    </div>

    <div
        class="modal-backdrop accept-confirmation"
        id="accept-confirmation-modal"
        role="dialog"
        aria-modal="true"
        aria-labelledby="accept-confirmation-title"
    >
        <div class="modal">
            <h2 id="accept-confirmation-title">Confirm Report Acceptance</h2>
            <p>Are you sure you want to accept this report? The report will be marked as Accepted and assigned the selected priority.</p>
            <div class="modal-actions">
                <button type="button" class="btn secondary" onclick="closeModal('accept-confirmation-modal')">Cancel</button>
                <button type="submit" form="accept-report-form" class="btn primary">Yes, Accept Report</button>
            </div>
        </div>
    </div>
</div>

<!-- REJECT MODAL -->
<div
    class="modal-backdrop"
    id="reject-modal"
    role="dialog"
    aria-modal="true"
    aria-labelledby="reject-title"
>
    <div class="modal">

        <h2 id="reject-title">Enter Rejection Reason</h2>

        <p>
            Provide the reason for rejecting this report.
        </p>

        <div class="report-summary">
            {{ $report->ticket_number }}

            <strong>
                {{ \Illuminate\Support\Str::limit($report->description, 100) }}
            </strong>
        </div>

        <form
            id="reject-report-form"
            data-verification-action
            method="POST"
            action="{{ route('officer.reports.reject', $report) }}"
        >
            @csrf

            <label class="modal-label" for="reason">
                Reason for rejection *
            </label>

            <textarea
                id="reason"
                name="rejection_reason"
                required
                minlength="5"
                maxlength="255"
                placeholder="Explain why this report cannot be accepted..."
            ></textarea>

            <div class="modal-actions">

                <button
                    type="button"
                    class="btn secondary"
                    onclick="closeModals()"
                >
                    Cancel
                </button>

                <button
                    class="btn primary"
                    type="button"
                    style="background:#d94e58"
                    onclick="openConfirmation('reject-report-form', 'reject-confirmation-modal')"
                >
                    Reject Report
                </button>

            </div>
        </form>

    </div>

    <div
        class="modal-backdrop reject-confirmation"
        id="reject-confirmation-modal"
        role="dialog"
        aria-modal="true"
        aria-labelledby="reject-confirmation-title"
    >
        <div class="modal">
            <h2 id="reject-confirmation-title">Confirm Report Rejection</h2>
            <p>Are you sure you want to reject this report? This action will change the report status to Rejected. Please make sure the rejection reason is correct.</p>
            <div class="modal-actions">
                <button type="button" class="btn secondary" onclick="closeModal('reject-confirmation-modal')">Cancel</button>
                <button type="submit" form="reject-report-form" class="btn primary" style="background:#d94e58">Yes, Reject Report</button>
            </div>
        </div>
    </div>
</div>

<script>
function openModal(id) {
    document.getElementById(id).classList.add('open');
}

function closeModals() {
    document.querySelectorAll('.modal-backdrop').forEach(modal => {
        modal.classList.remove('open');
    });
}

function closeModal(id) {
    document.getElementById(id)?.classList.remove('open');
}

function openConfirmation(formId, modalId) {
    const form = document.getElementById(formId);

    if (form && form.reportValidity()) {
        openModal(modalId);
    }
}

document.querySelectorAll('form[data-verification-action]').forEach(form => {
    form.addEventListener('submit', event => {
        if (form.dataset.submitting === 'true') {
            event.preventDefault();
            return;
        }

        form.dataset.submitting = 'true';
        document.querySelectorAll(`button[type="submit"][form="${form.id}"], #${form.id} button[type="submit"]`).forEach(button => {
            button.disabled = true;
        });
    });
});

document.querySelectorAll('.modal-backdrop').forEach(modal => {
    modal.addEventListener('click', event => {
        if (event.target === modal) {
            closeModals();
        }
    });
});

document.addEventListener('keydown', event => {
    if (event.key === 'Escape') {
        closeModals();
    }
});
</script>

</body>
</html>
