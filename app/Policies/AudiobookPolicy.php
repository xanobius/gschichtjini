<?php

namespace App\Policies;

use App\Models\Audiobook;
use App\Models\User;

class AudiobookPolicy
{
    /** Admins may do everything. */
    public function before(User $user): ?bool
    {
        return $user->is_admin ? true : null;
    }

    public function view(User $user, Audiobook $audiobook): bool
    {
        return $audiobook->published && $audiobook->users()->whereKey($user->getKey())->exists();
    }
}
