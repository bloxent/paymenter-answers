<?php

namespace Paymenter\Extensions\Others\BloxentAnswers;

use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Paymenter\Extensions\Others\BloxentAnswers\Models\Fact;
use Paymenter\Extensions\Others\BloxentPages\Models\Page;
use Throwable;

/** Finds the places on the shop's own pages that belong to a question. Only what this person may see anyway. */
class Finder
{
    /** As much of all places together goes to a service whole: then a question in another language finds its answer too. */
    private const int WHOLE = 24000;

    /** @return list<array{title: string, text: string, url: ?string, own: bool}> */
    public static function places(?User $user): array
    {
        $tongue = app()->getLocale();
        $fresh = Fact::selectRaw('count(*) n, max(updated_at) at')->toBase()->first();
        $goods = Product::selectRaw('count(*) n, max(updated_at) at')->toBase()->first();
        $pages = self::pages() ? Page::selectRaw('count(*) n, max(updated_at) at')->toBase()->first() : null;
        $key = 'bxanswers:places:'.md5(json_encode([$tongue, (bool) $user, session('currency'), config('settings.default_currency'), $fresh, $goods, $pages]));

        return Cache::remember($key, 600, fn (): array => self::read($user, $tongue));
    }

    public static function pages(): bool
    {
        return class_exists(Page::class) && Schema::hasTable('ext_bloxent_pages') && app('router')->has('bxpages.help');
    }

    /** @return list<array{title: string, text: string, url: ?string, own: bool}> */
    private static function read(?User $user, string $tongue): array
    {
        $wanted = array_values(array_unique([$tongue, '', (string) config('settings.app_language', 'en'), 'en']));
        $best = fn ($all, callable $same) => $all->sortBy(fn ($one) => array_search($one->language, $wanted, true))->unique($same)->values();
        $out = [];
        $mine = Fact::where('is_active', true)->whereIn('language', $wanted)->whereIn('for', ['all', $user ? 'customers' : 'guests'])->limit(1000)->get();
        foreach ($mine as $one) {
            $out[] = ['title' => $one->question, 'text' => (string) $one->answer, 'url' => preg_match('~^(?:https?://|/(?!/))~i', (string) $one->url) ? $one->url : null, 'own' => true];
        }
        if (self::pages()) {
            foreach ($best(Page::query()->open($user)->whereIn('language', $wanted)->where('hidden', false)->limit(1500)->get(), fn (Page $one): string => "$one->kind/$one->slug") as $one) {
                foreach (self::cut(trim("$one->lead\n$one->words")) as $text) {
                    $out[] = ['title' => (string) $one->title, 'text' => $text, 'url' => $one->url(), 'own' => false];
                }
            }
        }
        foreach (Product::where('hidden', false)->whereNotNull('category_id')->with(['category', 'plans.prices.currency'])->limit(500)->get() as $one) {
            try {
                $price = $one->price();
                $sum = $price->price !== null && ($price->currency || $price->is_free) ? "\n".__('bxanswers::t.price').': '.$price->formatted->price : '';
                $out[] = ['title' => (string) $one->name, 'text' => Str::limit(self::plain((string) $one->description), 1200)."\n".$one->category?->name.$sum, 'url' => route('products.show', [$one->category, $one]), 'own' => false];
            } catch (Throwable $e) {
                report($e);
            }
        }
        // Other extensions can add what they know: a list of title, text and url.
        foreach (Event::dispatch('bxanswers.places', [$user]) as $more) {
            foreach (is_array($more) ? $more : [] as $one) {
                if (is_string($one['title'] ?? null) && is_string($one['text'] ?? null)) {
                    $out[] = ['title' => $one['title'], 'text' => mb_substr($one['text'], 0, 1500), 'url' => is_string($one['url'] ?? null) ? $one['url'] : null, 'own' => false];
                }
            }
        }

        return $out;
    }

    public static function plain(string $html): string
    {
        return trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(str_replace('<', ' <', $html)), ENT_QUOTES | ENT_HTML5)) ?? '');
    }

    /** Pieces of about 700 letters that end where a sentence ends. @return list<string> */
    private static function cut(string $text): array
    {
        $out = [];
        $now = '';
        foreach (preg_split('/(?<=[.!?؟。！？\n])\s*/u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $one) {
            foreach (mb_str_split($one, 700) as $part) {
                if ($now !== '' && mb_strlen($now) + mb_strlen($part) > 700) {
                    $out[] = $now;
                    $now = '';
                }
                $now = trim("$now $part");
            }
        }
        $now !== '' && $out[] = $now;

        return array_slice($out, 0, 90);
    }

    /**
     * The best places first. Below a third of the weight of the question it is chance, not an answer.
     *
     * @return list<array{title: string, text: string, url: ?string, own: bool, weight: float}>
     */
    public static function find(string $question, ?User $user, int $most = 6): array
    {
        $places = self::places($user);
        $asked = array_values(array_unique(array_slice(Words::of($question), 0, 40)));
        if ($places === [] || $asked === []) {
            return [];
        }
        $seen = [];
        $counts = [];
        foreach ($places as $at => $place) {
            $title = array_count_values(Words::of($place['title']));
            $all = array_count_values(Words::of($place['text']));
            foreach ($title as $word => $n) {
                $all[$word] = ($all[$word] ?? 0) + 3 * $n;
            }
            $counts[$at] = $all;
            foreach ($all as $word => $_) {
                $seen[$word] = ($seen[$word] ?? 0) + 1;
            }
        }
        $many = count($places);
        $weights = [];
        foreach ($asked as $word) {
            $as = isset($seen[$word]) ? $word : self::nearly($word, $seen);
            $weights[] = [$as, log(1 + $many / (1 + ($as === null ? 0 : $seen[$as])))];
        }
        $whole = array_sum(array_column($weights, 1)) ?: 1;
        $out = [];
        foreach ($counts as $at => $all) {
            $has = $score = 0.0;
            foreach ($weights as [$word, $weight]) {
                if ($word !== null && ($n = $all[$word] ?? 0) > 0) {
                    $has += $weight;
                    $score += $weight * (1 + min(2, log($n)));
                }
            }
            if ($has / $whole >= .34) {
                $out[] = $places[$at] + ['weight' => round($score / $whole * ($places[$at]['own'] ? 1.4 : 1), 4)];
            }
        }
        usort($out, fn (array $a, array $b): int => $b['weight'] <=> $a['weight']);
        $each = [];

        // No more than two pieces of the same page.
        return array_slice(array_values(array_filter($out, function (array $one) use (&$each): bool {
            $of = $one['url'] ?? $one['title'];

            return ($each[$of] = ($each[$of] ?? 0) + 1) <= 2;
        })), 0, $most);
    }

    /** One letter wrong is still the same word. */
    private static function nearly(string $word, array $seen): ?string
    {
        if (strlen($word) < 5 || ! ctype_alpha($word)) {
            return null;
        }
        foreach ($seen as $one => $_) {
            $one = (string) $one;
            if (abs(strlen($one) - strlen($word)) <= 1 && $one[0] === $word[0] && levenshtein($one, $word) === 1) {
                return $one;
            }
        }

        return null;
    }

    /** What a service gets to read. @return list<array{title: string, text: string, url: ?string, own: bool}> */
    public static function forService(string $question, ?User $user): array
    {
        $all = self::places($user);

        return array_sum(array_map(fn (array $one): int => mb_strlen($one['text']), $all)) <= self::WHOLE ? $all : self::find($question, $user, 10);
    }
}
