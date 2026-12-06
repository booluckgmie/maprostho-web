<?php

namespace App\Console\Commands;

use App\Services\PersonLinker;
use Illuminate\Console\Command;

class MembersLinkRegistrations extends Command
{
    protected $signature = 'members:link-registrations {--commit : Write the links (default is a dry run)}';

    protected $description = 'Link conference registrations to existing members by e-mail, NRIC or phone number (blind indexes; counts only)';

    public function handle(PersonLinker $linker): int
    {
        $this->info('Indexes filled on '.$linker->backfillIndexes().' rows.');
        $commit = (bool) $this->option('commit');
        $this->line($commit ? 'COMMIT mode: links will be written.' : 'DRY RUN: nothing will be saved (use --commit).');
        $this->table(['what', 'count'], collect($linker->linkRegistrations($commit))->map(fn ($v, $k) => [$k, $v])->values());

        return self::SUCCESS;
    }
}
