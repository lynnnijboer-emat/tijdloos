<?php

namespace App\Filament\Resources\Reviews\Schemas;

use App\Models\Review;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ReviewForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Recensie')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('author_name')
                            ->label('Naam')
                            ->required()
                            ->maxLength(255),
                        Select::make('rating')
                            ->label('Sterren')
                            ->options(self::ratingOptions())
                            ->required()
                            ->in(array_keys(self::ratingOptions()))
                            ->default(Review::MaxRating),
                        DatePicker::make('reviewed_at')
                            ->label('Datum')
                            ->required()
                            ->maxDate(now())
                            ->default(now()),
                        Toggle::make('is_visible')
                            ->label('Tonen op de website')
                            ->default(true)
                            ->inline(false),
                        Textarea::make('body')
                            ->label('Tekst')
                            ->required()
                            ->rows(6)
                            ->maxLength(5000)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    /**
     * @return array<int, string>
     */
    private static function ratingOptions(): array
    {
        $options = [];

        foreach (range(Review::MaxRating, Review::MinRating) as $rating) {
            $options[$rating] = str_repeat('★', $rating).' ('.$rating.')';
        }

        return $options;
    }
}
