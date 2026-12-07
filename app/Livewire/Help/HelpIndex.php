<?php

namespace App\Livewire\Help;

use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Bantuan & Panduan Penggunaan')]
class HelpIndex extends Component
{
    public function render()
    {
        return view('livewire.help.index');
    }
}
