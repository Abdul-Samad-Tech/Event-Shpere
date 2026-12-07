<?php

namespace App\Livewire\Shared;

use Illuminate\Contracts\View\View;
use Livewire\Component;

class DarkModeToggle extends Component
{
    public function render(): View
    {
        return view('livewire.shared.dark-mode-toggle');
    }
}
