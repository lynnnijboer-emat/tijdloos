<?php

namespace Database\Seeders;

use App\Models\Service;
use Illuminate\Database\Seeder;

/**
 * Example "Veelgestelde vragen" for one service, so the FAQ block and its structured data can be checked
 * locally. The answers are clearly marked as placeholder text, contain no prices, and are only added
 * outside production, when the service exists and has no stored questions yet.
 *
 * Not part of DatabaseSeeder; run it on purpose: `php artisan db:seed --class=ServiceFaqExampleSeeder`.
 */
class ServiceFaqExampleSeeder extends Seeder
{
    public const string SERVICE_SLUG = 'advies-aan-huis';

    public const string EXAMPLE_MARKER = '[Voorbeeldtekst, pas aan in het beheer]';

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            return;
        }

        $service = Service::query()->where('slug', self::SERVICE_SLUG)->first();

        if ($service === null || ! in_array($service->faqs, [null, []], true)) {
            return;
        }

        $service->update(['faqs' => [
            [
                'question' => 'Wat kost een interieuradvies?',
                'answer' => self::EXAMPLE_MARKER.' De kosten hangen af van het soort advies en de grootte van de ruimte. Neem gerust contact op voor een voorstel op maat.',
            ],
            [
                'question' => 'Hoe lang duurt een adviesgesprek aan huis?',
                'answer' => self::EXAMPLE_MARKER.' We spreken vooraf af hoeveel tijd we nemen, zodat er genoeg ruimte is om je huis en je wensen goed te bespreken.',
            ],
            [
                'question' => 'Wat moet ik voorbereiden voor het gesprek?',
                'answer' => self::EXAMPLE_MARKER.' Handig zijn foto\'s of plaatjes die je mooi vindt, een plattegrond als je die hebt, en een idee van je budget.',
            ],
        ]]);
    }
}
