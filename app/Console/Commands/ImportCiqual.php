<?php

namespace App\Console\Commands;

use App\Services\Nutrition\CiqualImporter;
use Illuminate\Console\Command;
use Illuminate\Database\QueryException;
use InvalidArgumentException;

final class ImportCiqual extends Command
{
    protected $signature = 'nutrition:ciqual-import {path : Directory containing the five official XML files}
        {--dry-run : Validate the source without any database writes}
        {--activate : Make the validated version active for new calculations}';

    protected $description = 'Validate and import a versioned ANSES Ciqual XML release';

    public function handle(CiqualImporter $importer): int
    {
        $start = microtime(true);
        try {
            $report = $importer->run($this->argument('path'), $this->option('dry-run'), $this->option('activate'));
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        } catch (QueryException) {
            $this->error('Ciqual database operation failed and was rolled back. Check migrations and retry after any other importer finishes.');

            return self::FAILURE;
        }
        $this->info("Ciqual {$report['version']}: {$report['result']}");
        $this->line("Foods: {$report['foods']}; constituents: {$report['constituents']}; composition rows: {$report['values']}");
        $this->line("Bundle SHA-256: {$report['checksum']}");
        if (isset($report['active'])) {
            $this->line('Active: '.($report['active'] ? 'yes' : 'no'));
        }
        $this->line(sprintf('Elapsed: %.2f s', microtime(true) - $start));

        return self::SUCCESS;
    }
}
