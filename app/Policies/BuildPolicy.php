<?php

namespace App\Policies;

use App\Models\Build;
use App\Models\User;

class BuildPolicy
{
    /**
     * Shared builds are public, addressed by an unguessable UUID.
     */
    public function view(?User $user, Build $build): bool
    {
        return true;
    }

    public function update(?User $user, Build $build): bool
    {
        return $this->ownsSession($build);
    }

    public function addComponent(?User $user, Build $build): bool
    {
        return $this->ownsSession($build);
    }

    public function removeComponent(?User $user, Build $build): bool
    {
        return $this->ownsSession($build);
    }

    public function reset(?User $user, Build $build): bool
    {
        return $this->ownsSession($build);
    }

    private function ownsSession(Build $build): bool
    {
        $sessionId = session()->getId();

        return $build->session_id !== null
            && $sessionId !== ''
            && hash_equals($build->session_id, $sessionId);
    }
}
