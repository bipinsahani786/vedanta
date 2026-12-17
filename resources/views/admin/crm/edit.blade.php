@extends('layouts.admin')

@section('title', 'Edit Candidate Profile')
@section('subtitle', 'Edit personal, professional, and document details for this candidate.')

@section('actions')
    <a href="{{ route('admin.crm.show', $user->id) }}" class="px-5 py-2.5 bg-gray-600 text-white hover:bg-gray-700 rounded-xl text-sm font-semibold transition-all shadow-sm">
        &larr; Back to Profile
    </a>
@endsection

@section('content')
<div class="bg-white rounded-2xl border border-gray-100 shadow-sm">
    <form action="{{ route('admin.crm.update', $user->id) }}" method="POST" enctype="multipart/form-data" class="p-8 space-y-8">
        @csrf
        @method('PUT')

        @if($errors->any())
            <div class="bg-red-50 text-red-600 p-4 rounded-xl text-sm font-medium border border-red-100">
                <ul class="list-disc list-inside">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Section 1: Account Setup -->
        <div>
            <h3 class="text-lg font-bold text-gray-900 border-b border-gray-100 pb-2 mb-4">1. Account Details</h3>
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Full Name <span class="text-red-500">*</span></label>
                    <input type="text" name="name" value="{{ old('name', $user->name) }}" required class="w-full rounded-lg border-gray-300 shadow-sm text-sm py-2.5 px-3 focus:ring-blue-500 focus:border-blue-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Email Address <span class="text-red-500">*</span></label>
                    <input type="email" name="email" value="{{ old('email', $user->email) }}" required class="w-full rounded-lg border-gray-300 shadow-sm text-sm py-2.5 px-3 focus:ring-blue-500 focus:border-blue-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Phone Number <span class="text-red-500">*</span></label>
                    <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" required class="w-full rounded-lg border-gray-300 shadow-sm text-sm py-2.5 px-3 focus:ring-blue-500 focus:border-blue-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Set Temporary Password</label>
                    <input type="password" name="password" class="w-full rounded-lg border-gray-300 shadow-sm text-sm py-2.5 px-3 focus:ring-blue-500 focus:border-blue-500" placeholder="Leave blank to keep current password">
                    <label class="mt-1.5 inline-flex items-center gap-1.5 text-[11px] text-gray-600 cursor-pointer">
                        <input type="checkbox" name="require_password_change" value="1" checked class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                        <span>Require password change on next login (existing passwords are encrypted and hidden)</span>
                    </label>
                </div>
            </div>
        </div>

        <!-- Section 2: Personal Details -->
        <div>
            <h3 class="text-lg font-bold text-gray-900 border-b border-gray-100 pb-2 mb-4">2. Personal Details</h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Gender <span class="text-red-500">*</span></label>
                    <select name="gender" required class="w-full rounded-lg border-gray-300 shadow-sm text-sm py-2.5 px-3 focus:ring-blue-500 focus:border-blue-500">
                        <option value="">Select Gender</option>
                        <option value="Male" {{ old('gender', $profile->gender) == 'Male' ? 'selected' : '' }}>Male</option>
                        <option value="Female" {{ old('gender', $profile->gender) == 'Female' ? 'selected' : '' }}>Female</option>
                        <option value="Other" {{ old('gender', $profile->gender) == 'Other' ? 'selected' : '' }}>Other</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Date of Birth <span class="text-red-500">*</span></label>
                    <input type="date" name="date_of_birth" value="{{ old('date_of_birth', $profile->date_of_birth ? $profile->date_of_birth->format('Y-m-d') : '') }}" required class="w-full rounded-lg border-gray-300 shadow-sm text-sm py-2.5 px-3 focus:ring-blue-500 focus:border-blue-500">
                </div>
                <div class="md:col-span-3">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Full Address <span class="text-red-500">*</span></label>
                    <textarea name="address" rows="2" required class="w-full rounded-lg border-gray-300 shadow-sm text-sm py-2.5 px-3 focus:ring-blue-500 focus:border-blue-500">{{ old('address', $profile->address) }}</textarea>
                </div>
            </div>
        </div>

        <!-- Section 3: Professional Details & Preferences -->
        <div>
            <h3 class="text-lg font-bold text-gray-900 border-b border-gray-100 pb-2 mb-4">3. Professional Details & Preferences</h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Teaching Category <span class="text-red-500">*</span></label>
                    <select name="category_id" required class="w-full rounded-lg border-gray-300 shadow-sm text-sm py-2.5 px-3 focus:ring-blue-500 focus:border-blue-500">
                        <option value="">Select Category</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" {{ old('category_id', $profile->category_id) == $category->id ? 'selected' : '' }}>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Subject <span class="text-red-500">*</span></label>
                    <select name="subject_id" required class="w-full rounded-lg border-gray-300 shadow-sm text-sm py-2.5 px-3 focus:ring-blue-500 focus:border-blue-500">
                        <option value="">Select Subject</option>
                        @foreach($subjects as $subject)
                            <option value="{{ $subject->id }}" {{ old('subject_id', $profile->subject_id) == $subject->id ? 'selected' : '' }}>{{ $subject->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Highest Qualification <span class="text-red-500">*</span></label>
                    <select name="highest_qualification_id" required class="w-full rounded-lg border-gray-300 shadow-sm text-sm py-2.5 px-3 focus:ring-blue-500 focus:border-blue-500">
                        <option value="">Select Qualification</option>
                        @foreach($qualifications as $qual)
                            <option value="{{ $qual->id }}" {{ old('highest_qualification_id', $profile->highest_qualification_id) == $qual->id ? 'selected' : '' }}>{{ $qual->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <!-- Additional Qualifications -->
                @php
                    $dbQualNames = $qualifications->pluck('name')->toArray();
                    $allUserQuals = array_filter(array_map('trim', explode(',', $profile->other_qualifications ?? '')));
                    $checkedQuals = array_intersect($allUserQuals, $dbQualNames);
                    $customQuals = array_diff($allUserQuals, $dbQualNames);
                    $customQualString = implode(', ', $customQuals);
                @endphp
            <div class="bg-gray-50 p-5 rounded-xl border border-gray-200 mb-6">
                <label class="block text-sm font-bold text-gray-700 mb-3">Other / Additional Qualifications & Certifications</label>
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 lg:grid-cols-5 gap-3 max-h-60 overflow-y-auto mb-4 p-3 bg-white rounded-lg border border-gray-100">
                        @foreach($qualifications as $qual)
                            <label class="flex items-start space-x-2 text-sm text-gray-700 cursor-pointer hover:bg-gray-50 p-1.5 rounded transition-colors">
                                <input type="checkbox" name="other_qualifications[]" value="{{ $qual->name }}"
                                    {{ in_array($qual->name, $allUserQuals) ? 'checked' : '' }}
                                    class="mt-0.5 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                <span class="leading-snug">{{ $qual->name }}</span>
                            </label>
                        @endforeach
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Other Custom Qualification (If not in list):</label>
                        <input type="text" name="custom_qualification" value="{{ old('custom_qualification', $customQualString) }}" placeholder="E.g. CTET Paper 2, P.G. Diploma" class="w-full rounded-lg border-gray-300 shadow-sm text-xs py-2 px-3 focus:ring-blue-500 focus:border-blue-500">
                    </div>
                </div>

            <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Years of Experience <span class="text-red-500">*</span></label>
                    <input type="number" name="experience_years" value="{{ old('experience_years', $profile->experience_years) }}" required min="0" class="w-full rounded-lg border-gray-300 shadow-sm text-sm py-2.5 px-3 focus:ring-blue-500 focus:border-blue-500">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Current Salary</label>
                    <input type="text" name="current_salary" value="{{ old('current_salary', $profile->current_salary) }}" placeholder="e.g. 30,000" class="w-full rounded-lg border-gray-300 shadow-sm text-sm py-2.5 px-3 focus:ring-blue-500 focus:border-blue-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Expected Salary</label>
                    <input type="text" name="expected_salary" value="{{ old('expected_salary', $profile->expected_salary) }}" placeholder="e.g. 40,000" class="w-full rounded-lg border-gray-300 shadow-sm text-sm py-2.5 px-3 focus:ring-blue-500 focus:border-blue-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Preferred State <span class="text-red-500">*</span></label>
                    <select name="preferred_state_id" required class="w-full rounded-lg border-gray-300 shadow-sm text-sm py-2.5 px-3 focus:ring-blue-500 focus:border-blue-500">
                        <option value="">Select State</option>
                        @foreach($states as $state)
                            <option value="{{ $state->id }}" {{ old('preferred_state_id', $profile->preferred_state_id) == $state->id ? 'selected' : '' }}>{{ $state->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Preferred City <span class="text-red-500">*</span></label>
                    <select name="preferred_city_id" required class="w-full rounded-lg border-gray-300 shadow-sm text-sm py-2.5 px-3 focus:ring-blue-500 focus:border-blue-500">
                        <option value="">Select City</option>
                        @foreach($cities as $city)
                            <option value="{{ $city->id }}" {{ old('preferred_city_id', $profile->preferred_city_id) == $city->id ? 'selected' : '' }}>{{ $city->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">English Fluency</label>
                    <select name="english_fluency" class="w-full rounded-lg border-gray-300 shadow-sm text-sm py-2.5 px-3 focus:ring-blue-500 focus:border-blue-500">
                        <option value="">Select Fluency</option>
                        <option value="beginner" {{ old('english_fluency', $profile->english_fluency) == 'beginner' ? 'selected' : '' }}>Beginner</option>
                        <option value="intermediate" {{ old('english_fluency', $profile->english_fluency) == 'intermediate' ? 'selected' : '' }}>Intermediate</option>
                        <option value="fluent" {{ old('english_fluency', $profile->english_fluency) == 'fluent' ? 'selected' : '' }}>Fluent</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Residential Preference</label>
                    <select name="residential_preference" class="w-full rounded-lg border-gray-300 shadow-sm text-sm py-2.5 px-3 focus:ring-blue-500 focus:border-blue-500">
                        <option value="">Select Option</option>
                        <option value="residential" {{ old('residential_preference', $profile->residential_preference) == 'residential' ? 'selected' : '' }}>Residential</option>
                        <option value="day" {{ old('residential_preference', $profile->residential_preference) == 'day' ? 'selected' : '' }}>Day</option>
                        <option value="both" {{ old('residential_preference', $profile->residential_preference) == 'both' ? 'selected' : '' }}>Both</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Availability to Join</label>
                    <input type="text" name="availability_to_join" value="{{ old('availability_to_join', $profile->availability_to_join) }}" placeholder="e.g. 15 Days" class="w-full rounded-lg border-gray-300 shadow-sm text-sm py-2.5 px-3 focus:ring-blue-500 focus:border-blue-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Current School</label>
                    <input type="text" name="current_school" value="{{ old('current_school', $profile->current_school) }}" placeholder="School Name" class="w-full rounded-lg border-gray-300 shadow-sm text-sm py-2.5 px-3 focus:ring-blue-500 focus:border-blue-500">
                </div>
            </div>
        </div>

        <!-- Section 4: Document Uploads -->
        <div>
            <h3 class="text-lg font-bold text-gray-900 border-b border-gray-100 pb-2 mb-4">4. Document Updates (Optional)</h3>
            <p class="text-sm text-gray-500 mb-4">Upload new files to replace existing ones. Leave blank to keep existing files.</p>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 bg-gray-50/50 p-6 rounded-xl border border-gray-100">
                <div class="file-upload-wrapper">
                    <label class="block text-sm font-medium text-gray-700 mb-2 flex items-center justify-between">
                        <span>Resume (PDF, DOCX)</span>
                        @if($profile->resume_path)
                            <a href="{{ Storage::url($profile->resume_path) }}" target="_blank" class="text-blue-600 text-xs hover:underline"><i class="fas fa-external-link-alt"></i> View Current</a>
                        @endif
                    </label>
                    <div class="relative border-2 border-dashed border-gray-300 rounded-xl p-4 text-center hover:bg-gray-50 transition-colors">
                        <input type="file" name="resume" accept=".pdf,.doc,.docx" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer file-input">
                        <div class="text-gray-500 text-sm pointer-events-none">
                            <i class="fas fa-cloud-upload-alt text-xl mb-2 text-blue-400"></i>
                            <p class="file-name-display font-medium">Click to upload new Resume</p>
                        </div>
                    </div>
                </div>
                <div class="file-upload-wrapper">
                    <label class="block text-sm font-medium text-gray-700 mb-2 flex items-center justify-between">
                        <span>Profile Photo (JPG, PNG)</span>
                        @if($profile->profile_photo_path)
                            <a href="{{ Storage::url($profile->profile_photo_path) }}" target="_blank" class="text-blue-600 text-xs hover:underline"><i class="fas fa-external-link-alt"></i> View Current</a>
                        @endif
                    </label>
                    <div class="relative border-2 border-dashed border-gray-300 rounded-xl p-4 text-center hover:bg-gray-50 transition-colors">
                        <input type="file" name="profile_photo" accept="image/*" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer file-input">
                        <div class="text-gray-500 text-sm pointer-events-none">
                            <i class="fas fa-image text-xl mb-2 text-blue-400"></i>
                            <p class="file-name-display font-medium">Click to upload new Profile Photo</p>
                        </div>
                    </div>
                </div>
                <div class="file-upload-wrapper">
                    <label class="block text-sm font-medium text-gray-700 mb-2 flex items-center justify-between">
                        <span>Live Photo / ID Photo (JPG, PNG)</span>
                        @if($profile->live_photo_path)
                            <a href="{{ Storage::url($profile->live_photo_path) }}" target="_blank" class="text-blue-600 text-xs hover:underline"><i class="fas fa-external-link-alt"></i> View Current</a>
                        @endif
                    </label>
                    <div class="relative border-2 border-dashed border-gray-300 rounded-xl p-4 text-center hover:bg-gray-50 transition-colors">
                        <input type="file" name="live_photo" accept="image/*" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer file-input">
                        <div class="text-gray-500 text-sm pointer-events-none">
                            <i class="fas fa-camera text-xl mb-2 text-blue-400"></i>
                            <p class="file-name-display font-medium">Click to upload new ID Photo</p>
                        </div>
                    </div>
                </div>
                <div class="file-upload-wrapper">
                    <label class="block text-sm font-medium text-gray-700 mb-2 flex items-center justify-between">
                        <span>Salary Slip (PDF, Image)</span>
                        @if($profile->salary_slip_path)
                            <a href="{{ Storage::url($profile->salary_slip_path) }}" target="_blank" class="text-blue-600 text-xs hover:underline"><i class="fas fa-external-link-alt"></i> View Current</a>
                        @endif
                    </label>
                    <div class="relative border-2 border-dashed border-gray-300 rounded-xl p-4 text-center hover:bg-gray-50 transition-colors">
                        <input type="file" name="salary_slip" accept=".pdf,image/*" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer file-input">
                        <div class="text-gray-500 text-sm pointer-events-none">
                            <i class="fas fa-file-invoice-dollar text-xl mb-2 text-blue-400"></i>
                            <p class="file-name-display font-medium">Click to upload new Salary Slip</p>
                        </div>
                    </div>
                </div>
                <div class="file-upload-wrapper">
                    <label class="block text-sm font-medium text-gray-700 mb-2 flex items-center justify-between">
                        <span>Offer Letter (PDF, Image)</span>
                        @if($profile->offer_letter_path)
                            <a href="{{ Storage::url($profile->offer_letter_path) }}" target="_blank" class="text-blue-600 text-xs hover:underline"><i class="fas fa-external-link-alt"></i> View Current</a>
                        @endif
                    </label>
                    <div class="relative border-2 border-dashed border-gray-300 rounded-xl p-4 text-center hover:bg-gray-50 transition-colors">
                        <input type="file" name="offer_letter" accept=".pdf,image/*" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer file-input">
                        <div class="text-gray-500 text-sm pointer-events-none">
                            <i class="fas fa-envelope-open-text text-xl mb-2 text-blue-400"></i>
                            <p class="file-name-display font-medium">Click to upload new Offer Letter</p>
                        </div>
                    </div>
                </div>
                <div class="file-upload-wrapper">
                    <label class="block text-sm font-medium text-gray-700 mb-2 flex items-center justify-between">
                        <span>Manually Signed Agreement (PDF)</span>
                        @if($profile->agreement_pdf_path || $profile->is_agreement_signed || $profile->signature_data)
                            <a href="{{ route('admin.crm.candidate.download-agreement', $profile->user_id) }}" target="_blank" class="text-blue-600 text-xs hover:underline font-semibold" title="Click to view/download agreement PDF (auto-generates if missing)"><i class="fas fa-external-link-alt"></i> View Current (PDF)</a>
                        @endif
                    </label>
                    <div class="relative border-2 border-dashed border-green-300 rounded-xl p-4 text-center hover:bg-green-50 transition-colors bg-green-50/30">
                        <input type="file" name="agreement_pdf" accept=".pdf" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer file-input">
                        <div class="text-green-700 text-sm pointer-events-none">
                            <i class="fas fa-file-signature text-xl mb-2 text-green-500"></i>
                            <p class="file-name-display font-bold">Click to upload new Agreement</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        @if(!$profile->is_fee_paid)
        <!-- Section 5: Plan & Payment Collection -->
        <div>
            <h3 class="text-lg font-bold text-gray-900 border-b border-gray-100 pb-2 mb-4">5. Collect Payment (Optional)</h3>
            @if($profile->initial_fee_paid || ($profile->paid_amount ?? 0) > 0)
                <div class="mb-4 p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-900 flex items-center gap-2">
                    <i class="fas fa-exclamation-triangle text-amber-600"></i>
                    <span>
                        Candidate already has <strong>₹{{ number_format($profile->paid_amount ?? 0) }}</strong> paid ({{ ucfirst($profile->plan_type ?? 'standard') }} Plan).
                        Leave the fields below empty unless you are collecting an <strong>additional</strong> upgrade balance.
                    </span>
                </div>
            @else
                <p class="text-sm text-gray-500 mb-4">Fill this section only if you are collecting the registration fee manually now.</p>
            @endif
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 bg-blue-50/30 p-6 rounded-xl border border-blue-100">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Select Subscription Plan</label>
                    <select name="plan_type" class="w-full rounded-lg border-gray-300 shadow-sm text-sm py-2.5 px-3 focus:ring-blue-500 focus:border-blue-500">
                        <option value="">Select Plan</option>
                        <option value="standard" {{ old('plan_type') == 'standard' ? 'selected' : '' }}>Standard Plan (₹500)</option>
                        <option value="premium" {{ old('plan_type') == 'premium' ? 'selected' : '' }}>Premium Plan (₹1000)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Payment Mode</label>
                    <select name="payment_method" class="w-full rounded-lg border-gray-300 shadow-sm text-sm py-2.5 px-3 focus:ring-blue-500 focus:border-blue-500">
                        <option value="">Select Mode</option>
                        <option value="CASH" {{ old('payment_method') == 'CASH' ? 'selected' : '' }}>Cash</option>
                        <option value="ONLINE_TRANSFER" {{ old('payment_method') == 'ONLINE_TRANSFER' ? 'selected' : '' }}>Online Transfer (UPI/NEFT)</option>
                        <option value="CHEQUE" {{ old('payment_method') == 'CHEQUE' ? 'selected' : '' }}>Cheque</option>
                        <option value="SPLIT_PAYMENT" {{ old('payment_method') == 'SPLIT_PAYMENT' ? 'selected' : '' }}>Split Payment</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Amount Collected (₹)</label>
                    <input type="number" name="payment_amount" value="{{ old('payment_amount') }}" min="0" placeholder="e.g. 500" class="w-full rounded-lg border-gray-300 shadow-sm text-sm py-2.5 px-3 focus:ring-blue-500 focus:border-blue-500">
                </div>
                <div class="md:col-span-3">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Payment Notes (Optional)</label>
                    <input type="text" name="payment_notes" value="{{ old('payment_notes') }}" placeholder="e.g. Received via GPay, Transaction ID XXXXX..." class="w-full rounded-lg border-gray-300 shadow-sm text-sm py-2.5 px-3 focus:ring-blue-500 focus:border-blue-500">
                </div>
            </div>
        </div>
        @endif

        <!-- Section: Onboarding & Profile Status -->
        <div>
            <h3 class="text-lg font-bold text-gray-900 border-b border-gray-100 pb-2 mb-4">5. Onboarding & Profile Status</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 bg-gray-50/70 p-5 rounded-xl border border-gray-200">
                <label class="flex items-start gap-3 p-3 bg-white rounded-xl border border-gray-200 shadow-xs cursor-pointer hover:border-blue-400 transition-all">
                    <input type="checkbox" name="is_profile_complete" value="1" {{ old('is_profile_complete', $profile->hasCompletedProfileDetails()) ? 'checked' : '' }} class="rounded border-gray-300 text-blue-600 focus:ring-blue-500 mt-1 h-4 w-4">
                    <div>
                        <div class="text-sm font-bold text-gray-800 flex items-center gap-1.5">
                            <span>Profile Completed</span>
                            <span class="text-[10px] bg-emerald-100 text-emerald-700 px-1.5 py-0.5 rounded font-bold">Step 1</span>
                        </div>
                        <div class="text-xs text-gray-500 mt-0.5">Marks candidate profile as complete so candidate dashboard doesn't show incomplete warning.</div>
                    </div>
                </label>
                <label class="flex items-start gap-3 p-3 bg-white rounded-xl border border-gray-200 shadow-xs cursor-pointer hover:border-blue-400 transition-all">
                    <input type="checkbox" name="is_agreement_signed" value="1" {{ old('is_agreement_signed', $profile->is_agreement_signed || !empty($profile->signature_date_time) || !empty($profile->agreement_signed_at) || !empty($profile->agreement_pdf_path) || $profile->is_manual_agreement) ? 'checked' : '' }} class="rounded border-gray-300 text-blue-600 focus:ring-blue-500 mt-1 h-4 w-4">
                    <div>
                        <div class="text-sm font-bold text-gray-800 flex items-center gap-1.5">
                            <span>Agreement Verified / Signed</span>
                            <span class="text-[10px] bg-blue-100 text-blue-700 px-1.5 py-0.5 rounded font-bold">Step 2</span>
                        </div>
                        <div class="text-xs text-gray-500 mt-0.5">Marks terms & agreement signed so candidate can proceed smoothly without pending agreement.</div>
                    </div>
                </label>
            </div>
        </div>

        <div class="pt-6 border-t border-gray-100 flex justify-end">
            <button type="submit" class="px-8 py-3 bg-blue-600 text-white rounded-xl font-bold text-sm hover:bg-blue-700 transition-colors shadow-sm flex items-center gap-2">
                <i class="fas fa-save"></i> Update Profile
            </button>
        </div>
    </form>
</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const categorySelect = document.querySelector('select[name="category_id"]');
        const subjectSelect = document.querySelector('select[name="subject_id"]');
        const currentSubjectId = '{{ old("subject_id", $profile->subject_id) }}';
        
        if (categorySelect && subjectSelect) {
            categorySelect.addEventListener('change', function() {
                const categoryId = this.value;
                subjectSelect.innerHTML = '<option value="">Loading...</option>';
                
                if (categoryId) {
                    fetch(`/api/categories/${categoryId}/subjects`)
                        .then(response => response.json())
                        .then(data => {
                            subjectSelect.innerHTML = '<option value="">Select Subject</option>';
                            data.forEach(subject => {
                                const selected = (subject.id == currentSubjectId) ? 'selected' : '';
                                subjectSelect.innerHTML += `<option value="${subject.id}" ${selected}>${subject.name}</option>`;
                            });
                        })
                        .catch(error => {
                            console.error('Error fetching subjects:', error);
                            subjectSelect.innerHTML = '<option value="">Select Subject</option>';
                        });
                } else {
                    subjectSelect.innerHTML = '<option value="">Select Subject</option>';
                }
            });

            // Trigger change on load if category is selected
            if (categorySelect.value && !subjectSelect.value) {
                categorySelect.dispatchEvent(new Event('change'));
            }
        }

        const stateSelect = document.querySelector('select[name="preferred_state_id"]');
        const citySelect = document.querySelector('select[name="preferred_city_id"]');
        const currentCityId = '{{ old("preferred_city_id", $profile->preferred_city_id) }}';

        if (stateSelect && citySelect) {
            stateSelect.addEventListener('change', function() {
                const stateId = this.value;
                citySelect.innerHTML = '<option value="">Loading...</option>';
                
                if (stateId) {
                    fetch(`/api/states/${stateId}/cities`)
                        .then(response => response.json())
                        .then(data => {
                            citySelect.innerHTML = '<option value="">Select City</option>';
                            data.forEach(city => {
                                const selected = (city.id == currentCityId) ? 'selected' : '';
                                citySelect.innerHTML += `<option value="${city.id}" ${selected}>${city.name}</option>`;
                            });
                        })
                        .catch(error => {
                            console.error('Error fetching cities:', error);
                            citySelect.innerHTML = '<option value="">Select City</option>';
                        });
                } else {
                    citySelect.innerHTML = '<option value="">Select City</option>';
                }
            });

            // Trigger change on load if state is selected
            if (stateSelect.value && !citySelect.value) {
                stateSelect.dispatchEvent(new Event('change'));
            }
        }

        // Handle File Upload UI
        const fileInputs = document.querySelectorAll('.file-input');
        fileInputs.forEach(input => {
            input.addEventListener('change', function() {
                const wrapper = this.closest('.file-upload-wrapper');
                const nameDisplay = wrapper.querySelector('.file-name-display');
                const dropZone = this.closest('.border-dashed');
                
                if (this.files && this.files.length > 0) {
                    nameDisplay.textContent = this.files[0].name;
                    nameDisplay.classList.add('text-green-600');
                    dropZone.classList.add('border-green-400', 'bg-green-50');
                } else {
                    nameDisplay.textContent = 'Click to upload new file';
                    nameDisplay.classList.remove('text-green-600');
                    dropZone.classList.remove('border-green-400', 'bg-green-50');
                }
            });
        });
    });
</script>
@endpush
@endsection
