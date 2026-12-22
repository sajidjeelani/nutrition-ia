<?php

namespace App\Services\Privacy;

use App\Models\DataRightsRequest;
use App\Models\Patient;
use App\Models\PrivacyExport;
use App\Services\Access\CurrentPractice;
use App\Services\Audit\AuditLogger;
use App\Services\Security\SafeLog;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

final class PrivateExports
{
    public function issues(): array
    {
        $disk = config('filesystems.disks.privacy');
        $expected = storage_path('app/private/privacy-exports');
        $normalize = fn ($p) => strtolower(str_replace('\\', '/', rtrim((string) $p, '/\\')));
        $issues = [];
        if (config('runtime.multi_instance') && config('privacy.shared_storage_reviewed') !== true) {
            $issues[] = 'privacy_shared_storage_review_required';
        }
        if (($disk['driver'] ?? null) !== 'local' || $normalize($disk['root'] ?? '') !== $normalize($expected) || ($disk['serve'] ?? false) || ($disk['visibility'] ?? null) !== 'private' || is_link($expected)) {
            $issues[] = 'private_export_storage_required';
        }
        if (is_dir($expected)) {
            $real = realpath($expected);
            $public = realpath(public_path());
            if (! $real || ($public && str_starts_with($normalize($real).'/', $normalize($public).'/'))) {
                $issues[] = 'private_export_storage_required';
            }
        }
        if ((int) config('privacy.export_hours') < 1 || (int) config('privacy.export_hours') > 24) {
            $issues[] = 'privacy_export_expiry_invalid';
        }
        if (config('privacy.contact_required') && (! config('privacy.contact_name') || ! filter_var(config('privacy.contact_email'), FILTER_VALIDATE_EMAIL))) {
            $issues[] = 'privacy_contact_unconfirmed';
        }

        return array_unique($issues);
    }

    public function path(PrivacyExport $export): string
    {
        abort_unless(preg_match('/\A[a-f0-9-]{36}\z/D', $export->public_id), 503);

        return $export->public_id.'.json.enc';
    }

    public function generate(DataRightsRequest $request, array $categories): PrivacyExport
    {
        app(RightsWorkflow::class)->staff();
        abort_if($this->issues(), 503);
        $created = null;
        try {
            return DB::transaction(function () use ($request, $categories, &$created) {
                $row = DataRightsRequest::whereKey($request->id)->lockForUpdate()->firstOrFail();
                $patient = Patient::whereKey($row->patient_id)->where('practice_id', $row->practice_id)->lockForUpdate()->firstOrFail();
                abort_unless($row->practice_id === app(CurrentPractice::class)->resolve()->practice_id, 404);
                abort_unless(in_array($row->type, ['access', 'export'], true) && $row->identity_verified_at && $row->reviewed_at && in_array($row->decision, ['approved', 'partially_approved'], true) && in_array($row->status, ['approved', 'partially_approved', 'processing', 'completed'], true) && $patient->portal_status !== 'closed', 409);
                abort_if(! $categories || array_diff($categories, ExportRegistry::ALLOWED), 422);
                $categories = array_values(array_unique($categories));
                sort($categories);
                $existing = $row->exports()->whereNull('revoked_at')->whereNull('pruned_at')->where('expires_at', '>', now())->first();
                if ($existing) {
                    abort_unless($existing->categories === $categories, 409);

                    return $existing;
                }
                $payload = app(ExportBuilder::class)->build($patient, $categories);
                $json = json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
                abort_if(strlen($json) > config('privacy.max_export_bytes'), 422, __('privacy.export_too_large'));
                $export = $row->exports()->create(['practice_id' => $row->practice_id, 'patient_id' => $row->patient_id, 'generated_by_user_id' => auth()->id(), 'categories' => $categories, 'expires_at' => now()->addHours(config('privacy.export_hours'))]);
                $created = $export;
                abort_unless(Storage::disk('privacy')->put($this->path($export), Crypt::encryptString($json)), 503);
                if (in_array($row->status, ['approved', 'partially_approved'], true)) {
                    $from = $row->status;
                    app(RightsWorkflow::class)->transition($row, 'processing');
                    $row->version++;
                    $row->save();
                    app(RightsWorkflow::class)->event($row, 'request_updated', $from);
                }
                app(AuditLogger::class)->record('privacy.export_generated', $export);

                return $export;
            });
        } catch (\Throwable $e) {
            if ($created) {
                try {
                    if (! Storage::disk('privacy')->delete($this->path($created))) {
                        throw new \RuntimeException;
                    }
                } catch (\Throwable) {
                    SafeLog::error('Privacy export cleanup unavailable');
                }
            }
            throw $e;
        }
    }

    public function download(DataRightsRequest $row, PrivacyExport $candidate): string
    {
        abort_if($this->issues(), 503);

        return DB::transaction(function () use ($row, $candidate) {
            // Serialize with account closure and request decisions before releasing any bytes.
            $row = DataRightsRequest::whereKey($row->id)->lockForUpdate()->firstOrFail();
            $patient = Patient::whereKey($row->patient_id)->where('practice_id', $row->practice_id)->lockForUpdate()->firstOrFail();
            $export = PrivacyExport::whereKey($candidate->id)->where('data_rights_request_id', $row->id)->lockForUpdate()->firstOrFail();
            abort_unless(! $export->revoked_at && ! $export->pruned_at && $export->expires_at->isFuture() && in_array($row->status, ['processing', 'completed'], true) && in_array($row->decision, ['approved', 'partially_approved'], true) && $patient->portal_status !== 'closed', 410);
            $text = Crypt::decryptString(Storage::disk('privacy')->get($this->path($export)));
            app(AuditLogger::class)->record('privacy.export_downloaded', $export);

            return $text;
        });
    }
}
