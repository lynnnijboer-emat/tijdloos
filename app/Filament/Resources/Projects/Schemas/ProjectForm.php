<?php

namespace App\Filament\Resources\Projects\Schemas;

use App\Filament\Schemas\SeoSection;
use App\Models\Service;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class ProjectForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Section::make('Project')
                    ->columnSpan(2)
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('title')
                                ->label('Titel')
                                ->required()
                                ->maxLength(255)
                                ->live(onBlur: true)
                                ->afterStateUpdated(function (Get $get, Set $set, ?string $old, ?string $state, string $operation): void {
                                    if ($operation !== 'create') {
                                        return;
                                    }

                                    if (filled($get('slug')) && $get('slug') !== Str::slug($old ?? '')) {
                                        return;
                                    }

                                    $set('slug', Str::slug($state ?? ''));
                                })
                                ->columnSpan(1),
                            TextInput::make('slug')
                                ->label('Slug')
                                ->required()
                                ->maxLength(255)
                                ->alphaDash()
                                ->unique(ignoreRecord: true)
                                ->columnSpan(1),
                            TextInput::make('location')
                                ->label('Plaats')
                                ->helperText('Verschijnt onder de titel op de portfoliokaart.')
                                ->maxLength(255)
                                ->columnSpan(1),
                            RichEditor::make('content')
                                ->label('Tekst')
                                ->fileAttachmentsDisk('public')
                                ->fileAttachmentsDirectory('projects/content')
                                ->fileAttachmentsVisibility('public')
                                ->columnSpanFull(),
                        ]),
                    ]),
                Section::make('Publicatie')
                    ->columnSpan(1)
                    ->schema([
                        DateTimePicker::make('published_at')
                            ->label('Publicatiedatum')
                            ->helperText('Leeg laten om het project als concept op te slaan. Met een datum in de toekomst wordt het project vanaf dat moment zichtbaar.'),
                        Select::make('categories')
                            ->label('Categorieën')
                            ->relationship('categories', 'name')
                            ->multiple()
                            ->preload()
                            ->searchable()
                            ->createOptionForm([
                                TextInput::make('name')
                                    ->label('Naam')
                                    ->required()
                                    ->maxLength(255)
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(fn (Set $set, ?string $state) => $set('slug', Str::slug($state ?? ''))),
                                TextInput::make('slug')
                                    ->label('Slug')
                                    ->required()
                                    ->maxLength(255)
                                    ->alphaDash()
                                    ->unique('categories', 'slug'),
                            ]),
                        Select::make('services')
                            ->label('Diensten')
                            ->helperText('De diensten die bij dit project horen. Het project verschijnt dan op de pagina van die dienst.')
                            ->relationship('services', 'title', function (Builder $query): void {
                                /** @var Builder<Service> $query */
                                $query->ordered();
                            })
                            ->getOptionLabelFromRecordUsing(fn (Service $record): string => "{$record->title} ({$record->audience->label()})")
                            ->multiple()
                            ->preload()
                            ->searchable(),
                        FileUpload::make('cover_image_path')
                            ->label('Omslagfoto')
                            ->image()
                            ->imageEditor()
                            ->disk('public')
                            ->directory('projects')
                            ->visibility('public'),
                    ]),
                Section::make("Foto's")
                    ->columnSpanFull()
                    ->schema([
                        Repeater::make('images')
                            ->hiddenLabel()
                            ->relationship('images')
                            ->defaultItems(0)
                            ->orderColumn('sort_order')
                            ->reorderableWithDragAndDrop()
                            ->collapsible()
                            ->addActionLabel('Foto toevoegen')
                            ->grid(3)
                            ->schema([
                                FileUpload::make('path')
                                    ->label('Foto')
                                    ->image()
                                    ->required()
                                    ->disk('public')
                                    ->directory('projects/gallery')
                                    ->visibility('public'),
                                TextInput::make('alt')
                                    ->label('Alt-tekst')
                                    ->maxLength(255),
                            ]),
                    ]),
                Section::make('Voor en na')
                    ->description('Een schuifblok op de projectpagina met de situatie voor en na. Het blok verschijnt alleen als hier minstens één paar foto\'s staat.')
                    ->columnSpanFull()
                    ->collapsible()
                    ->schema([
                        Repeater::make('comparisons')
                            ->hiddenLabel()
                            ->relationship('comparisons')
                            ->defaultItems(0)
                            ->orderColumn('sort_order')
                            ->reorderableWithDragAndDrop()
                            ->collapsible()
                            ->itemLabel(fn (array $state): ?string => $state['caption'] ?? null)
                            ->addActionLabel('Voor/na-paar toevoegen')
                            ->columns(2)
                            ->schema([
                                FileUpload::make('before_path')
                                    ->label('Voor-foto')
                                    ->image()
                                    ->required()
                                    ->disk('public')
                                    ->directory('projects/comparisons')
                                    ->visibility('public'),
                                FileUpload::make('after_path')
                                    ->label('Na-foto')
                                    ->helperText('Gebruik bij voorkeur dezelfde uitsnede als de voor-foto.')
                                    ->image()
                                    ->required()
                                    ->disk('public')
                                    ->directory('projects/comparisons')
                                    ->visibility('public'),
                                TextInput::make('caption')
                                    ->label('Bijschrift')
                                    ->placeholder('Bijvoorbeeld: Woonkamer')
                                    ->maxLength(255)
                                    ->columnSpanFull(),
                            ]),
                    ]),
                SeoSection::make(imageDirectory: 'projects/seo', imageFallbackLabel: 'de omslagfoto'),
            ]);
    }
}
