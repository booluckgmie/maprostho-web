<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class LegacyImport extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'legacy:import {--commit : Actually write. Without this flag the import is a dry run that rolls back}';

    protected $description = 'Import members, news and events from the legacy cPanel databases (dry-run by default)';

    public function handle(): int
    {
        $commit = (bool) $this->option('commit');
        $this->info($commit ? 'COMMIT mode: data will be written.' : 'DRY RUN: nothing will be saved (use --commit to write).');

        $result = (new \App\Services\Legacy\LegacyImporter(
            'legacy_vanilla',
            config('services.legacy.burned_password'), // from .env, never committed
        ))->run($commit);

        $this->table(['what', 'count'], collect($result['counts'])->map(fn ($n, $k) => [$k, $n])->values()->all());

        $this->line('Raw legacy status values (check each one is mapped; anything unknown becomes "pending"):');
        $this->table(['legacy status', 'members'], collect($result['statuses'])->map(fn ($n, $k) => [$k, $n])->values()->all());

        foreach ($result['problems'] as $problem) {
            $this->warn($problem); // ids and reasons only, no personal data
        }

        return self::SUCCESS;
    }
}
