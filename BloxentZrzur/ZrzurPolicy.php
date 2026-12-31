<?php

namespace Paymenter\Extensions\Others\BloxentZrzur;

use App\Models\User;

class ZrzurPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('admin.bxzrzur.view');
    }

    public function view(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('admin.bxzrzur.update');
    }

    public function update(User $user): bool
    {
        return $this->create($user);
    }

    public function delete(User $user): bool
    {
        return $this->create($user);
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
