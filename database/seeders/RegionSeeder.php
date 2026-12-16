<?php

namespace Database\Seeders;

use App\Models\Region;
use Illuminate\Database\Seeder;

class RegionSeeder extends Seeder
{
    /**
     * Seed an example region with placeholder copy.
     *
     * The region stays unpublished: the client must rewrite the copy before publishing it in the admin.
     * Existing regions are left untouched, so running the seeder again never overwrites the client's text.
     */
    public function run(): void
    {
        Region::query()->firstOrCreate(['slug' => 'oldenzaal'], [
            'name' => 'Oldenzaal',
            'intro' => '<p>[PLACEHOLDER – door de klant te herschrijven] Schrijf hier in je eigen woorden wat je voor klanten in Oldenzaal doet, bijvoorbeeld welke diensten je hier aanbiedt en wat jouw aanpak is.</p>'
                .'<p>[PLACEHOLDER – door de klant te herschrijven] Noem alleen feiten die kloppen, zoals projecten die je echt in Oldenzaal hebt gedaan.</p>',
            'seo_title' => null,
            'seo_description' => '[PLACEHOLDER – door de klant te herschrijven] Korte omschrijving van maximaal 155 tekens voor Google.',
            'is_published' => false,
        ]);
    }
}
