<?php

namespace App\Filament\Resources\Reviews\Tables;

use App\Models\Review;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ReviewsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('author_name')
                    ->label('Naam')
                    ->searchable(),
                TextColumn::make('rating')
                    ->label('Sterren')
                    ->formatStateUsing(fn (int $state): string => self::stars($state)),
                TextColumn::make('body')
                    ->label('Tekst')
                    ->limit(80)
                    ->wrap()
                    ->searchable(),
                TextColumn::make('reviewed_at')
                    ->label('Datum')
                    ->date('j M Y'),
                ToggleColumn::make('is_visible')
                    ->label('Zichtbaar'),
            ])
            ->defaultSort(self::defaultOrder(...))
            ->reorderable('sort_order')
            ->filters([
                TernaryFilter::make('is_visible')
                    ->label('Zichtbaar'),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    /**
     * Show reviews in the same order as on the website.
     *
     * @param  Builder<Review>  $query
     * @return Builder<Review>
     */
    private static function defaultOrder(Builder $query): Builder
    {
        return $query->ordered();
    }

    /**
     * Render a rating as filled and empty stars, clamped to the valid range.
     */
    private static function stars(int $rating): string
    {
        $filled = max(0, min($rating, Review::MaxRating));

        return str_repeat('★', $filled).str_repeat('☆', Review::MaxRating - $filled);
    }
}
