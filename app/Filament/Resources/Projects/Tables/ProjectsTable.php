<?php

namespace App\Filament\Resources\Projects\Tables;

use App\Models\Project;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ProjectsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('cover_image_path')
                    ->label('Omslagfoto')
                    ->disk('public')
                    ->visibility('public')
                    ->square(),
                TextColumn::make('title')
                    ->label('Titel')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('categories.name')
                    ->label('Categorieën')
                    ->badge(),
                TextColumn::make('published_at')
                    ->label('Publicatiedatum')
                    ->dateTime('d-m-Y H:i')
                    ->placeholder('—')
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->state(fn (Project $record): string => self::isPublished($record) ? 'Gepubliceerd' : 'Concept')
                    ->color(fn (string $state): string => $state === 'Gepubliceerd' ? 'success' : 'gray'),
            ])
            ->defaultSort('published_at', 'desc')
            ->filters([
                SelectFilter::make('categories')
                    ->label('Categorie')
                    ->relationship('categories', 'name')
                    ->multiple()
                    ->preload(),
                TernaryFilter::make('published')
                    ->label('Status')
                    ->placeholder('Alle projecten')
                    ->trueLabel('Gepubliceerd')
                    ->falseLabel('Concept')
                    ->queries(
                        true: function (Builder $query): Builder {
                            /** @var Builder<Project> $query */
                            return $query->published();
                        },
                        false: fn (Builder $query): Builder => $query->where(
                            fn (Builder $query): Builder => $query->whereNull('published_at')->orWhere('published_at', '>', now()),
                        ),
                    ),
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

    private static function isPublished(Project $project): bool
    {
        return $project->published_at !== null && $project->published_at->lte(now());
    }
}
