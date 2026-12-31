<?php

namespace Paymenter\Extensions\Others\BloxentAnswers;

use Normalizer;

/** Turns text into words that can be compared: the same for small and large letters, endings, Arabic spellings and Chinese. */
class Words
{
    /** @return list<string> */
    public static function of(string $text): array
    {
        $text = mb_strtolower((string) (Normalizer::normalize($text, Normalizer::FORM_KC) ?: $text));
        $text = preg_replace('/[\x{0610}-\x{061A}\x{064B}-\x{065F}\x{0670}\x{0640}]/u', '', $text) ?? '';
        $text = strtr($text, ['أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ى' => 'ي', 'ة' => 'ه', 'ؤ' => 'و', 'ئ' => 'ي', 'ё' => 'е', 'ß' => 'ss', 'ä' => 'a', 'ö' => 'o', 'ü' => 'u', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'à' => 'a', 'ç' => 'c', 'ñ' => 'n', 'á' => 'a', 'í' => 'i', 'ó' => 'o', 'ú' => 'u']);
        preg_match_all('/[\p{L}\p{N}]+/u', $text, $all);
        $out = [];
        foreach ($all[0] as $word) {
            if (preg_match('/\p{Han}/u', $word)) {
                // Chinese has no blanks: every two signs beside each other are a word.
                $signs = mb_str_split($word);
                foreach ($signs as $at => $sign) {
                    isset($signs[$at + 1]) ? $out[] = $sign.$signs[$at + 1] : (count($signs) === 1 && $out[] = $sign);
                }

                continue;
            }
            if (preg_match('/^\p{Arabic}/u', $word)) {
                $word = preg_replace('/^(?:وال|بال|كال|فال|لل|ال)(?=.{3})/u', '', $word);
                $word = mb_strlen($word) > 4 ? preg_replace('/(?:ات|ين|ون|ها|كم|ي|ه|ك)$/u', '', $word) : $word;
            } elseif (! ctype_digit($word)) {
                if (mb_strlen($word) < 2 || in_array($word, self::SMALL, true)) {
                    continue;
                }
                // The beginning is enough: server and servers, zahlen and zahlung.
                $word = mb_substr($word, 0, 6);
                $word = mb_strlen($word) === 6 ? $word : rtrim($word, 's');
            }
            if (($word ?? '') !== '' && ! in_array($word, self::SMALL, true)) {
                $out[] = $word;
            }
        }

        return $out;
    }

    /** Words that say nothing about the thing asked for. */
    private const array SMALL = ['a', 'an', 'the', 'is', 'are', 'be', 'do', 'does', 'did', 'can', 'could', 'will', 'would', 'should', 'how', 'what', 'when', 'where', 'why', 'who', 'which', 'my', 'me', 'you', 'your', 'we', 'our', 'it', 'its', 'this', 'that', 'there', 'and', 'or', 'of', 'to', 'in', 'on', 'at', 'for', 'with', 'from', 'by', 'if', 'as', 'have', 'has', 'get', 'please', 'much', 'many', 'any',
        'der', 'die', 'das', 'den', 'dem', 'ein', 'eine', 'einen', 'einem', 'ist', 'sind', 'ich', 'du', 'er', 'sie', 'es', 'wir', 'ihr', 'mein', 'meine', 'meinen', 'wie', 'was', 'wann', 'wo', 'warum', 'wer', 'und', 'oder', 'zu', 'im', 'am', 'mit', 'von', 'fur', 'auf', 'kann', 'hat', 'habe', 'bitte', 'viel', 'man', 'gibt',
        'le', 'la', 'les', 'un', 'une', 'des', 'du', 'de', 'et', 'ou', 'je', 'tu', 'il', 'elle', 'nous', 'vous', 'mon', 'ma', 'mes', 'est', 'sont', 'que', 'qui', 'quoi', 'comment', 'quand', 'pourquoi', 'dans', 'sur', 'avec', 'pour', 'par', 'puis', 'peux', 'combien',
        'el', 'los', 'las', 'una', 'y', 'o', 'en', 'con', 'por', 'para', 'como', 'cuando', 'donde', 'quien', 'mi', 'mis', 'es', 'son', 'se', 'puedo', 'hay', 'cuanto',
        'и', 'в', 'на', 'не', 'с', 'к', 'по', 'за', 'из', 'от', 'до', 'для', 'как', 'что', 'где', 'когда', 'почему', 'кто', 'я', 'мы', 'вы', 'мой', 'моя', 'мои', 'это', 'ли', 'или', 'могу', 'можно', 'есть',
        'في', 'من', 'على', 'علي', 'الي', 'عن', 'مع', 'هل', 'ما', 'ماذا', 'كيف', 'متي', 'اين', 'وين', 'ليش', 'لماذا', 'شو', 'كم', 'انا', 'هذا', 'هذه', 'او', 'ان', 'لا', 'يمكن', 'ممكن'];
}
