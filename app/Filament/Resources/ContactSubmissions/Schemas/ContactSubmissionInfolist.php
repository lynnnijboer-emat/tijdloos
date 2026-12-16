<?php

namespace App\Filament\Resources\ContactSubmissions\Schemas;

use App\Filament\Resources\ContactSubmissions\ContactSubmissionResource;
use App\Models\ContactSubmission;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ContactSubmissionInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Afzender')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextEntry::make('name')
                            ->label('Naam')
                            ->state(fn (ContactSubmission $record): string => $record->fullName()),
                        TextEntry::make('email')
                            ->label('E-mailadres')
                            ->url(fn (ContactSubmission $record): string => $record->replyMailtoUrl())
                            ->copyable(),
                        TextEntry::make('created_at')
                            ->label('Ontvangen op')
                            ->dateTime('j M Y, H:i')
                            ->timezone(ContactSubmissionResource::DisplayTimezone),
                        TextEntry::make('read_at')
                            ->label('Gelezen op')
                            ->dateTime('j M Y, H:i')
                            ->timezone(ContactSubmissionResource::DisplayTimezone)
                            ->placeholder('Nog niet gelezen'),
                    ]),
                Section::make('Bericht')
                    ->columnSpanFull()
                    ->schema([
                        TextEntry::make('message')
                            ->hiddenLabel()
                            ->formatStateUsing(fn (string $state): string => nl2br(e($state)))
                            ->html(),
                    ]),
            ]);
    }
}
