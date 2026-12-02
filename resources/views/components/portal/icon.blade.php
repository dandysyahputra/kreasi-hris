@props(['path'])

<svg {{ $attributes->merge(['class' => 'h-5 w-5 shrink-0', 'aria-hidden' => 'true', 'fill' => 'none', 'stroke' => 'currentColor', 'stroke-width' => '1.8', 'stroke-linecap' => 'round', 'stroke-linejoin' => 'round', 'viewBox' => '0 0 24 24']) }}>
    <path d="{{ $path }}" />
</svg>
