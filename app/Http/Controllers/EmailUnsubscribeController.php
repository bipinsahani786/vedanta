<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;

class EmailUnsubscribeController extends Controller
{
    public function unsubscribe(Request $request, User $user)
    {
        if (Schema::hasColumn('users', 'email_unsubscribed_at') && empty($user->email_unsubscribed_at)) {
            $user->forceFill(['email_unsubscribed_at' => now()])->saveQuietly();
        }

        if ($request->isMethod('post') && $request->wantsJson()) {
            return response()->json(['unsubscribed' => true]);
        }

        if ($request->isMethod('post') && ! $request->acceptsHtml()) {
            return response('Unsubscribed', 200);
        }

        return view('emails.unsubscribed', [
            'email' => $user->email,
            'isUnsubscribed' => true,
            'resubscribeUrl' => URL::signedRoute('email.resubscribe', ['user' => $user->id]),
        ]);
    }

    public function resubscribe(Request $request, User $user)
    {
        if (Schema::hasColumn('users', 'email_unsubscribed_at')) {
            $user->forceFill(['email_unsubscribed_at' => null])->saveQuietly();
        }

        return view('emails.unsubscribed', [
            'email' => $user->email,
            'isUnsubscribed' => false,
            'resubscribeUrl' => null,
        ]);
    }
}
