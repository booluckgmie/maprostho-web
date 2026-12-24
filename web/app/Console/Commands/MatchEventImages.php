<?php

namespace App\Console\Commands;

use App\Models\Event;
use App\Models\Post;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Fallback when the old database does not say which image belongs to which post: compare the file names in
 * public/img/post_img/ with event and news titles. The old admin saved files as "<post title>_<original name>".
 */
class MatchEventImages extends Command
{
    protected $signature = 'content:match-images {--commit : Write the matches (default is a dry run)} {--min=0.6 : Minimum score, 0 to 1} {--dir= : Image folder (default public/img/post_img)}';

    protected $description = 'Match images in public/img/post_img to events and news by title and year, and fill cover_image where it is empty';

    public function handle(): int
    {
        $dir = $this->option('dir') ?: public_path('img/post_img');
        $min = (float) $this->option('min');
        if (! is_dir($dir)) {
            $this->error("Folder not found: {$dir}");

            return self::FAILURE;
        }

        $files = collect(scandir($dir))
            ->filter(fn ($f) => is_file("{$dir}/{$f}") && preg_match('/\.(jpe?g|png|gif|webp)$/i', $f))
            ->values();

        $targets = Event::whereNull('cover_image')->orWhere('cover_image', '')->get(['id', 'title', 'starts_on', 'cover_image'])
            ->map(fn ($m) => ['model' => $m, 'label' => 'event']);
        $targets = $targets->concat(Post::whereNull('cover_image')->orWhere('cover_image', '')->get(['id', 'title', 'published_at', 'cover_image'])
            ->map(fn ($m) => ['model' => $m, 'label' => 'news']));

        $used = [];
        $rows = [];
        $matched = 0;
        foreach ($targets as $t) {
            $best = null;
            $tie = false;
            foreach ($files as $f) {
                $score = $this->score($t['model']->title, $f);
                if ($score >= $min && ($best === null || $score > $best[1])) {
                    $best = [$f, $score];
                    $tie = false;
                } elseif ($best !== null && $score === $best[1] && $score >= $min) {
                    $tie = true;
                }
            }
            if ($best === null) {
                continue;
            }
            $rows[] = [$t['label'], Str::limit(trim($t['model']->title), 40), Str::limit($best[0], 55), number_format($best[1], 2), $tie ? 'tie, first used' : ''];
            $used[$best[0]] = true;
            $matched++;
            if ($this->option('commit')) {
                $t['model']->forceFill(['cover_image' => 'legacy/post_img/'.$best[0]])->save();
            }
        }

        $this->line($this->option('commit') ? 'COMMIT mode.' : 'DRY RUN: nothing saved (use --commit).');
        $this->table(['type', 'title', 'image file', 'score', 'note'], $rows);
        $this->line("{$matched} of {$targets->count()} items without an image got a match; ".($files->count() - count($used)).' of '.$files->count().' files were not used.');

        return self::SUCCESS;
    }

    /** 0..1: shared words (and the year, when both have one) between the title and the file name. */
    private function score(string $title, string $file): float
    {
        $stem = preg_replace('/\.[A-Za-z0-9]+$/', '', $file);
        $prefix = str_contains($stem, '_') ? substr($stem, 0, (int) strrpos($stem, '_')) : $stem;
        $a = $this->tokens($title);
        foreach ([$prefix, $stem] as $candidate) {
            $b = $this->tokens($candidate);
            if ($a === [] || $b === []) {
                continue;
            }
            if ($a === $b) {
                return 1.0;
            }
            $shared = array_intersect($a, $b);
            if (count($shared) < 2) {
                continue;
            }
            $ya = preg_grep('/^(19|20)\d\d$/', $a);
            $yb = preg_grep('/^(19|20)\d\d$/', $b);
            if ($ya && $yb && ! array_intersect($ya, $yb)) {
                continue;
            }
            $score = count($shared) / min(count($a), count($b));
            if (($best ?? 0) < $score) {
                $best = $score;
            }
        }

        return min(0.99, $best ?? 0.0);
    }

    /** @return list<string> */
    private function tokens(string $text): array
    {
        $words = preg_split('/[^a-z0-9]+/', Str::lower(Str::ascii($text)), -1, PREG_SPLIT_NO_EMPTY);
        $stop = ['the', 'and', 'of', 'in', 'for', 'a', 'to', 'map', 'image', 'page', 'jpg', 'jpeg', 'png', 'whatsapp'];

        return array_values(array_unique(array_filter($words, fn ($w) => ! in_array($w, $stop, true) && ! preg_match('/^\d{3,4}x\d{3,4}$/', $w))));
    }
}
