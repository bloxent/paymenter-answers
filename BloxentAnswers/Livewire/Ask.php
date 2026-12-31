<?php

namespace Paymenter\Extensions\Others\BloxentAnswers\Livewire;

use App\Livewire\Component;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Paymenter\Extensions\Others\BloxentAnswers\Answers;
use Paymenter\Extensions\Others\BloxentAnswers\Finder;
use Paymenter\Extensions\Others\BloxentAnswers\Models\Fact;
use Paymenter\Extensions\Others\BloxentAnswers\Models\Question;
use Paymenter\Extensions\Others\BloxentAnswers\Refused;
use Paymenter\Extensions\Others\BloxentAnswers\Service;

/** The page where people ask. */
class Ask extends Component
{
    #[Url(except: '')]
    public string $q = '';

    /** @var list<int> what was asked on this page, newest last */
    #[Locked]
    public array $asked = [];

    public function ask(): void
    {
        $who = 'bxanswers:'.(Auth::id() ?? request()->ip());
        if (RateLimiter::tooManyAttempts($who, max(1, (int) (Service::$is['each'] ?? 20)))) {
            $this->notify(__('bxanswers::t.slow'), 'error');

            return;
        }
        RateLimiter::hit($who, 3600);
        try {
            $before = $this->rows()->map(fn (Question $one): array => ['q' => $one->question, 'a' => mb_substr((string) ($one->answer ?: ($one->sources[0]['text'] ?? '')), 0, 600)])->all();
            $one = Answers::ask($this->q, Auth::user(), $before);
        } catch (Refused) {
            $this->notify(__('bxanswers::t.length'), 'error');

            return;
        }
        $this->asked = array_slice([...$this->asked, $one->id], -6);
        $this->q = '';
    }

    public function helped(int $id, bool $yes): void
    {
        in_array($id, $this->asked, true) && Question::whereKey($id)->update(['helped' => $yes]);
    }

    private function rows()
    {
        return Question::whereIn('id', $this->asked)->orderBy('id')->get();
    }

    public function render()
    {
        return view('bxanswers::ask', [
            'all' => $this->rows()->reverse()->values(),
            'examples' => $this->asked === [] ? Fact::where('is_active', true)->whereIn('language', [app()->getLocale(), ''])->whereIn('for', ['all', Auth::check() ? 'customers' : 'guests'])->oldest('id')->limit(4)->pluck('question') : collect(),
            'outside' => Service::ready(),
            'help' => Finder::pages() ? route('bxpages.help.index') : null,
        ])->layoutData(['title' => __('bxanswers::t.menu')]);
    }
}
