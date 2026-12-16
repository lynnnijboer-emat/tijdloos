<?php

namespace App\Filament\Resources\ContactSubmissions;

use App\Filament\Resources\ContactSubmissions\Pages\ListContactSubmissions;
use App\Filament\Resources\ContactSubmissions\Pages\ViewContactSubmission;
use App\Filament\Resources\ContactSubmissions\Schemas\ContactSubmissionInfolist;
use App\Filament\Resources\ContactSubmissions\Tables\ContactSubmissionsTable;
use App\Models\ContactSubmission;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * Read-only inbox of the messages visitors send through the contact form.
 */
class ContactSubmissionResource extends Resource
{
    /**
     * Mirel reads the admin in Dutch time, while the app stores times in UTC.
     */
    public const string DisplayTimezone = 'Europe/Amsterdam';

    protected static ?string $model = ContactSubmission::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInbox;

    protected static ?string $modelLabel = 'inzending';

    protected static ?string $pluralModelLabel = 'inzendingen';

    protected static ?string $navigationLabel = 'Inzendingen';

    protected static ?int $navigationSort = 5;

    protected static ?string $recordTitleAttribute = 'email';

    public static function infolist(Schema $schema): Schema
    {
        return ContactSubmissionInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ContactSubmissionsTable::configure($table);
    }

    /**
     * Submissions come from the website only, never from the admin.
     */
    public static function canCreate(): bool
    {
        return false;
    }

    /**
     * Submissions are kept exactly as the visitor sent them.
     */
    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        $unreadCount = ContactSubmission::query()->unread()->count();

        return $unreadCount > 0 ? (string) $unreadCount : null;
    }

    public static function getNavigationBadgeTooltip(): string
    {
        return 'Ongelezen inzendingen';
    }

    public static function getPages(): array
    {
        return [
            'index' => ListContactSubmissions::route('/'),
            'view' => ViewContactSubmission::route('/{record}'),
        ];
    }
}
