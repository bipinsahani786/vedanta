@extends('layouts.app')

@section('content')
<div class="min-h-[60vh] flex items-center justify-center px-4 py-16 bg-slate-50">
    <div class="max-w-md w-full bg-white border border-slate-200 rounded-3xl p-8 shadow-sm text-center space-y-4">
        @if($isUnsubscribed)
            <div class="w-14 h-14 mx-auto rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-2xl">
                <i class="fas fa-check-circle"></i>
            </div>
            <h1 class="text-xl font-black text-slate-900">Unsubscribed Successfully</h1>
            <p class="text-sm text-slate-600 leading-relaxed">
                <strong>{{ $email }}</strong> has been removed from Vedanta Placement Agency bulk update emails. Important account/payment notifications will still be delivered when required.
            </p>
            @if(!empty($resubscribeUrl))
                <form action="{{ $resubscribeUrl }}" method="POST" class="pt-2">
                    @csrf
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-bold transition-colors cursor-pointer">
                        Unsubscribed by mistake? Re-subscribe
                    </button>
                </form>
            @endif
        @else
            <div class="w-14 h-14 mx-auto rounded-2xl bg-blue-50 text-[#129aef] flex items-center justify-center text-2xl">
                <i class="fas fa-envelope-open-text"></i>
            </div>
            <h1 class="text-xl font-black text-slate-900">Re-subscribed</h1>
            <p class="text-sm text-slate-600 leading-relaxed">
                <strong>{{ $email }}</strong> will receive placement updates and reminders again.
            </p>
        @endif

        <div class="pt-3 border-t border-slate-100">
            <a href="{{ route('home') }}" class="text-xs font-bold text-[#129aef] hover:underline">
                &larr; Back to Vedanta Placement Agency
            </a>
        </div>
    </div>
</div>
@endsection
