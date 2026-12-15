<?php

namespace App\Filament\Resources\Services\Schemas;

use App\Enums\ServiceAudience;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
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
                            ->alphaDash()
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
                            ->visibility('public'),
                        RichEditor::make('description')
                            ->label('Beschrijving')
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
                                    ->required()
                                    ->maxLength(255),
                            )
                            ->addActionLabel('Punt toevoegen')
                            ->reorderable()
                            ->defaultItems(0),
                        Repeater::make('features')
                            ->label('Eigenschappen')
                            ->simple(
                                TextInput::make('item')
                                    ->required()
                                    ->maxLength(255),
                            )
                            ->addActionLabel('Eigenschap toevoegen')
                            ->reorderable()
                            ->defaultItems(0),
                    ]),
            ]);
    }
}
