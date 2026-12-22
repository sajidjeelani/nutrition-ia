<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
final class PruneInvitationHashes extends Command
{
    protected $signature = 'security:prune-invitation-hashes {--dry-run}';
    protected $description = 'Minimize stale invitation hashes without deleting invitation evidence';
    public function handle(): int
    {
        $days = filter_var(config('retention.invitation_hashes.days'), FILTER_VALIDATE_INT);
        if (!$days || $days < 1) return self::FAILURE;
        $cutoff = now()->subDays($days);
        $query = DB::table('patient_portal_invitations')->whereNotNull('token_hash')->where('updated_at','<',$cutoff)->where(function($q) use($cutoff) { $q->whereIn('status',['revoked','expired','accepted'])->orWhere(fn($q)=>$q->where('status','pending')->where('expires_at','<',$cutoff)); });
        $this->line('Eligible invitation hashes: '.$query->count());
        if (!$this->option('dry-run')) $query->update(['token_hash'=>null]);
        return self::SUCCESS;
    }
}
