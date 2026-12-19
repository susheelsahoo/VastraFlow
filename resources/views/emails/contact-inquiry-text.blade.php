@if ($customerCopy)
Thank you for contacting Gurniwaz Boutique, {{ $inquiry->name }}.

We received your inquiry and will get back to you as soon as we can.
@else
New contact inquiry from the Gurniwaz Boutique website.
@endif

Inquiry details
---------------
Name: {{ $inquiry->name }}
Email: {{ $inquiry->email }}
Phone / WhatsApp: {{ $inquiry->phone }}

Message:
{{ $inquiry->message }}

@unless ($customerCopy)
Inquiry #{{ $inquiry->id }} · Received {{ $inquiry->created_at->format('d M Y, h:i A') }}
Reply to the customer at {{ $inquiry->email }}.
@endunless

Gurniwaz Boutique · info@gurniwaz.in
