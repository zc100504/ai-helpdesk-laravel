<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Reset Password — Desa Punggul Helpdesk</title>
</head>
{{-- Email clients ignore external CSS — inline styles only (forest #1A4731, gold #C8961E, cream #FDF6EE) --}}
<body style="margin:0; padding:0; background:#FDF6EE; font-family:Nunito, Arial, sans-serif; color:#1F2937;">
    <table width="100%" cellpadding="0" cellspacing="0" style="background:#FDF6EE; padding:32px 16px;">
        <tr>
            <td align="center">
                <table width="100%" cellpadding="0" cellspacing="0" style="max-width:520px; background:#ffffff; border-radius:12px; overflow:hidden; border:1px solid #EADFCF;">
                    <tr>
                        <td style="background:#1A4731; padding:20px 28px; border-bottom:3px solid #C8961E;">
                            <span style="color:#ffffff; font-size:18px; font-weight:700;">Desa Punggul Helpdesk</span>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px; font-size:15px; line-height:1.6;">
                            <p style="margin:0 0 16px;">Halo {{ $user->name }},</p>
                            <p style="margin:0 0 24px;">
                                Anda menerima email ini karena kami menerima permintaan
                                reset password untuk akun Anda.
                            </p>
                            <p style="margin:0 0 24px; text-align:center;">
                                <a href="{{ $url }}"
                                   style="display:inline-block; background:#1A4731; color:#ffffff; text-decoration:none; font-weight:700; padding:12px 28px; border-radius:10px;">
                                    Reset Password
                                </a>
                            </p>
                            <p style="margin:0 0 16px;">
                                Link ini akan kedaluwarsa pada
                                {{ $expires->copy()->setTimezone('Asia/Makassar')->format('d M Y H:i') }} WITA.
                            </p>
                            <p style="margin:0 0 24px;">
                                Jika Anda tidak meminta reset password, abaikan email ini.
                            </p>
                            <p style="margin:0;">Salam,<br>Tim Helpdesk Desa Punggul</p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:16px 28px; background:#FDF6EE; font-size:12px; color:#6B7280; word-break:break-all;">
                            Jika tombol tidak berfungsi, salin link ini ke browser Anda:<br>
                            <a href="{{ $url }}" style="color:#1A4731;">{{ $url }}</a>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
