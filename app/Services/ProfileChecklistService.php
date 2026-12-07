<?php

namespace App\Services;

use App\Constants\DashboardConstant;
use App\Constants\RouteConstant;
use App\Models\User;

final class ProfileChecklistService
{
    /**
     * @return array{done: int, total: int, percent: float, items: list<array{key: string, label: string, done: bool, href: string}>}
     */
    public function for(User $user): array
    {
        $items = [
            [
                'key' => 'interests',
                'label' => DashboardConstant::LABEL_CHECK_INTERESTS,
                'done' => is_array($user->interest_category_ids) && $user->interest_category_ids !== [],
                'href' => route(RouteConstant::ONBOARDING),
            ],
            [
                'key' => 'bucket',
                'label' => DashboardConstant::LABEL_CHECK_BUCKET,
                'done' => filled($user->preferred_bucket),
                'href' => route(RouteConstant::ONBOARDING),
            ],
            [
                'key' => 'photo',
                'label' => DashboardConstant::LABEL_CHECK_PHOTO,
                'done' => filled($user->avatar_path),
                'href' => route(RouteConstant::PROFILE),
            ],
            [
                'key' => 'verified',
                'label' => DashboardConstant::LABEL_CHECK_VERIFIED,
                'done' => $user->email_verified_at !== null,
                'href' => route(RouteConstant::PROFILE),
            ],
            [
                'key' => 'attendance',
                'label' => DashboardConstant::LABEL_CHECK_ATTENDANCE,
                'done' => (bool) $user->show_attendance,
                'href' => route(RouteConstant::PROFILE),
            ],
        ];

        $done = count(array_filter($items, fn (array $item): bool => $item['done']));
        $total = count($items);

        return [
            'done' => $done,
            'total' => $total,
            'percent' => $total === 0 ? 0.0 : round($done / $total * 100, 1),
            'items' => $items,
        ];
    }
}
