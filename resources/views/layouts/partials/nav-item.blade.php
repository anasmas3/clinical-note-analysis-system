{{-- One menu entry. An item whose page is not built yet is shown dimmed with its build step. --}}
@if (App\Support\Navigation::exists($item))
    @php $active = request()->routeIs($item['route']) || request()->routeIs($item['route'].'.*'); @endphp
    <a href="{{ route($item['route']) }}" class="nav-link {{ $active ? 'active' : '' }}" @if ($active) aria-current="page" @endif>
        <span class="nav-link-icon"><x-icon :name="$item['icon']" /></span>
        <span class="nav-link-text">{{ $item['label'] }}</span>
    </a>
@else
    <span class="nav-link nav-link-soon" tabindex="0" aria-disabled="true">
        <span class="nav-link-icon"><x-icon :name="$item['icon']" /></span>
        <span class="nav-link-text">{{ $item['label'] }} <span class="nav-link-text-step">(arrives in step {{ $item['step'] ?? '?' }})</span></span>
        <span class="nav-link-step" aria-hidden="true">Step {{ $item['step'] ?? '?' }}</span>
    </span>
@endif
