<!doctype html>
<html lang="id" xmlns="http://www.w3.org/1999/xhtml" xmlns:o="urn:schemas-microsoft-com:office:office">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="x-apple-disable-message-reformatting">
    <meta name="color-scheme" content="light only">
    <title>{{ $subject }}</title>
    <!--[if mso]><noscript><xml><o:OfficeDocumentSettings><o:PixelsPerInch>96</o:PixelsPerInch></o:OfficeDocumentSettings></xml></noscript><![endif]-->
    <style>
        body, table, td, a { -webkit-text-size-adjust:100%; -ms-text-size-adjust:100%; }
        table, td { mso-table-lspace:0pt; mso-table-rspace:0pt; }
        table { border-collapse:collapse; }
        a[x-apple-data-detectors] { color:inherit !important; text-decoration:none !important; }
        @media only screen and (max-width:620px) {
            .email-outer { padding:24px 12px !important; }
            .email-content { padding:28px 22px !important; }
            .email-brand { padding:22px !important; }
            .email-title { font-size:30px !important; line-height:38px !important; }
            .email-footer { padding:24px 12px !important; }
            .email-button { display:block !important; }
        }
    </style>
</head>
<body style="margin:0;padding:0;width:100%;background-color:#f4f2ea;color:#23251f;font-family:Arial,Helvetica,sans-serif;">
    <div style="display:none;font-size:1px;color:#f4f2ea;line-height:1px;max-height:0;max-width:0;opacity:0;overflow:hidden;mso-hide:all;">{{ $preheader }}</div>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" bgcolor="#f4f2ea" style="width:100%;table-layout:fixed;background-color:#f4f2ea;">
        <tr><td class="email-outer" align="center" style="padding:40px 20px;">
            <!--[if mso]><table role="presentation" width="600" cellpadding="0" cellspacing="0"><tr><td><![endif]-->
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="width:100%;max-width:600px;table-layout:fixed;margin:0 auto;">
                <tr><td style="border:2px solid #23251f;border-radius:8px;background-color:#fffef9;box-shadow:5px 6px 0 #23251f;">
                    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="width:100%;table-layout:fixed;">
                        <tr><td class="email-brand" style="padding:26px 32px;background-color:#fffef9;">
                            <table role="presentation" cellpadding="0" cellspacing="0"><tr>
                                <td width="42" height="42" align="center" valign="middle" bgcolor="#ffdc4e" style="width:42px;height:42px;border:2px solid #23251f;background-color:#ffdc4e;color:#23251f;font:700 22px/42px Consolas,'Courier New',monospace;">&gt;_</td>
                                <td style="padding-left:12px;"><a href="{{ $homeUrl }}" style="font-family:'Comic Sans MS','Trebuchet MS',Arial,sans-serif;font-size:25px;line-height:30px;font-weight:bold;letter-spacing:-1px;color:#23251f;text-decoration:none;">KEKODING</a><div style="padding-top:2px;font-size:11px;line-height:18px;color:#535750;">Belajar. Ngoding. Berkembang.</div></td>
                            </tr></table>
                        </td></tr>
                        <tr><td bgcolor="{{ $accent }}" class="email-content" style="padding:30px 32px 28px;background-color:{{ $accent }};border-top:2px solid #23251f;border-bottom:2px solid #23251f;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr>
                                <td style="font-size:11px;line-height:18px;font-weight:bold;letter-spacing:1.5px;color:#3e494a;">{{ $eyebrow }}</td>
                                <td align="right" width="32" style="font:700 16px/20px Consolas,'Courier New',monospace;color:#535750;">{{ $number }}</td>
                            </tr></table>
                            <h1 class="email-title" style="margin:14px 0 0;font-family:'Comic Sans MS','Trebuchet MS',Arial,sans-serif;font-size:36px;line-height:46px;letter-spacing:-1px;font-weight:bold;color:#23251f;">{{ $title }}</h1>
                        </td></tr>
                        <tr><td class="email-content" style="padding:32px;">
                            <p style="margin:0 0 14px;font-size:16px;line-height:25px;font-weight:bold;color:#23251f;overflow-wrap:anywhere;word-wrap:break-word;">{{ $greeting }}</p>
                            <p style="margin:0 0 26px;font-size:15px;line-height:25px;color:#454b46;">{{ $intro }}</p>
                            @isset($otp)
                                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="width:100%;table-layout:fixed;margin:0 0 16px;"><tr><td align="center" style="padding:22px 12px;border:2px solid #23251f;background-color:#f8f7f0;">
                                    <p style="margin:0 0 10px;font-size:11px;line-height:18px;color:#535750;">KODE LOGIN SEKALI PAKAI</p>
                                    <p style="margin:0;font:700 34px/44px Consolas,'Courier New',monospace;letter-spacing:6px;color:#23251f;">{{ $otp }}</p>
                                </td></tr></table>
                            @else
                            <table role="presentation" cellpadding="0" cellspacing="0" style="margin:0 0 16px;"><tr><td bgcolor="#b92f2b" style="background-color:#b92f2b;border:2px solid #23251f;border-radius:4px;box-shadow:3px 3px 0 #23251f;mso-padding-alt:16px 24px;">
                                <a class="email-button" href="{{ $actionUrl }}" style="display:inline-block;padding:16px 24px;font-size:16px;line-height:20px;font-weight:bold;color:#ffffff;text-decoration:none;text-align:center;mso-padding-alt:0;">{{ $action }}&nbsp;&nbsp;&rarr;</a>
                            </td></tr></table>
                            @endisset
                            <p style="margin:0 0 26px;font-size:12px;line-height:20px;color:#535750;">{{ isset($otp) ? 'Kode berlaku paling lama' : 'Tautan berlaku selama' }} <strong style="color:#23251f;">{{ $expiration }} menit</strong>. Jika kedaluwarsa, {{ isset($otp) ? 'mulai login kembali untuk meminta kode baru.' : 'minta tautan baru melalui website.' }}</p>
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" bgcolor="#fff0b5" style="width:100%;background-color:#fff0b5;border:1px solid #c9bd85;"><tr><td style="padding:16px 18px;">
                                <p style="margin:0;font-size:13px;line-height:22px;color:#3c4036;">{{ $note }}</p>
                            </td></tr></table>
                            <p style="margin:24px 0 0;font-size:13px;line-height:22px;color:#535750;">{{ $security }}</p>
                        </td></tr>
                        @unless(isset($otp))
                        <tr><td class="email-content" bgcolor="#f8f7f0" style="padding:22px 32px;background-color:#f8f7f0;border-top:1px dashed #c9c9bc;">
                            <p style="margin:0 0 8px;font-size:12px;line-height:20px;color:#535750;">Tombol tidak bekerja? Salin tautan ini ke browser:</p>
                            <p style="margin:0;font-size:11px;line-height:19px;word-break:break-all;overflow-wrap:anywhere;word-wrap:break-word;"><a href="{{ $actionUrl }}" style="font-size:11px;line-height:19px;color:#334b48;text-decoration:underline;word-break:break-all;overflow-wrap:anywhere;">{{ $actionUrl }}</a></p>
                        </td></tr>
                        @endunless
                    </table>
                </td></tr>
                <tr><td class="email-footer" align="center" style="padding:28px 24px 0;">
                    <p style="margin:0 0 8px;font-size:12px;line-height:20px;color:#62665c;">Email otomatis dari Kekoding. Tidak perlu membalas email ini.</p>
                    @if ($contactEmail)
                        <p style="margin:0 0 10px;font-size:12px;line-height:20px;color:#62665c;">Perlu bantuan? <a href="mailto:{{ $contactEmail }}" style="color:#3e494a;text-decoration:underline;">{{ $contactEmail }}</a></p>
                    @endif
                    <p style="margin:0;font-size:11px;line-height:20px;color:#62665c;"><a href="{{ $homeUrl }}" style="color:#535750;text-decoration:none;">{{ $siteHost }}</a>&nbsp;&nbsp;&middot;&nbsp;&nbsp;<a href="{{ $privacyUrl }}" style="color:#535750;text-decoration:underline;">Privasi</a></p>
                    <p style="margin:10px 0 0;font-size:11px;line-height:18px;color:#777b70;">&copy; {{ $year }} Kekoding</p>
                </td></tr>
            </table>
            <!--[if mso]></td></tr></table><![endif]-->
        </td></tr>
    </table>
</body>
</html>
