<?php

namespace Paymenter\Extensions\Others\BloxentAnswers;

use App\Models\User;
use Illuminate\Support\HtmlString;
use Paymenter\Extensions\Others\BloxentAnswers\Models\Question;

/** One question, one answer: written by a service from the pages, or the places on the pages themselves. */
class Answers
{
    /** @param list<array{q: string, a: string}> $before */
    public static function ask(string $question, ?User $user, array $before = []): Question
    {
        $question = Cover::text(trim(preg_replace('/\s+/u', ' ', preg_replace('/[^\P{C}\n]+/u', '', $question) ?? '') ?? ''));
        if (mb_strlen($question) < 3 || mb_strlen($question) > 600) {
            throw new Refused('length');
        }
        // "And how much is it?" only makes sense with the question before.
        $last = $before === [] || count(Words::of($question)) > 1 ? '' : ' '.end($before)['q'];
        $found = Finder::find($question.$last, $user, 4);
        $keep = ['user_id' => $user?->id, 'question' => $question, 'language' => app()->getLocale(), 'tokens' => 0];
        $problem = null;
        if (Service::open() && ($places = Finder::forService($question.$last, $user)) !== []) {
            try {
                ['text' => $text, 'tokens' => $keep['tokens']] = Service::write(Service::message($question, $places, array_slice($before, -3)));
                if (preg_match('/^\W*NONE\b/', $text)) {
                    return Question::create($keep + ['state' => 'nothing']);
                }
                [$text, $sources] = self::sources($text, $places);
                // An answer that names no place is not from the pages.
                if ($sources !== []) {
                    return Question::create($keep + ['state' => 'written', 'answer' => $text, 'sources' => $sources]);
                }
                $problem = 'The answer named no place, so it was not shown.';
            } catch (Refused $why) {
                $problem = $why->getMessage();
            }
        }

        return Question::create($keep + ['state' => $found === [] ? 'nothing' : 'found', 'problem' => $problem, 'sources' => array_map(fn (array $one): array => ['title' => $one['title'], 'url' => $one['url'], 'text' => mb_strlen($one['text']) > 320 && ! $one['own'] ? self::around($one['text'], $question) : $one['text']], $found)]);
    }

    /** The numbers become a list of their own, counted from one, and numbers that do not exist disappear. */
    private static function sources(string $text, array $places): array
    {
        $used = [];
        $text = preg_replace_callback('/\s*\[(\d{1,3}(?:\s*,\s*\d{1,3})*)\]/', function (array $m) use ($places, &$used): string {
            $out = '';
            foreach (explode(',', $m[1]) as $n) {
                $place = $places[(int) $n - 1] ?? null;
                if ($place) {
                    $of = $place['url'] ?? $place['title'];
                    $used[$of] ??= ['title' => $place['title'], 'url' => $place['url']];
                    $out .= ' ['.(array_search($of, array_keys($used), true) + 1).']';
                }
            }

            return $out;
        }, $text) ?? '';

        return [$text, array_values($used)];
    }

    /** The part of a longer place where the words of the question stand. */
    private static function around(string $text, string $question): string
    {
        $asked = Words::of($question);
        $best = 0;
        $at = 0;
        $parts = preg_split('/(?<=[.!?؟。！？])\s*/u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [$text];
        foreach ($parts as $n => $one) {
            $hits = count(array_intersect(array_unique(Words::of($one)), $asked));
            if ($hits > $best) {
                [$best, $at] = [$hits, $n];
            }
        }
        $out = implode(' ', array_slice($parts, max(0, $at - 1), 4));

        return mb_strlen($out) > 420 ? mb_substr($out, 0, 420).'…' : $out;
    }

    /** Text of a service is never trusted as HTML, and it has no links of its own. */
    public static function html(?string $text, array $sources = []): HtmlString
    {
        $list = false;
        $out = '';
        foreach (preg_split('/\n+/', trim((string) $text)) ?: [] as $line) {
            $point = preg_match('/^\s*(?:[-*•]|\d{1,2}[.)])\s+/u', $line);
            $line = e(preg_replace('/^\s*(?:[-*•]|\d{1,2}[.)]|#{1,6})\s+/u', '', $line));
            $line = preg_replace(['/\*\*(.+?)\*\*/u', '/`([^`]+)`/u', '/!?\[([^\]\d][^\]]*)\]\([^)]*\)/u'], ['<strong>$1</strong>', '<code>$1</code>', '$1'], $line);
            $line = preg_replace_callback('/ ?\[(\d{1,2})\]/', fn (array $m): string => ($url = $sources[(int) $m[1] - 1]['url'] ?? null) ? ' <a class="bx-link" href="'.e($url).'" title="'.e($sources[(int) $m[1] - 1]['title']).'">['.$m[1].']</a>' : '', $line);
            $out .= ($point && ! $list ? '<ul>' : (! $point && $list ? '</ul>' : '')).($point ? "<li>$line</li>" : "<p>$line</p>");
            $list = (bool) $point;
        }

        return new HtmlString($out.($list ? '</ul>' : ''));
    }
}
