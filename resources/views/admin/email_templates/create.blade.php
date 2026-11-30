@extends('layouts.admin')

@section('title', 'Create Email Template')
@section('subtitle', 'Design a rich, responsive reusable email template')

@section('actions')
    <a href="{{ route('admin.email-templates.index') }}" class="px-5 py-2.5 bg-gray-600 text-white hover:bg-gray-700 rounded-xl text-sm font-semibold transition-all shadow-sm">
        &larr; Back to Templates
    </a>
@endsection

@section('content')
<div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
    <div class="flex flex-col lg:flex-row">
        <!-- Form Section -->
        <div class="w-full lg:w-3/4 p-5 sm:p-8 border-b lg:border-b-0 lg:border-r border-gray-100 min-w-0">
            <form action="{{ route('admin.email-templates.store') }}" method="POST" class="space-y-6"
                  onsubmit="if (!EmailStudio.getHtml('emailTemplateStudio').trim()) { alert('Please enter Email Body content.'); return false; }">
                @csrf

                @if($errors->any())
                    <div class="bg-red-50 text-red-600 p-4 rounded-xl text-sm font-medium border border-red-100">
                        <ul class="list-disc list-inside">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-2">Template Name <span class="text-red-500">*</span></label>
                        <input type="text" name="name" value="{{ old('name') }}" required placeholder="e.g. Candidate Registration Welcome" class="w-full rounded-xl border-gray-300 shadow-sm text-sm py-3 px-4 focus:ring-blue-500 focus:border-blue-500">
                        <p class="text-xs text-gray-500 mt-1">This is for your internal reference only.</p>
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-2">Email Subject <span class="text-red-500">*</span></label>
                        <input type="text" name="subject" id="email_subject_input" value="{{ old('subject') }}" required placeholder="e.g. Welcome to Vedanta, {name}!" class="w-full rounded-xl border-gray-300 shadow-sm text-sm py-3 px-4 focus:ring-blue-500 focus:border-blue-500">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-2">Email Body <span class="text-red-500">*</span></label>
                    @php
                        $defaultTemplateBody = '<p>Dear <strong>{name}</strong>,</p><p>We are writing to inform you about an important update regarding your profile with Vedanta Placement Agency.</p><p>Your current category is <strong>{category}</strong> and your subject is <strong>{subject}</strong>.</p><p>If you have any questions, please feel free to reach out to our support team.</p><br><p>Best regards,<br><strong>Vedanta Team</strong></p>';
                    @endphp
                    @include('admin.email_templates.partials.studio', [
                        'studioId' => 'emailTemplateStudio',
                        'inputName' => 'body',
                        'inputId' => 'body-editor',
                        'subjectInputId' => 'email_subject_input',
                        'initialValue' => old('body', $defaultTemplateBody),
                        'minHeight' => 380,
                        'showStarterLayouts' => true,
                    ])
                </div>

                <div class="pt-4 flex justify-end gap-3">
                    <button type="submit" class="px-8 py-3 bg-blue-600 text-white rounded-xl font-bold text-sm hover:bg-blue-700 transition-colors shadow-sm flex items-center gap-2 cursor-pointer">
                        <i class="fas fa-save"></i> Save Template
                    </button>
                </div>
            </form>
        </div>

        <!-- Reference Section -->
        <div class="w-full lg:w-1/4 p-6 bg-gray-50/60">
            @include('admin.email_templates.partials.tags-sidebar', ['studioId' => 'emailTemplateStudio'])
        </div>
    </div>
</div>
@endsection
