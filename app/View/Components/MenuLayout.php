<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

class MenuLayout extends Component
{
    public function __construct(
        public mixed $menus,
        public ?string $tableName = null,
        public ?string $tableToken = null,
        public ?string $title = null,
    ) {
    }

    /**
     * Get the view / contents that represents the component.
     */
    public function render(): View
    {
        return view('layouts.menu');
    }
}
