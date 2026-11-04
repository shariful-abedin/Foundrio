{{-- Plain-text part of the email: it is never rendered as HTML, so values are printed unescaped. --}}
{!! $heading !!}

@foreach ($introLines as $line)
{!! $line !!}

@endforeach
@if ($code !== null)
{!! $code !!}

@endif
@foreach ($outroLines as $line)
{!! $line !!}

@endforeach
Regards,
{!! config('site.name') !!} Team
