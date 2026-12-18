{{-- Shared <head> content. The prototype's "clinical chart" CSS, loaded in the same order.
     chart-theme.css goes last because it overrides the others. No Node.js or build step. --}}
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">

<title>{{ isset($title) ? $title.' — ' : '' }}{{ config('app.name', 'CNAS') }}</title>

<link rel="stylesheet" href="{{ asset('assets/css/base.css') }}">
<link rel="stylesheet" href="{{ asset('assets/css/components.css') }}">
<link rel="stylesheet" href="{{ asset('assets/css/layout.css') }}">
<link rel="stylesheet" href="{{ asset('assets/css/responsive.css') }}">
@foreach ($styles ?? [] as $style)
    <link rel="stylesheet" href="{{ asset('assets/css/'.$style.'.css') }}">
@endforeach
<link rel="stylesheet" href="{{ asset('assets/css/chart-theme.css') }}">
<link rel="stylesheet" href="{{ asset('assets/css/cnas.css') }}">
