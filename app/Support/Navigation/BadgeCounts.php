<?php

namespace App\Support\Navigation;

use App\Models\User;

final class BadgeCounts
{
    // Resolves each badge once per request and user.
    public function count(string $resolver, User $user): int
    {
        $attributes = request()->attributes;
        $key = self::class.':'.$resolver.':'.$user->role.':'.$user->getKey();

        if (! $attributes->has($key)) {
            $attributes->set($key, app($resolver)->count($user));
        }

        return $attributes->getInt($key);
    }
}
