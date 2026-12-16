<?php

namespace App\Filament\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Illuminate\Support\Str;

/**
 * Collapsible "SEO" form section with per-page overrides for the title, meta description and share image.
 */
class SeoSection
{
    /**
     * Maximum length of a hand-written meta description; longer texts are cut off in search results.
     */
    public const int DESCRIPTION_MAX_LENGTH = 160;

    /**
     * @param  string  $imageDirectory  Directory on the public disk for uploaded share images.
     * @param  string  $imageFallbackLabel  Name of the image used when no share image is uploaded, e.g. "de omslagfoto".
     */
    public static function make(string $imageDirectory, string $imageFallbackLabel): Section
    {
        return Section::make('SEO')
            ->description('Hoe deze pagina verschijnt in Google en bij het delen op social media.')
            ->collapsible()
            ->collapsed()
            ->columnSpanFull()
            ->schema([
                TextInput::make('seo_title')
                    ->label('SEO-titel')
                    ->helperText('Leeg laten om de titel te gebruiken. De sitenaam wordt automatisch toegevoegd.')
                    ->maxLength(255)
                    ->dehydrateStateUsing(fn (?string $state): ?string => filled($state) ? Str::squish($state) : null),
                Textarea::make('seo_description')
                    ->label('Meta-omschrijving')
                    ->helperText('Korte samenvatting voor zoekresultaten. Leeg laten om automatisch het begin van de tekst te gebruiken.')
                    ->rows(3)
                    ->maxLength(self::DESCRIPTION_MAX_LENGTH)
                    ->dehydrateStateUsing(fn (?string $state): ?string => filled($state) ? Str::squish($state) : null)
                    ->live(debounce: 500)
                    ->hint(fn (?string $state): string => mb_strlen($state ?? '').' / '.self::DESCRIPTION_MAX_LENGTH.' tekens'),
                FileUpload::make('seo_image')
                    ->label('Deelafbeelding')
                    ->helperText("Afbeelding bij het delen op social media, bij voorkeur 1200 × 630 pixels. Leeg laten om {$imageFallbackLabel} te gebruiken.")
                    ->image()
                    ->disk('public')
                    ->directory($imageDirectory)
                    ->visibility('public')
                    ->fetchFileInformation(false),
            ]);
    }
}
