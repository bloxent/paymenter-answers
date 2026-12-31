<?php

namespace Paymenter\Extensions\Others\BloxentAnswers\Admin\Resources;

use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Paymenter\Extensions\Others\BloxentAnswers\Models\Fact;

class FactResource extends Resource
{
    private const array TONGUES = ['' => 'All languages', 'en' => 'English', 'ar' => 'العربية', 'de' => 'Deutsch', 'es' => 'Español', 'fr' => 'Français', 'ru' => 'Русский', 'zh' => '中文'];

    protected static ?string $model = Fact::class;

    protected static string|\BackedEnum|null $navigationIcon = 'ri-chat-check-line';

    protected static string|\UnitEnum|null $navigationGroup = 'Answers';

    protected static ?string $modelLabel = 'own answer';

    protected static ?string $slug = 'bloxent-answers';

    protected static ?int $navigationSort = 2;

    /** @return list<mixed> */
    public static function fields(): array
    {
        return [
            TextInput::make('question')->label('Question')->required()->maxLength(300)->helperText('As customers would ask it.'),
            Textarea::make('answer')->label('Answer')->required()->maxLength(4000)->rows(6),
            TextInput::make('url')->label('Page about it')->maxLength(500)->regex('~^(https?://|/(?!/))~i')->placeholder('/products/rust'),
            Select::make('language')->label('Language')->options(self::TONGUES)->default('')->selectablePlaceholder(false),
            Select::make('for')->label('For')->options(['all' => 'Everybody', 'customers' => 'Only people who are signed in', 'guests' => 'Only people who are not signed in'])->default('all')->required(),
            Toggle::make('is_active')->label('On')->default(true),
        ];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components(self::fields());
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')->emptyStateHeading('No answers of your own yet')->emptyStateDescription('Your pages and products are read anyway. Write down here what does not stand there. The first four are shown as examples.')
            ->columns([
                TextColumn::make('question')->label('Question')->searchable()->wrap()->description(fn (Fact $record): string => mb_strimwidth($record->answer, 0, 120, '…')),
                TextColumn::make('language')->label('Language')->formatStateUsing(fn (?string $state): string => self::TONGUES[$state ?? ''] ?? (string) $state)->default(''),
                ToggleColumn::make('is_active')->label('On')->disabled(fn (Fact $record): bool => ! auth()->user()?->can('update', $record)),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => FactResource\Pages\ManageFacts::route('/')];
    }
}
