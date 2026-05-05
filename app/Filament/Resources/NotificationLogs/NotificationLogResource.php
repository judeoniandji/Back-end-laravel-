<?php

namespace App\Filament\Resources\NotificationLogs;

use App\Filament\Resources\NotificationLogs\Pages\ManageNotificationLogs;
use App\Models\NotificationLog;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\BadgeColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class NotificationLogResource extends Resource
{
    protected static ?string $model = NotificationLog::class;

    protected static string | UnitEnum | null $navigationGroup = 'Notifications';
    protected static string|BackedEnum|null $navigationIcon = Heroicon::Bell;
    protected static ?string $navigationLabel = 'Logs de notifications';
    protected static ?string $modelLabel = 'Log de notification';
    protected static ?string $pluralModelLabel = 'Logs de notification';

    protected static ?string $recordTitleAttribute = 'status';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('subscription_id')
                    ->label('Abonnement')
                    ->relationship('subscription', 'id')
                    ->preload()
                    ->disabled(),
                Select::make('template_id')
                    ->label('Template')
                    ->relationship('template', 'title')
                    ->preload()
                    ->disabled(),
                TextInput::make('batch_id')
                    ->label('ID Campagne'),
                TextInput::make('status')
                    ->label('Statut'),
                DateTimePicker::make('sent_at')
                    ->label('Envoyé le'),
                DateTimePicker::make('clicked_at')
                    ->label('Cliqué le'),
                Textarea::make('error_message')
                    ->label('Message d\'erreur')
                    ->columnSpanFull(),
                Textarea::make('provider_response')
                    ->label('Réponse fournisseur')
                    ->columnSpanFull(),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('subscription.id')->label('ID Abonnement'),
                TextEntry::make('template.title')->label('Template'),
                TextEntry::make('batch_id')->label('ID Campagne'),
                TextEntry::make('status')->label('Statut'),
                TextEntry::make('sent_at')->label('Envoyé le')->dateTime(),
                TextEntry::make('clicked_at')->label('Cliqué le')->dateTime(),
                TextEntry::make('error_message')->label('Erreur')->columnSpanFull(),
                TextEntry::make('provider_response')->label('Réponse technique')->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('status')
            ->columns([
                TextColumn::make('subscription.id')
                    ->label('Abonnement')
                    ->searchable(),
                TextColumn::make('template.title')
                    ->label('Template')
                    ->searchable(),
                BadgeColumn::make('status')
                    ->label('Statut')
                    ->colors([
                        'success' => 'sent',
                        'danger' => 'failed',
                        'warning' => 'pending',
                    ])
                    ->searchable(),
                TextColumn::make('sent_at')
                    ->label('Envoyé le')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('clicked_at')
                    ->label('Cliqué le')
                    ->dateTime()
                    ->sortable(),
            ])
            ->recordActions([
                ViewAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageNotificationLogs::route('/'),
        ];
    }
}
