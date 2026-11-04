@extends('mail.layout')

@php
    $paragraph = 'margin:0 0 18px;font-family:Inter, Segoe UI, Helvetica, Arial, sans-serif;font-size:15px;line-height:1.7;color:#22252a;';
@endphp

@section('title', 'Project request received')
@section('preheader', 'We have received your project request and will be in touch soon.')
@section('eyebrow', 'Project request received')
@section('heading', 'Thank you for choosing Foundrio.')

@section('content')
    <p style="{{ $paragraph }}">Hello {{ $inquiry->name }},</p>
    <p style="{{ $paragraph }}">Thank you for reaching out to Foundrio!</p>
    <p style="{{ $paragraph }}">We have successfully received your project request. We appreciate your interest in working with our team.</p>
    <p style="{{ $paragraph }}">Our team will carefully review your project requirements and get back to you as soon as possible to discuss the next steps.</p>
    <p style="{{ $paragraph }}margin-bottom:12px;">Here is a summary of your submission:</p>

    @include('mail.partials.details', ['details' => $summary])

    <p style="{{ $paragraph }}">If you have any additional information or questions, feel free to reply to this email.</p>
    <p style="{{ $paragraph }}">We look forward to working with you and bringing your ideas to life!</p>

    <p style="{{ $paragraph }}margin:30px 0 0;">Best Regards,<br><strong style="color:#0c0d0e;">Foundrio Team</strong></p>
    <p style="{{ $paragraph }}margin:6px 0 0;font-size:14px;">
        Website: <a href="{{ $websiteUrl }}" style="color:#7a5f37;">{{ $websiteUrl }}</a><br>
        Email: <a href="mailto:{{ $officeEmail }}" style="color:#7a5f37;">{{ $officeEmail }}</a>
    </p>
@endsection

@section('footer_note', 'You are receiving this email because you submitted a project request on the Foundrio website.')
