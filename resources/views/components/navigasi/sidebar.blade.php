@props(['items'])
<nav aria-label="Menu utama">
    @foreach ($items as $group => $links)
        <p class="nav-caption">{{ $group }}</p>
        <ul>
            @foreach ($links as $name => [$label, $icon, $pattern])
                @php($active = request()->routeIs($pattern))
                <li><a href="{{ route($name) }}" @if ($active) aria-current="page" @endif>
                    <x-ui.ikon :nama="$icon" /> {{ $label }}
                </a></li>
            @endforeach
        </ul>
    @endforeach
</nav>
