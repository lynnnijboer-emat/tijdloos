<?php

namespace App\Filament\Resources\Services\Schemas;

use App\Enums\ServiceAudience;
use App\Filament\Schemas\SeoSection;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class ServiceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Dienst')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('title')
                            ->label('Titel')
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (Get $get, Set $set, ?string $state, string $operation): void {
                                if ($operation === 'create' || blank($get('slug'))) {
                                    $set('slug', Str::slug($state ?? ''));
                                }
                            }),
                        TextInput::make('slug')
                            ->label('Slug')
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true),
                        Select::make('audience')
                            ->label('Pakket')
                            ->options(ServiceAudience::class)
                            ->required(),
                        FileUpload::make('image_path')
                            ->label('Foto')
                            ->image()
                            ->disk('public')
                            ->directory('services')
                            ->visibility('public')
                            ->fetchFileInformation(false),
                        RichEditor::make('description')
                            ->label('Beschrijving')
                            ->columnSpanFull(),
                    ]),
                Section::make('Uitleg')
                    ->description('Een extra tekstblok onder de beschrijving, met een eigen kop.')
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('details_heading')
                            ->label('Kop')
                            ->maxLength(255),
                        RichEditor::make('details')
                            ->label('Tekst'),
                    ]),
                Section::make('Prijskaart')
                    ->description('Laat leeg om geen prijskaart te tonen.')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('price_title')
                            ->label('Titel')
                            ->maxLength(255),
                        TextInput::make('price_subtitle')
                            ->label('Ondertitel')
                            ->maxLength(255),
                        TextInput::make('price')
                            ->label('Prijs')
                            ->prefix('€')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(999999.99)
                            ->step(0.01),
                        Repeater::make('price_features')
                            ->label('Punten')
                            ->simple(
                                TextInput::make('item')
                                    ->required(),
                            )
                            ->addActionLabel('Punt toevoegen')
                            ->reorderable()
                            ->defaultItems(0)
                            ->columnSpanFull(),
                    ]),
                Section::make('Lijsten')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        Repeater::make('expectations')
                            ->label('Wat je kunt verwachten')
                            ->simple(
                                TextInput::make('item')
                                    ->required(),
                            )
                            ->addActionLabel('Punt toevoegen')
                            ->reorderable()
                            ->defaultItems(0),
                        Repeater::make('features')
                            ->label('Eigenschappen')
                            ->simple(
                                TextInput::make('item')
                                    ->required(),
                            )
                            ->addActionLabel('Eigenschap toevoegen')
                            ->reorderable()
                            ->defaultItems(0),
                    ]),
                SeoSection::make(imageDirectory: 'services/seo', imageFallbackLabel: 'de foto van de dienst'),
                Section::make('Veelgestelde vragen')
                    ->description('Vragen en antwoorden onderaan de dienstpagina. Laat leeg om het blok niet te tonen.')
                    ->columnSpanFull()
                    ->schema([
                        Repeater::make('faqs')
                            ->hiddenLabel()
                            ->schema([
                                TextInput::make('question')
                                    ->label('Vraag')
                                    ->required()
                                    ->maxLength(255),
                                Textarea::make('answer')
                                    ->label('Antwoord')
                                    ->required()
                                    ->rows(4)
                                    ->maxLength(2000),
                            ])
                            ->itemLabel(fn (mixed $state): ?string => is_array($state) && is_string($state['question'] ?? null) ? $state['question'] : null)
                            ->collapsible()
                            ->addActionLabel('Vraag toevoegen')
                            ->reorderable()
                            ->defaultItems(0),
                    ]),
            ]);
    }
}
