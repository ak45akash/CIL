Hello {{ $staff->name }},

CIL India has added you as a staff member on the CIL India website.
@if ($roleLabels)
Your role: {{ $roleLabels }}
@endif

You can sign in to the admin panel here:
{{ $loginUrl }}

To set your own password, use this link (it is valid for a limited time):
{{ $setPasswordUrl }}

If the link has expired, open the sign-in page above and use "Forgot password" to receive a new one.

If you were not expecting this email, please contact CIL India at +91 98787 88318.

CIL India
SCO 54, Second Floor, Sector 23C, Chandigarh 160022, India
https://cilindia.in
