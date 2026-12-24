<?php

namespace App\Console\Commands;

use App\Models\Event;
use App\Models\Post;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class LegacyBackfillImages extends Command
{
    protected $signature = 'legacy:backfill-images {--commit : Write the image names (default is a dry run)}';

    protected $description = 'Fill cover_image on imported events and news from the old posts.img_one column (file names only; counts only are printed)';

    public function handle(): int
    {
        $commit = (bool) $this->option('commit');
        $count = ['events updated' => 0, 'news updated' => 0, 'already set' => 0, 'no image in old row' => 0, 'not imported' => 0];
        $examples = [];

        foreach (DB::connection('legacy_vanilla')->table('posts')->select('id', 'img_one')->orderBy('id')->cursor() as $row) {
            $file = trim((string) $row->img_one);
            if ($file === '') {
                $count['no image in old row']++;

                continue;
            }
            $source = "vanilla.posts.{$row->id}";
            $model = Event::where('legacy_source', $source)->first() ?? Post::where('legacy_source', $source)->first();
            if (! $model) {
                $count['not imported']++;

                continue;
            }
            if (filled($model->cover_image)) {
                $count['already set']++;

                continue;
            }
            if ($commit) {
                $model->forceFill(['cover_image' => 'legacy/post_img/'.basename($file)])->save();
            }
            $count[$model instanceof Event ? 'events updated' : 'news updated']++;
            if (count($examples) < 3) {
                $examples[] = basename($file);
            }
        }

        $this->line($commit ? 'COMMIT mode.' : 'DRY RUN: nothing saved (use --commit).');
        $this->table(['what', 'count'], collect($count)->map(fn ($v, $k) => [$k, $v])->values());
        if ($examples) {
            $this->line('Example file names to look for in public/img/post_img/: '.implode(', ', $examples));
        }

        return self::SUCCESS;
    }
}
