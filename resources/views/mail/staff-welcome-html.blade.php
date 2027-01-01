<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Welcome to CIL India</title>
</head>
<body style="margin:0;padding:0;background-color:#f5f1e8;font-family:Arial,Helvetica,sans-serif;color:#1c2433;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f5f1e8;padding:32px 16px;">
<tr><td align="center">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background-color:#ffffff;border:1px solid #e3d9c6;border-radius:12px;padding:36px 32px;">
<tr><td>
<p style="margin:0 0 16px;font-size:16px;">Hello {{ $staff->name }},</p>
<p style="margin:0 0 16px;font-size:16px;line-height:1.6;">CIL India has invited you to join as a staff member.@if ($roleLabels) Your role: <strong>{{ $roleLabels }}</strong>.@endif</p>
<p style="margin:0 0 20px;font-size:16px;line-height:1.6;">First, set your password. Your password is not sent by email, so please use the button below to set your own password. The link is valid for a limited time only.</p>
<p style="margin:0 0 24px;" align="center">
<a href="{{ $setPasswordUrl }}" style="display:inline-block;background-color:#8b6105;color:#ffffff;text-decoration:none;font-size:16px;font-weight:bold;padding:14px 32px;border-radius:8px;">Set your password</a>
</p>
<p style="margin:0 0 16px;font-size:15px;line-height:1.6;">After setting your password, sign in here:<br>
<a href="{{ $loginUrl }}" style="color:#8b6105;">{{ $loginUrl }}</a></p>
<p style="margin:0 0 16px;font-size:15px;line-height:1.6;">If the set-password link has expired, open the sign-in page above and use &ldquo;Forgot password&rdquo; to receive a new one.</p>
<p style="margin:0 0 24px;font-size:15px;line-height:1.6;">If you were not expecting this email, please contact CIL India at +91 98787 88318.</p>
<p style="margin:0;font-size:14px;line-height:1.6;color:#5b6472;">CIL India<br>
SCO 54, Second Floor, Sector 23C, Chandigarh 160022, India<br>
<a href="https://cilindia.in" style="color:#8b6105;">https://cilindia.in</a></p>
</td></tr>
</table>
</td></tr>
</table>
</body>
</html>
