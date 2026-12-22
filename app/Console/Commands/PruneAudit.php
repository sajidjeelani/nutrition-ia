<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
final class PruneAudit extends Command
{
    protected $signature = 'security:prune-audit {--dry-run}';
    protected $description = 'Manual audit retention pruning; no clinical records are removed';
    public function handle(): int
    {
        $days = filter_var(config('retention.audit.days'), FILTER_VALIDATE_INT);
        if (!$days || $days < 1) { $this->error('A positive retention duration is required.'); return self::FAILURE; }
        $query = DB::table('audit_events')->where('occurred_at','<',now()->subDays($days));
        $count = $query->count();
        $this->line('Eligible audit events: '.$count);
        if (!$this->option('dry-run')) { $query->delete(); $this->line('Eligible audit events removed under configured retention policy.'); }
        return self::SUCCESS;
    }
}
