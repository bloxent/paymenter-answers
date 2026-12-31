<?php

namespace Paymenter\Extensions\Others\BloxentAnswers;

/** Private things in a question are covered before it is kept or leaves the shop. */
class Cover
{
    private const array WHAT = [
        '[e-mail]' => '/[^\s@<>()"]{1,64}@[^\s@<>()"]+\.[^\s@<>()".,;:!?]{2,}/u',
        '[secret]' => '/(?:\b(?:pass(?:word|wort)?|pwd|token|secret|api[ _-]?key|contraseña|mot de passe|пароль)\b|密码|كلمة (?:السر|المرور))\s*(?:is|ist|es|est|هي)?\s*[:=：]?\s*\K(?=\S*[\d\W_]\S)\S{4,}/iu',
        '[key]' => '/\b(?=[A-Za-z_-]*\d)(?=[\d_-]*[A-Za-z])[A-Za-z0-9_-]{24,}\b/',
        '[account]' => '/\b[A-Z]{2}\d{2}(?: ?[A-Z0-9]{4}){2,7}(?: ?[A-Z0-9]{1,4})?\b/',
        '[address]' => '/\b(?:\d{1,3}\.){3}\d{1,3}\b|\b(?:[0-9a-f]{1,4}:){3,7}[0-9a-f]{0,4}\b/i',
        '[number]' => '/(?<![\p{L}\d])\+?\d(?:[ .\/()-]?\d){7,18}(?!\d)/u',
    ];

    public static function text(string $text): string
    {
        foreach (self::WHAT as $as => $shape) {
            $text = preg_replace($shape, $as, $text) ?? '';
        }

        return $text;
    }
}
