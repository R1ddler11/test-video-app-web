<?php

namespace App\Livewire;

use Livewire\Component;

class TestSimple extends Component
{
    public $name = '123';

    public function render()
    {
        return view('livewire.test-simple');
    }
}