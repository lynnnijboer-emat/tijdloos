<?php

namespace App\Filament\Resources\Regions\Schemas;

use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class RegionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Section::make('Regio')
                    ->columns(2)
                    ->columnSpan(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('Plaats')
                            ->helperText('De pagina krijgt de kop "Interieurontwerp in …". Gepubliceerde projecten met precies deze plaats verschijnen automatisch op de pagina.')
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (Get $get, Set $set, ?string $state, string $operation): void {
                                if ($operation === 'create' || blank($get('slug'))) {
                                    $set('slug', Str::slug($state ?? ''));
                                }
                            }),
                        TextInput::make('slug')
                            ->label('Slug')
                            ->helperText('Het laatste deel van het webadres: /interieurontwerp/slug.')
                            ->required()
                            ->maxLength(255)
                            ->alphaDash()
                            ->unique(ignoreRecord: true),
                        RichEditor::make('intro')
                            ->label('Introductietekst')
                            ->fileAttachmentsDisk('public')
                            ->fileAttachmentsDirectory('regions/content')
                            ->fileAttachmentsVisibility('public')
                            ->columnSpanFull(),
                    ]),
                Section::make('Publicatie')
                    ->columnSpan(1)
                    ->schema([
                        Toggle::make('is_published')
                            ->label('Gepubliceerd')
                            ->helperText('Alleen gepubliceerde regio\'s zijn zichtbaar op de website en staan in de sitemap.'),
                    ]),
                Section::make('Zoekmachines')
                    ->description('Laat leeg om automatisch de kop en het begin van de introductietekst te gebruiken.')
                    ->columnSpan(2)
                    ->schema([
                        TextInput::make('seo_title')
                            ->label('SEO-titel')
                            ->helperText('De sitenaam wordt er automatisch achter gezet. Houd het kort, zo\'n 50 tekens.')
                            ->maxLength(255),
                        Textarea::make('seo_description')
                            ->label('SEO-omschrijving')
                            ->helperText('Verschijnt in de zoekresultaten van Google. Maximaal 155 tekens.')
                            ->rows(3)
                            ->maxLength(155),
                    ]),
            ]);
    }
}
