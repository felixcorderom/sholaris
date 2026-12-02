<?php

namespace App\Livewire;

use App\Support\CurrentSchool;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;

class SelectSchool extends Component
{
    #[Locked]
    public string $panel;

    public function switchSchool(int $schoolId): void
    {
        $user = Auth::user();
        abort_unless($user && $user->canAccessPanel(filament()->getPanel($this->panel)), 403);

        app(CurrentSchool::class)->set($schoolId);
        $this->redirectRoute('filament.'.$this->panel.'.pages.dashboard');
    }

    public function render()
    {
        $user = Auth::user();
        $context = app(CurrentSchool::class);
        $schools = $user ? $context->optionsFor($user) : collect();

        return view('livewire.select-school', [
            'schools' => $schools,
            'activeId' => $context->id(),
        ]);
    }
}
