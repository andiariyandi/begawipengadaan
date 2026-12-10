<?php

namespace App\Services;

class WorkspaceService
{
    public function resolveRoleWorkspace(string $role): string
    {
        return match ($role) {
            'trainer', 'instructor' => 'trainer',
            'peserta', 'participant' => 'peserta',
            default => 'dashboard',
        };
    }
}
