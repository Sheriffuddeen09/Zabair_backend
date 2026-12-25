
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Login Verification</title>
</head>
<body style="margin:0;padding:30px;background:#F5F7FA;font-family:Arial,sans-serif;">

    <div style="max-width:500px;margin:auto;background:#FFFFFF;padding:35px;border-radius:15px;">

        <h2 style="color:#002B52;">Yes Bank</h2>

        <h3 style="color:#202936;">Login Verification</h3>

        <p>Hello {{ $name }},</p>

        <p>Your login verification code is:</p>

        <div style="background:#EAF0F8;padding:20px;text-align:center;border-radius:12px;">
            <strong style="font-size:32px;letter-spacing:10px;color:#003767;">
                {{ $otp }}
            </strong>
        </div>

        <p>This code expires in 5 minutes.</p>

        <p>If you did not attempt to log in, you can ignore this email and consider changing your password.</p>

        <p style="color:#737D89;font-size:12px;">
            Never share this code with anyone.
        </p>

    </div>

</body>
</html>
