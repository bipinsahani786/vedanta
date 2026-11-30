<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\HandlesBulkStatusAndDelete;
use App\Http\Controllers\Controller;
use App\Mail\DynamicTemplateMail;
use App\Models\EmailTemplate;
use App\Services\EmailHtmlNormalizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class EmailTemplateController extends Controller
{
    use HandlesBulkStatusAndDelete;
    public function index()
    {
        $templates = EmailTemplate::latest()->paginate(20);
        return view('admin.email_templates.index', compact('templates'));
    }

    public function create()
    {
        return view('admin.email_templates.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'subject' => 'required|string|max:255',
            'body' => 'required|string',
        ]);

        EmailTemplate::create([
            'name' => $validated['name'],
            'subject' => $validated['subject'],
            'body' => EmailHtmlNormalizer::cleanForStorage($validated['body']),
        ]);

        return redirect()->route('admin.email-templates.index')->with('success', 'Email template created successfully.');
    }

    public function edit(EmailTemplate $emailTemplate)
    {
        return view('admin.email_templates.edit', compact('emailTemplate'));
    }

    public function update(Request $request, EmailTemplate $emailTemplate)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'subject' => 'required|string|max:255',
            'body' => 'required|string',
        ]);

        $emailTemplate->update([
            'name' => $validated['name'],
            'subject' => $validated['subject'],
            'body' => EmailHtmlNormalizer::cleanForStorage($validated['body']),
        ]);

        return redirect()->route('admin.email-templates.index')->with('success', 'Email template updated successfully.');
    }

    public function destroy(EmailTemplate $emailTemplate)
    {
        $emailTemplate->delete();
        return redirect()->route('admin.email-templates.index')->with('success', 'Email template deleted successfully.');
    }

    public function bulkAction(Request $request)
    {
        return $this->handleBulkModelAction($request, EmailTemplate::class, ['delete'], null, 'email template', 'email templates');
    }

    // For AJAX fetching when selecting a template
    public function getTemplate($id)
    {
        $template = EmailTemplate::findOrFail($id);
        return response()->json($template);
    }

    public function uploadImage(Request $request)
    {
        $request->validate([
            'image' => 'required|image|mimes:jpeg,jpg,png,gif,webp|max:5120',
        ]);

        $path = $request->file('image')->store('email-images', 'public');

        return response()->json([
            'success' => true,
            'url' => url('storage/' . $path),
            'path' => $path,
        ]);
    }

    public function preview(Request $request)
    {
        $validated = $request->validate([
            'subject' => 'nullable|string|max:500',
            'body' => 'required|string',
        ]);

        $replacements = EmailHtmlNormalizer::sampleReplacements();
        $subject = str_replace(array_keys($replacements), array_values($replacements), (string) ($validated['subject'] ?? ''));
        $body = str_replace(array_keys($replacements), array_values($replacements), $validated['body']);

        return response()->json([
            'success' => true,
            'subject' => $subject,
            'html' => EmailHtmlNormalizer::forDelivery($body),
        ]);
    }

    public function sendTest(Request $request)
    {
        $validated = $request->validate([
            'test_email' => 'required|email:rfc|max:255',
            'subject' => 'required|string|max:255',
            'body' => 'required|string',
        ]);

        $testEmail = trim($validated['test_email']);
        $replacements = EmailHtmlNormalizer::sampleReplacements($testEmail);
        $subject = str_replace(array_keys($replacements), array_values($replacements), $validated['subject']);
        $body = str_replace(array_keys($replacements), array_values($replacements), $validated['body']);

        try {
            Mail::to($testEmail)->sendNow(new DynamicTemplateMail($subject, $body));

            return response()->json([
                'success' => true,
                'message' => "Test email sent to {$testEmail}.",
            ]);
        } catch (\Throwable $e) {
            Log::error('EmailTemplateController::sendTest failed: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Failed to send test email: ' . $e->getMessage(),
            ], 500);
        }
    }
}
