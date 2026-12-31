<?php

namespace Paymenter\Extensions\Others\BloxentAnswers;

use App\Admin\Resources\TicketResource\Pages\EditTicket;
use App\Attributes\ExtensionMeta;
use App\Classes\Extension\Extension;
use App\Helpers\ExtensionHelper;
use App\Livewire\Tickets\Create;
use App\Models\User;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\View;
use Livewire\Livewire;
use Paymenter\Extensions\Others\BloxentAnswers\Livewire\Ask;
use Paymenter\Extensions\Others\BloxentAnswers\Livewire\Draft;
use Paymenter\Extensions\Others\BloxentAnswers\Models\Fact;
use Paymenter\Extensions\Others\BloxentAnswers\Models\Question;
use Throwable;

use function Livewire\on;

#[ExtensionMeta(
    name: 'Answers',
    description: 'Customers ask in their own words and get the answer from your own pages. And you see what nobody could answer.',
    version: '1.0.1',
    author: 'Bloxent by Zrzur',
    url: 'https://github.com/bloxent/paymenter-answers',
    icon: 'data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjAgMCAxMjggMTI4IiBmaWxsPSJub25lIj48cmVjdCB4PSIxMCIgeT0iMTQiIHdpZHRoPSIxMDgiIGhlaWdodD0iNzgiIHJ4PSIxNiIgZmlsbD0iIzhFODdFMCIvPjxwYXRoIGQ9Ik0zMCA4OFYxMDdMNTIgODhaIiBmaWxsPSIjOEU4N0UwIiBzdHJva2U9IiM4RTg3RTAiIHN0cm9rZS13aWR0aD0iNCIgc3Ryb2tlLWxpbmVqb2luPSJyb3VuZCIvPjxwYXRoIGQ9Ik01MCA0MkM1MCAzMSA1NyAyNyA2NCAyN1M3OSAzMSA3OSA0MUM3OSA1MSA2NCA1MSA2NCA2MSIgc3Ryb2tlPSIjRjJBQjYyIiBzdHJva2Utd2lkdGg9IjEwIiBzdHJva2UtbGluZWNhcD0icm91bmQiIHN0cm9rZS1saW5lam9pbj0icm91bmQiIGZpbGw9Im5vbmUiLz48Y2lyY2xlIGN4PSI2NCIgY3k9Ijc3IiByPSI2IiBmaWxsPSIjRjJBQjYyIi8+PC9zdmc+',
)]
class BloxentAnswers extends Extension
{
    private const string PATH = 'extensions/Others/BloxentAnswers/database/migrations';

    public function getConfig($values = []): array
    {
        return [
            ['name' => 'menu', 'type' => 'checkbox', 'label' => 'Show it in the menu', 'default' => true, 'required' => false],
            ['name' => 'guests', 'type' => 'checkbox', 'label' => 'People who are not signed in may ask too', 'default' => true, 'required' => false],
            ['name' => 'near', 'type' => 'checkbox', 'label' => 'Show fitting places while somebody writes a ticket', 'default' => true, 'required' => false],
            ['name' => 'service', 'type' => 'select', 'label' => 'Who writes the answers', 'default' => 'none', 'required' => false, 'options' => ['none' => 'Nobody: show the places from the pages', 'claude' => 'Claude, with your key from Anthropic', 'open' => 'A service or program that speaks the OpenAI format, also Ollama'], 'description' => 'With nobody, nothing leaves your shop. Otherwise the question and places from your pages go to the service, never names or orders.'],
            ['name' => 'model', 'type' => 'text', 'label' => 'Model', 'placeholder' => 'claude-haiku-5-5', 'required' => false],
            ['name' => 'key', 'type' => 'password', 'label' => 'Key', 'required' => false],
            ['name' => 'address', 'type' => 'text', 'label' => 'Address, not for Claude', 'placeholder' => 'https://example.com/v1', 'required' => false, 'description' => 'For Ollama: http://its-address:11434/v1, with the box below ticked.'],
            ['name' => 'inside', 'type' => 'checkbox', 'label' => 'The service runs in my own network', 'default' => false, 'required' => false],
            ['name' => 'more', 'type' => 'textarea', 'label' => 'What it should know or keep to', 'required' => false, 'placeholder' => 'Say du to customers. Our support answers from 9 to 18 h.'],
            ['name' => 'tokens', 'type' => 'number', 'label' => 'Most tokens in a day', 'default' => 300000, 'required' => false, 'description' => 'After that the places are shown until tomorrow. 0 is without a limit.'],
            ['name' => 'each', 'type' => 'number', 'label' => 'Most questions of one person in an hour', 'default' => 20, 'required' => true, 'validation' => 'integer|min:1|max:500'],
            ['name' => 'days', 'type' => 'number', 'label' => 'Keep questions for days', 'default' => 90, 'required' => true, 'validation' => 'integer|min:1|max:730'],
        ];
    }

    public function boot(): void
    {
        foreach (['service', 'model', 'key', 'address', 'inside', 'more', 'tokens', 'each'] as $key) {
            Service::$is[$key] = $this->config($key);
        }
        Service::$is['tokens'] ??= 300000;
        View::addNamespace('bxanswers', __DIR__.'/resources/views');
        Lang::addNamespace('bxanswers', __DIR__.'/lang');
        Livewire::component('bxanswers.ask', Ask::class);
        Livewire::component('bxanswers.draft', Draft::class);
        foreach ([Fact::class, Question::class] as $one) {
            Gate::policy($one, AnswersPolicy::class);
        }
        Event::listen('permissions', fn (): array => ['admin.bxanswers.view' => 'View questions and answers', 'admin.bxanswers.update' => 'Write answers']);

        $guests = (bool) ($this->config('guests') ?? true);
        Route::middleware($guests ? ['web'] : ['web', 'auth'])->group(function (): void {
            Route::get('/ask', Ask::class)->name('bxanswers.ask');
        });
        Route::middleware(['web', 'auth', 'throttle:40,1'])->get('/ask/near', fn (Request $request): JsonResponse => new JsonResponse(array_map(fn (array $one): array => ['title' => $one['title'], 'url' => $one['url'], 'text' => mb_strimwidth($one['text'], 0, 220, '…')], Finder::find(mb_substr((string) $request->query('q'), 0, 200), $request->user(), 3))))->name('bxanswers.near');
        if ($this->config('menu') ?? true) {
            Event::listen('navigation', fn (): array => $guests || Auth::check() ? [['name' => __('bxanswers::t.menu'), 'url' => route('bxanswers.ask'), 'icon' => 'ri-questionnaire', 'priority' => 55]] : []);
        }
        if ($this->config('near') ?? true) {
            on('render', function (mixed $component): ?callable {
                if (! $component instanceof Create) {
                    return null;
                }

                return function (string $html, callable $replace): void {
                    try {
                        $old = ($id = request()->integer('asked')) ? Question::whereKey($id)->where('user_id', Auth::id())->value('question') : null;
                        // Right below the subject, where the person looks. A theme with another field gets it at the end of the form.
                        $at = preg_match('/<input\b(?:"[^"]*"|\'[^\']*\'|[^\'">])*?\bname="subject"(?:"[^"]*"|\'[^\']*\'|[^\'">])*>/', $html, $m, PREG_OFFSET_CAPTURE) === 1 ? $m[0][1] + strlen($m[0][0]) : strrpos($html, '</');
                        $at !== false && $replace(substr_replace($html, view('bxanswers::near', ['old' => $old])->render(), $at, 0));
                    } catch (Throwable $e) {
                        report($e);
                    }
                };
            });
        }
        FilamentView::registerRenderHook(PanelsRenderHook::PAGE_START, function (): string {
            $ticket = request()->route('record');

            return is_scalar($ticket) && ctype_digit((string) $ticket) ? Blade::render("@livewire('bxanswers.draft', ['ticket' => \$ticket])", ['ticket' => (int) $ticket]) : '';
        }, scopes: EditTicket::class);

        Event::listen('bxguard.data', fn (User $user): array => ['questions' => Question::where('user_id', $user->id)->get(['question', 'answer', 'created_at'])->toArray()]);
        Event::listen('bxguard.forget', function (User $user): void {
            Question::where('user_id', $user->id)->delete();
        });
        if (app()->runningInConsole()) {
            $days = max(1, (int) ($this->config('days') ?? 90));
            Schedule::call(fn () => Question::where('created_at', '<', now()->subDays($days))->delete())->name('bxanswers-tidy')->dailyAt('04:30')->onOneServer();
        }
    }

    public function installed(): void
    {
        ExtensionHelper::runMigrations(self::PATH);
    }

    public function upgraded($old = null): void
    {
        ExtensionHelper::runMigrations(self::PATH);
    }

    public function uninstalled(): void
    {
        ExtensionHelper::rollbackMigrations(self::PATH);
    }
}
