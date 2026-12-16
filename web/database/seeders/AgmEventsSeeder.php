<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Events listed in the 16th AGM president report. Additive and re-runnable (keyed on slug).
 * Run: php artisan db:seed --class=AgmEventsSeeder --force
 */
class AgmEventsSeeder extends Seeder
{
    private function events(): array
    {
        return [
            ['15th Scientific Conference and AGM', '15th-scientific-conference-and-agm-2025', '2025-07-04', '2025-07-05', 'Courtyard by Marriott Kuala Lumpur',
                "Online scientific competition on 4 July 2025. Annual General Meeting on 5 July 2025.\nPre-conference workshop on 22 and 23 June 2025."],
            ['Sculpting Smiles Symposium', 'sculpting-smiles-symposium-2025', '2025-07-12', null, null,
                'Local speakers Dr Muhammad Yazid and Dr Joan Lim Zhi Yin, and international speaker Dr Munin Chaichalotthorn from Mahidol University.'],
            ['USM-MAP Roadshow East Coast', 'usm-map-roadshow-east-coast-2026', '2026-04-02', null, 'Universiti Sains Malaysia', null],
            ['DENTSCAPE', 'dentscape-2026', '2026-04-19', null, 'Lincoln University', null],
            ['Webinar: Exploring Vertical Motion in Endodontic Instrumentation', 'webinar-vertical-motion-endodontic-instrumentation-2026', '2026-05-14', null, 'Online', null],
            ['MAP x MAAD Joint Conference', 'map-x-maad-joint-conference-2026', '2026-07-10', '2026-07-12', null,
                'Pre-conference workshop and scientific competition at IMU and Straumann, Eco City.'],
        ];
    }

    public function run(): void
    {
        foreach ($this->events() as [$title, $slug, $start, $end, $venue, $body]) {
            if (DB::table('events')->where('slug', $slug)->exists()) {
                continue;
            }
            DB::table('events')->insert([
                'title' => $title, 'slug' => $slug, 'starts_on' => $start, 'ends_on' => $end,
                'venue' => $venue, 'body' => $body, 'status' => 'published',
                'legacy_source' => 'agm16-'.$slug, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }
}
