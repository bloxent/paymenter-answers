<?php

namespace Paymenter\Extensions\Others\BloxentAnswers\Livewire;

use App\Models\Ticket;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Paymenter\Extensions\Others\BloxentAnswers\Cover;
use Paymenter\Extensions\Others\BloxentAnswers\Finder;
use Paymenter\Extensions\Others\BloxentAnswers\Refused;
use Paymenter\Extensions\Others\BloxentAnswers\Service;

/** For the team, above a ticket: what the pages say to it. Somebody always reads it before it goes out. */
class Draft extends Component
{
    #[Locked]
    public int $ticket;

    #[Locked]
    public ?string $text = null;

    #[Locked]
    public array $places = [];

    #[Locked]
    public ?string $problem = null;

    public function look(): void
    {
        $ticket = Ticket::findOrFail($this->ticket);
        abort_unless(Auth::user()?->can('update', $ticket), 403);
        [$this->text, $this->places, $this->problem] = [null, [], null];
        $said = (string) $ticket->messages()->where('user_id', $ticket->user_id)->latest('id')->value('message');
        $question = Cover::text(mb_substr("$ticket->subject\n$said", 0, 3000));
        // What the customer may see, not what the team may see.
        $this->places = array_map(fn (array $one): array => ['title' => $one['title'], 'url' => $one['url'], 'text' => mb_substr($one['text'], 0, 320)], Finder::find($question, $ticket->user, 4));
        if (Service::open() && ($all = Finder::forService($question, $ticket->user)) !== []) {
            try {
                $text = Service::write(Service::message($question, $all))['text'];
                $this->text = preg_match('/^\W*NONE\b/', $text) ? null : trim(preg_replace('/\s*\[\d{1,3}(?:\s*,\s*\d{1,3})*\]/', '', $text) ?? '');
            } catch (Refused $why) {
                $this->problem = $why->getMessage();
            }
        }
        if ($this->text === null && $this->places === [] && ! $this->problem) {
            $this->problem = 'The pages say nothing about this.';
        }
    }

    public function render()
    {
        return view('bxanswers::draft');
    }
}
