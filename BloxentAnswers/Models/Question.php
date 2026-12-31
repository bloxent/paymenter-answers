<?php

namespace Paymenter\Extensions\Others\BloxentAnswers\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** What somebody asked, with private things already covered. */
class Question extends Model
{
    /** written: a service wrote it from the pages. found: places on the pages. nothing: the pages do not say it. */
    public const array STATES = ['written' => 'Answered', 'found' => 'Places shown', 'nothing' => 'Nobody knew'];

    protected $table = 'ext_bloxent_answers_questions';

    protected $guarded = ['id'];

    protected $casts = ['sources' => 'array', 'helped' => 'boolean', 'done' => 'boolean'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** What the pages should say and do not. */
    public function scopeGaps(Builder $query): void
    {
        $query->where('done', false)->where(fn ($q) => $q->where('state', 'nothing')->orWhere('helped', false));
    }
}
