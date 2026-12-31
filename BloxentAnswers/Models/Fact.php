<?php

namespace Paymenter\Extensions\Others\BloxentAnswers\Models;

use Illuminate\Database\Eloquent\Model;

/** An answer the owner wrote. It goes before everything found on pages. */
class Fact extends Model
{
    protected $table = 'ext_bloxent_answers_facts';

    protected $guarded = ['id'];

    protected $attributes = ['language' => '', 'for' => 'all', 'is_active' => true];

    protected $casts = ['is_active' => 'boolean'];

    protected static function booted(): void
    {
        static::saving(function (self $fact): void {
            $fact->language ??= '';
        });
    }
}
