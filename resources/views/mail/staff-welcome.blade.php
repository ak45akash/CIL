Hello {{ $staff->name }},

CIL India has invited you to join as a staff member.
@if ($roleLabels)
Your role: {{ $roleLabels }}
@endif

Set your password first, using this link:
{{ $setPasswordUrl }}

Your password is not sent by email, so please use the link above to set your own password. The link is valid for a limited time only.

After setting your password, sign in here:
{{ $loginUrl }}

If the set-password link has expired, open the sign-in page above and use "Forgot password" to receive a new one.

If you were not expecting this email, please contact CIL India at +91 98787 88318.

CIL India
SCO 54, Second Floor, Sector 23C, Chandigarh 160022, India
https://cilindia.in
