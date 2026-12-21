<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\ImportedUserResetPasswordMail;
use App\Models\CandidateProfile;
use App\Models\EmployerProfile;
use App\Models\User;
use App\Services\SpreadsheetExportService;
use App\Services\SpreadsheetImportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class UserController extends Controller
{
    private const IMPORT_ROW_CHUNK_SIZE = 25;
    private const IMPORT_EMAIL_CHUNK_SIZE = 15;
    private const IMPORT_MAX_ROWS = 5000;
    private const IMPORT_MAX_ISSUES = 30;
    protected function buildFilteredUsersQuery(Request $request, bool $applyRoleAndStatus = true)
    {
        $query = User::whereIn('role', ['candidate', 'employer']);

        if ($request->filled('search')) {
            $search = \App\Support\AdminSearchHelper::term($request->search);
            $query->where(function ($q) use ($search) {
                \App\Support\AdminSearchHelper::whereLikeCI($q, 'users.name', $search);
                \App\Support\AdminSearchHelper::orWhereLikeCI($q, 'users.email', $search);
                \App\Support\AdminSearchHelper::orWhereLikeCI($q, 'users.role', $search);
                $q->orWhereHas('profile', function ($pq) use ($search) {
                    \App\Support\AdminSearchHelper::whereLikeCI($pq, 'vpa_id', $search);
                    \App\Support\AdminSearchHelper::orWhereLikeCI($pq, 'agreement_id', $search);
                })
                ->orWhereHas('employerProfile', function ($ep) use ($search) {
                    \App\Support\AdminSearchHelper::whereLikeCI($ep, 'school_name', $search);
                    \App\Support\AdminSearchHelper::orWhereLikeCI($ep, 'contact_person', $search);
                });
                \App\Support\AdminSearchHelper::orWherePhoneLike($q, 'users.phone', $search);
                if ($numId = \App\Support\AdminSearchHelper::extractNumericId($search)) {
                    $q->orWhere('users.id', $numId);
                }
            });
        }

        if ($applyRoleAndStatus) {
            if ($request->filled('role') && in_array($request->role, ['candidate', 'employer'], true)) {
                $query->where('role', $request->role);
            }

            if ($request->input('status') === 'active') {
                $query->where('is_active', true);
            } elseif ($request->input('status') === 'inactive') {
                $query->where('is_active', false);
            }
        }

        return $query;
    }

    public function index(Request $request)
    {
        $baseQuery = $this->buildFilteredUsersQuery($request, false);
        $stats = [
            'total' => (clone $baseQuery)->count(),
            'candidates' => (clone $baseQuery)->where('role', 'candidate')->count(),
            'employers' => (clone $baseQuery)->where('role', 'employer')->count(),
            'active' => (clone $baseQuery)->where('is_active', true)->count(),
            'inactive' => (clone $baseQuery)->where('is_active', false)->count(),
        ];

        $users = $this->buildFilteredUsersQuery($request, true)
            ->with('profile')
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.users.index', compact('users', 'stats'));
    }

    public function export(Request $request, SpreadsheetExportService $exporter)
    {
        $format = strtolower((string) $request->query('format', 'xlsx'));
        if (!in_array($format, ['xlsx', 'csv'], true)) {
            $format = 'xlsx';
        }

        $query = $this->buildFilteredUsersQuery($request, true)
            ->with(['profile.category', 'profile.subject', 'employerProfile']);

        $headers = [
            'User ID',
            'Name',
            'Email',
            'Phone',
            'Role',
            'Account Status',
            'Email Verified',
            'VPA ID / School Name',
            'Category & Subject / Contact Person',
            'Onboarding / Verification Status',
            'Plan / Paid Amount',
            'Referral Code',
            'Joined Date (IST)',
        ];

        $rows = [];
        $query->chunkById(500, function ($chunk) use (&$rows): void {
            foreach ($chunk as $user) {
                $profile = $user->profile;
                $employer = $user->employerProfile;

                $vpaOrSchool = $user->role === 'candidate'
                    ? ($profile?->vpa_id ?? '')
                    : ($employer?->school_name ?? '');

                $categoryOrContact = $user->role === 'candidate'
                    ? trim(implode(' - ', array_filter([
                        $profile?->category?->name,
                        $profile?->subject?->name,
                    ])))
                    : ($employer?->contact_person ?? '');

                if ($user->role === 'candidate') {
                    if ($profile) {
                        $statusText = $profile->isRegistrationCompleted() ? 'Completed' : $profile->pending_reason;
                        if ($profile->is_verified) {
                            $statusText .= ' (Verified)';
                        }
                    } else {
                        $statusText = 'Profile Pending';
                    }
                } else {
                    $statusText = 'Employer Account';
                }

                $planInfo = $user->role === 'candidate' && $profile
                    ? (($profile->plan_type ? ucfirst($profile->plan_type) : 'None') . ' / Rs. ' . number_format((float) ($profile->paid_amount ?? 0), 2))
                    : '';

                $rows[] = [
                    $user->id,
                    $user->name,
                    $user->email,
                    $user->phone ?? '',
                    ucfirst((string) $user->role),
                    $user->is_active ? 'Active' : 'Inactive',
                    $user->email_verified_at ? 'Yes' : 'No',
                    $vpaOrSchool,
                    $categoryOrContact,
                    $statusText,
                    $planInfo,
                    $user->referral_code ?? '',
                    $user->created_at ? $user->created_at->copy()->timezone('Asia/Kolkata')->format('d M Y, h:i A') . ' IST' : '',
                ];
            }
        }, 'users.id', 'id');

        usort($rows, static fn (array $a, array $b): int => ((int) $b[0]) <=> ((int) $a[0]));

        $roleSlug = $request->filled('role') && in_array($request->role, ['candidate', 'employer'], true)
            ? $request->role
            : 'all';
        $fileBaseName = 'vedanta_users_' . $roleSlug . '_' . now('Asia/Kolkata')->format('Ymd_His');

        return $format === 'csv'
            ? $exporter->downloadCsv($fileBaseName, $headers, $rows)
            : $exporter->downloadXlsx($fileBaseName, $headers, $rows, 'Vedanta Users');
    }

    public function downloadImportTemplate(Request $request, SpreadsheetExportService $exporter)
    {
        $format = strtolower((string) $request->query('format', 'xlsx'));
        if (!in_array($format, ['xlsx', 'csv'], true)) {
            $format = 'xlsx';
        }

        $headers = [
            'Name',
            'Email',
            'Phone',
            'Role',
            'Temporary Password',
            'Account Status',
            'VPA ID / School Name',
            'Contact Person',
            'Address',
        ];

        $sampleRows = [
            [
                'Anita Verma',
                'anita.verma@example.com',
                '9876543210',
                'candidate',
                '',
                'active',
                '',
                '',
                'Boring Road, Patna, Bihar',
            ],
            [
                'St. Xavier High School',
                'hr.stxavier@example.com',
                '9811223344',
                'employer',
                'TempPass@2026',
                'active',
                'St. Xavier High School',
                'Rajesh Sinha',
                'Kankarbagh, Patna, Bihar',
            ],
        ];

        return $format === 'csv'
            ? $exporter->downloadCsv('vedanta_users_import_template', $headers, $sampleRows)
            : $exporter->downloadXlsx('vedanta_users_import_template', $headers, $sampleRows, 'Users Import Template');
    }

    public function import(Request $request, SpreadsheetImportService $importer)
    {
        @set_time_limit(0);
        @ignore_user_abort(true);

        $setup = $this->validateImportRequestAndParse($request, $importer);
        if (isset($setup['error_response'])) {
            return $setup['error_response'];
        }

        $rows = $setup['rows'];
        $duplicateMode = $setup['duplicate_mode'];
        $sendResetEmails = $setup['send_reset_emails'];

        $created = 0;
        $updated = 0;
        $skipped = 0;
        $failed = 0;
        $issues = [];
        $notifyUserIds = [];

        foreach (array_chunk($rows, self::IMPORT_ROW_CHUNK_SIZE) as $chunk) {
            $res = $this->processImportChunk($chunk, $duplicateMode, $sendResetEmails, $issues);
            $created += $res['created'];
            $updated += $res['updated'];
            $skipped += $res['skipped'];
            $failed += $res['failed'];
            if (!empty($res['notify_user_ids'])) {
                array_push($notifyUserIds, ...$res['notify_user_ids']);
            }
            if (function_exists('gc_collect_cycles')) {
                gc_collect_cycles();
            }
        }

        $notifyUserIds = array_values(array_unique(array_map('intval', $notifyUserIds)));
        $emailsSent = 0;
        $emailsFailed = 0;

        if ($sendResetEmails && !empty($notifyUserIds)) {
            foreach (array_chunk($notifyUserIds, self::IMPORT_EMAIL_CHUNK_SIZE) as $idChunk) {
                $mailRes = $this->sendImportEmailBatch($idChunk, $issues);
                $emailsSent += $mailRes['sent'];
                $emailsFailed += $mailRes['failed'];
            }
        }

        [$flashType, $summary, $report] = $this->buildImportSummaryPayload(
            $created,
            $updated,
            $skipped,
            $failed,
            $emailsSent,
            $emailsFailed,
            $sendResetEmails,
            $issues
        );

        return redirect()
            ->route('admin.users.index')
            ->with($flashType, $summary)
            ->with('import_report', $report);
    }

    public function importStart(Request $request, SpreadsheetImportService $importer)
    {
        $request->validate([
            'import_file' => 'required|file|extensions:xlsx,csv,txt|max:10240',
            'duplicate_mode' => 'nullable|in:skip,update',
            'send_reset_emails' => 'nullable|boolean',
        ], [
            'import_file.required' => 'Please select an Excel (.xlsx) or CSV (.csv) file to import.',
            'import_file.extensions' => 'Only .xlsx and .csv files are supported.',
        ]);

        $duplicateMode = $request->input('duplicate_mode', 'skip');
        $sendResetEmails = $request->has('send_reset_emails') ? $request->boolean('send_reset_emails') : true;
        $file = $request->file('import_file');
        $extension = $file->getClientOriginalExtension() ?: 'csv';

        try {
            $parsed = $importer->parse($file->getRealPath(), $extension);
        } catch (Throwable $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }

        $rows = $parsed['rows'];
        if (empty($rows)) {
            return response()->json([
                'ok' => false,
                'message' => 'The uploaded file only contains headers with no user rows to import.',
            ], 422);
        }

        if (count($rows) > self::IMPORT_MAX_ROWS) {
            return response()->json([
                'ok' => false,
                'message' => 'Please split imports into files of ' . number_format(self::IMPORT_MAX_ROWS) . ' rows or fewer.',
            ], 422);
        }

        $this->cleanupStaleImports();

        $importId = 'imp_' . Str::random(24);
        $chunks = array_chunk($rows, self::IMPORT_ROW_CHUNK_SIZE);
        $dir = $this->importStorageDir();
        File::ensureDirectoryExists($dir);

        foreach ($chunks as $idx => $chunkRows) {
            File::put(
                $dir . DIRECTORY_SEPARATOR . "{$importId}_chunk_{$idx}.json",
                json_encode($chunkRows, JSON_UNESCAPED_UNICODE)
            );
        }

        $meta = [
            'import_id' => $importId,
            'admin_id' => (int) auth()->id(),
            'duplicate_mode' => $duplicateMode,
            'send_reset_emails' => $sendResetEmails,
            'total_rows' => count($rows),
            'total_chunks' => count($chunks),
            'processed_chunks' => [],
            'processed_email_chunks' => [],
            'created' => 0,
            'updated' => 0,
            'skipped' => 0,
            'failed' => 0,
            'emails_sent' => 0,
            'emails_failed' => 0,
            'notify_user_ids' => [],
            'issues' => [],
            'created_at' => time(),
        ];

        $this->writeImportMeta($importId, $meta);

        return response()->json([
            'ok' => true,
            'import_id' => $importId,
            'total_rows' => $meta['total_rows'],
            'total_chunks' => $meta['total_chunks'],
            'chunk_size' => self::IMPORT_ROW_CHUNK_SIZE,
            'email_chunk_size' => self::IMPORT_EMAIL_CHUNK_SIZE,
            'send_reset_emails' => $sendResetEmails,
        ]);
    }

    public function importChunk(Request $request)
    {
        $validated = $request->validate([
            'import_id' => 'required|string|max:64',
            'chunk_index' => 'required|integer|min:0',
        ]);

        $importId = $this->sanitizeImportId($validated['import_id']);
        $chunkIndex = (int) $validated['chunk_index'];
        $meta = $this->readAuthorizedImportMeta($importId);

        if (!$meta) {
            return response()->json(['ok' => false, 'message' => 'Import session expired or not found. Please re-upload your file.'], 404);
        }

        if ($chunkIndex >= (int) $meta['total_chunks']) {
            return response()->json(['ok' => false, 'message' => 'Invalid import chunk index.'], 422);
        }

        $chunkFile = $this->importStorageDir() . DIRECTORY_SEPARATOR . "{$importId}_chunk_{$chunkIndex}.json";
        if (!in_array($chunkIndex, $meta['processed_chunks'], true)) {
            $chunkRows = File::exists($chunkFile) ? (json_decode((string) File::get($chunkFile), true) ?: []) : [];
            $issues = $meta['issues'] ?? [];

            $res = $this->processImportChunk(
                $chunkRows,
                (string) $meta['duplicate_mode'],
                (bool) $meta['send_reset_emails'],
                $issues
            );

            $meta['created'] += $res['created'];
            $meta['updated'] += $res['updated'];
            $meta['skipped'] += $res['skipped'];
            $meta['failed'] += $res['failed'];
            $meta['issues'] = $issues;
            $meta['processed_chunks'][] = $chunkIndex;

            if (!empty($res['notify_user_ids'])) {
                $mergedIds = array_merge($meta['notify_user_ids'] ?? [], $res['notify_user_ids']);
                $meta['notify_user_ids'] = array_values(array_unique(array_map('intval', $mergedIds)));
            }

            $this->writeImportMeta($importId, $meta);
            File::delete($chunkFile);
        }

        $processedCount = count($meta['processed_chunks']);
        $processedRows = min((int) $meta['total_rows'], $processedCount * self::IMPORT_ROW_CHUNK_SIZE);
        $notifyCount = count($meta['notify_user_ids'] ?? []);
        $emailChunks = ($meta['send_reset_emails'] && $notifyCount > 0)
            ? (int) ceil($notifyCount / self::IMPORT_EMAIL_CHUNK_SIZE)
            : 0;

        return response()->json([
            'ok' => true,
            'chunk_index' => $chunkIndex,
            'processed_chunks' => $processedCount,
            'total_chunks' => (int) $meta['total_chunks'],
            'processed_rows' => $processedRows,
            'total_rows' => (int) $meta['total_rows'],
            'created' => (int) $meta['created'],
            'updated' => (int) $meta['updated'],
            'skipped' => (int) $meta['skipped'],
            'failed' => (int) $meta['failed'],
            'notify_total' => $notifyCount,
            'email_chunks' => $emailChunks,
            'email_chunk_size' => self::IMPORT_EMAIL_CHUNK_SIZE,
        ]);
    }

    public function importEmailChunk(Request $request)
    {
        $validated = $request->validate([
            'import_id' => 'required|string|max:64',
            'email_chunk_index' => 'required|integer|min:0',
        ]);

        $importId = $this->sanitizeImportId($validated['import_id']);
        $emailChunkIndex = (int) $validated['email_chunk_index'];
        $meta = $this->readAuthorizedImportMeta($importId);

        if (!$meta) {
            return response()->json(['ok' => false, 'message' => 'Import session expired or not found.'], 404);
        }

        $allNotifyIds = $meta['notify_user_ids'] ?? [];
        $offset = $emailChunkIndex * self::IMPORT_EMAIL_CHUNK_SIZE;
        $batchIds = array_slice($allNotifyIds, $offset, self::IMPORT_EMAIL_CHUNK_SIZE);

        $sentInBatch = 0;
        $failedInBatch = 0;

        if (!empty($batchIds) && !in_array($emailChunkIndex, $meta['processed_email_chunks'] ?? [], true)) {
            @set_time_limit(120);
            $issues = $meta['issues'] ?? [];
            $mailRes = $this->sendImportEmailBatch($batchIds, $issues);
            $sentInBatch = $mailRes['sent'];
            $failedInBatch = $mailRes['failed'];
            $meta['emails_sent'] += $sentInBatch;
            $meta['emails_failed'] += $failedInBatch;
            $meta['issues'] = $issues;
            $meta['processed_email_chunks'][] = $emailChunkIndex;
            $this->writeImportMeta($importId, $meta);
        }

        return response()->json([
            'ok' => true,
            'email_chunk_index' => $emailChunkIndex,
            'sent_in_batch' => $sentInBatch,
            'failed_in_batch' => $failedInBatch,
            'emails_sent' => (int) $meta['emails_sent'],
            'emails_failed' => (int) $meta['emails_failed'],
            'total_emails' => count($allNotifyIds),
        ]);
    }

    public function importFinish(Request $request)
    {
        $validated = $request->validate([
            'import_id' => 'required|string|max:64',
        ]);

        $importId = $this->sanitizeImportId($validated['import_id']);
        $meta = $this->readAuthorizedImportMeta($importId);

        if (!$meta) {
            return response()->json(['ok' => false, 'message' => 'Import session already finalized or not found.'], 404);
        }

        [$flashType, $summary, $report] = $this->buildImportSummaryPayload(
            (int) $meta['created'],
            (int) $meta['updated'],
            (int) $meta['skipped'],
            (int) $meta['failed'],
            (int) $meta['emails_sent'],
            (int) $meta['emails_failed'],
            (bool) $meta['send_reset_emails'],
            $meta['issues'] ?? []
        );

        $this->deleteImportFiles($importId);

        session()->flash($flashType, $summary);
        session()->flash('import_report', $report);

        return response()->json([
            'ok' => true,
            'redirect_url' => route('admin.users.index'),
            'summary' => $summary,
            'report' => $report,
        ]);
    }

    /**
     * Validate and parse uploaded spreadsheet for direct fallback endpoint.
     */
    private function validateImportRequestAndParse(Request $request, SpreadsheetImportService $importer): array
    {
        $request->validate([
            'import_file' => 'required|file|extensions:xlsx,csv,txt|max:10240',
            'duplicate_mode' => 'nullable|in:skip,update',
            'send_reset_emails' => 'nullable|boolean',
        ], [
            'import_file.required' => 'Please select an Excel (.xlsx) or CSV (.csv) file to import.',
            'import_file.extensions' => 'Only .xlsx and .csv files are supported.',
        ]);

        $duplicateMode = $request->input('duplicate_mode', 'skip');
        $sendResetEmails = $request->has('send_reset_emails') ? $request->boolean('send_reset_emails') : true;
        $file = $request->file('import_file');
        $extension = $file->getClientOriginalExtension() ?: 'csv';

        try {
            $parsed = $importer->parse($file->getRealPath(), $extension);
        } catch (Throwable $e) {
            return ['error_response' => back()->with('error', $e->getMessage())];
        }

        $rows = $parsed['rows'];
        if (empty($rows)) {
            return ['error_response' => back()->with('warning', 'The uploaded file only contains headers with no user rows to import.')];
        }

        if (count($rows) > self::IMPORT_MAX_ROWS) {
            return ['error_response' => back()->with('error', 'Please split imports into files of ' . number_format(self::IMPORT_MAX_ROWS) . ' rows or fewer.')];
        }

        return [
            'rows' => $rows,
            'duplicate_mode' => $duplicateMode,
            'send_reset_emails' => $sendResetEmails,
        ];
    }

    /**
     * Process a small chunk of spreadsheet rows with batched lookups and single-pass hashing.
     *
     * @return array{created: int, updated: int, skipped: int, failed: int, notify_user_ids: array<int, int>}
     */
    private function processImportChunk(array $rowsChunk, string $duplicateMode, bool $sendResetEmails, array &$issues): array
    {
        @set_time_limit(120);

        $created = 0;
        $updated = 0;
        $skipped = 0;
        $failed = 0;
        $notifyUserIds = [];

        $recordIssue = static function (string $msg) use (&$issues): void {
            if (count($issues) < self::IMPORT_MAX_ISSUES) {
                $issues[] = $msg;
            }
        };

        $chunkEmails = [];
        $chunkPhones = [];
        $chunkVpas = [];

        foreach ($rowsChunk as $rowEntry) {
            $data = $rowEntry['data'] ?? [];
            $em = strtolower(trim((string) ($data['email'] ?? '')));
            if ($em !== '') {
                $chunkEmails[] = $em;
            }
            $ph = trim((string) ($data['phone'] ?? ''));
            if ($ph !== '') {
                $chunkPhones[] = mb_substr($ph, 0, 25);
            }
            $vp = trim((string) ($data['vpa_or_school'] ?? ''));
            if ($vp !== '') {
                $chunkVpas[] = mb_substr($vp, 0, 50);
            }
        }

        $chunkEmails = array_values(array_unique($chunkEmails));
        $chunkPhones = array_values(array_unique($chunkPhones));
        $chunkVpas = array_values(array_unique($chunkVpas));

        // Batch-load existing records in 3 queries total instead of N queries per row.
        $existingUsersByEmail = !empty($chunkEmails)
            ? User::whereIn('email', $chunkEmails)->get()->keyBy(fn (User $u) => strtolower($u->email))
            : collect();

        $existingPhones = !empty($chunkPhones)
            ? User::whereIn('phone', $chunkPhones)->pluck('id', 'phone')->all()
            : [];

        $existingVpaOwners = !empty($chunkVpas)
            ? CandidateProfile::whereIn('vpa_id', $chunkVpas)->pluck('id', 'vpa_id')->all()
            : [];

        $hasMustChangeCol = Schema::hasColumn('users', 'must_change_password');
        $hasTempIssuedCol = Schema::hasColumn('users', 'temp_password_issued_at');

        $vpaYear = date('Y');
        $nextVpaSequence = $this->resolveNextVpaSequence($vpaYear);
        $plannedAutoVpas = [];
        for ($k = 0; $k < count($rowsChunk) + 5; $k++) {
            $plannedAutoVpas[] = sprintf('VPA-%s-%03d', $vpaYear, $nextVpaSequence + $k);
        }
        foreach (CandidateProfile::whereIn('vpa_id', $plannedAutoVpas)->pluck('vpa_id')->all() as $takenVpa) {
            $existingVpaOwners[$takenVpa] = true;
        }
        $nextAutoVpa = static function () use (&$nextVpaSequence, &$existingVpaOwners, $vpaYear): string {
            do {
                $candidateVpa = sprintf('VPA-%s-%03d', $vpaYear, $nextVpaSequence++);
            } while (isset($existingVpaOwners[$candidateVpa]));
            return $candidateVpa;
        };
        $now = now();

        // Pre-allocate collision-free referral codes for this chunk in 1 query.
        $candidateReferralPool = [];
        for ($k = 0; $k < count($rowsChunk) + 5; $k++) {
            $candidateReferralPool[] = 'VPA-REF-' . strtoupper(Str::random(6));
        }
        $takenReferralCodes = User::whereIn('referral_code', $candidateReferralPool)
            ->pluck('referral_code')
            ->flip()
            ->all();
        $availableReferralCodes = array_values(array_filter(
            array_unique($candidateReferralPool),
            static fn (string $code) => !isset($takenReferralCodes[$code])
        ));

        foreach ($rowsChunk as $rowEntry) {
            $rowNum = $rowEntry['row_number'];
            $data = $rowEntry['data'];

            $name = trim((string) ($data['name'] ?? ''));
            $email = strtolower(trim((string) ($data['email'] ?? '')));
            $rawPhone = trim((string) ($data['phone'] ?? ''));
            $phone = $rawPhone !== '' ? mb_substr($rawPhone, 0, 25) : null;
            $rawRole = strtolower(trim((string) ($data['role'] ?? '')));
            $role = $rawRole !== '' ? $rawRole : 'candidate';
            $rawPassword = (string) ($data['password'] ?? '');
            $rawStatus = strtolower(trim((string) ($data['status'] ?? '')));
            $vpaOrSchool = trim((string) ($data['vpa_or_school'] ?? ''));
            $contactPerson = trim((string) ($data['contact_person'] ?? ''));
            $address = trim((string) ($data['address'] ?? ''));

            if ($name === '' || $email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $failed++;
                $recordIssue("Row {$rowNum}: Valid Name and Email are required.");
                continue;
            }

            if (!in_array($role, ['candidate', 'employer'], true)) {
                $failed++;
                $recordIssue("Row {$rowNum} ({$email}): Invalid role '{$role}'. Allowed roles: candidate, employer.");
                continue;
            }

            $isActive = true;
            if ($rawStatus !== '') {
                if (in_array($rawStatus, ['inactive', 'disabled', '0', 'no', 'false', 'blocked'], true)) {
                    $isActive = false;
                } elseif (!in_array($rawStatus, ['active', 'enabled', '1', 'yes', 'true'], true)) {
                    $failed++;
                    $recordIssue("Row {$rowNum} ({$email}): Invalid status '{$rawStatus}'. Use active or inactive.");
                    continue;
                }
            }

            if ($rawPassword !== '' && mb_strlen($rawPassword) < 8) {
                $failed++;
                $recordIssue("Row {$rowNum} ({$email}): Temporary Password must be at least 8 characters if provided.");
                continue;
            }

            try {
                /** @var User|null $existing */
                $existing = $existingUsersByEmail->get($email);

                if ($existing) {
                    if ($existing->role === 'admin') {
                        $skipped++;
                        $recordIssue("Row {$rowNum} ({$email}): Admin account cannot be modified via import (skipped).");
                        continue;
                    }

                    if ($duplicateMode !== 'update') {
                        $skipped++;
                        $recordIssue("Row {$rowNum} ({$email}): User already exists (skipped).");
                        continue;
                    }

                    if ($phone !== null && isset($existingPhones[$phone]) && (int) $existingPhones[$phone] !== (int) $existing->id) {
                        $failed++;
                        $recordIssue("Row {$rowNum} ({$email}): Phone '{$phone}' already belongs to another user.");
                        continue;
                    }

                    $oldPhone = $existing->phone;
                    $hashedUpdatePwd = $rawPassword !== '' ? Hash::make($rawPassword) : null;

                    DB::transaction(function () use (
                        $existing,
                        $name,
                        $phone,
                        $rawStatus,
                        $isActive,
                        $hashedUpdatePwd,
                        $hasMustChangeCol,
                        $hasTempIssuedCol,
                        $now,
                        $vpaOrSchool,
                        $contactPerson,
                        $address,
                        &$existingVpaOwners,
                        $nextAutoVpa
                    ): void {
                        $userUpdates = ['name' => $name];
                        if ($phone !== null) {
                            $userUpdates['phone'] = $phone;
                        }
                        if ($rawStatus !== '') {
                            $userUpdates['is_active'] = $isActive;
                        }
                        if ($hashedUpdatePwd !== null) {
                            $userUpdates['password'] = $hashedUpdatePwd;
                            $userUpdates['remember_token'] = Str::random(60);
                            if ($hasMustChangeCol) {
                                $userUpdates['must_change_password'] = true;
                            }
                            if ($hasTempIssuedCol) {
                                $userUpdates['temp_password_issued_at'] = $now;
                            }
                        }
                        $existing->forceFill($userUpdates)->save();

                        if ($existing->role === 'candidate') {
                            $profile = $existing->profile;
                            if (!$profile) {
                                $autoVpa = $nextAutoVpa();
                                $profile = CandidateProfile::create([
                                    'user_id' => $existing->id,
                                    'vpa_id' => $autoVpa,
                                ]);
                                $existingVpaOwners[$autoVpa] = $profile->id;
                            }

                            $profileUpdates = [];
                            if ($address !== '') {
                                $profileUpdates['address'] = $address;
                            }
                            if ($vpaOrSchool !== '') {
                                $trimmedVpa = mb_substr($vpaOrSchool, 0, 50);
                                if (!isset($existingVpaOwners[$trimmedVpa]) || (int) $existingVpaOwners[$trimmedVpa] === (int) $profile->id) {
                                    $profileUpdates['vpa_id'] = $trimmedVpa;
                                    $existingVpaOwners[$trimmedVpa] = $profile->id;
                                }
                            }
                            if (!empty($profileUpdates)) {
                                $profile->update($profileUpdates);
                            }
                        } elseif ($existing->role === 'employer' && ($vpaOrSchool !== '' || $contactPerson !== '' || $address !== '')) {
                            $emp = $existing->employerProfile ?: EmployerProfile::create([
                                'user_id' => $existing->id,
                                'school_name' => $vpaOrSchool !== '' ? $vpaOrSchool : $name,
                            ]);
                            $empUpdates = [];
                            if ($vpaOrSchool !== '') {
                                $empUpdates['school_name'] = $vpaOrSchool;
                            }
                            if ($contactPerson !== '') {
                                $empUpdates['contact_person'] = $contactPerson;
                            }
                            if ($address !== '') {
                                $empUpdates['address'] = $address;
                            }
                            if (!empty($empUpdates)) {
                                $emp->update($empUpdates);
                            }
                        }
                    });

                    if ($phone !== null) {
                        if ($oldPhone && isset($existingPhones[$oldPhone]) && (int) $existingPhones[$oldPhone] === (int) $existing->id && $oldPhone !== $phone) {
                            unset($existingPhones[$oldPhone]);
                        }
                        $existingPhones[$phone] = $existing->id;
                    }

                    $updated++;
                    if ($sendResetEmails && $rawPassword !== '') {
                        $notifyUserIds[] = (int) $existing->id;
                    }
                    continue;
                }

                if ($phone !== null && isset($existingPhones[$phone])) {
                    $failed++;
                    $recordIssue("Row {$rowNum} ({$email}): Phone '{$phone}' already exists for another user.");
                    continue;
                }

                $initialPassword = $rawPassword !== '' ? $rawPassword : ('Vpa@' . random_int(1000, 9999) . Str::lower(Str::random(4)));
                // Compute bcrypt hash ONCE instead of hashing twice via save() + issueTemporaryPassword().
                $hashedPassword = Hash::make($initialPassword);
                $referralCode = array_pop($availableReferralCodes) ?: User::generateUniqueReferralCode();

                $createdUser = DB::transaction(function () use (
                    $name,
                    $email,
                    $phone,
                    $role,
                    $isActive,
                    $hashedPassword,
                    $referralCode,
                    $hasMustChangeCol,
                    $hasTempIssuedCol,
                    $now,
                    $vpaOrSchool,
                    $contactPerson,
                    $address,
                    &$existingVpaOwners,
                    $nextAutoVpa
                ): User {
                    $user = new User();
                    $attrs = [
                        'name' => $name,
                        'email' => $email,
                        'phone' => $phone,
                        'role' => $role,
                        'password' => $hashedPassword,
                        'referral_code' => $referralCode,
                        'email_verified_at' => $now,
                        'is_active' => $isActive,
                        'remember_token' => Str::random(60),
                    ];
                    if ($hasMustChangeCol) {
                        $attrs['must_change_password'] = true;
                    }
                    if ($hasTempIssuedCol) {
                        $attrs['temp_password_issued_at'] = $now;
                    }

                    $user->forceFill($attrs);
                    $user->save();

                    if ($role === 'candidate') {
                        $profileAttrs = ['user_id' => $user->id];
                        if ($address !== '') {
                            $profileAttrs['address'] = $address;
                        }
                        if ($vpaOrSchool !== '') {
                            $trimmedVpa = mb_substr($vpaOrSchool, 0, 50);
                            if (!isset($existingVpaOwners[$trimmedVpa])) {
                                $profileAttrs['vpa_id'] = $trimmedVpa;
                            }
                        }
                        if (!isset($profileAttrs['vpa_id'])) {
                            $profileAttrs['vpa_id'] = $nextAutoVpa();
                        }
                        $createdProfile = CandidateProfile::create($profileAttrs);
                        $existingVpaOwners[$createdProfile->vpa_id] = $createdProfile->id;
                    } elseif ($role === 'employer') {
                        EmployerProfile::create([
                            'user_id' => $user->id,
                            'school_name' => $vpaOrSchool !== '' ? $vpaOrSchool : $name,
                            'contact_person' => $contactPerson !== '' ? $contactPerson : $name,
                            'address' => $address !== '' ? $address : null,
                        ]);
                    }

                    return $user;
                });

                // Keep intra-chunk maps up to date so duplicate rows in the same chunk behave identically.
                $existingUsersByEmail->put($email, $createdUser);
                if ($phone !== null) {
                    $existingPhones[$phone] = $createdUser->id;
                }

                $created++;
                if ($sendResetEmails) {
                    $notifyUserIds[] = (int) $createdUser->id;
                }
            } catch (Throwable $e) {
                $failed++;
                Log::warning('Admin user import row failed', [
                    'row' => $rowNum,
                    'email' => $email,
                    'error' => $e->getMessage(),
                ]);
                $recordIssue("Row {$rowNum} ({$email}): " . $e->getMessage());
            }
        }

        return [
            'created' => $created,
            'updated' => $updated,
            'skipped' => $skipped,
            'failed' => $failed,
            'notify_user_ids' => $notifyUserIds,
        ];
    }

    /**
     * Send welcome & password reset emails for a small batch of imported users.
     *
     * @return array{sent: int, failed: int}
     */
    private function sendImportEmailBatch(array $userIds, array &$issues): array
    {
        $sent = 0;
        $failed = 0;

        $expiresInMinutes = (int) config(
            'auth.passwords.' . config('auth.defaults.passwords', 'users') . '.expire',
            60
        );

        $users = User::whereIn('id', $userIds)->get()->keyBy('id');

        foreach ($userIds as $uid) {
            $notifiedUser = $users->get($uid);
            if (!$notifiedUser || empty($notifiedUser->email)) {
                continue;
            }

            try {
                $token = Password::broker()->createToken($notifiedUser);
                $resetUrl = route('password.reset', [
                    'token' => $token,
                    'email' => $notifiedUser->email,
                ]);

                Mail::to($notifiedUser->email)->send(
                    new ImportedUserResetPasswordMail($notifiedUser, $resetUrl, $expiresInMinutes)
                );
                $sent++;
            } catch (Throwable $mailException) {
                $failed++;
                Log::warning('Admin user import reset email failed', [
                    'user_id' => $notifiedUser->id,
                    'email' => $notifiedUser->email,
                    'error' => $mailException->getMessage(),
                ]);
                if (count($issues) < self::IMPORT_MAX_ISSUES) {
                    $issues[] = "Email ({$notifiedUser->email}): Account saved, but welcome/reset email failed ({$mailException->getMessage()}).";
                }
            }
        }

        return ['sent' => $sent, 'failed' => $failed];
    }

    private function resolveNextVpaSequence(string $year): int
    {
        $lastProfile = CandidateProfile::where('vpa_id', 'like', "VPA-{$year}-%")
            ->orderBy('id', 'desc')
            ->first();

        $nextSequence = 1;
        if ($lastProfile && $lastProfile->vpa_id) {
            $parts = explode('-', $lastProfile->vpa_id);
            if (count($parts) === 3 && is_numeric($parts[2])) {
                $nextSequence = intval($parts[2]) + 1;
            }
        }

        return $nextSequence;
    }

    private function buildImportSummaryPayload(
        int $created,
        int $updated,
        int $skipped,
        int $failed,
        int $emailsSent,
        int $emailsFailed,
        bool $sendResetEmails,
        array $issues
    ): array {
        $summary = "Import complete: {$created} created, {$updated} updated, {$skipped} skipped, {$failed} failed.";
        if ($sendResetEmails && ($emailsSent > 0 || $emailsFailed > 0)) {
            $summary .= " Welcome & password reset emails sent: {$emailsSent}" . ($emailsFailed > 0 ? ", failed: {$emailsFailed}" : '') . '.';
        }
        $flashType = ($created > 0 || $updated > 0) ? 'success' : ($failed > 0 ? 'error' : 'warning');

        $report = [
            'created' => $created,
            'updated' => $updated,
            'skipped' => $skipped,
            'failed' => $failed,
            'emails_sent' => $emailsSent,
            'emails_failed' => $emailsFailed,
            'issues' => $issues,
        ];

        return [$flashType, $summary, $report];
    }

    private function importStorageDir(): string
    {
        return storage_path('app' . DIRECTORY_SEPARATOR . 'private' . DIRECTORY_SEPARATOR . 'imports');
    }

    private function sanitizeImportId(string $importId): string
    {
        return preg_replace('/[^a-zA-Z0-9_-]/', '', $importId) ?? '';
    }

    private function readAuthorizedImportMeta(string $importId): ?array
    {
        if ($importId === '') {
            return null;
        }
        $path = $this->importStorageDir() . DIRECTORY_SEPARATOR . "{$importId}_meta.json";
        if (!File::exists($path)) {
            return null;
        }
        $meta = json_decode((string) File::get($path), true);
        if (!is_array($meta)) {
            return null;
        }
        if (auth()->check() && isset($meta['admin_id']) && (int) $meta['admin_id'] !== (int) auth()->id()) {
            return null;
        }

        return $meta;
    }

    private function writeImportMeta(string $importId, array $meta): void
    {
        $dir = $this->importStorageDir();
        File::ensureDirectoryExists($dir);
        File::put(
            $dir . DIRECTORY_SEPARATOR . "{$importId}_meta.json",
            json_encode($meta, JSON_UNESCAPED_UNICODE)
        );
    }

    private function deleteImportFiles(string $importId): void
    {
        if ($importId === '') {
            return;
        }
        $dir = $this->importStorageDir();
        if (!File::isDirectory($dir)) {
            return;
        }
        foreach (File::glob($dir . DIRECTORY_SEPARATOR . "{$importId}_*.json") ?: [] as $file) {
            File::delete($file);
        }
    }

    private function cleanupStaleImports(): void
    {
        $dir = $this->importStorageDir();
        if (!File::isDirectory($dir)) {
            return;
        }
        $cutoff = time() - 7200;
        foreach (File::files($dir) as $file) {
            if ($file->getMTime() < $cutoff) {
                File::delete($file->getPathname());
            }
        }
    }

    public function toggleStatus($id)
    {
        $user = User::findOrFail($id);

        if ($user->role === 'admin') {
            return back()->with('error', 'Cannot modify admin status.');
        }

        $user->is_active = !$user->is_active;
        $user->save();

        $status = $user->is_active ? 'activated' : 'deactivated';
        return back()->with('success', "User account has been {$status}.");
    }

    public function bulkAction(Request $request)
    {
        $validated = $request->validate([
            'action' => 'required|in:activate,deactivate,delete',
            'ids' => 'nullable|array',
            'ids.*' => 'integer',
            'select_all_matching' => 'nullable|in:0,1',
            'excluded_ids' => 'nullable|string',
        ]);

        $selectAllMatching = ($validated['select_all_matching'] ?? '0') === '1';
        $action = $validated['action'];

        $query = User::whereIn('role', ['candidate', 'employer'])
            ->where('id', '!=', auth()->id());

        if ($selectAllMatching) {
            $filteredIds = $this->buildFilteredUsersQuery($request)->pluck('id');
            $query->whereIn('id', $filteredIds);

            $excludedRaw = trim((string) ($validated['excluded_ids'] ?? ''));
            if ($excludedRaw !== '') {
                $excludedIds = array_values(array_filter(array_map('intval', explode(',', $excludedRaw))));
                if (!empty($excludedIds)) {
                    $query->whereNotIn('id', $excludedIds);
                }
            }
        } else {
            $ids = array_values(array_unique(array_map('intval', $validated['ids'] ?? [])));
            if (empty($ids)) {
                return back()->with('warning', 'Please select at least one user.');
            }
            $query->whereIn('id', $ids);
        }

        $targetCount = (clone $query)->count();
        if ($targetCount === 0) {
            return back()->with('warning', 'No eligible users matched your selection.');
        }

        if ($action === 'activate') {
            $query->update(['is_active' => true]);
            return back()->with('success', "{$targetCount} user account(s) activated.");
        }

        if ($action === 'deactivate') {
            $query->update(['is_active' => false]);
            return back()->with('success', "{$targetCount} user account(s) deactivated.");
        }

        $deletedCount = 0;
        (clone $query)->with(['profile', 'employerProfile'])->orderBy('id')->chunkById(100, function ($chunk) use (&$deletedCount): void {
            foreach ($chunk as $user) {
                try {
                    self::deleteUserAccountRecord($user);
                    $deletedCount++;
                } catch (Throwable $e) {
                    Log::error('Bulk user delete failed', [
                        'user_id' => $user->id,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        });

        return back()->with('success', "{$deletedCount} user account(s) deleted permanently.");
    }

    public function destroy($id)
    {
        $user = User::with(['profile', 'employerProfile'])->findOrFail($id);

        if ($user->role === 'admin') {
            return back()->with('error', 'Cannot delete an admin account.');
        }

        if ((int) $user->id === (int) auth()->id()) {
            return back()->with('error', 'Cannot delete your own logged-in account.');
        }

        $deletedLabel = trim($user->name . ' (' . $user->email . ')');

        try {
            self::deleteUserAccountRecord($user);
        } catch (Throwable $e) {
            Log::error('Admin user delete failed', [
                'user_id' => $user->id,
                'email' => $user->email,
                'error' => $e->getMessage(),
            ]);

            return back()->with('error', 'Unable to delete user right now. Please try again.');
        }

        return back()->with('success', "User {$deletedLabel} has been deleted.");
    }

    public static function deleteUserAccountRecord(User $user): void
    {
        $user->loadMissing(['profile', 'employerProfile']);

        $filesToDelete = [];
        if ($user->profile) {
            foreach ([
                'resume_path',
                'salary_slip_path',
                'offer_letter_path',
                'profile_photo_path',
                'agreement_pdf_path',
                'manual_agreement_path',
                'passport_photo_path',
                'live_photo_path',
            ] as $column) {
                $path = $user->profile->{$column} ?? null;
                if (!empty($path)) {
                    $filesToDelete[] = $path;
                }
            }
        }

        if ($user->employerProfile) {
            foreach (['logo_path', 'agreement_path'] as $column) {
                $path = $user->employerProfile->{$column} ?? null;
                if (!empty($path)) {
                    $filesToDelete[] = $path;
                }
            }
        }

        $userId = $user->id;
        $userEmail = $user->email;

        DB::transaction(function () use ($user, $userId, $userEmail): void {
            if (Schema::hasTable('sessions')) {
                DB::table('sessions')->where('user_id', $userId)->delete();
            }

            if ($userEmail && Schema::hasTable('password_reset_tokens')) {
                DB::table('password_reset_tokens')->where('email', $userEmail)->delete();
            }

            if (Schema::hasTable('notifications')) {
                DB::table('notifications')
                    ->where('notifiable_type', User::class)
                    ->where('notifiable_id', $userId)
                    ->delete();
            }

            $user->delete();
        });

        foreach (array_unique($filesToDelete) as $filePath) {
            try {
                if (Storage::disk('public')->exists($filePath)) {
                    Storage::disk('public')->delete($filePath);
                }
            } catch (Throwable $e) {
                Log::warning('Failed to delete user storage artifact', [
                    'user_id' => $userId,
                    'path' => $filePath,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }

    public function impersonate($id)
    {
        $user = User::findOrFail($id);

        if ($user->role === 'admin') {
            return back()->with('error', 'Cannot impersonate an admin.');
        }

        if (!$user->is_active) {
            return back()->with('error', 'Cannot impersonate an inactive user.');
        }

        // Store admin id in session to return later
        $adminId = session('impersonate_admin_id', auth()->id());

        Auth::login($user);

        session()->put('impersonate_admin_id', $adminId);
        session()->put('impersonate_return_url', route('admin.users.index'));
        session()->save();

        if ($user->role === 'employer') {
            session()->flash('employer_just_logged_in', true);
            return redirect()->route('employer.dashboard');
        }

        if ($user->role === 'candidate') {
            session()->flash('candidate_just_logged_in', true);
            session([
                'candidate_pending_incomplete_modal' => true,
                'candidate_pending_upgrade_modal' => true,
            ]);
        }

        return redirect()->route('candidate.dashboard');
    }

    public function leaveImpersonate()
    {
        if (session()->has('impersonate_admin_id')) {
            $adminId = session('impersonate_admin_id');
            $returnUrl = session('impersonate_return_url');
            $admin = User::find($adminId);

            if ($admin && $admin->role === 'admin') {
                session()->forget(['impersonate_admin_id', 'impersonate_return_url', 'admin_id']);
                Auth::login($admin);
                session()->save();

                return redirect($returnUrl ?: route('admin.users.index'))->with('success', 'Returned to admin dashboard.');
            }
        }

        return redirect('/');
    }

    public function showChangePassword()
    {
        return view('admin.account.password', ['user' => auth()->user()]);
    }

    public function updateOwnPassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required|string',
            'password' => 'required|string|min:8|max:64|confirmed',
        ]);

        $user = auth()->user();
        if (! Hash::check($request->current_password, $user->password)) {
            return back()->withErrors(['current_password' => 'Current password is incorrect.']);
        }

        $user->update([
            'password' => Hash::make($request->password),
        ]);

        return back()->with('success', 'Your admin password has been updated successfully.');
    }
}
