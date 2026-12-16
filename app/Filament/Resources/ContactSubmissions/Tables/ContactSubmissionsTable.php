<?php

namespace App\Filament\Resources\ContactSubmissions\Tables;

use App\Filament\Resources\ContactSubmissions\ContactSubmissionResource;
use App\Filament\Resources\ContactSubmissions\ReplyByEmailAction;
use App\Models\ContactSubmission;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ContactSubmissionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Naam')
                    ->state(fn (ContactSubmission $record): string => $record->fullName())
                    ->weight(fn (ContactSubmission $record): ?FontWeight => $record->isRead() ? null : FontWeight::Bold)
                    ->searchable(['first_name', 'last_name']),
                TextColumn::make('email')
                    ->label('E-mailadres')
                    ->searchable(),
                TextColumn::make('message')
                    ->label('Bericht')
                    ->limit(80),
                TextColumn::make('created_at')
                    ->label('Ontvangen')
                    ->dateTime('j M Y, H:i')
                    ->timezone(ContactSubmissionResource::DisplayTimezone)
                    ->sortable(),
            ])
            ->defaultSort(self::latestFirst(...))
            ->splitSearchTerms()
            ->filters([
                TernaryFilter::make('read_at')
                    ->label('Status')
                    ->nullable()
                    ->placeholder('Alle inzendingen')
                    ->trueLabel('Gelezen')
                    ->falseLabel('Ongelezen'),
            ])
            ->recordActions([
                ViewAction::make(),
                ReplyByEmailAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    /**
     * Show the newest submissions first.
     *
     * @param  Builder<ContactSubmission>  $query
     * @return Builder<ContactSubmission>
     */
    private static function latestFirst(Builder $query): Builder
    {
        return $query->latestFirst();
    }
}
