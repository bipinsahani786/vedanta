@extends('layouts.admin')

@section('title', 'Change My Password')
@section('subtitle', 'Update the login password for your own administrator account.')

@section('content')
<div class="max-w-xl bg-white rounded-2xl border border-gray-100 shadow-sm p-6 sm:p-8">
    <div class="flex items-center gap-3 pb-5 mb-6 border-b border-gray-100">
        <div class="w-11 h-11 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center text-lg">
            <i class="fas fa-key"></i>
        </div>
        <div>
            <h3 class="text-base font-extrabold text-gray-900">{{ $user->name }}</h3>
            <p class="text-xs text-gray-500">{{ $user->email }} · {{ ucfirst($user->role) }}</p>
        </div>
    </div>

    <form action="{{ route('admin.account.password.update') }}" method="POST" class="space-y-5">
        @csrf

        <div>
            <label for="current_password" class="block text-xs font-bold uppercase tracking-wider text-gray-600 mb-1.5">
                Current Password <span class="text-rose-500">*</span>
            </label>
            <input type="password" id="current_password" name="current_password" required autocomplete="current-password"
                   class="w-full rounded-xl border-gray-300 text-sm py-2.5 px-3.5 focus:ring-blue-500 focus:border-blue-500">
            @error('current_password')
                <p class="text-xs text-rose-600 mt-1 font-semibold">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password" class="block text-xs font-bold uppercase tracking-wider text-gray-600 mb-1.5">
                New Password <span class="text-rose-500">*</span>
            </label>
            <input type="password" id="password" name="password" required minlength="8" autocomplete="new-password"
                   placeholder="Minimum 8 characters"
                   class="w-full rounded-xl border-gray-300 text-sm py-2.5 px-3.5 focus:ring-blue-500 focus:border-blue-500">
            @error('password')
                <p class="text-xs text-rose-600 mt-1 font-semibold">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password_confirmation" class="block text-xs font-bold uppercase tracking-wider text-gray-600 mb-1.5">
                Confirm New Password <span class="text-rose-500">*</span>
            </label>
            <input type="password" id="password_confirmation" name="password_confirmation" required minlength="8" autocomplete="new-password"
                   placeholder="Re-enter new password"
                   class="w-full rounded-xl border-gray-300 text-sm py-2.5 px-3.5 focus:ring-blue-500 focus:border-blue-500">
        </div>

        <div class="pt-2 flex items-center justify-end gap-3">
            <a href="{{ route('admin.dashboard') }}" class="px-4 py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-bold rounded-xl">
                Cancel
            </a>
            <button type="submit" class="px-6 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-xl shadow-sm cursor-pointer">
                <i class="fas fa-save mr-1.5"></i> Update Password
            </button>
        </div>
    </form>
</div>
@endsection
