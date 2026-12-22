<?php

namespace App\Console\Commands;

use App\Models\PrivacyExport;
use App\Services\Privacy\PrivateExports;
use App\Services\Security\SafeLog;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

final class PrunePrivacyExports extends Command
{
    protected $signature = 'privacy:prune-exports {--dry-run}';

    protected $description = 'Remove expired/revoked private export artifacts only; preserve request/audit evidence';

    public function handle(PrivateExports $files): int
    {
        if ($files->issues()) {
            $this->error('Privacy storage/configuration unsafe; no cleanup performed.');

            return self::FAILURE;
        }
        $query = PrivacyExport::whereNull('pruned_at')->where(fn ($q) => $q->where('expires_at', '<=', now())->orWhereNotNull('revoked_at'));
        // Crash-safe orphan handling: only flat server UUID filenames older than the maximum lifetime.
        try {
            $orphans = collect(Storage::disk('privacy')->files())->filter(function ($path) {
                if (! preg_match('/\A([a-f0-9-]{36})\.json\.enc\z/D', $path, $match)) {
                    return false;
                }

                return ! PrivacyExport::where('public_id', $match[1])->exists() && Storage::disk('privacy')->lastModified($path) < now()->subHours(24)->timestamp;
            });
        } catch (\Throwable) {
            SafeLog::error('Privacy export cleanup unavailable');
            $this->error('Private export inventory unavailable.');

            return self::FAILURE;
        }
        $this->line('Eligible artifacts: '.$query->count());
        $this->line('Eligible orphan artifacts: '.$orphans->count());
        if ($this->option('dry-run')) {
            return self::SUCCESS;
        }
        $removed = 0;
        $failed = 0;
        foreach ($query->cursor() as $export) {
            try {
                if (! Storage::disk('privacy')->delete($files->path($export))) {
                    throw new \RuntimeException;
                } $export->forceFill(['pruned_at' => now()])->save();
                $removed++;
            } catch (\Throwable) {
                $failed++;
                SafeLog::error('Privacy export cleanup unavailable');
            }
        }
        foreach ($orphans as $path) {
            try {
                if (! Storage::disk('privacy')->delete($path)) {
                    throw new \RuntimeException;
                } $removed++;
            } catch (\Throwable) {
                $failed++;
                SafeLog::error('Privacy export cleanup unavailable');
            }
        }
        $this->line('Removed: '.$removed.'; failures: '.$failed);

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
