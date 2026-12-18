<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * Layout for pages after login: <x-app-layout title="..." :styles="['analysis']">.
 */
class AppLayout extends Component
{
    /**
     * @param  string|null  $title  Shown in the browser tab and the top bar.
     * @param  array<int, string>  $styles  Extra CSS files from public/assets/css, without ".css".
     */
    public function __construct(
        public ?string $title = null,
        public array $styles = [],
    ) {}

    public function render(): View
    {
        return view('layouts.app');
    }
}
