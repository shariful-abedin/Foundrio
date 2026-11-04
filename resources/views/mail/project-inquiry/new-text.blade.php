{{-- Plain-text part of the email: it is never rendered as HTML, so values are printed unescaped. --}}
Hello Foundrio Team,

A new project request has been submitted through your website.

Please review the project details and contact the client as soon as possible.

@foreach ($details as $label => $value)
{!! $label !!}: {!! $value !!}
@endforeach

Project Description:
{!! $inquiry->message !!}

Review this inquiry in the admin panel:
{!! $reviewUrl !!}

Reply to this email to answer {!! $inquiry->name !!} directly.
