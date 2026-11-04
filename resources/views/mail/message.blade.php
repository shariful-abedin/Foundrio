{{-- An App\Services\Email\EmailMessage, rendered by App\Services\Email\EmailAdapter. --}}
@extends('mail.layout')

@php
    $paragraph = 'margin:0 0 18px;font-family:Inter, Segoe UI, Helvetica, Arial, sans-serif;font-size:15px;line-height:1.7;color:#22252a;';
@endphp

@section('title', $subject)
@section('preheader', $introLines[0] ?? $heading)
@section('eyebrow', 'Account security')
@section('heading', $heading)

@section('content')
    @foreach ($introLines as $line)
        <p style="{{ $paragraph }}">{{ $line }}</p>
    @endforeach

    @if ($code !== null)
        <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:8px 0 26px;">
            <tr>
                <td style="padding:18px 28px;background-color:#f5f3ef;border:1px solid #e1dcd2;border-top:3px solid #b8996a;font-family:Consolas, Menlo, Courier New, monospace;font-size:32px;font-weight:700;letter-spacing:0.4em;color:#0c0d0e;">{{ $code }}</td>
            </tr>
        </table>
    @endif

    @foreach ($outroLines as $line)
        <p style="{{ $paragraph }}">{{ $line }}</p>
    @endforeach

    <p style="{{ $paragraph }}margin:30px 0 0;">Regards,<br><strong style="color:#0c0d0e;">{{ config('site.name') }} Team</strong></p>
@endsection

@section('footer_note', 'You are receiving this email because someone asked for a verification code for this address on the '.config('site.name').' website.')
