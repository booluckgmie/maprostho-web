<?php

namespace App\Console\Commands;

use App\Services\Legacy\LegacyRegistrationImporter;
use Illuminate\Console\Command;

class LegacyImportRegistrations extends Command
{
    protected $signature = 'legacy:import-registrations
        {year : Conference year these registrations belong to, e.g. 2025}
        {--table=registrations : Legacy table: registrations or registrations2}
        {--commit : Actually write. Without this flag the import is a dry run that rolls back}';

    protected $description = 'Import conference registrations and Billplz bill links from the legacy map_agm database (dry-run by default)';

    public function handle(): int
    {
        $commit = (bool) $this->option('commit');
        $year = (int) $this->argument('year');
        if ($year < 2000 || $year > 2100) {
            $this->error('Give a four-digit year.');

            return self::FAILURE;
        }
        $this->info($commit ? 'COMMIT mode: data will be written.' : 'DRY RUN: nothing will be saved (use --commit to write).');

        try {
            $importer = new LegacyRegistrationImporter('legacy_agm', (string) $this->option('table'));
        } catch (\InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $result = $importer->run($year, $commit);

        $this->table(['what', 'count'], collect($result['counts'])->map(fn ($n, $k) => [$k, $n])->values()->all());
        $this->line('Raw legacy status values (anything not "paid" becomes "pending"):');
        $this->table(['legacy status', 'rows'], collect($result['statuses'])->map(fn ($n, $k) => [$k, $n])->values()->all());
        foreach ($result['problems'] as $problem) {
            $this->warn($problem);
        }

        return self::SUCCESS;
    }
}
