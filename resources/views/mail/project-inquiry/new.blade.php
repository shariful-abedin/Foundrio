@extends('mail.layout')

@php
    $paragraph = 'margin:0 0 18px;font-family:Inter, Segoe UI, Helvetica, Arial, sans-serif;font-size:15px;line-height:1.7;color:#22252a;';
@endphp

@section('title', 'New project submission')
@section('preheader', $inquiry->name.' submitted a new project request: '.$inquiry->subject)
@section('eyebrow', 'New project submission · '.$inquiry->reference())
@section('heading', $inquiry->subject)

@section('content')
    <p style="{{ $paragraph }}">Hello Foundrio Team,</p>
    <p style="{{ $paragraph }}">A new project request has been submitted through your website.</p>
    <p style="{{ $paragraph }}margin-bottom:22px;">Please review the project details and contact the client as soon as possible.</p>

    @include('mail.partials.details', ['details' => $details])

    <p style="margin:0 0 10px;font-family:Inter, Segoe UI, Helvetica, Arial, sans-serif;font-size:11px;font-weight:600;letter-spacing:0.14em;text-transform:uppercase;color:#7a5f37;">Project Description</p>
    <div style="margin:0 0 30px;padding:16px 20px;background-color:#f5f3ef;border-left:3px solid #b8996a;font-family:Inter, Segoe UI, Helvetica, Arial, sans-serif;font-size:15px;line-height:1.7;color:#0c0d0e;word-break:break-word;">{!! nl2br(e($inquiry->message)) !!}</div>

    <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 22px;">
        <tr>
            <td style="background-color:#0c0d0e;">
                <a href="{{ $reviewUrl }}" style="display:inline-block;padding:15px 28px;font-family:Inter, Segoe UI, Helvetica, Arial, sans-serif;font-size:12px;font-weight:600;letter-spacing:0.16em;text-transform:uppercase;color:#f5f3ef;text-decoration:none;">Review in admin panel</a>
            </td>
        </tr>
    </table>

    <p style="{{ $paragraph }}margin:0;font-size:13px;color:#565b62;">Reply to this email to answer {{ $inquiry->name }} directly.</p>
@endsection

@section('footer_note', 'Sent automatically when a visitor submits the Start a Project form on the Foundrio website.')
