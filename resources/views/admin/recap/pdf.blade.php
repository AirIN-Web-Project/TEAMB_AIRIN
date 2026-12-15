<!doctype html>
<html><head><meta charset="utf-8"><style>
body{font-family:DejaVu Sans,sans-serif;font-size:9px;color:#172033}h1{font-size:19px;margin:0 0 8px}.meta{color:#475569;margin:4px 0}.cards{margin:12px 0;border-collapse:separate;border-spacing:5px}.cards td{background:#edf3fa;border:0;padding:8px}.cards strong{display:block;font-size:14px;margin-top:4px}table.records{width:100%;border-collapse:collapse;margin-top:12px}th,td{border:1px solid #ccd3dd;padding:6px;text-align:left}th{background:#eaf0f7}
</style></head><body>
<h1>AirIN Periodic Report Recap</h1>
<p class="meta"><strong>Reporting period:</strong> {{ $filterLabels['period'] }}</p>
<p class="meta"><strong>Region:</strong> {{ $filterLabels['region'] }} &nbsp; <strong>Category:</strong> {{ $filterLabels['category'] }} &nbsp; <strong>Status:</strong> {{ $filterLabels['status'] }}</p>
<p class="meta">Generated {{ now()->format('d M Y H:i') }}</p>
<table class="cards"><tr><td>Filtered reports<strong>{{ $summary['total'] }}</strong></td>@foreach(\App\Enums\ReportStatus::cases() as $status)<td>{{ $status->label() }}<strong>{{ $summary['statuses'][$status->value] ?? 0 }}</strong></td>@endforeach</tr></table>
<table class="records"><thead><tr><th>Ticket</th><th>Title</th><th>Reported date</th><th>Region</th><th>Category</th><th>Location</th><th>Status</th></tr></thead><tbody>
@forelse($reports as $report)<tr><td>{{ $report->ticket_number }}</td><td>{{ $report->title ?: '—' }}</td><td>{{ $report->created_at?->format('d M Y H:i') }}</td><td>{{ $report->region?->name ?: '—' }}</td><td>{{ $report->category?->name ?: '—' }}</td><td>{{ $report->detailed_address ?: $report->address ?: '—' }}</td><td>{{ $report->status instanceof \App\Enums\ReportStatus ? $report->status->label() : $report->status }}</td></tr>@empty<tr><td colspan="7">No reports match the selected filters.</td></tr>@endforelse
</tbody></table></body></html>
