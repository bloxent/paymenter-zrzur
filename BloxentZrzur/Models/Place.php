<?php

namespace Paymenter\Extensions\Others\BloxentZrzur\Models;

use Illuminate\Database\Eloquent\Model;

/** A channel that hears what happens in the shop. */
class Place extends Model
{
    protected $table = 'ext_bloxent_zrzur_places';

    protected $guarded = [];

    protected $casts = ['events' => 'array', 'who' => 'boolean', 'is_active' => 'boolean'];
}
