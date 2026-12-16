<?php

namespace App\Filament\Resources\ContactSubmissions;

use App\Models\ContactSubmission;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;

/**
 * Opens the admin's mail program with a reply to the visitor.
 */
class ReplyByEmailAction
{
    public static function make(): Action
    {
        return Action::make('replyByEmail')
            ->label('Beantwoorden per e-mail')
            ->icon(Heroicon::OutlinedEnvelope)
            ->url(fn (ContactSubmission $record): string => $record->replyMailtoUrl());
    }
}
