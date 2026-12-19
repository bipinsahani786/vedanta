Hello {{ $user->name }},

Action Required: {{ $reason }}

Please complete your pending step on Vedanta Placement Agency using the link below:
{{ $actionUrl }}

Thank you,
Vedanta Placement Agency
@if(!empty($unsubscribeUrl))

---
Unsubscribe from bulk reminder emails: {{ $unsubscribeUrl }}
@endif
