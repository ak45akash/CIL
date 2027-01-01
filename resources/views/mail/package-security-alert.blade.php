Hello {{ $superAdmin->name }},

The package security check on cilindia.in ({{ $checkedAt->format('d M Y, g:i A') }}) found {{ count($advisories) }} security {{ count($advisories) === 1 ? 'issue' : 'issues' }} affecting packages the website is currently running:

@foreach ($advisories as $advisory)
- {{ $advisory['package'] }} {{ $advisory['current'] }}@if (!empty($advisory['severity'])) ({{ ucfirst($advisory['severity']) }} severity)@endif
  {{ $advisory['title'] }}
@if (!empty($advisory['cve']))  {{ $advisory['cve'] }}
@endif
@if (!empty($advisory['latest']))  Latest version: {{ $advisory['latest'] }}
@endif
@if (!empty($advisory['link']))  {{ $advisory['link'] }}
@endif

@endforeach
Nothing has been updated automatically. Please review and update after testing. The full package list is on the System Health page:
https://cilindia.in/admin/health

CIL India
https://cilindia.in
