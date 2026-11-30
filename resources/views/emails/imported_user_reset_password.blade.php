@php
    $logoPath = public_path('images/logo.png');
    $logoBytes = is_file($logoPath) ? @file_get_contents($logoPath) : false;
    $logoSrc = ($logoBytes !== false && $logoBytes !== '' && isset($message) && $message instanceof \Illuminate\Mail\Message)
        ? $message->embedData($logoBytes, 'vedanta-logo.png', 'image/png')
        : url('/images/logo.png');
@endphp
<x-mail::message>
<div style="text-align: center; margin-bottom: 24px;">
    <img src="{{ $logoSrc }}" alt="Vedanta Placement Agency" width="46" height="60" style="height: 60px; width: auto; max-width: 100%; display: inline-block; border: 0; outline: none;">
</div>

# Welcome to Vedanta Placement Agency®

Hello **{{ $user->name }}**,

You have been registered on **Vedanta Placement Agency®** ({{ $roleLabel }}).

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
**Vedanta Placement Agency®**
</x-mail::message>
