<?php

namespace App\Livewire\Shared;

use App\Constants\RouteConstant;
use App\Constants\UiConstant;
use App\Enums\LogoutButtonVariant;
use App\Livewire\Actions\Logout;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class LogoutButton extends Component
{
    public string $variant = LogoutButtonVariant::Full->value;

    public function logout(Logout $logout): void
    {
        $logout();

        $this->redirect(route(RouteConstant::LOGIN), navigate: true);
    }

    public function render(): View
    {
        $resolved = LogoutButtonVariant::tryFrom($this->variant) ?? LogoutButtonVariant::Full;

        return view('livewire.shared.logout-button', [
            'resolvedVariant' => $resolved,
            'fullVariant' => LogoutButtonVariant::Full,
            'compactVariant' => LogoutButtonVariant::Compact,
            'logoutLabel' => __(UiConstant::LABEL_LOGOUT),
            'logoutLede' => __(UiConstant::LABEL_LOGOUT_LEDE),
        ]);
    }
}
