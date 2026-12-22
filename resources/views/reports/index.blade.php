
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Verify Reports · AirIN</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<style>
:root {
    --navy: #11182b;
    --blue: #3563f5;
    --bg: #f5f7fb;
    --ink: #182235;
    --muted: #7c879b;
    --line: #e8edf5;
    --white: #fff;
}

* { box-sizing: border-box; }

body {
    margin: 0;
    font-family: Inter, system-ui, sans-serif;
    color: var(--ink);
    background: var(--bg);
    font-size: 13px;
}

.app {
    display: flex;
    min-height: 100vh;
}

/* SIDEBAR */
.sidebar {
    width: 232px;
    background: var(--navy);
    color: #c5ccdc;
    display: flex;
    flex-direction: column;
    padding: 22px 14px 16px;
    flex-shrink: 0;
}

.brand {
    display: flex;
    align-items: center;
    gap: 10px;
    color: #fff;
    font-size: 17px;
    font-weight: 800;
    padding: 0 8px 28px;
}

.brandmark {
    width: 30px;
    height: 30px;
    border-radius: 9px;
    background: #3d75ff;
    display: grid;
    place-items: center;
    font-weight: 800;
}

.switcher {
    border: 1px solid #29334b;
    border-radius: 9px;
    padding: 12px;
    font-size: 11px;
    color: #fff;
    margin-bottom: 26px;
}

.switcher small {
    display: block;
    color: #8c97ae;
    margin-top: 4px;
}

.nav-label {
    font-size: 9px;
    color: #7e8aa4;
    letter-spacing: 1px;
    padding: 0 10px 10px;
}

.nav a {
    display: flex;
    align-items: center;
    gap: 11px;
    padding: 12px 11px;
    border-radius: 7px;
    text-decoration: none;
    color: #aab4c8;
    margin-bottom: 4px;
    font-size: 12px;
}

.nav a .icon {
    width: 16px;
    text-align: center;
    font-size: 15px;
}

.nav a.active {
    background: #315ef2;
    color: #fff;
    font-weight: 600;
}

.badge {
    margin-left: auto;
    background: #244bd0;
    padding: 2px 6px;
    border-radius: 8px;
    font-size: 10px;
}

.sidebar-bottom { margin-top: auto; }

.sidebar-bottom a {
    display: block;
    padding: 10px;
    color: #aab4c8;
    text-decoration: none;
    font-size: 11px;
}

.profile {
    border-top: 1px solid #29334b;
    margin-top: 14px;
    padding: 18px 7px 0;
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
}

.profile-info { min-width: 0; flex: 1; }
.logout-form { width: calc(100% - 40px); margin: 8px 0 0 40px; }
.logout-button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    width: 100%;
    padding: 8px 10px;
    border: 1px solid #29334b;
    border-radius: 7px;
    background: #131d3b;
    color: #c5ccdc;
    font: inherit;
    font-size: 11px;
    font-weight: 600;
    cursor: pointer;
    transition: background .15s, border-color .15s, color .15s;
}
.logout-button:hover { border-color: #46536e; background: #1e2a49; color: #fff; }
.logout-button:focus-visible { outline: 2px solid #60a5fa; outline-offset: 2px; }
.logout-button svg { width: 15px; height: 15px; flex-shrink: 0; }

.avatar {
    width: 30px;
    height: 30px;
    border-radius: 50%;
    background: #35415c;
    color: #fff;
    display: grid;
    place-items: center;
    font-size: 10px;
    font-weight: 700;
}

.profile strong {
    display: block;
    color: #fff;
    font-size: 11px;
}

.profile small {
    display: block;
    color: #8b96ab;
    font-size: 10px;
    margin-top: 3px;
}

/* MAIN CONTENT */
.main {
    flex: 1;
    min-width: 0;
}

.topbar {
    height: 58px;
    background: #fff;
    border-bottom: 1px solid var(--line);
    display: flex;
    align-items: center;
    padding: 0 28px;
    justify-content: space-between;
}

.crumb {
    font-size: 11px;
    color: #8993a6;
}

.crumb b {
    color: #28354a;
    font-weight: 600;
}

.topright {
    display: flex;
    align-items: center;
    gap: 18px;
}

.role {
    font-size: 10px;
    color: #4166de;
    background: #eef2ff;
    border-radius: 15px;
    padding: 6px 11px;
}

.bell {
    font-size: 17px;
    color: #7f8aa0;
}

.userdot {
    border: 1px solid var(--line);
    border-radius: 50%;
    width: 28px;
    height: 28px;
    display: grid;
    place-items: center;
    font-size: 10px;
    color: #66738b;
}

.content {
    max-width: 1300px;
    padding: 30px 30px 45px;
    margin: auto;
}

/* PAGE HEADING */
.heading {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 22px;
}

.heading h1 {
    font-size: 23px;
    letter-spacing: -.7px;
    margin: 0 0 7px;
    font-weight: 750;
}

.heading p {
    margin: 0;
    color: #7d8799;
    font-size: 12px;
}

.refresh {
    background: #fff;
    border: 1px solid #dfe5ef;
    padding: 10px 13px;
    border-radius: 7px;
    color: #44516a;
    font-size: 11px;
    text-decoration: none;
}

/* STATISTICS */
.stats {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 12px;
    margin-bottom: 15px;
}

.stat {
    background: #fff;
    border: 1px solid var(--line);
    border-radius: 10px;
    padding: 17px 18px;
    min-height: 106px;
}

.stat-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    color: #7c8799;
    font-size: 10px;
}

.stat-icon {
    width: 24px;
    height: 24px;
    border-radius: 7px;
    background: #fff4e6;
    color: #e89c35;
    display: grid;
    place-items: center;
}

.stat:nth-child(2) .stat-icon {
    background: #edf3ff;
    color: #4776ff;
}

.stat:nth-child(3) .stat-icon {
    background: #edf5ff;
    color: #4279ff;
}

.stat strong {
    font-size: 24px;
    display: block;
    margin: 7px 0 5px;
    letter-spacing: -.6px;
}

.stat small {
    font-size: 10px;
    color: #8b95a6;
}

/* FILTERS */
.filters {
    display: grid;
    grid-template-columns: 1fr 1fr 1.5fr auto auto;
    gap: 10px;
    align-items: end;
    background: #fff;
    border: 1px solid var(--line);
    border-radius: 10px;
    padding: 15px;
    margin-bottom: 15px;
}

.field label {
    display: block;
    font-size: 10px;
    font-weight: 600;
    margin: 0 0 8px;
}

.field select,
.field input {
    width: 100%;
    height: 37px;
    border: 1px solid #dfe5ef;
    border-radius: 7px;
    background: #fff;
    color: #47536a;
    padding: 0 11px;
    font: inherit;
    font-size: 11px;
}

/* BUTTONS */
.btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
    border: 0;
    border-radius: 7px;
    padding: 11px 15px;
    font: inherit;
    font-size: 11px;
    font-weight: 600;
    text-decoration: none;
    cursor: pointer;
    white-space: nowrap;
}

.btn-primary {
    background: var(--blue);
    color: white;
}

.btn-plain {
    color: #4a67db;
    background: transparent;
    padding-inline: 10px;
}

/* REPORT TABLE */
.table-card {
    background: #fff;
    border: 1px solid var(--line);
    border-radius: 10px;
    overflow: hidden;
}

.table-head {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 17px 17px 13px;
}

.table-head strong { font-size: 12px; }

.count {
    font-size: 10px;
    background: #eef2ff;
    color: #4167ed;
    padding: 4px 7px;
    border-radius: 9px;
    margin-left: 5px;
}

.table-head small {
    color: #8b95a6;
    font-size: 10px;
}

table {
    border-collapse: collapse;
    width: 100%;
    text-align: left;
}

thead { background: #fbfcfe; }

th {
    font-size: 9px;
    font-weight: 600;
    color: #78849a;
    padding: 11px 15px;
    border-top: 1px solid #f0f2f7;
    border-bottom: 1px solid #f0f2f7;
}

td {
    padding: 12px 15px;
    border-bottom: 1px solid #edf0f6;
    font-size: 10px;
    color: #5c687d;
}

tbody tr:last-child td { border-bottom: 0; }

.report-title {
    font-size: 10px;
    font-weight: 700;
    color: #202c41;
    display: block;
    margin-bottom: 4px;
}

.report-sub {
    font-size: 9px;
    color: #8993a5;
}

.status {
    display: inline-block;
    border-radius: 12px;
    background: #fff4df;
    color: #c58420;
    font-size: 9px;
    font-weight: 600;
    padding: 5px 8px;
}

.status.pending {
    background: #fff4df;
    color: #c58420;
}

.status.accepted {
    background: #e8f8ef;
    color: #238b55;
}

.status.rejected {
    background: #fff0f0;
    color: #d34848;
}

.details-link {
    color: #3865f5;
    text-decoration: none;
    font-size: 10px;
    font-weight: 600;
    white-space: nowrap;
}

.table-foot {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 13px 16px;
    border-top: 1px solid #edf0f6;
    color: #8993a5;
    font-size: 10px;
}

/* NUMBERED PAGINATION */
.pagination {
    display: flex;
    gap: 8px;
    align-items: center;
}

.pagination a,
.pagination span {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 28px;
    height: 28px;
    padding: 6px 9px;
    text-decoration: none;
    color: #6e7b90;
    border-radius: 5px;
    font-size: 11px;
}

.pagination a:hover {
    background: #f1f4fb;
    color: #3563f5;
}

.pagination .current {
    background: #edf2ff;
    color: #3563f5;
    font-weight: 600;
}

.pagination .disabled {
    color: #c5ccda;
    cursor: not-allowed;
}

.empty {
    padding: 35px;
    text-align: center;
    color: #8a95a8;
}

/* RESPONSIVE DESIGN */
@media(max-width: 1100px) {
    .filters {
        grid-template-columns: 1fr 1fr;
    }
}

@media(max-width: 850px) {
    .sidebar { width: 190px; }

    .content { padding: 22px 16px; }

    .stats { grid-template-columns: 1fr; }

    .table-card { overflow-x: auto; }

    table { min-width: 760px; }
}

@media(max-width: 580px) {
    .sidebar {
        width: 58px;
        padding: 16px 7px;
    }

    .brand { padding: 0 7px 25px; }

    .brand span:not(.brandmark),
    .switcher,
    .nav-label,
    .nav a .navtext,
    .badge,
    .sidebar-bottom,
    .profile div:not(.avatar) {
        display: none;
    }

    .nav a {
        justify-content: center;
        padding: 13px 0;
    }

    .logout-form { width: 100%; margin: 10px 0 0; display: flex; justify-content: center; }
    .logout-button { width: 42px; height: 38px; padding: 0; }
    .logout-button span { display: none; }

    .main { min-width: 0; }

    .topbar { padding: 0 14px; }

    .content { padding: 20px 12px; }

    .heading h1 { font-size: 20px; }

    .stats { gap: 8px; }

    .filters { grid-template-columns: 1fr; }

    .heading { gap: 10px; }

    .role { display: none; }
}
</style>
</head>

<body>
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
            <a href="{{ route('officer.reports.index') }}">
                <span class="icon">▦</span>
                <span class="navtext">Dashboard</span>
            </a>

            <a class="active" href="{{ route('officer.reports.index') }}">
                <span class="icon">▣</span>
                <span class="navtext">Verify Reports</span>
                <span class="badge">{{ $pendingCount }}</span>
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

        <div class="sidebar-bottom">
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

        <!-- TOPBAR -->
        <header class="topbar">
            <div class="crumb">
                ▣ &nbsp; AirIN &nbsp;›&nbsp; <b>Verify Reports</b>
            </div>

            <div class="topright">
                <span class="role">Officer</span>
                <span class="bell">♧</span>
                <span class="userdot">
                    {{ strtoupper(substr(auth()->user()->name ?? 'O', 0, 2)) }}
                </span>
            </div>
        </header>

        <!-- CONTENT -->
        <div class="content">

            <!-- HEADING -->
            <div class="heading">
                <div>
                    <h1>Verify Reports</h1>
                    <p>Review resident reports and determine the appropriate next steps.</p>
                </div>

                <a class="refresh" href="{{ route('officer.reports.index') }}">
                    ⟳ &nbsp; Refresh
                </a>
            </div>

            <!-- STATISTICS -->
            <div class="stats">

                <div class="stat">
                    <div class="stat-top">
                        Pending verification
                        <span class="stat-icon">◷</span>
                    </div>
                    <strong>{{ $pendingCount }}</strong>
                    <small>Reports awaiting verification</small>
                </div>

                <div class="stat">
                    <div class="stat-top">
                        Received today
                        <span class="stat-icon">▱</span>
                    </div>
                    <strong>{{ $todayCount }}</strong>
                    <small>{{ now()->format('d F Y') }}</small>
                </div>

                <div class="stat">
                    <div class="stat-top">
                        Total reports
                        <span class="stat-icon">♧</span>
                    </div>
                    <strong>{{ $totalCount }}</strong>
                    <small>All submitted reports</small>
                </div>

            </div>

            <!-- FILTERS -->
            <form class="filters" method="GET" action="{{ route('officer.reports.index') }}">

                <div class="field">
                    <label>Region</label>
                    <select name="region_id">
                        <option value="">All regions</option>

                        @foreach($regions as $region)
                            <option value="{{ $region->id }}"
                                @selected((string) request('region_id') === (string) $region->id)>
                                {{ $region->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="field">
                    <label>Category</label>
                    <select name="category_id">
                        <option value="">All categories</option>

                        @foreach($categories as $category)
                            <option value="{{ $category->id }}"
                                @selected((string) request('category_id') === (string) $category->id)>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="field">
                    <label>Search reports</label>
                    <input
                        type="text"
                        name="q"
                        placeholder="Ticket number, description, or resident..."
                        value="{{ request('q') }}"
                    >
                </div>

                <button class="btn btn-primary" type="submit">
                    ☷ &nbsp; Apply filters
                </button>

                <a class="btn btn-plain" href="{{ route('officer.reports.index') }}">
                    Reset
                </a>

            </form>

            <!-- REPORT TABLE -->
            <div class="table-card">

                <div class="table-head">
                    <strong>
                        Reports
                        <span class="count">{{ $reports->total() }}</span>
                    </strong>

                    <small>Sort: newest first</small>
                </div>

                <table>
                    <thead>
                        <tr>
                            <th>REPORT</th>
                            <th>CATEGORY</th>
                            <th>REGION</th>
                            <th>DATE RECEIVED</th>
                            <th>STATUS</th>
                            <th>ACTION</th>
                        </tr>
                    </thead>

                    <tbody>

                        @forelse($reports as $report)

                            <tr>
                                <td>
                                    <span class="report-title">
                                        {{ \Illuminate\Support\Str::limit($report->description, 60) }}
                                    </span>

                                    <span class="report-sub">
                                        {{ $report->ticket_number }} ·
                                        {{ $report->resident?->name ?? 'Unknown resident' }}
                                    </span>
                                </td>

                                <td>{{ $report->category?->name ?? '-' }}</td>

                                <td>{{ $report->region?->name ?? '-' }}</td>

                                <td>
                                    {{ $report->created_at?->format('d M Y') }}
                                    <br>
                                    <span class="report-sub">
                                        {{ $report->created_at?->format('H:i') }} WIB
                                    </span>
                                </td>

                                <td>
                                    <span class="status {{ $report->status->value }}">
                                        {{ ucfirst(str_replace('_', ' ', $report->status->value)) }}
                                    </span>
                                </td>

                                <td>
                                    <a class="details-link"
                                       href="{{ route('officer.reports.show', $report) }}">
                                        View details →
                                    </a>
                                </td>
                            </tr>

                        @empty

                            <tr>
                                <td colspan="6" class="empty">
                                    No reports found matching your filters.
                                </td>
                            </tr>

                        @endforelse

                    </tbody>
                </table>

                <!-- PAGINATION -->
                <div class="table-foot">

                    <span>
                        Showing {{ $reports->firstItem() ?? 0 }}–{{ $reports->lastItem() ?? 0 }}
                        of {{ $reports->total() }} reports
                    </span>

                    <div class="pagination">

                        @if ($reports->onFirstPage())
                            <span class="disabled">‹</span>
                        @else
                            <a href="{{ $reports->previousPageUrl() }}">‹</a>
                        @endif

                        @if ($reports->lastPage() > 1)
                            @foreach ($reports->getUrlRange(1, $reports->lastPage()) as $page => $url)

                                @if ($page == $reports->currentPage())
                                    <span class="current">{{ $page }}</span>
                                @else
                                    <a href="{{ $url }}">{{ $page }}</a>
                                @endif

                            @endforeach
                        @endif

                        @if ($reports->hasMorePages())
                            <a href="{{ $reports->nextPageUrl() }}">›</a>
                        @else
                            <span class="disabled">›</span>
                        @endif

                    </div>

                </div>

            </div>

        </div>
    </main>
</div>
</body>
</html>
