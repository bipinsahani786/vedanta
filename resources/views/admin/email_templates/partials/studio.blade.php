@php
    $studioId = $studioId ?? 'emailTemplateStudio';
    $inputName = $inputName ?? 'body';
    $inputId = $inputId ?? 'body-editor';
    $subjectInputId = $subjectInputId ?? 'email_subject_input';
    $initialValue = $initialValue ?? '';
    $minHeight = (int) ($minHeight ?? 380);
    $showStarterLayouts = $showStarterLayouts ?? true;
    $uploadUrl = route('admin.email-templates.upload-image');
    $previewUrl = route('admin.email-templates.preview');
    $testSendUrl = route('admin.email-templates.send-test');
@endphp

<div id="{{ $studioId }}"
     data-email-studio="1"
     data-input-id="{{ $inputId }}"
     data-subject-id="{{ $subjectInputId }}"
     data-upload-url="{{ $uploadUrl }}"
     data-preview-url="{{ $previewUrl }}"
     data-test-url="{{ $testSendUrl }}"
     class="border border-gray-200 rounded-2xl bg-white shadow-xs overflow-hidden">

    <textarea name="{{ $inputName }}" id="{{ $inputId }}" class="hidden">{{ $initialValue }}</textarea>
    <input type="file" id="{{ $studioId }}_imageFileInput" accept="image/jpeg,image/png,image/gif,image/webp" class="hidden">

    <!-- Top Mode Tabs + Actions -->
    <div class="px-3.5 py-2.5 bg-slate-50 border-b border-gray-200 flex flex-wrap items-center justify-between gap-2">
        <div class="inline-flex items-center bg-gray-200/75 p-1 rounded-xl gap-1">
            <button type="button" data-studio-tab="visual"
                    onclick="EmailStudio.switchMode('{{ $studioId }}', 'visual')"
                    class="px-3 py-1.5 rounded-lg text-xs font-bold bg-white text-blue-700 shadow-xs transition-all cursor-pointer">
                <i class="fas fa-pen-nib mr-1"></i> Visual Editor
            </button>
            <button type="button" data-studio-tab="source"
                    onclick="EmailStudio.switchMode('{{ $studioId }}', 'source')"
                    class="px-3 py-1.5 rounded-lg text-xs font-bold text-gray-600 hover:text-gray-900 transition-all cursor-pointer">
                <i class="fas fa-code mr-1"></i> HTML Code
            </button>
            <button type="button" data-studio-tab="preview"
                    onclick="EmailStudio.switchMode('{{ $studioId }}', 'preview')"
                    class="px-3 py-1.5 rounded-lg text-xs font-bold text-gray-600 hover:text-gray-900 transition-all cursor-pointer">
                <i class="fas fa-desktop mr-1"></i> Email Preview
            </button>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if($showStarterLayouts)
                <div class="flex items-center gap-1.5">
                    <select id="{{ $studioId }}_starterSelect"
                            onchange="EmailStudio.applyStarter('{{ $studioId }}', this.value)"
                            class="text-xs font-semibold rounded-xl border border-gray-300 bg-white text-gray-700 py-1.5 px-2.5 focus:outline-none focus:border-blue-500 cursor-pointer">
                        <option value="">Load Starter Layout...</option>
                        <option value="greeting">Clean Text Greeting</option>
                        <option value="branded">Vedanta Branded Card</option>
                        <option value="banner">Hero Image Banner + CTA</option>
                        <option value="split">Two-Column Image + Info</option>
                    </select>
                </div>
            @endif

            <button type="button"
                    onclick="EmailStudio.openTestModal('{{ $studioId }}')"
                    class="px-3 py-1.5 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 text-xs font-bold transition-colors inline-flex items-center gap-1.5 cursor-pointer">
                <i class="fas fa-paper-plane text-[11px]"></i> Send Test Email
            </button>
        </div>
    </div>

    <!-- Visual Toolbars (Shown in Visual Mode) -->
    <div id="{{ $studioId }}_toolbars" class="bg-white border-b border-gray-200">
        <!-- Row 1: Typography & Formatting -->
        <div class="px-3 py-2 flex flex-wrap items-center gap-1 border-b border-gray-100 text-gray-700">
            <select data-studio-heading onmousedown="EmailStudio.saveSelection('{{ $studioId }}')" onchange="EmailStudio.execBlock('{{ $studioId }}', this.value)"
                    class="text-xs font-semibold border border-gray-200 rounded-lg px-2 py-1 bg-gray-50 hover:bg-white focus:outline-none focus:border-blue-500 cursor-pointer" title="Text Block Style">
                <option value="P">Paragraph</option>
                <option value="H1">Heading 1</option>
                <option value="H2">Heading 2</option>
                <option value="H3">Heading 3</option>
            </select>

            <select onmousedown="EmailStudio.saveSelection('{{ $studioId }}')" onchange="EmailStudio.applyFontFamily('{{ $studioId }}', this.value); this.selectedIndex=0;"
                    class="text-xs font-semibold border border-gray-200 rounded-lg px-2 py-1 bg-gray-50 hover:bg-white focus:outline-none focus:border-blue-500 cursor-pointer" title="Font Family">
                <option value="">Font</option>
                <option value="-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif">Modern Sans</option>
                <option value="Arial, Helvetica, sans-serif">Arial</option>
                <option value="Georgia, 'Times New Roman', serif">Georgia Serif</option>
                <option value="Verdana, Geneva, sans-serif">Verdana</option>
                <option value="'Courier New', monospace">Monospace</option>
            </select>

            <select onmousedown="EmailStudio.saveSelection('{{ $studioId }}')" onchange="EmailStudio.applyFontSize('{{ $studioId }}', this.value); this.selectedIndex=0;"
                    class="text-xs font-semibold border border-gray-200 rounded-lg px-2 py-1 bg-gray-50 hover:bg-white focus:outline-none focus:border-blue-500 cursor-pointer" title="Font Size">
                <option value="">Size</option>
                <option value="12px">12px</option>
                <option value="13px">13px</option>
                <option value="14px">14px</option>
                <option value="15px">15px</option>
                <option value="16px">16px</option>
                <option value="18px">18px</option>
                <option value="20px">20px</option>
                <option value="24px">24px</option>
                <option value="28px">28px</option>
                <option value="32px">32px</option>
            </select>

            <div class="h-5 w-px bg-gray-200 mx-1"></div>

            <button type="button" onmousedown="event.preventDefault(); EmailStudio.cmd('{{ $studioId }}', 'bold')" class="es-tb-btn" title="Bold (Ctrl+B)"><i class="fas fa-bold"></i></button>
            <button type="button" onmousedown="event.preventDefault(); EmailStudio.cmd('{{ $studioId }}', 'italic')" class="es-tb-btn" title="Italic (Ctrl+I)"><i class="fas fa-italic"></i></button>
            <button type="button" onmousedown="event.preventDefault(); EmailStudio.cmd('{{ $studioId }}', 'underline')" class="es-tb-btn" title="Underline (Ctrl+U)"><i class="fas fa-underline"></i></button>
            <button type="button" onmousedown="event.preventDefault(); EmailStudio.cmd('{{ $studioId }}', 'strikeThrough')" class="es-tb-btn" title="Strikethrough"><i class="fas fa-strikethrough"></i></button>
            <button type="button" onmousedown="event.preventDefault(); EmailStudio.cmd('{{ $studioId }}', 'removeFormat')" class="es-tb-btn" title="Clear Formatting"><i class="fas fa-eraser"></i></button>

            <div class="h-5 w-px bg-gray-200 mx-1"></div>

            <label class="es-tb-btn relative cursor-pointer" title="Text Color" onmousedown="EmailStudio.saveSelection('{{ $studioId }}')">
                <i class="fas fa-font text-xs"></i>
                <input type="color" value="#0f172a" onchange="EmailStudio.applyColor('{{ $studioId }}', 'foreColor', this.value)"
                       class="absolute inset-0 opacity-0 w-full h-full cursor-pointer">
            </label>
            <label class="es-tb-btn relative cursor-pointer" title="Highlight Background Color" onmousedown="EmailStudio.saveSelection('{{ $studioId }}')">
                <i class="fas fa-highlighter text-xs"></i>
                <input type="color" value="#fef08a" onchange="EmailStudio.applyColor('{{ $studioId }}', 'hiliteColor', this.value)"
                       class="absolute inset-0 opacity-0 w-full h-full cursor-pointer">
            </label>

            <div class="h-5 w-px bg-gray-200 mx-1"></div>

            <button type="button" onmousedown="event.preventDefault(); EmailStudio.cmd('{{ $studioId }}', 'justifyLeft')" class="es-tb-btn" title="Align Left"><i class="fas fa-align-left"></i></button>
            <button type="button" onmousedown="event.preventDefault(); EmailStudio.cmd('{{ $studioId }}', 'justifyCenter')" class="es-tb-btn" title="Align Center"><i class="fas fa-align-center"></i></button>
            <button type="button" onmousedown="event.preventDefault(); EmailStudio.cmd('{{ $studioId }}', 'justifyRight')" class="es-tb-btn" title="Align Right"><i class="fas fa-align-right"></i></button>
            <button type="button" onmousedown="event.preventDefault(); EmailStudio.cmd('{{ $studioId }}', 'justifyFull')" class="es-tb-btn" title="Justify"><i class="fas fa-align-justify"></i></button>

            <div class="h-5 w-px bg-gray-200 mx-1"></div>

            <button type="button" onmousedown="event.preventDefault(); EmailStudio.cmd('{{ $studioId }}', 'insertUnorderedList')" class="es-tb-btn" title="Bullet List"><i class="fas fa-list-ul"></i></button>
            <button type="button" onmousedown="event.preventDefault(); EmailStudio.cmd('{{ $studioId }}', 'insertOrderedList')" class="es-tb-btn" title="Numbered List"><i class="fas fa-list-ol"></i></button>
            <button type="button" onmousedown="event.preventDefault(); EmailStudio.insertBlockquote('{{ $studioId }}')" class="es-tb-btn" title="Insert Quote / Highlight Box"><i class="fas fa-quote-right"></i></button>
            <button type="button" onmousedown="event.preventDefault(); EmailStudio.insertLink('{{ $studioId }}')" class="es-tb-btn" title="Insert / Edit Hyperlink"><i class="fas fa-link"></i></button>
            <button type="button" onmousedown="event.preventDefault(); EmailStudio.insertHr('{{ $studioId }}')" class="es-tb-btn" title="Insert Divider Line"><i class="fas fa-minus"></i></button>

            <div class="h-5 w-px bg-gray-200 mx-1"></div>

            <button type="button" onmousedown="event.preventDefault(); EmailStudio.cmd('{{ $studioId }}', 'undo')" class="es-tb-btn" title="Undo"><i class="fas fa-undo"></i></button>
            <button type="button" onmousedown="event.preventDefault(); EmailStudio.cmd('{{ $studioId }}', 'redo')" class="es-tb-btn" title="Redo"><i class="fas fa-redo"></i></button>
        </div>

        <!-- Row 2: Media, Positioning & Email Blocks -->
        <div class="px-3 py-2 bg-slate-50/70 flex flex-wrap items-center gap-1.5 text-xs">
            <button type="button"
                    onclick="EmailStudio.triggerImageUpload('{{ $studioId }}')"
                    class="px-2.5 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-bold inline-flex items-center gap-1.5 shadow-2xs transition-colors cursor-pointer">
                <i class="fas fa-cloud-upload-alt"></i> Upload Image
            </button>
            <button type="button"
                    onclick="EmailStudio.togglePopover('{{ $studioId }}', 'imageUrl')"
                    class="px-2.5 py-1.5 rounded-lg bg-white hover:bg-gray-100 text-gray-700 border border-gray-200 font-semibold inline-flex items-center gap-1.5 transition-colors cursor-pointer">
                <i class="fas fa-image text-blue-600"></i> Image URL
            </button>
            <button type="button"
                    onclick="EmailStudio.insertImageTextBlock('{{ $studioId }}', 'left')"
                    class="px-2.5 py-1.5 rounded-lg bg-white hover:bg-gray-100 text-gray-700 border border-gray-200 font-semibold inline-flex items-center gap-1.5 transition-colors cursor-pointer" title="Insert 2-column Image + Text row">
                <i class="fas fa-columns text-indigo-600"></i> Image + Text
            </button>
            <button type="button"
                    onclick="EmailStudio.togglePopover('{{ $studioId }}', 'ctaButton')"
                    class="px-2.5 py-1.5 rounded-lg bg-white hover:bg-gray-100 text-gray-700 border border-gray-200 font-semibold inline-flex items-center gap-1.5 transition-colors cursor-pointer">
                <i class="fas fa-hand-pointer text-emerald-600"></i> CTA Button
            </button>
            <button type="button"
                    onclick="EmailStudio.togglePopover('{{ $studioId }}', 'table')"
                    class="px-2.5 py-1.5 rounded-lg bg-white hover:bg-gray-100 text-gray-700 border border-gray-200 font-semibold inline-flex items-center gap-1.5 transition-colors cursor-pointer">
                <i class="fas fa-table text-purple-600"></i> Table
            </button>
            <button type="button"
                    onclick="EmailStudio.insertHeaderBanner('{{ $studioId }}')"
                    class="px-2.5 py-1.5 rounded-lg bg-white hover:bg-gray-100 text-gray-700 border border-gray-200 font-semibold inline-flex items-center gap-1.5 transition-colors cursor-pointer">
                <i class="fas fa-heading text-amber-600"></i> Branded Header
            </button>
            <button type="button"
                    onclick="EmailStudio.insertCalloutBox('{{ $studioId }}')"
                    class="px-2.5 py-1.5 rounded-lg bg-white hover:bg-gray-100 text-gray-700 border border-gray-200 font-semibold inline-flex items-center gap-1.5 transition-colors cursor-pointer">
                <i class="fas fa-bullhorn text-rose-500"></i> Notice Box
            </button>
            <button type="button"
                    onclick="EmailStudio.insertSpacer('{{ $studioId }}')"
                    class="px-2.5 py-1.5 rounded-lg bg-white hover:bg-gray-100 text-gray-700 border border-gray-200 font-semibold inline-flex items-center gap-1.5 transition-colors cursor-pointer">
                <i class="fas fa-arrows-alt-v text-gray-500"></i> Spacer
            </button>
            <button type="button"
                    onclick="EmailStudio.insertFooterBlock('{{ $studioId }}')"
                    class="px-2.5 py-1.5 rounded-lg bg-white hover:bg-gray-100 text-gray-700 border border-gray-200 font-semibold inline-flex items-center gap-1.5 transition-colors cursor-pointer">
                <i class="fas fa-address-card text-slate-600"></i> Footer
            </button>
        </div>

        <!-- Upload Progress Indicator -->
        <div id="{{ $studioId }}_uploadStatus" class="hidden">
            <div class="px-4 py-2 bg-blue-50 border-t border-blue-200 text-xs font-bold text-blue-700 flex items-center gap-2">
                <i class="fas fa-spinner fa-spin"></i> Uploading image and embedding at cursor...
            </div>
        </div>

        <!-- Inline Popovers (Image URL, CTA Button, Table Builder) -->
        <div id="{{ $studioId }}_pop_imageUrl" class="hidden">
            <div class="px-4 py-3 bg-blue-50/80 border-t border-blue-200 flex flex-wrap items-end gap-2.5 text-xs">
                <div class="flex-1 min-w-[200px]">
                    <label class="block font-bold text-gray-700 mb-1">Image URL (https://...)</label>
                    <input type="url" id="{{ $studioId }}_imgUrlVal" placeholder="https://example.com/banner.jpg"
                           class="w-full rounded-lg border border-gray-300 px-2.5 py-1.5 text-xs bg-white focus:border-blue-500 focus:outline-none">
                </div>
                <div class="w-40">
                    <label class="block font-bold text-gray-700 mb-1">Alt Text</label>
                    <input type="text" id="{{ $studioId }}_imgAltVal" placeholder="Banner image"
                           class="w-full rounded-lg border border-gray-300 px-2.5 py-1.5 text-xs bg-white focus:border-blue-500 focus:outline-none">
                </div>
                <button type="button" onclick="EmailStudio.insertImageFromUrl('{{ $studioId }}')"
                        class="px-3.5 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-bold cursor-pointer">Insert Image</button>
                <button type="button" onclick="EmailStudio.closePopovers('{{ $studioId }}')"
                        class="px-2.5 py-1.5 rounded-lg bg-white border border-gray-200 text-gray-600 font-semibold cursor-pointer">Cancel</button>
            </div>
        </div>

        <div id="{{ $studioId }}_pop_ctaButton" class="hidden">
            <div class="px-4 py-3 bg-emerald-50/70 border-t border-emerald-200 flex flex-wrap items-end gap-2.5 text-xs">
                <div class="w-40">
                    <label class="block font-bold text-gray-700 mb-1">Button Text</label>
                    <input type="text" id="{{ $studioId }}_btnLabel" value="View Dashboard"
                           class="w-full rounded-lg border border-gray-300 px-2.5 py-1.5 text-xs bg-white">
                </div>
                <div class="flex-1 min-w-[180px]">
                    <label class="block font-bold text-gray-700 mb-1">Button Link URL / Tag</label>
                    <input type="text" id="{{ $studioId }}_btnHref" value="{action_url}" placeholder="https://... or {action_url}"
                           class="w-full rounded-lg border border-gray-300 px-2.5 py-1.5 text-xs bg-white">
                </div>
                <div class="w-24">
                    <label class="block font-bold text-gray-700 mb-1">Alignment</label>
                    <select id="{{ $studioId }}_btnAlign" class="w-full rounded-lg border border-gray-300 px-2 py-1.5 text-xs bg-white">
                        <option value="center">Center</option>
                        <option value="left">Left</option>
                        <option value="right">Right</option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-gray-700 mb-1">Button Color</label>
                    <input type="color" id="{{ $studioId }}_btnBg" value="#2563eb" class="w-10 h-7 rounded border border-gray-300 cursor-pointer">
                </div>
                <div>
                    <label class="block font-bold text-gray-700 mb-1">Text</label>
                    <input type="color" id="{{ $studioId }}_btnColor" value="#ffffff" class="w-10 h-7 rounded border border-gray-300 cursor-pointer">
                </div>
                <button type="button" onclick="EmailStudio.insertCtaButton('{{ $studioId }}')"
                        class="px-3.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold cursor-pointer">Insert Button</button>
                <button type="button" onclick="EmailStudio.closePopovers('{{ $studioId }}')"
                        class="px-2.5 py-1.5 rounded-lg bg-white border border-gray-200 text-gray-600 font-semibold cursor-pointer">Cancel</button>
            </div>
        </div>

        <div id="{{ $studioId }}_pop_table" class="hidden">
            <div class="px-4 py-3 bg-purple-50/70 border-t border-purple-200 flex flex-wrap items-end gap-3 text-xs">
                <div class="w-20">
                    <label class="block font-bold text-gray-700 mb-1">Rows</label>
                    <input type="number" id="{{ $studioId }}_tblRows" value="3" min="1" max="20" class="w-full rounded-lg border border-gray-300 px-2 py-1.5 text-xs bg-white">
                </div>
                <div class="w-20">
                    <label class="block font-bold text-gray-700 mb-1">Columns</label>
                    <input type="number" id="{{ $studioId }}_tblCols" value="2" min="1" max="8" class="w-full rounded-lg border border-gray-300 px-2 py-1.5 text-xs bg-white">
                </div>
                <label class="inline-flex items-center gap-1.5 font-semibold text-gray-700 pb-1.5 cursor-pointer">
                    <input type="checkbox" id="{{ $studioId }}_tblHeader" checked class="rounded border-gray-300 text-purple-600"> Include Header Row
                </label>
                <button type="button" onclick="EmailStudio.insertTable('{{ $studioId }}')"
                        class="px-3.5 py-1.5 rounded-lg bg-purple-600 hover:bg-purple-700 text-white font-bold cursor-pointer">Insert Table</button>
                <button type="button" onclick="EmailStudio.closePopovers('{{ $studioId }}')"
                        class="px-2.5 py-1.5 rounded-lg bg-white border border-gray-200 text-gray-600 font-semibold cursor-pointer">Cancel</button>
            </div>
        </div>

        <!-- Contextual Image Inspector (Shows when ANY image is clicked) -->
        <div id="{{ $studioId }}_imgInspector" class="hidden">
            <div class="px-3.5 py-2.5 bg-blue-50 border-t border-blue-200 text-xs space-y-2">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex flex-wrap items-center gap-1.5">
                        <span class="font-extrabold text-blue-900 mr-1"><i class="fas fa-crop-alt mr-1"></i> Image Position &amp; Resize:</span>
                        <button type="button" onclick="EmailStudio.alignImage('{{ $studioId }}', 'left')" class="es-pill-btn" title="Align Left"><i class="fas fa-align-left mr-1"></i>Left</button>
                        <button type="button" onclick="EmailStudio.alignImage('{{ $studioId }}', 'center')" class="es-pill-btn" title="Center"><i class="fas fa-align-center mr-1"></i>Center</button>
                        <button type="button" onclick="EmailStudio.alignImage('{{ $studioId }}', 'right')" class="es-pill-btn" title="Align Right"><i class="fas fa-align-right mr-1"></i>Right</button>
                        <button type="button" onclick="EmailStudio.alignImage('{{ $studioId }}', 'float-left')" class="es-pill-btn" title="Float Left (Text wraps on right)">Wrap Left</button>
                        <button type="button" onclick="EmailStudio.alignImage('{{ $studioId }}', 'float-right')" class="es-pill-btn" title="Float Right (Text wraps on left)">Wrap Right</button>
                        <button type="button" onclick="EmailStudio.alignImage('{{ $studioId }}', 'full')" class="es-pill-btn" title="Full Width 100%">Full 100%</button>
                        <span class="h-4 w-px bg-blue-200 mx-0.5"></span>
                        <button type="button" onclick="EmailStudio.moveSelectedImage('{{ $studioId }}', -1)" class="es-pill-btn" title="Move image block up"><i class="fas fa-arrow-up mr-0.5"></i>Up</button>
                        <button type="button" onclick="EmailStudio.moveSelectedImage('{{ $studioId }}', 1)" class="es-pill-btn" title="Move image block down"><i class="fas fa-arrow-down mr-0.5"></i>Down</button>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <button type="button" onclick="EmailStudio.replaceSelectedImage('{{ $studioId }}')" class="px-2.5 py-1 rounded-lg bg-white hover:bg-blue-100 text-blue-700 border border-blue-200 font-bold cursor-pointer">
                            <i class="fas fa-sync-alt mr-1"></i>Replace
                        </button>
                        <button type="button" onclick="EmailStudio.removeSelectedImage('{{ $studioId }}')" class="px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-600 text-rose-700 hover:text-white border border-rose-200 font-bold cursor-pointer transition-colors">
                            <i class="fas fa-trash-alt mr-1"></i>Remove
                        </button>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2 pt-1 border-t border-blue-200/70">
                    <span class="font-bold text-blue-900">Quick Size:</span>
                    <button type="button" onclick="EmailStudio.resizeImagePreset('{{ $studioId }}', '25%')" class="es-pill-btn">25%</button>
                    <button type="button" onclick="EmailStudio.resizeImagePreset('{{ $studioId }}', '50%')" class="es-pill-btn">50%</button>
                    <button type="button" onclick="EmailStudio.resizeImagePreset('{{ $studioId }}', '75%')" class="es-pill-btn">75%</button>
                    <button type="button" onclick="EmailStudio.resizeImagePreset('{{ $studioId }}', '100%')" class="es-pill-btn">100%</button>
                    <button type="button" onclick="EmailStudio.resizeImagePreset('{{ $studioId }}', '150px')" class="es-pill-btn">150px</button>
                    <button type="button" onclick="EmailStudio.resizeImagePreset('{{ $studioId }}', '260px')" class="es-pill-btn">260px</button>
                    <button type="button" onclick="EmailStudio.resizeImagePreset('{{ $studioId }}', '400px')" class="es-pill-btn">400px</button>

                    <div class="flex items-center gap-1 ml-1">
                        <span class="font-semibold text-gray-700">W:</span>
                        <input type="number" id="{{ $studioId }}_imgWidthNum" min="20" max="1200" onchange="EmailStudio.applyManualImageSize('{{ $studioId }}')"
                               class="w-16 rounded border border-blue-300 bg-white px-1.5 py-0.5 text-xs font-semibold">
                        <select id="{{ $studioId }}_imgWidthUnit" onchange="EmailStudio.applyManualImageSize('{{ $studioId }}')"
                                class="rounded border border-blue-300 bg-white px-1 py-0.5 text-xs font-semibold">
                            <option value="px">px</option>
                            <option value="%">%</option>
                        </select>
                        <span class="font-semibold text-gray-700 ml-1">H:</span>
                        <input type="text" id="{{ $studioId }}_imgHeightVal" value="auto" onchange="EmailStudio.applyManualImageSize('{{ $studioId }}')"
                               placeholder="auto or 200px" class="w-16 rounded border border-blue-300 bg-white px-1.5 py-0.5 text-xs font-semibold">
                    </div>

                    <div class="flex items-center gap-1">
                        <span class="font-semibold text-gray-700">Corners:</span>
                        <select id="{{ $studioId }}_imgRadius" onchange="EmailStudio.applyImageRadius('{{ $studioId }}', this.value)"
                                class="rounded border border-blue-300 bg-white px-1.5 py-0.5 text-xs font-semibold">
                            <option value="0px">Sharp</option>
                            <option value="8px">Rounded</option>
                            <option value="16px">Card</option>
                            <option value="999px">Circle / Pill</option>
                        </select>
                    </div>

                    <div class="flex items-center gap-1">
                        <span class="font-semibold text-gray-700">Gap:</span>
                        <select id="{{ $studioId }}_imgGap" onchange="EmailStudio.applyImageGap('{{ $studioId }}', this.value)"
                                class="rounded border border-blue-300 bg-white px-1.5 py-0.5 text-xs font-semibold">
                            <option value="0px">None</option>
                            <option value="10px">10px</option>
                            <option value="18px">18px</option>
                            <option value="28px">28px</option>
                        </select>
                    </div>

                    <div class="flex items-center gap-1 flex-1 min-w-[160px]">
                        <span class="font-semibold text-gray-700">Link:</span>
                        <input type="text" id="{{ $studioId }}_imgLinkUrl" placeholder="Optional click URL" onchange="EmailStudio.applyImageMeta('{{ $studioId }}')"
                               class="w-28 flex-1 rounded border border-blue-300 bg-white px-1.5 py-0.5 text-xs">
                        <input type="text" id="{{ $studioId }}_imgAltInput" placeholder="Alt text" onchange="EmailStudio.applyImageMeta('{{ $studioId }}')"
                               class="w-24 rounded border border-blue-300 bg-white px-1.5 py-0.5 text-xs">
                    </div>
                </div>
            </div>
        </div>

        <!-- Contextual Table Controls (Shows when cursor is inside a table) -->
        <div id="{{ $studioId }}_tblInspector" class="hidden">
            <div class="px-3.5 py-2 bg-purple-50 border-t border-purple-200 flex flex-wrap items-center gap-1.5 text-xs">
                <span class="font-extrabold text-purple-900 mr-1"><i class="fas fa-table mr-1"></i> Table:</span>
                <button type="button" onclick="EmailStudio.tableAction('{{ $studioId }}', 'addRowAbove')" class="es-pill-btn">+ Row Above</button>
                <button type="button" onclick="EmailStudio.tableAction('{{ $studioId }}', 'addRowBelow')" class="es-pill-btn">+ Row Below</button>
                <button type="button" onclick="EmailStudio.tableAction('{{ $studioId }}', 'addColRight')" class="es-pill-btn">+ Column</button>
                <button type="button" onclick="EmailStudio.tableAction('{{ $studioId }}', 'delRow')" class="es-pill-btn text-rose-700">- Row</button>
                <button type="button" onclick="EmailStudio.tableAction('{{ $studioId }}', 'delCol')" class="es-pill-btn text-rose-700">- Col</button>
                <label class="es-pill-btn relative cursor-pointer">
                    Cell BG
                    <input type="color" value="#f8fafc" onchange="EmailStudio.setCellBg('{{ $studioId }}', this.value)"
                           class="absolute inset-0 opacity-0 w-full h-full cursor-pointer">
                </label>
                <button type="button" onclick="EmailStudio.tableAction('{{ $studioId }}', 'delTable')" class="es-pill-btn text-rose-700 font-bold ml-auto">Delete Table</button>
            </div>
        </div>

        <!-- Contextual Link / Button Inspector -->
        <div id="{{ $studioId }}_linkInspector" class="hidden">
            <div class="px-3.5 py-2 bg-emerald-50 border-t border-emerald-200 flex flex-wrap items-center gap-2 text-xs">
                <span class="font-extrabold text-emerald-900"><i class="fas fa-link mr-1"></i> Selected Link / Button:</span>
                <input type="text" id="{{ $studioId }}_selLinkText" placeholder="Text" onchange="EmailStudio.updateSelectedLink('{{ $studioId }}')"
                       class="w-36 rounded border border-emerald-300 bg-white px-2 py-1 text-xs">
                <input type="text" id="{{ $studioId }}_selLinkHref" placeholder="URL" onchange="EmailStudio.updateSelectedLink('{{ $studioId }}')"
                       class="flex-1 min-w-[160px] rounded border border-emerald-300 bg-white px-2 py-1 text-xs">
                <label class="inline-flex items-center gap-1 text-gray-700 font-semibold">BG:
                    <input type="color" id="{{ $studioId }}_selLinkBg" onchange="EmailStudio.updateSelectedLink('{{ $studioId }}', true)" class="w-7 h-6 rounded border border-emerald-300 cursor-pointer">
                </label>
                <button type="button" onclick="EmailStudio.unlinkSelected('{{ $studioId }}')" class="es-pill-btn text-rose-700">Unlink</button>
            </div>
        </div>
    </div>

    <!-- Visual Canvas Stage -->
    <div id="{{ $studioId }}_visualStage" class="relative bg-slate-100/90 p-3 sm:p-5 overflow-auto" style="max-height: 760px;">
        <div id="{{ $studioId }}_sheetWrapper" class="relative mx-auto max-w-[660px] bg-white rounded-xl border border-gray-200 shadow-sm p-5 sm:p-7">
            <div id="{{ $studioId }}_canvas"
                 contenteditable="true"
                 spellcheck="true"
                 class="email-studio-canvas focus:outline-none text-[15px] leading-relaxed text-slate-800"
                 style="min-height: {{ $minHeight }}px;">{!! $initialValue !!}</div>

            <!-- Interactive Image Selection + Drag-to-Resize Box (Sibling outside contenteditable so never saved) -->
            <div id="{{ $studioId }}_resizeBox"
                 class="hidden pointer-events-none fixed sm:absolute border-2 border-blue-500 rounded-xs z-30"
                 style="box-sizing: border-box;">
                <span id="{{ $studioId }}_resizeBadge"
                      class="absolute -top-6 left-0 bg-blue-600 text-white text-[10px] font-bold px-2 py-0.5 rounded shadow whitespace-nowrap"></span>
                <div data-handle="nw" class="es-resize-handle -top-1.5 -left-1.5 cursor-nwse-resize pointer-events-auto"></div>
                <div data-handle="ne" class="es-resize-handle -top-1.5 -right-1.5 cursor-nesw-resize pointer-events-auto"></div>
                <div data-handle="sw" class="es-resize-handle -bottom-1.5 -left-1.5 cursor-nesw-resize pointer-events-auto"></div>
                <div data-handle="se" class="es-resize-handle -bottom-1.5 -right-1.5 cursor-nwse-resize pointer-events-auto"></div>
                <div data-handle="e" class="es-resize-handle top-1/2 -translate-y-1/2 -right-1.5 cursor-ew-resize pointer-events-auto"></div>
            </div>
        </div>
    </div>

    <!-- HTML Source Editor Stage -->
    <div id="{{ $studioId }}_sourceStage" class="hidden">
        <div class="p-4 bg-slate-900">
            <div class="flex items-center justify-between mb-2 text-xs text-slate-300">
                <span class="font-semibold"><i class="fas fa-code text-blue-400 mr-1"></i> Raw Email HTML (inline CSS supported directly)</span>
                <button type="button" onclick="EmailStudio.syncSourceToVisual('{{ $studioId }}', true)"
                        class="px-3 py-1 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-bold cursor-pointer">Apply &amp; View in Visual</button>
            </div>
            <textarea id="{{ $studioId }}_sourceTextarea"
                      rows="18"
                      oninput="EmailStudio.syncSourceToHidden('{{ $studioId }}')"
                      class="w-full rounded-xl bg-slate-950 text-emerald-300 font-mono text-xs p-4 border border-slate-700 focus:border-blue-500 focus:outline-none leading-relaxed"></textarea>
        </div>
    </div>

    <!-- Live Email Preview Stage (Desktop & Mobile Inbox View) -->
    <div id="{{ $studioId }}_previewStage" class="hidden">
        <div class="p-4 bg-slate-100">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-3 bg-white px-4 py-2.5 rounded-xl border border-gray-200">
                <div class="text-xs">
                    <span class="font-bold text-gray-500 uppercase mr-1.5">Subject Preview:</span>
                    <span id="{{ $studioId }}_previewSubject" class="font-bold text-gray-900">—</span>
                </div>
                <div class="inline-flex items-center bg-gray-100 p-1 rounded-lg gap-1 text-xs">
                    <button type="button" onclick="EmailStudio.setPreviewWidth('{{ $studioId }}', 'desktop')"
                            data-preview-size="desktop"
                            class="px-2.5 py-1 rounded bg-white text-blue-700 font-bold shadow-2xs cursor-pointer">
                        <i class="fas fa-desktop mr-1"></i> Desktop (680px)
                    </button>
                    <button type="button" onclick="EmailStudio.setPreviewWidth('{{ $studioId }}', 'mobile')"
                            data-preview-size="mobile"
                            class="px-2.5 py-1 rounded text-gray-600 font-semibold cursor-pointer">
                        <i class="fas fa-mobile-alt mr-1"></i> Mobile (375px)
                    </button>
                </div>
            </div>

            <div class="flex justify-center">
                <iframe id="{{ $studioId }}_previewFrame"
                        title="Email Preview"
                        class="w-full max-w-[680px] bg-white rounded-xl border border-gray-200 shadow-sm transition-all duration-200"
                        style="height: 540px;"></iframe>
            </div>
        </div>
    </div>
</div>

<!-- Send Test Email Modal (Uses fetch(), avoids nested form elements) -->
<div id="{{ $studioId }}_testModal" class="fixed inset-0 z-[100] hidden bg-black/50 p-4">
    <div class="flex items-center justify-center min-h-full">
        <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full p-6 border border-gray-100 space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="text-base font-bold text-gray-900 flex items-center gap-2">
                    <i class="fas fa-paper-plane text-blue-600"></i> Send Test Email
                </h3>
                <button type="button" onclick="EmailStudio.closeTestModal('{{ $studioId }}')" class="text-gray-400 hover:text-gray-700 cursor-pointer">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <p class="text-xs text-gray-500">Sends the exact current design with sample dynamic tag values so you can inspect how it renders in your inbox.</p>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Recipient Email Address <span class="text-rose-500">*</span></label>
                <input type="email" id="{{ $studioId }}_testEmailInput" value="{{ auth()->user()?->email }}"
                       placeholder="you@example.com"
                       class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none">
            </div>
            <div id="{{ $studioId }}_testFeedback" class="hidden"></div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="EmailStudio.closeTestModal('{{ $studioId }}')"
                        class="px-4 py-2 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-bold cursor-pointer">Cancel</button>
                <button type="button" id="{{ $studioId }}_testSendBtn" onclick="EmailStudio.submitTestEmail('{{ $studioId }}')"
                        class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold inline-flex items-center gap-1.5 cursor-pointer">
                    <i class="fas fa-paper-plane"></i> Send Test Now
                </button>
            </div>
        </div>
    </div>
</div>

@once
@push('scripts')
<style>
    .es-tb-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 30px;
        height: 28px;
        border-radius: 0.5rem;
        font-size: 12px;
        color: #334155;
        transition: all 0.12s ease;
        cursor: pointer;
    }
    .es-tb-btn:hover { background-color: #f1f5f9; color: #0f172a; }
    .es-pill-btn {
        display: inline-flex;
        align-items: center;
        padding: 3px 8px;
        border-radius: 0.5rem;
        background: #ffffff;
        border: 1px solid #cbd5e1;
        font-size: 11px;
        font-weight: 600;
        color: #1e293b;
        cursor: pointer;
        transition: all 0.12s ease;
    }
    .es-pill-btn:hover { background: #eff6ff; border-color: #60a5fa; color: #1d4ed8; }
    .es-resize-handle {
        position: absolute;
        width: 11px;
        height: 11px;
        background: #2563eb;
        border: 2px solid #ffffff;
        border-radius: 3px;
        box-shadow: 0 1px 4px rgba(0,0,0,0.3);
    }
    .email-studio-canvas p { margin-bottom: 0.75em; }
    .email-studio-canvas ul { list-style: disc; padding-left: 1.5rem; margin-bottom: 0.75em; }
    .email-studio-canvas ol { list-style: decimal; padding-left: 1.5rem; margin-bottom: 0.75em; }
    .email-studio-canvas h1 { font-size: 24px; font-weight: 800; color: #0f172a; margin-bottom: 0.5em; }
    .email-studio-canvas h2 { font-size: 20px; font-weight: 700; color: #0f172a; margin-bottom: 0.5em; }
    .email-studio-canvas h3 { font-size: 17px; font-weight: 700; color: #0f172a; margin-bottom: 0.45em; }
    .email-studio-canvas a { color: #2563eb; }
    .email-studio-canvas img { cursor: pointer; max-width: 100%; }
    .email-studio-canvas td, .email-studio-canvas th { min-width: 40px; }
</style>
<script>
window.EmailStudio = window.EmailStudio || (function () {
    const instances = new Map();
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
        || document.querySelector('input[name="_token"]')?.value
        || @json(csrf_token());

    function get(id) {
        return instances.get(id);
    }

    function cleanHtml(html) {
        return String(html || '')
            .replace(/\s(?:contenteditable|data-email-selected|data-email-block|data-editor-temp|spellcheck|draggable)=["'][^"']*["']/gi, '')
            .trim();
    }

    function saveSelection(id) {
        const inst = get(id);
        if (!inst) return;
        const sel = window.getSelection();
        if (!sel || sel.rangeCount === 0) return;
        const range = sel.getRangeAt(0);
        if (inst.canvas.contains(range.commonAncestorContainer)) {
            inst.savedRange = range.cloneRange();
            inst.lastFocus = 'canvas';
        }
    }

    function restoreSelection(id) {
        const inst = get(id);
        if (!inst) return;
        inst.canvas.focus();
        if (inst.savedRange) {
            const sel = window.getSelection();
            sel.removeAllRanges();
            sel.addRange(inst.savedRange);
        }
    }

    function syncVisualToHidden(id) {
        const inst = get(id);
        if (!inst) return;
        const cleaned = cleanHtml(inst.canvas.innerHTML);
        inst.hiddenInput.value = cleaned;
        if (inst.mode === 'visual' && inst.sourceTextarea) {
            inst.sourceTextarea.value = cleaned;
        }
        updateOverlay(id);
    }

    function insertHtmlAtCursor(id, html) {
        const inst = get(id);
        if (!inst) return;
        if (inst.mode !== 'visual') {
            switchMode(id, 'visual');
        }
        restoreSelection(id);
        const sel = window.getSelection();
        if (sel && sel.rangeCount > 0 && inst.canvas.contains(sel.getRangeAt(0).commonAncestorContainer)) {
            document.execCommand('insertHTML', false, html);
        } else {
            inst.canvas.insertAdjacentHTML('beforeend', html);
        }
        saveSelection(id);
        syncVisualToHidden(id);
    }

    function insertBlockHtml(id, html) {
        const inst = get(id);
        if (!inst) return;
        if (inst.mode !== 'visual') {
            switchMode(id, 'visual');
        }
        restoreSelection(id);
        const sel = window.getSelection();
        if (sel && sel.rangeCount > 0 && inst.canvas.contains(sel.getRangeAt(0).commonAncestorContainer)) {
            document.execCommand('insertHTML', false, html + '<p><br></p>');
        } else {
            inst.canvas.insertAdjacentHTML('beforeend', html + '<p><br></p>');
        }
        saveSelection(id);
        syncVisualToHidden(id);
    }

    function selectImage(id, imgEl) {
        const inst = get(id);
        if (!inst) return;
        inst.selectedImg = imgEl;
        document.getElementById(id + '_imgInspector')?.classList.remove('hidden');

        // Populate inspector values
        const computedW = Math.round(imgEl.getBoundingClientRect().width) || '';
        const rawStyleW = imgEl.style.width || '';
        const wNumEl = document.getElementById(id + '_imgWidthNum');
        const wUnitEl = document.getElementById(id + '_imgWidthUnit');
        if (rawStyleW.endsWith('%')) {
            wNumEl.value = parseInt(rawStyleW, 10) || 100;
            wUnitEl.value = '%';
        } else {
            wNumEl.value = parseInt(rawStyleW, 10) || computedW;
            wUnitEl.value = 'px';
        }

        const rawStyleH = imgEl.style.height || 'auto';
        document.getElementById(id + '_imgHeightVal').value = rawStyleH;
        document.getElementById(id + '_imgAltInput').value = imgEl.getAttribute('alt') || '';
        const parentA = imgEl.closest('a');
        document.getElementById(id + '_imgLinkUrl').value = parentA ? (parentA.getAttribute('href') || '') : '';
        document.getElementById(id + '_imgRadius').value = imgEl.style.borderRadius || '0px';
        updateOverlay(id);
    }

    function clearSelectedImage(id) {
        const inst = get(id);
        if (!inst) return;
        inst.selectedImg = null;
        document.getElementById(id + '_imgInspector')?.classList.add('hidden');
        document.getElementById(id + '_resizeBox')?.classList.add('hidden');
    }

    function updateOverlay(id) {
        const inst = get(id);
        const box = document.getElementById(id + '_resizeBox');
        if (!inst || !box || !inst.selectedImg || !inst.canvas.contains(inst.selectedImg) || inst.mode !== 'visual') {
            box?.classList.add('hidden');
            return;
        }
        const sheetRect = inst.sheetWrapper.getBoundingClientRect();
        const imgRect = inst.selectedImg.getBoundingClientRect();
        box.style.top = (imgRect.top - sheetRect.top + inst.sheetWrapper.scrollTop) + 'px';
        box.style.left = (imgRect.left - sheetRect.left + inst.sheetWrapper.scrollLeft) + 'px';
        box.style.width = imgRect.width + 'px';
        box.style.height = imgRect.height + 'px';
        box.style.position = 'absolute';
        box.classList.remove('hidden');

        const badge = document.getElementById(id + '_resizeBadge');
        if (badge) {
            badge.textContent = Math.round(imgRect.width) + ' × ' + Math.round(imgRect.height) + ' px';
        }
    }

    function inspectCursorContext(id) {
        const inst = get(id);
        if (!inst) return;
        const sel = window.getSelection();
        const tblBar = document.getElementById(id + '_tblInspector');
        const linkBar = document.getElementById(id + '_linkInspector');

        if (!sel || sel.rangeCount === 0 || !inst.canvas.contains(sel.anchorNode)) {
            tblBar?.classList.add('hidden');
            linkBar?.classList.add('hidden');
            return;
        }
        const el = sel.anchorNode.nodeType === 1 ? sel.anchorNode : sel.anchorNode.parentElement;
        const td = el?.closest('td, th');
        inst.selectedCell = td || null;
        if (td && inst.canvas.contains(td)) {
            tblBar?.classList.remove('hidden');
        } else {
            tblBar?.classList.add('hidden');
        }

        const anchor = el?.closest('a');
        inst.selectedLink = anchor || null;
        if (anchor && inst.canvas.contains(anchor) && !anchor.querySelector('img')) {
            document.getElementById(id + '_selLinkText').value = anchor.textContent.trim();
            document.getElementById(id + '_selLinkHref').value = anchor.getAttribute('href') || '';
            const bg = anchor.style.backgroundColor;
            if (bg && bg.startsWith('#')) {
                document.getElementById(id + '_selLinkBg').value = bg;
            }
            linkBar?.classList.remove('hidden');
        } else {
            linkBar?.classList.add('hidden');
        }
    }

    async function uploadImageFile(id, file) {
        const inst = get(id);
        if (!inst || !file) return;
        const statusEl = document.getElementById(id + '_uploadStatus');
        statusEl?.classList.remove('hidden');

        const formData = new FormData();
        formData.append('image', file);
        try {
            const res = await fetch(inst.uploadUrl, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
                body: formData
            });
            const data = await res.json();
            if (!res.ok || !data.url) {
                alert(data.message || 'Image upload failed. Supported: JPG, PNG, GIF, WEBP up to 5MB.');
                return;
            }
            const safeUrl = data.url.replace(/"/g, '&quot;');
            const imgBlock = '<div style="text-align: center; margin: 14px 0;"><img src="' + safeUrl + '" alt="Email Image" width="420" style="width: 420px; max-width: 100%; height: auto; display: block; margin: 0 auto; border: 0; border-radius: 8px;"></div>';
            insertHtmlAtCursor(id, imgBlock);
            const inserted = Array.from(inst.canvas.querySelectorAll('img')).find(i => i.src === data.url);
            if (inserted) selectImage(id, inserted);
        } catch (err) {
            alert('Network error uploading image: ' + err.message);
        } finally {
            statusEl?.classList.add('hidden');
        }
    }

    function initStudio(container) {
        const id = container.id;
        if (!id || instances.has(id)) return;

        const canvas = document.getElementById(id + '_canvas');
        const hiddenInput = document.getElementById(container.dataset.inputId);
        const sourceTextarea = document.getElementById(id + '_sourceTextarea');
        const sheetWrapper = document.getElementById(id + '_sheetWrapper');
        const subjectInput = document.getElementById(container.dataset.subjectId);
        const fileInput = document.getElementById(id + '_imageFileInput');

        const inst = {
            id,
            container,
            canvas,
            hiddenInput,
            sourceTextarea,
            sheetWrapper,
            subjectInput,
            fileInput,
            uploadUrl: container.dataset.uploadUrl,
            previewUrl: container.dataset.previewUrl,
            testUrl: container.dataset.testUrl,
            mode: 'visual',
            lastFocus: 'canvas',
            savedRange: null,
            selectedImg: null,
            selectedCell: null,
            selectedLink: null,
        };
        instances.set(id, inst);

        if (subjectInput) {
            subjectInput.addEventListener('focus', () => { inst.lastFocus = 'subject'; });
            subjectInput.addEventListener('click', () => { inst.lastFocus = 'subject'; });
        }

        canvas.addEventListener('focus', () => { inst.lastFocus = 'canvas'; });
        canvas.addEventListener('keyup', () => {
            saveSelection(id);
            inspectCursorContext(id);
            syncVisualToHidden(id);
        });
        canvas.addEventListener('input', () => {
            syncVisualToHidden(id);
        });
        canvas.addEventListener('mouseup', (e) => {
            saveSelection(id);
            if (e.target && e.target.tagName === 'IMG') {
                selectImage(id, e.target);
            } else {
                clearSelectedImage(id);
            }
            inspectCursorContext(id);
        });
        canvas.addEventListener('dragover', (e) => {
            if (e.dataTransfer && Array.from(e.dataTransfer.types).includes('Files')) {
                e.preventDefault();
            }
        });
        canvas.addEventListener('drop', (e) => {
            const file = e.dataTransfer?.files?.[0];
            if (file && file.type.startsWith('image/')) {
                e.preventDefault();
                uploadImageFile(id, file);
            }
        });
        canvas.addEventListener('paste', (e) => {
            const items = e.clipboardData?.items || [];
            for (const item of items) {
                if (item.type.startsWith('image/')) {
                    e.preventDefault();
                    const file = item.getAsFile();
                    if (file) uploadImageFile(id, file);
                    return;
                }
            }
        });

        fileInput.addEventListener('change', () => {
            const file = fileInput.files?.[0];
            if (file) {
                if (inst.replacingSelected && inst.selectedImg) {
                    const prevImg = inst.selectedImg;
                    const formData = new FormData();
                    formData.append('image', file);
                    document.getElementById(id + '_uploadStatus')?.classList.remove('hidden');
                    fetch(inst.uploadUrl, {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
                        body: formData
                    }).then(r => r.json()).then(d => {
                        if (d.url) {
                            prevImg.src = d.url;
                            syncVisualToHidden(id);
                            selectImage(id, prevImg);
                        } else {
                            alert(d.message || 'Replace upload failed.');
                        }
                    }).finally(() => {
                        inst.replacingSelected = false;
                        document.getElementById(id + '_uploadStatus')?.classList.add('hidden');
                    });
                } else {
                    uploadImageFile(id, file);
                }
            }
            fileInput.value = '';
        });

        // Mouse drag resize handles
        const resizeBox = document.getElementById(id + '_resizeBox');
        if (resizeBox) {
            resizeBox.querySelectorAll('[data-handle]').forEach(handleEl => {
                handleEl.addEventListener('mousedown', (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    if (!inst.selectedImg) return;
                    const dir = handleEl.dataset.handle;
                    const startX = e.clientX;
                    const startW = inst.selectedImg.getBoundingClientRect().width;
                    const maxSheetW = Math.max(300, inst.canvas.clientWidth - 10);

                    function onMove(ev) {
                        const dx = (dir.includes('w') ? (startX - ev.clientX) : (ev.clientX - startX));
                        const newW = Math.round(Math.min(maxSheetW, Math.max(40, startW + dx)));
                        inst.selectedImg.style.width = newW + 'px';
                        inst.selectedImg.style.height = 'auto';
                        inst.selectedImg.style.maxWidth = '100%';
                        inst.selectedImg.setAttribute('width', String(newW));
                        inst.selectedImg.removeAttribute('height');
                        document.getElementById(id + '_imgWidthNum').value = newW;
                        document.getElementById(id + '_imgWidthUnit').value = 'px';
                        document.getElementById(id + '_imgHeightVal').value = 'auto';
                        updateOverlay(id);
                    }
                    function onUp() {
                        document.removeEventListener('mousemove', onMove);
                        document.removeEventListener('mouseup', onUp);
                        syncVisualToHidden(id);
                    }
                    document.addEventListener('mousemove', onMove);
                    document.addEventListener('mouseup', onUp);
                });
            });
        }

        // Parent form submit flush
        const parentForm = container.closest('form');
        if (parentForm) {
            parentForm.addEventListener('submit', () => {
                if (inst.mode === 'source') {
                    inst.hiddenInput.value = cleanHtml(inst.sourceTextarea.value);
                } else {
                    syncVisualToHidden(id);
                }
            });
        }

        window.addEventListener('resize', () => updateOverlay(id));
        syncVisualToHidden(id);
    }

    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('[data-email-studio="1"]').forEach(initStudio);
    });

    function switchMode(id, targetMode) {
        const inst = get(id);
        if (!inst) return;

        if (inst.mode === 'source' && targetMode !== 'source') {
            inst.canvas.innerHTML = cleanHtml(inst.sourceTextarea.value);
            inst.hiddenInput.value = cleanHtml(inst.sourceTextarea.value);
        } else if (inst.mode === 'visual') {
            syncVisualToHidden(id);
        }

        inst.mode = targetMode;
        clearSelectedImage(id);
        document.getElementById(id + '_tblInspector')?.classList.add('hidden');
        document.getElementById(id + '_linkInspector')?.classList.add('hidden');

        inst.container.querySelectorAll('[data-studio-tab]').forEach(btn => {
            const active = btn.dataset.studioTab === targetMode;
            btn.className = active
                ? 'px-3 py-1.5 rounded-lg text-xs font-bold bg-white text-blue-700 shadow-xs transition-all cursor-pointer'
                : 'px-3 py-1.5 rounded-lg text-xs font-bold text-gray-600 hover:text-gray-900 transition-all cursor-pointer';
        });

        document.getElementById(id + '_toolbars').classList.toggle('hidden', targetMode !== 'visual');
        document.getElementById(id + '_visualStage').classList.toggle('hidden', targetMode !== 'visual');
        document.getElementById(id + '_sourceStage').classList.toggle('hidden', targetMode !== 'source');
        document.getElementById(id + '_previewStage').classList.toggle('hidden', targetMode !== 'preview');

        if (targetMode === 'source') {
            inst.sourceTextarea.value = cleanHtml(inst.hiddenInput.value);
        } else if (targetMode === 'preview') {
            loadPreview(id);
        }
    }

    async function loadPreview(id) {
        const inst = get(id);
        if (!inst) return;
        const subjectVal = inst.subjectInput ? inst.subjectInput.value : '';
        const bodyVal = inst.hiddenInput.value || '<p>(Empty email body)</p>';

        try {
            const res = await fetch(inst.previewUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ subject: subjectVal, body: bodyVal })
            });
            const data = await res.json();
            if (data.success) {
                document.getElementById(id + '_previewSubject').textContent = data.subject || '(No subject)';
                document.getElementById(id + '_previewFrame').srcdoc = data.html;
            }
        } catch (err) {
            console.error('Preview error', err);
        }
    }

    function setPreviewWidth(id, size) {
        const frame = document.getElementById(id + '_previewFrame');
        const inst = get(id);
        if (!frame || !inst) return;
        frame.style.maxWidth = size === 'mobile' ? '375px' : '680px';
        inst.container.querySelectorAll('[data-preview-size]').forEach(btn => {
            const on = btn.dataset.previewSize === size;
            btn.className = on
                ? 'px-2.5 py-1 rounded bg-white text-blue-700 font-bold shadow-2xs cursor-pointer'
                : 'px-2.5 py-1 rounded text-gray-600 font-semibold cursor-pointer';
        });
    }

    function cmd(id, command, value = null) {
        restoreSelection(id);
        document.execCommand(command, false, value);
        saveSelection(id);
        syncVisualToHidden(id);
    }

    function execBlock(id, tag) {
        restoreSelection(id);
        document.execCommand('formatBlock', false, '<' + tag + '>');
        syncVisualToHidden(id);
    }

    function applyColor(id, command, val) {
        restoreSelection(id);
        document.execCommand('styleWithCSS', false, true);
        document.execCommand(command, false, val);
        syncVisualToHidden(id);
    }

    function applyFontFamily(id, family) {
        if (!family) return;
        applyInlineSpanStyle(id, 'fontFamily', family);
    }

    function applyFontSize(id, size) {
        if (!size) return;
        applyInlineSpanStyle(id, 'fontSize', size);
    }

    function applyInlineSpanStyle(id, prop, val) {
        restoreSelection(id);
        const sel = window.getSelection();
        if (!sel || sel.rangeCount === 0) return;
        const range = sel.getRangeAt(0);
        if (range.collapsed) return;
        const span = document.createElement('span');
        span.style[prop] = val;
        try {
            range.surroundContents(span);
        } catch (e) {
            const frag = range.extractContents();
            span.appendChild(frag);
            range.insertNode(span);
        }
        syncVisualToHidden(id);
    }

    function insertLink(id) {
        saveSelection(id);
        const url = window.prompt('Enter hyperlink URL (https://... or {action_url}):', 'https://vedantaplacementagency.in');
        if (!url) return;
        restoreSelection(id);
        const sel = window.getSelection();
        if (sel && sel.toString().trim() !== '') {
            document.execCommand('createLink', false, url);
        } else {
            const safeUrl = url.replace(/"/g, '&quot;');
            insertHtmlAtCursor(id, '<a href="' + safeUrl + '" style="color: #2563eb; text-decoration: underline;">' + url + '</a>');
        }
        syncVisualToHidden(id);
    }

    function insertHr(id) {
        insertBlockHtml(id, '<hr style="border: 0; border-top: 1px solid #e2e8f0; margin: 18px 0;">');
    }

    function insertBlockquote(id) {
        insertBlockHtml(id, '<blockquote style="margin: 14px 0; padding: 12px 16px; border-left: 4px solid #2563eb; background-color: #f8fafc; color: #334155;">Highlighted quote or important note goes here.</blockquote>');
    }

    function triggerImageUpload(id) {
        saveSelection(id);
        const inst = get(id);
        if (!inst) return;
        inst.replacingSelected = false;
        inst.fileInput.click();
    }

    function replaceSelectedImage(id) {
        const inst = get(id);
        if (!inst || !inst.selectedImg) return;
        inst.replacingSelected = true;
        inst.fileInput.click();
    }

    function togglePopover(id, name) {
        saveSelection(id);
        const names = ['imageUrl', 'ctaButton', 'table'];
        names.forEach(n => {
            const el = document.getElementById(id + '_pop_' + n);
            if (!el) return;
            if (n === name) el.classList.toggle('hidden');
            else el.classList.add('hidden');
        });
    }

    function closePopovers(id) {
        ['imageUrl', 'ctaButton', 'table'].forEach(n => {
            document.getElementById(id + '_pop_' + n)?.classList.add('hidden');
        });
    }

    function insertImageFromUrl(id) {
        const url = document.getElementById(id + '_imgUrlVal')?.value.trim();
        const alt = document.getElementById(id + '_imgAltVal')?.value.trim() || 'Image';
        if (!url) return alert('Please enter an image URL.');
        const safeUrl = url.replace(/"/g, '&quot;');
        const safeAlt = alt.replace(/"/g, '&quot;');
        insertBlockHtml(id, '<div style="text-align: center; margin: 14px 0;"><img src="' + safeUrl + '" alt="' + safeAlt + '" width="420" style="width: 420px; max-width: 100%; height: auto; display: block; margin: 0 auto; border: 0; border-radius: 8px;"></div>');
        closePopovers(id);
    }

    function insertImageTextBlock(id, imageSide = 'left') {
        const logoUrl = @json(url('/images/logo.png'));
        const imgTd = '<td valign="top" style="width: 38%; padding: 14px; vertical-align: top; text-align: center;"><img src="' + logoUrl + '" alt="Featured Image" width="180" style="width: 180px; max-width: 100%; height: auto; display: block; margin: 0 auto; border-radius: 10px; border: 0;"></td>';
        const txtTd = '<td valign="top" style="width: 62%; padding: 14px; vertical-align: top;"><h3 style="margin: 0 0 8px 0; font-size: 16px; font-weight: 700; color: #0f172a;">Section Headline</h3><p style="margin: 0; font-size: 14px; color: #475569; line-height: 1.6;">Click the image on the left to replace or resize it, and edit this text right beside it.</p></td>';
        const cells = imageSide === 'right' ? (txtTd + imgTd) : (imgTd + txtTd);
        const block = '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width: 100%; border-collapse: collapse; margin: 16px 0; background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px;"><tr>' + cells + '</tr></table>';
        insertBlockHtml(id, block);
    }

    function insertCtaButton(id) {
        const label = document.getElementById(id + '_btnLabel')?.value.trim() || 'Click Here';
        const href = document.getElementById(id + '_btnHref')?.value.trim() || '#';
        const align = document.getElementById(id + '_btnAlign')?.value || 'center';
        const bg = document.getElementById(id + '_btnBg')?.value || '#2563eb';
        const color = document.getElementById(id + '_btnColor')?.value || '#ffffff';
        const html = '<div style="text-align: ' + align + '; margin: 22px 0;"><a href="' + href.replace(/"/g, '&quot;') + '" style="display: inline-block; background-color: ' + bg + '; color: ' + color + '; text-decoration: none; padding: 12px 28px; border-radius: 10px; font-weight: 700; font-size: 14px;">' + label + '</a></div>';
        insertBlockHtml(id, html);
        closePopovers(id);
    }

    function insertTable(id) {
        const rows = Math.max(1, Math.min(20, parseInt(document.getElementById(id + '_tblRows')?.value || '3', 10)));
        const cols = Math.max(1, Math.min(8, parseInt(document.getElementById(id + '_tblCols')?.value || '2', 10)));
        const hasHeader = document.getElementById(id + '_tblHeader')?.checked;
        let html = '<table width="100%" cellpadding="0" cellspacing="0" style="width: 100%; border-collapse: collapse; margin: 16px 0; font-size: 14px; border: 1px solid #e2e8f0;">';
        for (let r = 0; r < rows; r++) {
            html += '<tr>';
            for (let c = 0; c < cols; c++) {
                if (r === 0 && hasHeader) {
                    html += '<th style="padding: 10px 12px; background-color: #f1f5f9; color: #0f172a; font-weight: 700; text-align: left; border: 1px solid #e2e8f0;">Column ' + (c + 1) + '</th>';
                } else {
                    html += '<td style="padding: 10px 12px; color: #334155; border: 1px solid #e2e8f0;">Item</td>';
                }
            }
            html += '</tr>';
        }
        html += '</table>';
        insertBlockHtml(id, html);
        closePopovers(id);
    }

    function insertHeaderBanner(id) {
        const logoUrl = @json(url('/images/logo.png'));
        const html = '<div style="background-color: #031b4e; padding: 24px 20px; text-align: center; border-radius: 12px 12px 0 0; margin-bottom: 16px;"><img src="' + logoUrl + '" alt="Vedanta Placement Agency" width="160" style="width: 160px; max-width: 100%; height: auto; display: inline-block; margin: 0 auto; border: 0;"><div style="color: #facc15; font-size: 12px; font-weight: 700; letter-spacing: 1px; text-transform: uppercase; margin-top: 8px;">Vedanta Placement Agency</div></div>';
        insertBlockHtml(id, html);
    }

    function insertCalloutBox(id) {
        const html = '<div style="margin: 16px 0; padding: 16px 18px; background-color: #eff6ff; border: 1px solid #bfdbfe; border-left: 4px solid #2563eb; border-radius: 10px;"><strong style="color: #1e3a8a; display: block; margin-bottom: 4px;">Important Notice</strong><span style="color: #1e40af; font-size: 14px;">Enter your highlighted announcement details here.</span></div>';
        insertBlockHtml(id, html);
    }

    function insertSpacer(id) {
        insertBlockHtml(id, '<div style="height: 24px; line-height: 24px; font-size: 1px;">&nbsp;</div>');
    }

    function insertFooterBlock(id) {
        const html = '<div style="margin-top: 24px; padding: 18px 20px; background-color: #f8fafc; border-top: 1px solid #e2e8f0; border-radius: 0 0 12px 12px; font-size: 12px; color: #64748b; line-height: 1.6;"><strong style="color: #0f172a; font-size: 13px;">Vedanta Placement Agency</strong><br>Career Point Building, 2nd Floor, Patna, 800001, Bihar<br><a href="https://vedantaplacementagency.in" style="color: #2563eb; text-decoration: none;">vedantaplacementagency.in</a> &bull; info@vedantaplacementagency.in &bull; +91-7070938975</div>';
        insertBlockHtml(id, html);
    }

    // Image Inspector Operations
    function getImageContainer(inst, img) {
        const p = img.parentElement;
        if (p && p !== inst.canvas && p.tagName === 'A' && p.parentElement && p.parentElement !== inst.canvas) {
            if (p.parentElement.querySelectorAll('img').length === 1 && ['DIV', 'P', 'FIGURE'].includes(p.parentElement.tagName)) {
                return p.parentElement;
            }
        }
        if (p && p !== inst.canvas && ['DIV', 'P', 'FIGURE'].includes(p.tagName) && p.querySelectorAll('img').length === 1 && p.textContent.trim() === '') {
            return p;
        }
        return null;
    }

    function alignImage(id, mode) {
        const inst = get(id);
        if (!inst || !inst.selectedImg) return;
        const img = inst.selectedImg;
        let container = getImageContainer(inst, img);

        if (!container && ['left', 'center', 'right', 'full'].includes(mode) && !img.closest('td, th')) {
            container = document.createElement('div');
            const targetNode = (img.parentElement && img.parentElement.tagName === 'A') ? img.parentElement : img;
            targetNode.parentNode.insertBefore(container, targetNode);
            container.appendChild(targetNode);
        }

        if (mode === 'left') {
            img.style.float = 'none';
            img.style.display = 'inline-block';
            img.style.margin = '0';
            if (container) { container.style.textAlign = 'left'; container.setAttribute('align', 'left'); }
        } else if (mode === 'center') {
            img.style.float = 'none';
            img.style.display = 'block';
            img.style.margin = '0 auto';
            if (container) { container.style.textAlign = 'center'; container.setAttribute('align', 'center'); }
        } else if (mode === 'right') {
            img.style.float = 'none';
            img.style.display = 'inline-block';
            img.style.margin = '0';
            if (container) { container.style.textAlign = 'right'; container.setAttribute('align', 'right'); }
        } else if (mode === 'float-left') {
            img.style.float = 'left';
            img.style.display = 'inline-block';
            img.style.margin = '4px 18px 12px 0';
            if (container) { container.style.textAlign = 'left'; container.removeAttribute('align'); }
        } else if (mode === 'float-right') {
            img.style.float = 'right';
            img.style.display = 'inline-block';
            img.style.margin = '4px 0 12px 18px';
            if (container) { container.style.textAlign = 'left'; container.removeAttribute('align'); }
        } else if (mode === 'full') {
            img.style.float = 'none';
            img.style.width = '100%';
            img.style.height = 'auto';
            img.style.display = 'block';
            img.style.margin = '0 auto';
            img.removeAttribute('width');
            img.removeAttribute('height');
            document.getElementById(id + '_imgWidthNum').value = 100;
            document.getElementById(id + '_imgWidthUnit').value = '%';
            document.getElementById(id + '_imgHeightVal').value = 'auto';
        }
        syncVisualToHidden(id);
    }

    function moveSelectedImage(id, delta) {
        const inst = get(id);
        if (!inst || !inst.selectedImg) return;
        const img = inst.selectedImg;
        const target = getImageContainer(inst, img) || ((img.parentElement?.tagName === 'A') ? img.parentElement : img);
        const parent = target.parentNode;
        if (!parent) return;

        if (delta < 0 && target.previousElementSibling) {
            parent.insertBefore(target, target.previousElementSibling);
        } else if (delta > 0 && target.nextElementSibling) {
            parent.insertBefore(target.nextElementSibling, target);
        }
        syncVisualToHidden(id);
    }

    function resizeImagePreset(id, value) {
        const inst = get(id);
        if (!inst || !inst.selectedImg) return;
        const img = inst.selectedImg;
        img.style.width = value;
        img.style.maxWidth = '100%';
        img.style.height = 'auto';
        img.removeAttribute('height');
        if (value.endsWith('px')) {
            const n = parseInt(value, 10);
            img.setAttribute('width', String(n));
            document.getElementById(id + '_imgWidthNum').value = n;
            document.getElementById(id + '_imgWidthUnit').value = 'px';
        } else {
            img.removeAttribute('width');
            document.getElementById(id + '_imgWidthNum').value = parseInt(value, 10);
            document.getElementById(id + '_imgWidthUnit').value = '%';
        }
        document.getElementById(id + '_imgHeightVal').value = 'auto';
        syncVisualToHidden(id);
    }

    function applyManualImageSize(id) {
        const inst = get(id);
        if (!inst || !inst.selectedImg) return;
        const wNum = parseInt(document.getElementById(id + '_imgWidthNum').value, 10);
        const wUnit = document.getElementById(id + '_imgWidthUnit').value || 'px';
        const hRaw = (document.getElementById(id + '_imgHeightVal').value || 'auto').trim();

        if (!isNaN(wNum) && wNum > 0) {
            const wCss = wNum + wUnit;
            inst.selectedImg.style.width = wCss;
            inst.selectedImg.style.maxWidth = '100%';
            if (wUnit === 'px') {
                inst.selectedImg.setAttribute('width', String(wNum));
            } else {
                inst.selectedImg.removeAttribute('width');
            }
        }
        if (hRaw === 'auto' || hRaw === '') {
            inst.selectedImg.style.height = 'auto';
            inst.selectedImg.removeAttribute('height');
        } else {
            const hCss = /^\d+$/.test(hRaw) ? (hRaw + 'px') : hRaw;
            inst.selectedImg.style.height = hCss;
            if (/^\d+px$/.test(hCss)) {
                inst.selectedImg.setAttribute('height', String(parseInt(hCss, 10)));
            }
        }
        syncVisualToHidden(id);
    }

    function applyImageRadius(id, radius) {
        const inst = get(id);
        if (!inst || !inst.selectedImg) return;
        inst.selectedImg.style.borderRadius = radius;
        syncVisualToHidden(id);
    }

    function applyImageGap(id, gap) {
        const inst = get(id);
        if (!inst || !inst.selectedImg) return;
        const container = getImageContainer(inst, inst.selectedImg);
        if (container) {
            container.style.marginTop = gap;
            container.style.marginBottom = gap;
        } else {
            inst.selectedImg.style.marginTop = gap;
            inst.selectedImg.style.marginBottom = gap;
        }
        syncVisualToHidden(id);
    }

    function applyImageMeta(id) {
        const inst = get(id);
        if (!inst || !inst.selectedImg) return;
        const alt = document.getElementById(id + '_imgAltInput').value;
        const href = document.getElementById(id + '_imgLinkUrl').value.trim();
        inst.selectedImg.setAttribute('alt', alt);

        const existingA = inst.selectedImg.closest('a');
        if (href) {
            if (existingA) {
                existingA.setAttribute('href', href);
            } else {
                const a = document.createElement('a');
                a.setAttribute('href', href);
                a.style.textDecoration = 'none';
                inst.selectedImg.parentNode.insertBefore(a, inst.selectedImg);
                a.appendChild(inst.selectedImg);
            }
        } else if (existingA) {
            existingA.parentNode.insertBefore(inst.selectedImg, existingA);
            existingA.remove();
        }
        syncVisualToHidden(id);
    }

    function removeSelectedImage(id) {
        const inst = get(id);
        if (!inst || !inst.selectedImg) return;
        const img = inst.selectedImg;
        const container = getImageContainer(inst, img);
        if (container) {
            container.remove();
        } else if (img.parentElement?.tagName === 'A') {
            img.parentElement.remove();
        } else {
            img.remove();
        }
        clearSelectedImage(id);
        syncVisualToHidden(id);
    }

    // Table Inspector Operations
    function tableAction(id, action) {
        const inst = get(id);
        const cell = inst?.selectedCell;
        if (!cell) return;
        const row = cell.closest('tr');
        const tbl = cell.closest('table');
        if (!row || !tbl) return;
        const colIndex = cell.cellIndex;

        if (action === 'addRowAbove' || action === 'addRowBelow') {
            const newRow = row.cloneNode(true);
            newRow.querySelectorAll('td, th').forEach(c => { c.innerHTML = 'Value'; });
            row.parentNode.insertBefore(newRow, action === 'addRowAbove' ? row : row.nextSibling);
        } else if (action === 'addColRight') {
            Array.from(tbl.rows).forEach(r => {
                const ref = r.cells[Math.min(colIndex, r.cells.length - 1)];
                const nc = ref.cloneNode(false);
                nc.innerHTML = r.rowIndex === 0 && ref.tagName === 'TH' ? 'Header' : 'Item';
                r.appendChild(nc);
            });
        } else if (action === 'delRow') {
            if (tbl.rows.length > 1) row.remove();
            else tbl.remove();
        } else if (action === 'delCol') {
            Array.from(tbl.rows).forEach(r => {
                if (r.cells[colIndex]) r.cells[colIndex].remove();
            });
        } else if (action === 'delTable') {
            tbl.remove();
        }
        inspectCursorContext(id);
        syncVisualToHidden(id);
    }

    function setCellBg(id, color) {
        const inst = get(id);
        if (inst?.selectedCell) {
            inst.selectedCell.style.backgroundColor = color;
            syncVisualToHidden(id);
        }
    }

    function updateSelectedLink(id, updateBg = false) {
        const inst = get(id);
        const a = inst?.selectedLink;
        if (!a) return;
        a.textContent = document.getElementById(id + '_selLinkText').value || a.textContent;
        a.setAttribute('href', document.getElementById(id + '_selLinkHref').value || '#');
        if (updateBg) {
            a.style.backgroundColor = document.getElementById(id + '_selLinkBg').value;
        }
        syncVisualToHidden(id);
    }

    function unlinkSelected(id) {
        const inst = get(id);
        const a = inst?.selectedLink;
        if (!a) return;
        a.replaceWith(document.createTextNode(a.textContent));
        document.getElementById(id + '_linkInspector')?.classList.add('hidden');
        syncVisualToHidden(id);
    }

    function syncSourceToHidden(id) {
        const inst = get(id);
        if (!inst) return;
        inst.hiddenInput.value = cleanHtml(inst.sourceTextarea.value);
    }

    function syncSourceToVisual(id, switchBack = false) {
        const inst = get(id);
        if (!inst) return;
        const html = cleanHtml(inst.sourceTextarea.value);
        inst.canvas.innerHTML = html;
        inst.hiddenInput.value = html;
        if (switchBack) switchMode(id, 'visual');
    }

    function insertTag(id, tag) {
        const inst = get(id);
        if (!inst) return;

        if (inst.lastFocus === 'subject' && inst.subjectInput) {
            const inp = inst.subjectInput;
            const start = inp.selectionStart ?? inp.value.length;
            const end = inp.selectionEnd ?? inp.value.length;
            inp.value = inp.value.slice(0, start) + tag + inp.value.slice(end);
            inp.focus();
            inp.setSelectionRange(start + tag.length, start + tag.length);
        } else if (inst.mode === 'source') {
            const ta = inst.sourceTextarea;
            const start = ta.selectionStart ?? ta.value.length;
            const end = ta.selectionEnd ?? ta.value.length;
            ta.value = ta.value.slice(0, start) + tag + ta.value.slice(end);
            syncSourceToHidden(id);
            ta.focus();
        } else {
            insertHtmlAtCursor(id, tag);
        }

        const notice = document.getElementById('tagInsertNotice_' + id);
        const noticeText = document.getElementById('tagInsertNoticeText_' + id);
        if (notice && noticeText) {
            noticeText.textContent = 'Inserted ' + tag;
            notice.classList.remove('hidden');
            setTimeout(() => notice.classList.add('hidden'), 1800);
        }
    }

    function applyStarter(id, key) {
        const inst = get(id);
        const select = document.getElementById(id + '_starterSelect');
        if (!inst || !key) return;
        if (inst.canvas.textContent.trim().length > 0 && !window.confirm('Replace current email content with the selected starter layout?')) {
            if (select) select.value = '';
            return;
        }
        const logoUrl = @json(url('/images/logo.png'));
        let html = '';
        if (key === 'greeting') {
            html = '<p>Dear <strong>{name}</strong>,</p><p>We are writing to share an important update regarding your profile with <strong>Vedanta Placement Agency</strong>.</p><p>Your registered category is <strong>{category}</strong> and subject is <strong>{subject}</strong>.</p><p>If you have any questions, simply reply to this email.</p><p style="margin-top: 20px;">Best regards,<br><strong>Vedanta Placement Team</strong></p>';
        } else if (key === 'branded') {
            html = '<div style="font-family: -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, Helvetica, Arial, sans-serif; max-width: 600px; margin: 10px auto; background-color: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; overflow: hidden;">'
                + '<div style="background-color: #031b4e; padding: 26px 20px; text-align: center;"><img src="' + logoUrl + '" alt="Vedanta Placement Agency" width="160" style="width: 160px; max-width: 100%; height: auto; display: inline-block; border: 0;"></div>'
                + '<div style="background-color: #eff6ff; color: #1d4ed8; padding: 10px 20px; font-size: 12px; font-weight: 800; text-transform: uppercase; letter-spacing: 1px; text-align: center;">Official Update</div>'
                + '<div style="padding: 30px 26px; color: #1e293b; font-size: 15px; line-height: 1.65;">'
                + '<h2 style="margin-top: 0; font-size: 20px; font-weight: 800; color: #0f172a;">Hello {name},</h2>'
                + '<p>We have an exciting update for your <strong>{category} ({subject})</strong> profile at Vedanta Placement Agency.</p>'
                + '<div style="text-align: center; margin: 24px 0;"><a href="{action_url}" style="display: inline-block; background-color: #2563eb; color: #ffffff; text-decoration: none; padding: 12px 28px; border-radius: 10px; font-weight: 700; font-size: 14px;">Open Dashboard</a></div>'
                + '</div>'
                + '<div style="background-color: #f8fafc; border-top: 1px solid #e2e8f0; padding: 18px 26px; font-size: 12px; color: #64748b; text-align: center;"><strong>Vedanta Placement Agency</strong> &bull; Patna, Bihar &bull; vedantaplacementagency.in</div>'
                + '</div>';
        } else if (key === 'banner') {
            html = '<div style="text-align: center; margin: 0 0 18px 0;"><img src="' + logoUrl + '" alt="Banner" width="240" style="width: 240px; max-width: 100%; height: auto; display: block; margin: 0 auto; border-radius: 12px; border: 0;"></div>'
                + '<h2 style="text-align: center; color: #0f172a; margin-bottom: 10px;">Important Announcement for {name}</h2>'
                + '<p style="text-align: center; color: #475569;">Replace the image above by clicking it and hitting <strong>Replace</strong> or <strong>Upload Image</strong>, then adjust size and alignment freely.</p>'
                + '<div style="text-align: center; margin: 24px 0;"><a href="{action_url}" style="display: inline-block; background-color: #2563eb; color: #ffffff; text-decoration: none; padding: 12px 28px; border-radius: 10px; font-weight: 700; font-size: 14px;">Take Action</a></div>';
        } else if (key === 'split') {
            html = '<h2 style="color: #0f172a;">Dear {name},</h2>'
                + '<p>Here is a quick overview of your current placement status:</p>'
                + '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width: 100%; border-collapse: collapse; margin: 16px 0; background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px;"><tr>'
                + '<td valign="top" style="width: 38%; padding: 14px; text-align: center;"><img src="' + logoUrl + '" alt="Highlight" width="160" style="width: 160px; max-width: 100%; height: auto; display: block; margin: 0 auto; border-radius: 10px;"></td>'
                + '<td valign="top" style="width: 62%; padding: 14px;"><h3 style="margin-top: 0;">{category} &mdash; {subject}</h3><p style="margin-bottom: 0; font-size: 14px; color: #475569;">Plan: <strong>{plan_type}</strong><br>Invoice: <strong>{invoice_number}</strong></p></td>'
                + '</tr></table>';
        }
        inst.canvas.innerHTML = html;
        syncVisualToHidden(id);
        if (select) select.value = '';
    }

    function openTestModal(id) {
        const inst = get(id);
        if (inst) {
            if (inst.mode === 'source') syncSourceToHidden(id);
            else syncVisualToHidden(id);
        }
        document.getElementById(id + '_testFeedback')?.classList.add('hidden');
        document.getElementById(id + '_testModal')?.classList.remove('hidden');
    }

    function closeTestModal(id) {
        document.getElementById(id + '_testModal')?.classList.add('hidden');
    }

    async function submitTestEmail(id) {
        const inst = get(id);
        if (!inst) return;
        const testEmail = document.getElementById(id + '_testEmailInput')?.value.trim();
        const subjectVal = (inst.subjectInput?.value || '').trim() || 'Test Email Template';
        const bodyVal = inst.hiddenInput.value.trim();
        const feedback = document.getElementById(id + '_testFeedback');
        const btn = document.getElementById(id + '_testSendBtn');

        if (!testEmail) {
            alert('Please enter a recipient email address.');
            return;
        }
        if (!bodyVal) {
            alert('Email body cannot be empty.');
            return;
        }

        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sending...';
        try {
            const res = await fetch(inst.testUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ test_email: testEmail, subject: subjectVal, body: bodyVal })
            });
            const data = await res.json();
            feedback.innerHTML = '<div class="px-3 py-2 rounded-xl text-xs font-bold ' + (data.success ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200') + '">' + (data.message || 'Done') + '</div>';
            feedback.classList.remove('hidden');
        } catch (err) {
            feedback.innerHTML = '<div class="px-3 py-2 rounded-xl text-xs font-bold bg-rose-50 text-rose-700 border border-rose-200">Request failed: ' + err.message + '</div>';
            feedback.classList.remove('hidden');
        } finally {
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-paper-plane"></i> Send Test Now';
        }
    }

    function setHtml(id, html) {
        const inst = get(id);
        if (!inst) return;
        const cleaned = cleanHtml(html || '');
        inst.canvas.innerHTML = cleaned;
        inst.hiddenInput.value = cleaned;
        if (inst.sourceTextarea) inst.sourceTextarea.value = cleaned;
        clearSelectedImage(id);
        if (inst.mode === 'preview') loadPreview(id);
    }

    function getHtml(id) {
        const inst = get(id);
        if (!inst) return '';
        if (inst.mode === 'source') return cleanHtml(inst.sourceTextarea.value);
        syncVisualToHidden(id);
        return inst.hiddenInput.value;
    }

    return {
        get,
        switchMode,
        setPreviewWidth,
        saveSelection,
        cmd,
        execBlock,
        applyColor,
        applyFontFamily,
        applyFontSize,
        insertLink,
        insertHr,
        insertBlockquote,
        triggerImageUpload,
        replaceSelectedImage,
        togglePopover,
        closePopovers,
        insertImageFromUrl,
        insertImageTextBlock,
        insertCtaButton,
        insertTable,
        insertHeaderBanner,
        insertCalloutBox,
        insertSpacer,
        insertFooterBlock,
        alignImage,
        moveSelectedImage,
        resizeImagePreset,
        applyManualImageSize,
        applyImageRadius,
        applyImageGap,
        applyImageMeta,
        removeSelectedImage,
        tableAction,
        setCellBg,
        updateSelectedLink,
        unlinkSelected,
        syncSourceToHidden,
        syncSourceToVisual,
        insertTag,
        applyStarter,
        openTestModal,
        closeTestModal,
        submitTestEmail,
        setHtml,
        getHtml,
    };
})();
</script>
@endpush
@endonce
