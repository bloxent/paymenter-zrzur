<?php

namespace Paymenter\Extensions\Others\BloxentZrzur\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A customer and who they are in Zrzur. */
class Person extends Model
{
    protected $table = 'ext_bloxent_zrzur_people';

    protected $guarded = [];

    protected $casts = ['direct' => 'boolean', 'looked_at' => 'datetime'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
