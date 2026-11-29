<?php

namespace App\Livewire;

use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts::app')]
class Dashboard extends Component
{
    public function render()
    {
        $profiles = Auth::user()->profiles()
            ->with(['baseLocation.parent.parent', 'subscriptions'])
            ->withCount([
                'works as portfolio_count' => fn ($query) => $query->where('kind', 'portfolio'),
                'works as projects_count' => fn ($query) => $query->where('kind', 'project')->whereIn('status', ['available', 'reserved']),
            ])
            ->latest()
            ->get();

        return view('livewire.dashboard', ['profiles' => $profiles])->title(__('My panel'));
    }
}
