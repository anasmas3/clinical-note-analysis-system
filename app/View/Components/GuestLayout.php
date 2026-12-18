<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * Layout for pages before login: <x-guest-layout title="..." heading="..." subheading="...">.
 */
class GuestLayout extends Component
{
    public function __construct(
        public ?string $title = null,
        public ?string $heading = null,
        public ?string $subheading = null,
    ) {}

    public function render(): View
    {
        return view('layouts.guest');
    }
}
