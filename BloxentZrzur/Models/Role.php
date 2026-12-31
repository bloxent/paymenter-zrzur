<?php

namespace Paymenter\Extensions\Others\BloxentZrzur\Models;

use Illuminate\Database\Eloquent\Model;

/** A role people wear while they have a service. */
class Role extends Model
{
    protected $table = 'ext_bloxent_zrzur_roles';

    protected $guarded = [];

    protected $casts = ['products' => 'array', 'is_active' => 'boolean'];
}
