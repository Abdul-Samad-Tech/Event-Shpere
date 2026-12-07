<?php

namespace App\Services;

use App\Constants\RoleConstant;
use App\Models\User;

class DemoLoginService
{
    public function enabled(): bool
    {
        return (bool) config('app.demo_mode');
    }

    /**
     * @return array<string, array{label: string, email: string, panel: string, detail: string, mark: string}>
     */
    public function accounts(): array
    {
        return [
            RoleConstant::ROLE_ADMIN => [
                'label' => 'Admin',
                'email' => 'admin@eventsphere.test',
                'panel' => 'Admin panel',
                'detail' => 'Campus control, users, and approvals',
                'mark' => 'A',
            ],
            RoleConstant::ROLE_ORGANIZER => [
                'label' => 'Organizer',
                'email' => 'organizer@eventsphere.test',
                'panel' => 'Organizer panel',
                'detail' => 'Events, check-ins, and live seats',
                'mark' => 'O',
            ],
            RoleConstant::ROLE_PARTICIPANT => [
                'label' => 'Participant',
                'email' => 'participant@eventsphere.test',
                'panel' => 'Participant panel',
                'detail' => 'Register, attend, and earn rewards',
                'mark' => 'P',
            ],
        ];
    }

    public function userForRole(string $role): ?User
    {
        $email = $this->accounts()[$role]['email'] ?? null;
        $user = is_string($email)
            ? User::query()->where('email', $email)->first()
            : null;

        return $user instanceof User && $user->hasRole($role) ? $user : null;
    }
}
