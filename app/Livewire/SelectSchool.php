<?php

namespace App\Livewire;

use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class SelectSchool extends Component
{
    public $school_id;

    public function render()
    {
        $user = Auth::user();
        $schools = $user ? $user->schools : [];

        return view('livewire.select-school', [
            'user' => $user,
            'schools' => $schools,
        ])->layout('components.layouts.app');
    }

    public function updatedSchoolId($value)
    {
        if ($value) {
            // Redirect to the filament admin panel for this tenant
            return redirect()->to('/admin/'.$value);
        }
    }
}
