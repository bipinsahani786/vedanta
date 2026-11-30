@php
    $targetStudioId = $studioId ?? 'emailTemplateStudio';
    $tagGroups = [
        'General' => [
            ['tag' => '{name}', 'hint' => 'Recipient full name'],
            ['tag' => '{email}', 'hint' => 'Recipient email'],
            ['tag' => '{phone}', 'hint' => 'Recipient phone'],
        ],
        'Candidates & Billing' => [
            ['tag' => '{category}', 'hint' => 'Teaching category (PRT/TGT/PGT)'],
            ['tag' => '{subject}', 'hint' => 'Teaching subject'],
            ['tag' => '{plan_type}', 'hint' => 'Registration plan'],
            ['tag' => '{invoice_number}', 'hint' => 'Latest invoice number'],
            ['tag' => '{payment_amount}', 'hint' => 'Payment / invoice amount'],
            ['tag' => '{pending_amount}', 'hint' => 'Pending balance amount'],
            ['tag' => '{due_date}', 'hint' => 'Invoice due date'],
            ['tag' => '{status}', 'hint' => 'Application / invoice status'],
        ],
        'Schools & Interviews' => [
            ['tag' => '{company_name}', 'hint' => 'School / company name'],
            ['tag' => '{school_name}', 'hint' => 'School / institution name'],
            ['tag' => '{job_title}', 'hint' => 'Vacancy title'],
            ['tag' => '{interview_date}', 'hint' => 'Scheduled interview time'],
            ['tag' => '{interview_link}', 'hint' => 'Interview link / address'],
            ['tag' => '{remarks}', 'hint' => 'Admin / school remarks'],
            ['tag' => '{action_url}', 'hint' => 'Portal CTA URL'],
        ],
    ];
@endphp

<div class="space-y-4">
    <div>
        <h3 class="font-bold text-gray-900 mb-1 flex items-center gap-2">
            <i class="fas fa-tags text-blue-500"></i> Dynamic Tags
        </h3>
        <p class="text-xs text-gray-500 leading-relaxed">
            Click any tag to insert it at your cursor in the <strong>Subject</strong> or <strong>Email Body</strong>. Replaced automatically per recipient when sent.
        </p>
    </div>

    <div id="tagInsertNotice_{{ $targetStudioId }}" class="hidden">
        <div class="px-2.5 py-1.5 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-700 text-[11px] font-bold flex items-center gap-1.5">
            <i class="fas fa-check-circle"></i>
            <span id="tagInsertNoticeText_{{ $targetStudioId }}">Inserted tag</span>
        </div>
    </div>

    <div class="space-y-4">
        @foreach($tagGroups as $groupLabel => $items)
            <div>
                <h4 class="text-[11px] font-bold text-gray-500 uppercase tracking-wider mb-2">{{ $groupLabel }}</h4>
                <div class="flex flex-wrap gap-1.5">
                    @foreach($items as $item)
                        <button type="button"
                                onclick="window.EmailStudio && window.EmailStudio.insertTag('{{ $targetStudioId }}', '{{ $item['tag'] }}')"
                                title="{{ $item['hint'] }} — Click to insert"
                                class="text-xs bg-white hover:bg-blue-50 border border-gray-200 hover:border-blue-300 px-2 py-1 rounded-lg text-blue-700 font-mono font-semibold transition-colors cursor-pointer shadow-2xs">
                            {{ $item['tag'] }}
                        </button>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>

    <div class="pt-3 border-t border-gray-200/80 text-[11px] text-gray-500 space-y-1.5">
        <div class="font-bold text-gray-700"><i class="fas fa-lightbulb text-amber-500 mr-1"></i> Quick Tips</div>
        <p>&bull; Click any <strong>image</strong> to resize with corner handles, change alignment (Left / Center / Right / Wrap), or move up &amp; down.</p>
        <p>&bull; Drag &amp; drop or paste screenshots (`Ctrl+V`) straight into the canvas.</p>
        <p>&bull; Check <strong>Email Preview</strong> before saving or sending to verify Desktop &amp; Mobile look.</p>
    </div>
</div>
