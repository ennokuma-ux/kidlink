<?php

namespace App\Support\Navigation;

use App\Models\User;

interface BadgeResolver
{
    // Counts the items visible to the signed-in user.
    public function count(User $user): int;
}
