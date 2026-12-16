<?php

namespace App\Filament\Resources\ContactSubmissions\Pages;

use App\Filament\Resources\ContactSubmissions\ContactSubmissionResource;
use App\Filament\Resources\ContactSubmissions\ReplyByEmailAction;
use App\Models\ContactSubmission;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\ViewRecord;

class ViewContactSubmission extends ViewRecord
{
    protected static string $resource = ContactSubmissionResource::class;

    /**
     * Opening a submission marks it as read.
     */
    public function mount(int|string $record): void
    {
        parent::mount($record);

        $submission = $this->getRecord();

        if ($submission instanceof ContactSubmission) {
            $submission->markAsRead();
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            ReplyByEmailAction::make(),
            DeleteAction::make(),
        ];
    }
}
