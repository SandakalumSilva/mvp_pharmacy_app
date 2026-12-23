<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
    <title>Set Up Your Password</title>
</head>

<body style="font-family: Arial, sans-serif; background: #f4f4f4; padding: 30px;">

    <div style="max-width: 600px; margin: auto; background: white; padding: 30px; border-radius: 10px;">

        <h2>Welcome, {{ $user->name }}!</h2>

        <p>Your account has been successfully created.</p>

        <p>Please click the button below to set up your account password.</p>

        <a href="{{ $resetUrl }}"
            style="display: inline-block; padding: 12px 25px;
           background: #00008B; color: white;
           text-decoration: none; border-radius: 5px;">

            Set Up Password
        </a>

        <p style="margin-top: 25px;">
            This password setup link will expire in {{ $expireMinutes }} minutes.
        </p>

        <p>If you did not expect this invitation, please ignore this email.</p>

        <hr>

        <p style="font-size: 12px; color: #777;">
            This is an automated email. Please do not reply.
        </p>

    </div>

</body>

</html>
