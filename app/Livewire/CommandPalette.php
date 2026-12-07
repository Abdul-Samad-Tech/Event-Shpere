<?php

namespace App\Livewire;

use App\Constants\CommandPaletteConstant;
use App\Services\CommandPaletteService;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class CommandPalette extends Component
{
    public string $query = '';

    public function render(CommandPaletteService $palette): View
    {
        $items = $palette->search($this->query, auth()->user());
        $grouped = [];

        foreach ($items as $item) {
            $grouped[$item->kind][] = $item;
        }

        $groups = [];

        foreach ([
            CommandPaletteConstant::KIND_EVENT,
            CommandPaletteConstant::KIND_PAGE,
            CommandPaletteConstant::KIND_ACTION,
        ] as $kind) {
            if (! empty($grouped[$kind])) {
                $groups[$kind] = $grouped[$kind];
            }
        }

        return view('livewire.command-palette', [
            'groups' => $groups,
            'hasItems' => $items !== [],
        ]);
    }
}
