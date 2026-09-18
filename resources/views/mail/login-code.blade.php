<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>Kod Pengesahan / Verification Code</title>
</head>
<body style="margin:0; padding:0; background-color:#f4f5f7; font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif; color:#1f2937;">

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f4f5f7; padding:24px 12px;">
    <tr>
        <td align="center">

            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px; background-color:#ffffff; border-radius:10px; border:1px solid #e5e7eb;">

                <!-- Header -->
                <tr>
                    <td style="padding:24px 32px 8px 32px; border-bottom:1px solid #f0f1f3;">
                        <div style="font-size:16px; font-weight:700; color:#111827;">e-Soal Selidik</div>
                        <div style="font-size:13px; color:#6b7280; margin-top:2px;">Universiti Islam Selangor</div>
                    </td>
                </tr>

                <!-- The code -->
                <tr>
                    <td style="padding:28px 32px 8px 32px;" align="center">
                        <div style="font-size:13px; color:#6b7280; margin-bottom:10px;">
                            Kod pengesahan anda &middot; Your verification code
                        </div>
                        <div style="display:inline-block; padding:14px 28px; background-color:#f3f4f6; border:1px solid #e5e7eb; border-radius:8px; font-family:'SFMono-Regular',Consolas,'Liberation Mono',Menlo,monospace; font-size:32px; font-weight:700; letter-spacing:8px; color:#111827;">
                            {{ $code }}
                        </div>
                        <div style="font-size:13px; color:#b45309; margin-top:12px;">
                            Sah selama {{ $minutes }} minit &middot; Valid for {{ $minutes }} minutes
                        </div>
                    </td>
                </tr>

                <!-- Bahasa Melayu -->
                <tr>
                    <td style="padding:20px 32px 0 32px;">
                        <div style="font-size:11px; font-weight:700; letter-spacing:1px; color:#9ca3af; text-transform:uppercase; padding-bottom:8px;">
                            Bahasa Melayu
                        </div>
                        <p style="margin:0 0 12px 0; font-size:14px; line-height:1.6; color:#374151;">
                            @if ($name)
                                {{ $name }},
                            @else
                                Assalamualaikum dan salam sejahtera,
                            @endif
                        </p>
                        <p style="margin:0 0 12px 0; font-size:14px; line-height:1.6; color:#374151;">
                            Gunakan kod di atas untuk {{ $actionBm }} e-Soal Selidik UIS anda.
                            Jangan kongsi kod ini dengan sesiapa, termasuk kakitangan universiti.
                        </p>
                        <p style="margin:0 0 12px 0; font-size:14px; line-height:1.6; color:#374151;">
                            Jika anda tidak membuat permintaan ini, abaikan e-mel ini. Akaun anda
                            kekal selamat selagi kod ini tidak digunakan. Sila maklumkan kepada
                            pentadbir sistem jika ia berulang.
                        </p>
                    </td>
                </tr>

                <!-- Divider -->
                <tr>
                    <td style="padding:8px 32px;">
                        <div style="border-top:1px solid #f0f1f3; height:1px; line-height:1px; font-size:0;">&nbsp;</div>
                    </td>
                </tr>

                <!-- English -->
                <tr>
                    <td style="padding:8px 32px 24px 32px;">
                        <div style="font-size:11px; font-weight:700; letter-spacing:1px; color:#9ca3af; text-transform:uppercase; padding-bottom:8px;">
                            English
                        </div>
                        <p style="margin:0 0 12px 0; font-size:14px; line-height:1.6; color:#374151;">
                            @if ($name)
                                {{ $name }},
                            @else
                                Hello,
                            @endif
                        </p>
                        <p style="margin:0 0 12px 0; font-size:14px; line-height:1.6; color:#374151;">
                            Use the code above to {{ $actionEn }} on UIS e-Soal Selidik.
                            Do not share this code with anyone, including university staff.
                        </p>
                        <p style="margin:0; font-size:14px; line-height:1.6; color:#374151;">
                            If you did not request this, you can ignore this email. Your account
                            stays safe as long as the code is not used. Tell the system
                            administrator if it keeps happening.
                        </p>
                    </td>
                </tr>

                <!-- Footer -->
                <tr>
                    <td style="padding:16px 32px 24px 32px; border-top:1px solid #f0f1f3;">
                        <p style="margin:0; font-size:12px; line-height:1.6; color:#9ca3af;">
                            E-mel ini dihantar secara automatik. Sila jangan balas.<br>
                            This is an automated message. Please do not reply.
                        </p>
                    </td>
                </tr>

            </table>

            <div style="max-width:560px; padding:16px 8px 0 8px; font-size:11px; color:#9ca3af; text-align:center;">
                &copy; {{ date('Y') }} Universiti Islam Selangor
            </div>

        </td>
    </tr>
</table>

</body>
</html>
