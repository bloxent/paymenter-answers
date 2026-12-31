<?php

namespace Paymenter\Extensions\Others\BloxentAnswers\Admin\Resources;

use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Paymenter\Extensions\Others\BloxentAnswers\Answers;
use Paymenter\Extensions\Others\BloxentAnswers\Finder;
use Paymenter\Extensions\Others\BloxentAnswers\Models\Fact;
use Paymenter\Extensions\Others\BloxentAnswers\Models\Question;
use Paymenter\Extensions\Others\BloxentPages\Models\Page;

class QuestionResource extends Resource
{
    protected static ?string $model = Question::class;

    protected static string|\BackedEnum|null $navigationIcon = 'ri-questionnaire-line';

    protected static string|\UnitEnum|null $navigationGroup = 'Answers';

    protected static ?string $modelLabel = 'question';

    protected static ?string $slug = 'bloxent-answers-questions';

    protected static ?int $navigationSort = 1;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        return ($n = Question::gaps()->count()) ? (string) $n : null;
    }

    public static function table(Table $table): Table
    {
        $may = fn (Question $record): bool => (bool) Auth::user()?->can('update', $record);

        return $table->defaultSort('id', 'desc')->modifyQueryUsing(fn ($query) => $query->with('user'))->emptyStateHeading('Nothing is missing')->emptyStateDescription('Questions your pages do not answer stand here, so you know what to write.')
            ->columns([
                TextColumn::make('question')->label('Question')->searchable()->wrap()->description(fn (Question $record): ?string => $record->user?->email),
                TextColumn::make('state')->label('Answer')->formatStateUsing(fn (string $state): string => Question::STATES[$state] ?? $state)->description(fn (Question $record): ?string => $record->problem),
                TextColumn::make('helped')->label('Helped')->state(fn (Question $record): ?string => $record->helped === null ? null : ($record->helped ? 'Yes' : 'No'))->placeholder('Not said'),
                TextColumn::make('created_at')->label('When')->since()->sortable(),
            ])
            ->filters([Filter::make('gaps')->label('Only what is missing')->default()->query(fn ($query) => $query->gaps())])
            ->recordActions([
                Action::make('see')->label('See')->visible(fn (Question $record): bool => $record->state !== 'nothing')->modalHeading(fn (Question $record): string => $record->question)->modalContent(fn (Question $record) => $record->state === 'written' ? Answers::html($record->answer, $record->sources ?? []) : Answers::html(implode("\n", array_map(fn (array $one): string => "$one[title]: ".($one['text'] ?? ''), $record->sources ?? []))))->modalSubmitAction(false),
                Action::make('answer')->label('Write the answer')->visible($may)->schema(FactResource::fields())->fillForm(fn (Question $record): array => ['question' => mb_substr($record->question, 0, 300), 'answer' => '', 'language' => '', 'for' => 'all', 'is_active' => true])
                    ->action(function (Question $record, array $data): void {
                        Fact::create($data);
                        $record->update(['done' => true]);
                        Notification::make()->title('From now on this is the answer')->success()->send();
                    }),
                Action::make('page')->label('Begin a help page')->visible(fn (Question $record): bool => $may($record) && Finder::pages() && Auth::user()?->hasPermission('admin.bxpages.update'))->requiresConfirmation()->modalDescription('A draft with this question as its title. Nobody sees it before you turn it on.')
                    ->action(function (Question $record): void {
                        Page::create(['kind' => 'help', 'slug' => (Str::slug(mb_substr($record->question, 0, 60)) ?: 'question').'-'.$record->id, 'title' => mb_substr($record->question, 0, 200), 'is_active' => false, 'blocks' => []]);
                        $record->update(['done' => true]);
                        Notification::make()->title('The draft stands with your pages')->success()->send();
                    }),
                Action::make('done')->label('Not needed')->color('gray')->visible(fn (Question $record): bool => $may($record) && ! $record->done && ($record->state === 'nothing' || $record->helped === false))->action(fn (Question $record) => $record->update(['done' => true])),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => QuestionResource\Pages\ManageQuestions::route('/')];
    }
}
