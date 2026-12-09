@extends('layouts.app')

@section('title', 'Service Agreement (' . $agreement->agreement_code . ') — Vedanta Placement Agency')

@section('content')
<style>
    .standalone-terms .text-text-main {
        color: #0f172a !important;
    }
    .standalone-terms .text-text-muted,
    .standalone-terms p,
    .standalone-terms li {
        color: #334155 !important;
    }
    .standalone-terms .text-brand-teal {
        color: #0b6e87 !important;
    }
    .standalone-terms .agreement-section-banner {
        background-color: #f1f5f9 !important;
        color: #0b6e87 !important;
        border-color: #cbd5e1 !important;
    }
    .standalone-terms h3,
    .standalone-terms h4 {
        color: #031b4e !important;
    }
</style>
<div class="bg-slate-50 min-h-screen py-8 sm:py-10 px-4 sm:px-6 lg:px-8">
    <div class="max-w-4xl mx-auto space-y-6">
        <!-- Document Header Banner -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="bg-gradient-to-r from-[#031b4e] via-[#072b75] to-[#0b6e87] px-6 py-6 text-white flex flex-wrap items-center justify-between gap-4">
                <div class="flex items-center gap-4">
                    <img src="{{ asset('images/logo.png') }}" alt="Vedanta Placement Agency" class="h-12 w-auto bg-white rounded-xl p-1.5 shadow-sm">
                    <div>
                        <p class="text-[11px] uppercase tracking-widest text-blue-100 font-bold">Vedanta Placement Agency®</p>
                        <h1 class="text-xl sm:text-2xl font-extrabold tracking-tight">Service Agreement — Digital Execution</h1>
                    </div>
                </div>

                @php
                    $statusLabel = $agreement->display_status;
                    $statusClasses = match($statusLabel) {
                        'Signed' => 'bg-emerald-500/20 text-emerald-100 border-emerald-300/40',
                        'Expired' => 'bg-rose-500/20 text-rose-100 border-rose-300/40',
                        'Resent' => 'bg-indigo-400/25 text-white border-indigo-200/40',
                        default => 'bg-amber-400/25 text-amber-50 border-amber-200/40',
                    };
                @endphp
                <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-bold border {{ $statusClasses }}">
                    <i class="fas {{ $isSigned ? 'fa-check-circle' : ($isExpired ? 'fa-clock' : 'fa-file-signature') }}"></i>
                    <span>Status: {{ $statusLabel }}</span>
                </span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 px-6 py-4 bg-slate-50/70 border-b border-slate-200 text-xs">
                <div>
                    <span class="uppercase font-bold tracking-wider text-slate-400 block">Agreement ID</span>
                    <span class="font-mono font-bold text-[#031b4e] text-sm">{{ $agreement->agreement_code }}</span>
                </div>
                <div>
                    <span class="uppercase font-bold tracking-wider text-slate-400 block">Recipient Email</span>
                    <span class="font-bold text-slate-800 text-sm break-all">{{ $agreement->recipient_email }}</span>
                </div>
                <div>
                    <span class="uppercase font-bold tracking-wider text-slate-400 block">{{ $isSigned ? 'Signed On' : ($isExpired ? 'Expired On' : 'Valid Until') }}</span>
                    <span class="font-semibold text-slate-800 text-sm">{{ $isSigned ? $signedDateIst : ($expiresDateIst ?: 'Active') }}</span>
                </div>
            </div>

            @if(!empty($agreement->admin_note))
                <div class="mx-6 mt-5 p-4 rounded-xl bg-blue-50 border border-blue-200 text-xs sm:text-sm text-blue-900">
                    <p class="font-bold mb-0.5"><i class="fas fa-info-circle mr-1 text-blue-600"></i> Note from Vedanta Placement Agency:</p>
                    <p>{{ $agreement->admin_note }}</p>
                </div>
            @endif

            <div class="p-6">
                @if(session('success'))
                    <div class="mb-5 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-medium flex items-center gap-3">
                        <i class="fas fa-check-circle text-emerald-600 text-lg"></i>
                        <span>{{ session('success') }}</span>
                    </div>
                @endif

                @if(session('error'))
                    <div class="mb-5 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-sm font-medium flex items-center gap-3">
                        <i class="fas fa-exclamation-circle text-rose-600 text-lg"></i>
                        <span>{{ session('error') }}</span>
                    </div>
                @endif

                @if($errors->any())
                    <div class="mb-5 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-sm">
                        <p class="font-bold mb-1">Please fix the following before submitting:</p>
                        <ul class="list-disc list-inside space-y-0.5">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if($isSigned)
                    <!-- Executed State -->
                    <div class="bg-emerald-50/70 border border-emerald-200 rounded-2xl p-6 text-center space-y-4">
                        <div class="w-14 h-14 rounded-2xl bg-emerald-100 text-emerald-700 flex items-center justify-center mx-auto text-2xl">
                            <i class="fas fa-file-contract"></i>
                        </div>
                        <div>
                            <h2 class="text-xl font-extrabold text-emerald-950">Agreement Digitally Signed &amp; Submitted</h2>
                            <p class="text-sm text-emerald-800 mt-1">
                                Signed by <strong>{{ $agreement->signer_name }}</strong> on {{ $signedDateIst }}.
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center justify-center gap-4">
                            @if($agreement->signature_type === 'draw' && !empty($agreement->signature_data))
                                <div class="inline-block bg-white border border-emerald-200 rounded-xl px-6 py-3">
                                    <span class="text-[10px] uppercase font-bold tracking-wider text-slate-400 block mb-1">Digital Signature</span>
                                    <img src="{{ $agreement->signature_data }}" alt="Submitted Signature" class="max-h-20 mx-auto">
                                </div>
                            @elseif($agreement->signature_type === 'upload' && !empty($agreement->signature_data))
                                <div class="inline-block bg-white border border-emerald-200 rounded-xl px-6 py-3">
                                    <span class="text-[10px] uppercase font-bold tracking-wider text-slate-400 block mb-1">Uploaded Signature</span>
                                    <img src="{{ \Illuminate\Support\Facades\Storage::url($agreement->signature_data) }}" alt="Submitted Signature" class="max-h-20 mx-auto">
                                </div>
                            @elseif(!empty($agreement->signature_data))
                                <div class="inline-block bg-white border border-emerald-200 rounded-xl px-6 py-3 font-serif italic text-xl font-bold text-slate-900">
                                    {{ $agreement->signature_data }}
                                </div>
                            @endif

                            @if(!empty($agreement->live_photo_path))
                                <div class="inline-block bg-white border border-emerald-200 rounded-xl p-2.5">
                                    <span class="text-[10px] uppercase font-bold tracking-wider text-slate-400 block mb-1">Live Photo</span>
                                    <img src="{{ \Illuminate\Support\Facades\Storage::url($agreement->live_photo_path) }}" alt="Live Verification Photo" class="h-20 w-24 object-cover rounded-lg mx-auto border border-slate-200">
                                </div>
                            @endif
                        </div>

                        <div class="flex flex-wrap items-center justify-center gap-2 text-xs text-emerald-900">
                            @if($agreement->signer_ip)
                                <span class="px-3 py-1 rounded-full bg-white border border-emerald-200 font-semibold">
                                    <i class="fas fa-network-wired text-emerald-600 mr-1"></i> IP: {{ $agreement->signer_ip }}
                                </span>
                            @endif
                            @if($agreement->latitude !== null && $agreement->longitude !== null)
                                <span class="px-3 py-1 rounded-full bg-white border border-emerald-200 font-semibold">
                                    <i class="fas fa-map-marker-alt text-emerald-600 mr-1"></i> GPS: {{ number_format((float) $agreement->latitude, 5) }}, {{ number_format((float) $agreement->longitude, 5) }}
                                </span>
                            @endif
                        </div>

                        <div>
                            <a href="{{ route('standalone-agreement.download', ['token' => $agreement->token]) }}"
                               class="inline-flex items-center gap-2 bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm px-6 py-3 rounded-xl shadow-sm transition-colors">
                                <i class="fas fa-file-pdf"></i>
                                <span>Download Completed Agreement PDF</span>
                            </a>
                        </div>
                    </div>

                    <div class="mt-6">
                        <h3 class="text-sm font-bold uppercase tracking-wider text-slate-600 mb-3">Executed Agreement Copy</h3>
                        <div class="standalone-terms border border-slate-200 rounded-2xl p-5 max-h-96 overflow-y-auto bg-white">
                            @include('candidate.partials.agreement-text')
                        </div>
                    </div>

                @elseif($isExpired)
                    <!-- Expired State -->
                    <div class="bg-rose-50/70 border border-rose-200 rounded-2xl p-8 text-center space-y-3">
                        <div class="w-14 h-14 rounded-2xl bg-rose-100 text-rose-600 flex items-center justify-center mx-auto text-2xl">
                            <i class="fas fa-hourglass-end"></i>
                        </div>
                        <h2 class="text-xl font-extrabold text-rose-950">This Signing Link Has Expired</h2>
                        <p class="text-sm text-rose-800 max-w-lg mx-auto">
                            The signing window for agreement <strong>{{ $agreement->agreement_code }}</strong> closed on {{ $expiresDateIst ?? 'an earlier date' }}.
                            For security reasons, expired links cannot be signed.
                        </p>
                        <p class="text-xs text-rose-700 pt-2">
                            Please contact Vedanta Placement Agency at
                            <a href="mailto:info@vedantaplacementagency.in" class="underline font-bold">info@vedantaplacementagency.in</a>
                            or <strong>+91-7070938975</strong> to request a fresh signing link.
                        </p>
                    </div>

                @else
                    <!-- Active Review & Sign Form -->
                    <div class="space-y-6">
                        <div>
                            <div class="flex items-center justify-between mb-2">
                                <h2 class="text-sm font-bold uppercase tracking-wider text-slate-700">1. Review Agreement Terms &amp; Conditions</h2>
                                <span class="text-xs text-slate-400">Scroll to read complete terms</span>
                            </div>
                            <div class="standalone-terms border border-slate-200 rounded-2xl p-5 max-h-[420px] overflow-y-auto bg-white shadow-inner">
                                @include('candidate.partials.agreement-text')
                            </div>
                        </div>

                        <form id="standalone-sign-form" method="POST" action="{{ route('standalone-agreement.submit', ['token' => $agreement->token]) }}" enctype="multipart/form-data" class="space-y-6 border-t border-slate-200 pt-6">
                            @csrf
                            <h2 class="text-sm font-bold uppercase tracking-wider text-slate-700">2. Signatory Details, Live Verification &amp; Digital Signature</h2>

                            <div id="client-validation-alert" class="hidden p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-sm font-medium flex items-center gap-2.5">
                                <i class="fas fa-exclamation-triangle text-rose-600"></i>
                                <span id="client-validation-msg"></span>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                <div>
                                    <label for="signer_name" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">
                                        Full Legal Name <span class="text-red-500">*</span>
                                    </label>
                                    <input type="text" id="signer_name" name="signer_name" required
                                           value="{{ old('signer_name', $agreement->recipient_name) }}"
                                           placeholder="Enter your full name"
                                           class="w-full rounded-xl border border-slate-300 bg-white text-slate-900 px-3.5 py-2.5 text-sm focus:border-[#031b4e] focus:ring-2 focus:ring-[#031b4e]/15 outline-none">
                                </div>

                                <div>
                                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">
                                        Verified Email Address
                                    </label>
                                    <input type="email" value="{{ $agreement->recipient_email }}" readonly
                                           class="w-full rounded-xl border border-slate-200 bg-slate-100 text-slate-600 px-3.5 py-2.5 text-sm cursor-not-allowed">
                                </div>

                                <div>
                                    <label for="recipient_phone" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">
                                        Phone Number <span class="text-slate-400 font-normal">(Optional)</span>
                                    </label>
                                    <input type="text" id="recipient_phone" name="recipient_phone"
                                           value="{{ old('recipient_phone', $agreement->recipient_phone) }}"
                                           placeholder="+91 98XXXXXXXX"
                                           class="w-full rounded-xl border border-slate-300 bg-white text-slate-900 px-3.5 py-2.5 text-sm focus:border-[#031b4e] focus:ring-2 focus:ring-[#031b4e]/15 outline-none">
                                </div>
                            </div>

                            <!-- Identity Verification: Live Camera & Location -->
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                                <!-- Live Camera Photo -->
                                <div class="border border-slate-200 rounded-2xl p-4 sm:p-5 bg-slate-50/70 space-y-3">
                                    <div class="flex items-center justify-between">
                                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700 flex items-center gap-2">
                                            <i class="fas fa-camera text-[#0b6e87]"></i>
                                            <span>Live Camera Photo <span class="text-red-500">*</span></span>
                                        </h3>
                                        <span id="camera-badge" class="text-[11px] font-bold px-2.5 py-0.5 rounded-full {{ old('live_photo') ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">
                                            {{ old('live_photo') ? 'Captured' : 'Required' }}
                                        </span>
                                    </div>

                                    <input type="hidden" name="live_photo" id="live_photo_input" value="{{ old('live_photo') }}">

                                    <div id="camera-preview-box" class="w-full aspect-video bg-slate-900 rounded-xl overflow-hidden relative border border-slate-300 {{ old('live_photo') ? 'hidden' : '' }}">
                                        <video id="standaloneCameraFeed" class="w-full h-full object-cover" autoplay playsinline muted></video>
                                        <div id="camera-start-overlay" class="absolute inset-0 flex flex-col items-center justify-center bg-slate-900/80 text-white p-4 text-center gap-3">
                                            <i class="fas fa-video text-2xl text-blue-300"></i>
                                            <p class="text-xs text-slate-200 max-w-xs">Allow camera access to capture your live verification selfie.</p>
                                            <button type="button" id="start-camera-btn"
                                                    class="bg-[#031b4e] hover:bg-blue-900 text-white px-4 py-2 rounded-xl text-xs font-bold shadow-md transition-colors cursor-pointer inline-flex items-center gap-2">
                                                <i class="fas fa-camera"></i> Start Camera
                                            </button>
                                        </div>
                                    </div>

                                    <div id="captured-photo-box" class="w-full aspect-video bg-slate-100 rounded-xl overflow-hidden relative border border-emerald-300 {{ old('live_photo') ? '' : 'hidden' }}">
                                        <img id="captured-photo-img" src="{{ old('live_photo') }}" alt="Live Photo Preview" class="w-full h-full object-cover">
                                        <button type="button" id="retake-photo-btn"
                                                class="absolute top-2 right-2 bg-rose-600 hover:bg-rose-700 text-white px-3 py-1.5 rounded-lg text-xs font-bold shadow cursor-pointer inline-flex items-center gap-1.5">
                                            <i class="fas fa-redo"></i> Retake
                                        </button>
                                    </div>

                                    <div id="capture-btn-wrap" class="hidden flex justify-center">
                                        <button type="button" id="capture-photo-btn"
                                                class="bg-emerald-600 hover:bg-emerald-700 text-white px-5 py-2 rounded-xl text-xs font-bold shadow-md transition-colors cursor-pointer inline-flex items-center gap-2">
                                            <i class="fas fa-camera"></i> Capture Photo
                                        </button>
                                    </div>
                                    <p id="camera-error-text" class="hidden text-xs text-rose-600 font-medium text-center"></p>
                                </div>

                                <!-- Live Location & Audit Info -->
                                <div class="flex flex-col gap-4">
                                    <div class="border border-slate-200 rounded-2xl p-4 sm:p-5 bg-slate-50/70 space-y-3">
                                        <div class="flex items-center justify-between">
                                            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700 flex items-center gap-2">
                                                <i class="fas fa-map-marker-alt text-[#0b6e87]"></i>
                                                <span>Live Location (GPS) <span class="text-red-500">*</span></span>
                                            </h3>
                                            <button type="button" id="retry-location-btn"
                                                    class="px-3 py-1 rounded-lg bg-white border border-slate-300 hover:bg-slate-100 text-xs font-bold text-slate-700 cursor-pointer">
                                                <i class="fas fa-sync-alt mr-1"></i> Detect / Retry
                                            </button>
                                        </div>

                                        <input type="hidden" name="latitude" id="latitude_input" value="{{ old('latitude') }}">
                                        <input type="hidden" name="longitude" id="longitude_input" value="{{ old('longitude') }}">

                                        <div class="flex items-center gap-3 bg-white border border-slate-200 rounded-xl p-3.5">
                                            <div id="location-status-icon" class="w-10 h-10 rounded-full flex items-center justify-center shrink-0 {{ old('latitude') && old('longitude') ? 'bg-emerald-100 text-emerald-600' : 'bg-rose-100 text-rose-600' }}">
                                                <i class="fas {{ old('latitude') && old('longitude') ? 'fa-check' : 'fa-map-marker-alt' }}"></i>
                                            </div>
                                            <div class="min-w-0">
                                                <p id="location-status-title" class="text-sm font-bold text-slate-800">
                                                    {{ old('latitude') && old('longitude') ? 'Location Captured' : 'Detecting Location...' }}
                                                </p>
                                                <p id="location-coords-text" class="text-xs text-slate-500 font-mono truncate">
                                                    {{ old('latitude') && old('longitude') ? number_format((float) old('latitude'), 5) . ', ' . number_format((float) old('longitude'), 5) : 'Please allow browser location permission' }}
                                                </p>
                                            </div>
                                        </div>
                                        <p id="location-error-text" class="hidden text-xs text-rose-600 font-medium"></p>
                                    </div>

                                    <div class="border border-slate-200 rounded-2xl p-4 sm:p-5 bg-slate-50/70 space-y-2">
                                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700 flex items-center gap-2">
                                            <i class="fas fa-shield-alt text-emerald-600"></i>
                                            <span>Automatic Security Audit Trail</span>
                                        </h3>
                                        <p class="text-xs text-slate-600 leading-relaxed">
                                            Upon submission, your <strong>Live Photo</strong>, <strong>GPS Coordinates</strong>, <strong>IP Address</strong>, <strong>Device / Browser Info</strong>, and <strong>IST Timestamp</strong> are permanently recorded on the signed PDF agreement.
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <!-- Signature Mode Switcher -->
                            <div>
                                <div class="flex flex-wrap items-center justify-between gap-3 mb-2">
                                    <label class="text-xs font-bold uppercase tracking-wider text-slate-600">
                                        Digital Signature <span class="text-red-500">*</span>
                                    </label>
                                    <div class="inline-flex rounded-xl bg-slate-100 p-1 text-xs font-bold">
                                        <button type="button" id="tab-draw-btn"
                                                class="px-3.5 py-1.5 rounded-lg bg-white text-[#031b4e] shadow-sm transition-all cursor-pointer">
                                            <i class="fas fa-pen-nib mr-1"></i> Draw
                                        </button>
                                        <button type="button" id="tab-type-btn"
                                                class="px-3.5 py-1.5 rounded-lg text-slate-600 hover:text-slate-900 transition-all cursor-pointer">
                                            <i class="fas fa-keyboard mr-1"></i> Type
                                        </button>
                                        <button type="button" id="tab-upload-btn"
                                                class="px-3.5 py-1.5 rounded-lg text-slate-600 hover:text-slate-900 transition-all cursor-pointer">
                                            <i class="fas fa-upload mr-1"></i> Upload
                                        </button>
                                    </div>
                                </div>

                                <input type="hidden" name="signature_type" id="signature_type_input" value="{{ old('signature_type', 'draw') }}">
                                <input type="hidden" name="drawn_signature" id="drawn_signature_input" value="{{ old('drawn_signature') }}">

                                <div id="draw-panel" class="space-y-2">
                                    <div class="border-2 border-dashed border-slate-300 rounded-2xl bg-white p-2">
                                        <canvas id="standalone-sig-pad" width="760" height="200"
                                                class="w-full h-44 bg-white rounded-xl cursor-crosshair block"
                                                style="touch-action: none;"></canvas>
                                    </div>
                                    <div class="flex items-center justify-between text-xs">
                                        <span id="sig-status-text" class="text-slate-500">
                                            <i class="fas fa-pen mr-1"></i> Sign inside the white box using your mouse, trackpad, or finger.
                                        </span>
                                        <button type="button" id="clear-sig-btn"
                                                class="px-3 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold cursor-pointer">
                                            <i class="fas fa-eraser mr-1"></i> Clear
                                        </button>
                                    </div>
                                </div>

                                <div id="type-panel" class="hidden space-y-3">
                                    <input type="text" id="typed_signature" name="typed_signature"
                                           value="{{ old('typed_signature', $agreement->recipient_name) }}"
                                           placeholder="Type your full name as your electronic signature"
                                           class="w-full rounded-xl border border-slate-300 bg-white text-slate-900 px-4 py-3 text-sm focus:border-[#031b4e] focus:ring-2 focus:ring-[#031b4e]/15 outline-none">
                                    <div class="border border-slate-200 rounded-xl bg-slate-50 px-5 py-4 text-center">
                                        <span class="text-[11px] uppercase tracking-wider text-slate-400 block mb-1">Signature Preview</span>
                                        <div id="typed-preview" class="font-serif italic text-2xl font-bold text-slate-900 min-h-[2rem]">
                                            {{ old('typed_signature', $agreement->recipient_name) ?: 'Your Signature' }}
                                        </div>
                                    </div>
                                </div>

                                <div id="upload-panel" class="hidden space-y-2">
                                    <label for="signature_file_input"
                                           class="w-full min-h-[140px] flex flex-col items-center justify-center border-2 border-dashed border-slate-300 rounded-2xl bg-slate-50 hover:bg-slate-100 transition-colors cursor-pointer p-4 relative overflow-hidden">
                                        <div id="upload-sig-placeholder" class="flex flex-col items-center justify-center text-center">
                                            <i class="fas fa-cloud-upload-alt text-2xl text-[#031b4e] mb-2"></i>
                                            <span class="text-xs font-bold text-slate-700">Click to upload signature image (PNG / JPG, max 2MB)</span>
                                        </div>
                                        <img id="upload-sig-preview" src="" alt="Uploaded Signature Preview" class="hidden max-h-32 object-contain bg-white rounded-lg p-1">
                                        <input type="file" id="signature_file_input" name="signature_file" accept="image/png,image/jpeg,image/jpg" class="hidden">
                                    </label>
                                </div>
                            </div>

                            <label class="flex items-start gap-3 p-4 rounded-xl bg-slate-50 border border-slate-200 cursor-pointer">
                                <input type="checkbox" name="terms_accepted" id="terms_accepted" value="1"
                                       {{ old('terms_accepted') ? 'checked' : '' }} required
                                       class="mt-1 h-4 w-4 rounded border-slate-300 text-[#031b4e] focus:ring-[#031b4e]">
                                <span class="text-xs sm:text-sm text-slate-700 leading-relaxed">
                                    I confirm that I have read, understood, and voluntarily accept all terms of this <strong>Vedanta Placement Agency Service Agreement</strong>, and I consent to executing it electronically via this secure digital signing link.
                                </span>
                            </label>

                            <div class="flex flex-wrap items-center justify-between gap-3 pt-2">
                                <p class="text-xs text-slate-500">
                                    <i class="fas fa-lock text-emerald-600 mr-1"></i>
                                    Signed timestamp and audit details are recorded automatically upon submission.
                                </p>
                                <button type="submit" id="submit-agreement-btn"
                                        class="inline-flex items-center gap-2 bg-[#031b4e] hover:bg-blue-900 text-white font-bold text-sm px-7 py-3 rounded-xl shadow-md transition-all">
                                    <i class="fas fa-check-double"></i>
                                    <span>Sign &amp; Submit Agreement</span>
                                </button>
                            </div>
                        </form>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

@if(!$isSigned && !$isExpired)
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('standalone-sign-form');
    const canvas = document.getElementById('standalone-sig-pad');
    const ctx = canvas.getContext('2d');
    const sigTypeInput = document.getElementById('signature_type_input');
    const drawnInput = document.getElementById('drawn_signature_input');
    const tabDrawBtn = document.getElementById('tab-draw-btn');
    const tabTypeBtn = document.getElementById('tab-type-btn');
    const tabUploadBtn = document.getElementById('tab-upload-btn');
    const drawPanel = document.getElementById('draw-panel');
    const typePanel = document.getElementById('type-panel');
    const uploadPanel = document.getElementById('upload-panel');
    const clearBtn = document.getElementById('clear-sig-btn');
    const statusText = document.getElementById('sig-status-text');
    const typedInput = document.getElementById('typed_signature');
    const typedPreview = document.getElementById('typed-preview');
    const signerNameInput = document.getElementById('signer_name');
    const sigFileInput = document.getElementById('signature_file_input');
    const uploadSigPlaceholder = document.getElementById('upload-sig-placeholder');
    const uploadSigPreview = document.getElementById('upload-sig-preview');

    const alertBox = document.getElementById('client-validation-alert');
    const alertMsg = document.getElementById('client-validation-msg');

    // Camera elements
    const videoEl = document.getElementById('standaloneCameraFeed');
    const cameraPreviewBox = document.getElementById('camera-preview-box');
    const cameraStartOverlay = document.getElementById('camera-start-overlay');
    const startCameraBtn = document.getElementById('start-camera-btn');
    const captureBtnWrap = document.getElementById('capture-btn-wrap');
    const capturePhotoBtn = document.getElementById('capture-photo-btn');
    const capturedPhotoBox = document.getElementById('captured-photo-box');
    const capturedPhotoImg = document.getElementById('captured-photo-img');
    const retakePhotoBtn = document.getElementById('retake-photo-btn');
    const livePhotoInput = document.getElementById('live_photo_input');
    const cameraBadge = document.getElementById('camera-badge');
    const cameraErrorText = document.getElementById('camera-error-text');
    let cameraStream = null;

    // Location elements
    const latInput = document.getElementById('latitude_input');
    const lngInput = document.getElementById('longitude_input');
    const locIcon = document.getElementById('location-status-icon');
    const locTitle = document.getElementById('location-status-title');
    const locCoordsText = document.getElementById('location-coords-text');
    const locErrorText = document.getElementById('location-error-text');
    const retryLocBtn = document.getElementById('retry-location-btn');

    let drawing = false;
    let hasStroke = Boolean(drawnInput.value);

    ctx.lineWidth = 2.6;
    ctx.lineCap = 'round';
    ctx.lineJoin = 'round';
    ctx.strokeStyle = '#0f172a';

    function showClientError(msg) {
        alertMsg.textContent = msg;
        alertBox.classList.remove('hidden');
        alertBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    function hideClientError() {
        alertBox.classList.add('hidden');
    }

    // --- Live Camera Logic ---
    function stopCameraStream() {
        if (cameraStream) {
            cameraStream.getTracks().forEach(function (track) { track.stop(); });
            cameraStream = null;
        }
    }

    function startCamera() {
        cameraErrorText.classList.add('hidden');
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            cameraErrorText.textContent = 'Camera is not supported in this browser.';
            cameraErrorText.classList.remove('hidden');
            return;
        }

        navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user' } })
            .then(function (stream) {
                cameraStream = stream;
                videoEl.srcObject = stream;
                videoEl.play();
                cameraStartOverlay.classList.add('hidden');
                captureBtnWrap.classList.remove('hidden');
            })
            .catch(function () {
                cameraErrorText.textContent = 'Unable to access camera. Please allow camera permission in your browser.';
                cameraErrorText.classList.remove('hidden');
            });
    }

    startCameraBtn.addEventListener('click', startCamera);

    capturePhotoBtn.addEventListener('click', function () {
        if (!videoEl.srcObject) return;
        const snapCanvas = document.createElement('canvas');
        snapCanvas.width = videoEl.videoWidth || 640;
        snapCanvas.height = videoEl.videoHeight || 480;
        snapCanvas.getContext('2d').drawImage(videoEl, 0, 0, snapCanvas.width, snapCanvas.height);
        const dataUrl = snapCanvas.toDataURL('image/jpeg', 0.85);
        livePhotoInput.value = dataUrl;
        capturedPhotoImg.src = dataUrl;
        cameraPreviewBox.classList.add('hidden');
        captureBtnWrap.classList.add('hidden');
        capturedPhotoBox.classList.remove('hidden');
        cameraBadge.textContent = 'Captured';
        cameraBadge.className = 'text-[11px] font-bold px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-700';
        hideClientError();
        stopCameraStream();
    });

    retakePhotoBtn.addEventListener('click', function () {
        livePhotoInput.value = '';
        capturedPhotoImg.src = '';
        capturedPhotoBox.classList.add('hidden');
        cameraPreviewBox.classList.remove('hidden');
        cameraStartOverlay.classList.remove('hidden');
        cameraBadge.textContent = 'Required';
        cameraBadge.className = 'text-[11px] font-bold px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-700';
        startCamera();
    });

    window.addEventListener('beforeunload', stopCameraStream);

    // --- Live Location Logic ---
    function fetchLocation() {
        locErrorText.classList.add('hidden');
        if (!navigator.geolocation) {
            locIcon.className = 'w-10 h-10 rounded-full flex items-center justify-center shrink-0 bg-rose-100 text-rose-600';
            locIcon.innerHTML = '<i class="fas fa-times"></i>';
            locTitle.textContent = 'Location Unsupported';
            locErrorText.textContent = 'Geolocation is not supported by this browser.';
            locErrorText.classList.remove('hidden');
            return;
        }

        locTitle.textContent = 'Detecting Location...';
        navigator.geolocation.getCurrentPosition(
            function (pos) {
                const lat = pos.coords.latitude;
                const lng = pos.coords.longitude;
                latInput.value = lat;
                lngInput.value = lng;
                locIcon.className = 'w-10 h-10 rounded-full flex items-center justify-center shrink-0 bg-emerald-100 text-emerald-600';
                locIcon.innerHTML = '<i class="fas fa-check"></i>';
                locTitle.textContent = 'Location Captured';
                locCoordsText.textContent = lat.toFixed(5) + ', ' + lng.toFixed(5);
                hideClientError();
            },
            function () {
                locIcon.className = 'w-10 h-10 rounded-full flex items-center justify-center shrink-0 bg-rose-100 text-rose-600';
                locIcon.innerHTML = '<i class="fas fa-times"></i>';
                locTitle.textContent = 'Location Required';
                locCoordsText.textContent = 'Permission denied or unavailable';
                locErrorText.textContent = 'Unable to fetch location. Please allow browser location access and click Detect / Retry.';
                locErrorText.classList.remove('hidden');
            },
            { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 }
        );
    }

    retryLocBtn.addEventListener('click', fetchLocation);
    if (!latInput.value || !lngInput.value) {
        fetchLocation();
    }

    // --- Signature Tabs ---
    function setMode(mode) {
        sigTypeInput.value = mode;
        const buttons = [
            { el: tabDrawBtn, key: 'draw' },
            { el: tabTypeBtn, key: 'type' },
            { el: tabUploadBtn, key: 'upload' }
        ];
        buttons.forEach(function (item) {
            if (item.key === mode) {
                item.el.classList.add('bg-white', 'text-[#031b4e]', 'shadow-sm');
                item.el.classList.remove('text-slate-600');
            } else {
                item.el.classList.remove('bg-white', 'text-[#031b4e]', 'shadow-sm');
                item.el.classList.add('text-slate-600');
            }
        });

        drawPanel.classList.toggle('hidden', mode !== 'draw');
        typePanel.classList.toggle('hidden', mode !== 'type');
        uploadPanel.classList.toggle('hidden', mode !== 'upload');

        if (mode === 'type' && !typedInput.value.trim() && signerNameInput.value.trim()) {
            typedInput.value = signerNameInput.value.trim();
            typedPreview.textContent = typedInput.value;
        }
    }

    const initialMode = ['draw', 'type', 'upload'].includes(sigTypeInput.value) ? sigTypeInput.value : 'draw';
    setMode(initialMode);

    tabDrawBtn.addEventListener('click', function () { setMode('draw'); });
    tabTypeBtn.addEventListener('click', function () { setMode('type'); });
    tabUploadBtn.addEventListener('click', function () { setMode('upload'); });

    typedInput.addEventListener('input', function () {
        typedPreview.textContent = typedInput.value.trim() || 'Your Signature';
    });

    sigFileInput.addEventListener('change', function () {
        const file = sigFileInput.files[0];
        if (!file) return;
        if (file.size > 2 * 1024 * 1024) {
            showClientError('Signature image size must be less than 2MB.');
            sigFileInput.value = '';
            return;
        }
        const reader = new FileReader();
        reader.onload = function (ev) {
            uploadSigPreview.src = ev.target.result;
            uploadSigPreview.classList.remove('hidden');
            uploadSigPlaceholder.classList.add('hidden');
            hideClientError();
        };
        reader.readAsDataURL(file);
    });

    function getCanvasPos(e) {
        const rect = canvas.getBoundingClientRect();
        const clientX = e.touches ? e.touches[0].clientX : e.clientX;
        const clientY = e.touches ? e.touches[0].clientY : e.clientY;
        return {
            x: (clientX - rect.left) * (canvas.width / rect.width),
            y: (clientY - rect.top) * (canvas.height / rect.height),
        };
    }

    function startDraw(e) {
        drawing = true;
        const pos = getCanvasPos(e);
        ctx.beginPath();
        ctx.moveTo(pos.x, pos.y);
        e.preventDefault();
    }

    function moveDraw(e) {
        if (!drawing) return;
        const pos = getCanvasPos(e);
        ctx.lineTo(pos.x, pos.y);
        ctx.stroke();
        if (!hasStroke) {
            hasStroke = true;
            statusText.innerHTML = '<i class="fas fa-check-circle text-emerald-600 mr-1"></i> Signature captured.';
        }
        e.preventDefault();
    }

    function endDraw() {
        if (!drawing) return;
        drawing = false;
        ctx.closePath();
        if (hasStroke) {
            drawnInput.value = canvas.toDataURL('image/png');
        }
    }

    if (window.PointerEvent) {
        canvas.addEventListener('pointerdown', startDraw);
        canvas.addEventListener('pointermove', moveDraw);
        window.addEventListener('pointerup', endDraw);
    } else {
        canvas.addEventListener('mousedown', startDraw);
        canvas.addEventListener('mousemove', moveDraw);
        window.addEventListener('mouseup', endDraw);
        canvas.addEventListener('touchstart', startDraw, { passive: false });
        canvas.addEventListener('touchmove', moveDraw, { passive: false });
        window.addEventListener('touchend', endDraw);
    }

    clearBtn.addEventListener('click', function () {
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        hasStroke = false;
        drawnInput.value = '';
        statusText.innerHTML = '<i class="fas fa-pen mr-1"></i> Sign inside the white box using your mouse, trackpad, or finger.';
    });

    form.addEventListener('submit', function (e) {
        hideClientError();

        if (!livePhotoInput.value.trim()) {
            e.preventDefault();
            showClientError('Please capture your live camera photo before submitting.');
            return;
        }

        if (!latInput.value.trim() || !lngInput.value.trim()) {
            e.preventDefault();
            showClientError('Please allow and capture your live GPS location before submitting.');
            fetchLocation();
            return;
        }

        if (sigTypeInput.value === 'draw') {
            if (!hasStroke) {
                e.preventDefault();
                showClientError('Please draw your signature in the signature box (or switch to Type / Upload).');
                return;
            }
            drawnInput.value = canvas.toDataURL('image/png');
        } else if (sigTypeInput.value === 'upload') {
            if (!sigFileInput.files || sigFileInput.files.length === 0) {
                e.preventDefault();
                showClientError('Please upload your signature image.');
                return;
            }
        } else if (!typedInput.value.trim()) {
            e.preventDefault();
            showClientError('Please type your signature name.');
            typedInput.focus();
        }
    });
});
</script>
@endpush
@endif
@endsection
