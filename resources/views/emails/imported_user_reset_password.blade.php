<x-mail::message>
<div style="text-align: center; margin-bottom: 24px;">
    <img src="{{ \App\Support\EmailDeliverability::logoUrl() }}" alt="Vedanta Placement Agency" style="height: 54px; max-width: 100%; width: auto;">
</div>

# Welcome to Vedanta Placement AgencyÂ®

Hello **{{ $user->name }}**,

You have been registered on **Vedanta Placement AgencyÂ®** ({{ $roleLabel }}).

To activate your access and secure your account, please set a new password using the reset link below.

<x-mail::panel>
**Registered Email:** {{ $user->email }}<br>
**Account Type:** {{ $roleLabel }}<br>
**Login Portal:** [{{ $loginUrl }}]({{ $loginUrl }})
</x-mail::panel>

<x-mail::button :url="$resetUrl" color="primary">
Reset / Set Your Password
</x-mail::button>

If the button above does not work, copy and paste this direct password reset link into your browser:<br>
<a href="{{ $resetUrl }}">{{ $resetUrl }}</a>

> **Note:** This password reset link is valid for **{{ $expiresInMinutes }} minutes**. If your link expires before you use it, you can request a fresh reset link anytime using your email address (`{{ $user->email }}`) at:<br>
> [{{ $forgotPasswordUrl }}]({{ $forgotPasswordUrl }})

---

Need help? Contact us at [info@vedantaplacementagency.in](mailto:info@vedantaplacementagency.in) or **+91-7070938975**.

Warm regards,<br>
**Vedanta Placement AgencyÂ®**
</x-mail::message>
