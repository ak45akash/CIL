Hello,

This is a reminder that a lead follow-up is due now for {{ $subFirm->label() }}.

Sub-firm: {{ $subFirm->label() }}
Firm: {{ $lead->firm_name }}
Phone: {{ $lead->phone }}
@if ($lead->email)
Email: {{ $lead->email }}
@endif
@if ($lead->city || $lead->state)
Location: {{ collect([$lead->city, $lead->state])->filter()->join(', ') }}
@endif
Follow-up time: {{ $followUpAt?->format('d M Y, h:i A') }}
@if ($lastComment)

Last comment for {{ $subFirm->label() }} ({{ $lastComment->author?->name ?? 'Removed staff' }}, {{ $lastComment->created_at->format('d M Y, h:i A') }}):
{{ $lastComment->body }}
@endif

Open the lead: {{ $url }}

— CIL India admin panel
