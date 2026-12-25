<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Blade;

class MailForgetPassword extends Mailable
{
    use Queueable, SerializesModels;

    public $user;
    public $url;

    public function __construct($user, string $url)
    {
        $this->user = $user;
        $this->url = $url;
    }

    public function build()
    {
        return $this->subject('Reset Your Zubair Bank Password')
            ->html(Blade::render(
                <<<'HTML'
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Your Password</title>
</head>

<body style="margin:0; padding:0; background-color:#F1F5F9; font-family:Arial, Helvetica, sans-serif;">

    <table width="100%" cellpadding="0" cellspacing="0" border="0"
        style="background-color:#F1F5F9; padding:40px 15px;">

        <tr>
            <td align="center">

                <table width="100%" cellpadding="0" cellspacing="0" border="0"
                    style="max-width:560px; background-color:#FFFFFF; border-radius:14px; overflow:hidden;">

                    <!-- HEADER -->
                    <tr>
                        <td align="center"
                            style="background-color:#174B91; padding:35px 20px;">

                            <h1 style="color:#FFFFFF; font-size:27px; font-weight:bold; margin:0; letter-spacing:1px;">
                                Zubair Bank
                            </h1>

                            <p style="color:#DCEBFF; font-size:13px; margin:10px 0 0; letter-spacing:0.5px;">
                                Secure Banking. Trusted Service.
                            </p>

                        </td>
                    </tr>

                    <!-- BODY -->
                    <tr>
                        <td style="padding:40px 30px;">

                            <h2 style="color:#173451; font-size:23px; font-weight:bold; margin:0 0 20px;">
                                Hello {{ $user->name ?? 'Customer' }}!
                            </h2>

                            <p style="color:#475569; font-size:15px; line-height:1.8; margin:0 0 16px;">
                                We received a request to reset the password associated with your Zubair Bank account.
                            </p>

                            <p style="color:#475569; font-size:15px; line-height:1.8; margin:0 0 25px;">
                                To create a new password and secure your account, click the button below.
                            </p>

                            <!-- RESET BUTTON -->
                            <table width="100%" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td align="center" style="padding:15px 0 30px;">

                                        <a href="{{ $url }}"
                                            style="
                                                display:inline-block;
                                                background-color:#174B91;
                                                color:#FFFFFF;
                                                text-decoration:none;
                                                padding:16px 38px;
                                                border-radius:8px;
                                                font-size:15px;
                                                font-weight:bold;
                                                letter-spacing:0.3px;
                                                border:1px solid #174B91;
                                            ">
                                            Reset My Password
                                        </a>

                                    </td>
                                </tr>
                            </table>

                            <!-- EXPIRY NOTICE -->
                            <table width="100%" cellpadding="0" cellspacing="0" border="0"
                                style="background-color:#EFF6FF; border-radius:8px;">

                                <tr>
                                    <td style="padding:16px 18px;">

                                        <p style="color:#174B91; font-size:13px; font-weight:bold; margin:0 0 6px;">
                                            Security Notice
                                        </p>

                                        <p style="color:#475569; font-size:13px; line-height:1.7; margin:0;">
                                            This password reset link expires in 60 minutes. For your security, do not share this link with anyone.
                                        </p>

                                    </td>
                                </tr>
                            </table>

                            <p style="color:#64748B; font-size:13px; line-height:1.8; margin:25px 0 15px;">
                                If you did not request a password reset, you can safely ignore this email. Your account password will remain unchanged.
                            </p>

                            <hr style="border:none; border-top:1px solid #E2E8F0; margin:25px 0;">

                            <!-- FALLBACK LINK -->
                            <p style="color:#94A3B8; font-size:12px; line-height:1.7; margin:0 0 10px;">
                                Having trouble with the button? Copy and paste the following link into your browser:
                            </p>

                            <p style="font-size:12px; line-height:1.7; word-break:break-all; margin:0;">
                                <a href="{{ $url }}" style="color:#174B91; text-decoration:underline;">
                                    {{ $url }}
                                </a>
                            </p>

                        </td>
                    </tr>

                    <!-- FOOTER -->
                    <tr>
                        <td align="center"
                            style="background-color:#F8FAFC; padding:25px 20px; border-top:1px solid #E2E8F0;">

                            <p style="color:#64748B; font-size:13px; font-weight:bold; margin:0 0 8px;">
                                Zubair Bank Security Team
                            </p>

                            <p style="color:#94A3B8; font-size:11px; line-height:1.7; margin:0;">
                                © {{ date('Y') }} Zubair Bank. All rights reserved.
                            </p>

                            <p style="color:#94A3B8; font-size:11px; margin:8px 0 0;">
                                This is an automated security email. Please do not reply.
                            </p>

                        </td>
                    </tr>

                </table>

            </td>
        </tr>

    </table>

</body>
</html>
HTML,
                [
                    'user' => $this->user,
                    'url' => $this->url,
                ]
            ));
    }
}