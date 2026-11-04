{{--
| Shared shell for Foundrio's HTML emails. Table layout and inline styles keep
| it consistent across Gmail, Outlook and Apple Mail; below 620px it goes
| full width and detail rows stack. Child views fill the title, preheader,
| eyebrow, heading, content and footer_note sections.
--}}
@php
    $company = app(\App\Support\FoundrioData::class)->company();
    $homeUrl = route('home');
    $officeEmail = config('mail.inquiry_recipient');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="x-apple-disable-message-reformatting">
    <meta name="color-scheme" content="light">
    <meta name="supported-color-schemes" content="light">
    <title>@yield('title')</title>
    <style>
        body { margin: 0; padding: 0; width: 100% !important; -webkit-text-size-adjust: 100%; -ms-text-size-adjust: 100%; }
        table { border-collapse: collapse; }
        a { color: #7a5f37; }

        @media only screen and (max-width: 620px) {
            .email-shell { padding: 0 !important; }
            .email-card { width: 100% !important; }
            .email-pad { padding-left: 24px !important; padding-right: 24px !important; }
            .email-heading { font-size: 25px !important; }
            .detail-label, .detail-value { display: block !important; width: auto !important; }
            .detail-label { padding: 14px 18px 2px !important; border-bottom: 0 !important; }
            .detail-value { padding: 0 18px 14px !important; }
        }
    </style>
</head>
<body style="margin:0;padding:0;background-color:#e9e5de;">
    <div style="display:none;font-size:1px;line-height:1px;max-height:0;max-width:0;opacity:0;overflow:hidden;mso-hide:all;">@yield('preheader')</div>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;background-color:#e9e5de;">
        <tr>
            <td class="email-shell" align="center" style="padding:32px 16px;">
                <table role="presentation" class="email-card" width="600" cellpadding="0" cellspacing="0" border="0" style="width:600px;max-width:600px;">
                    <tr>
                        <td class="email-pad" style="background-color:#0c0d0e;padding:26px 40px;">
                            <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td width="26" height="26" align="center" style="width:26px;height:26px;border:2px solid #f5f3ef;font-family:Archivo, Helvetica Neue, Helvetica, Arial, sans-serif;font-size:14px;font-weight:700;line-height:26px;color:#f5f3ef;">F</td>
                                    <td style="padding-left:12px;font-family:Archivo, Helvetica Neue, Helvetica, Arial, sans-serif;font-size:15px;font-weight:600;letter-spacing:0.32em;text-transform:uppercase;color:#f5f3ef;">{{ config('site.name') }}</td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td style="height:3px;line-height:3px;font-size:0;background-color:#b8996a;">&nbsp;</td>
                    </tr>
                    <tr>
                        <td class="email-pad" style="background-color:#ffffff;padding:44px 40px 0;">
                            <p style="margin:0 0 14px;font-family:Inter, Segoe UI, Helvetica, Arial, sans-serif;font-size:11px;font-weight:600;letter-spacing:0.22em;text-transform:uppercase;color:#7a5f37;">@yield('eyebrow')</p>
                            <h1 class="email-heading" style="margin:0;font-family:Archivo, Helvetica Neue, Helvetica, Arial, sans-serif;font-size:30px;font-weight:600;line-height:1.2;letter-spacing:-0.01em;color:#0c0d0e;word-break:break-word;">@yield('heading')</h1>
                        </td>
                    </tr>
                    <tr>
                        <td class="email-pad" style="background-color:#ffffff;padding:28px 40px 44px;font-family:Inter, Segoe UI, Helvetica, Arial, sans-serif;font-size:15px;line-height:1.7;color:#22252a;">
                            @yield('content')
                        </td>
                    </tr>
                    <tr>
                        <td class="email-pad" style="background-color:#141618;padding:32px 40px;font-family:Inter, Segoe UI, Helvetica, Arial, sans-serif;font-size:13px;line-height:1.7;color:#b8b4ac;">
                            <p style="margin:0;font-family:Archivo, Helvetica Neue, Helvetica, Arial, sans-serif;font-size:13px;font-weight:600;letter-spacing:0.28em;text-transform:uppercase;color:#f5f3ef;">{{ config('site.name') }}</p>
                            <p style="margin:2px 0 16px;font-size:12px;letter-spacing:0.06em;color:#8b8e92;">{{ config('site.descriptor') }}</p>
                            <p style="margin:0;">
                                {{ $company['name'] }}
                                @if ($company['address'])
                                    <br>{{ $company['address'] }}
                                @endif
                            </p>
                            <p style="margin:12px 0 0;">
                                <a href="{{ $homeUrl }}" style="color:#b8996a;text-decoration:none;">{{ $homeUrl }}</a>
                                <span style="color:#565b62;">&nbsp;&middot;&nbsp;</span>
                                <a href="mailto:{{ $officeEmail }}" style="color:#b8996a;text-decoration:none;">{{ $officeEmail }}</a>
                            </p>
                            <p style="margin:20px 0 0;padding-top:20px;border-top:1px solid #22252a;font-size:12px;color:#8b8e92;">
                                @hasSection('footer_note')
                                    @yield('footer_note')<br>
                                @endif
                                &copy; {{ now()->year }} {{ $company['name'] }}. All rights reserved.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
