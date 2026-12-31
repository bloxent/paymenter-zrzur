<?php

namespace Paymenter\Extensions\Others\BloxentZrzur\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A message on its way. */
class Letter extends Model
{
    protected $table = 'ext_bloxent_zrzur_letters';

    protected $guarded = [];

    protected $casts = ['body' => 'array', 'next_at' => 'datetime'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function place(): BelongsTo
    {
        return $this->belongsTo(Place::class);
    }
}
