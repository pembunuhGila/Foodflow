@props(['class' => 'h-10 w-10', 'loading' => 'eager', 'width' => 240, 'height' => 115])
@php
    static $resolvedFile = false;

    if ($resolvedFile === false) {
        $resolvedFile = null;
        $dir = public_path('images');
        $names = is_dir($dir) ? array_map('basename', glob($dir . '/*') ?: []) : [];

        foreach (['svg', 'webp', 'png', 'jpg', 'jpeg'] as $ext) {
            foreach ($names as $name) {
                if (strtolower($name) === 'logo.' . $ext) {
                    $resolvedFile = $name;
                    break 2;
                }
            }
        }
    }

    $file = $resolvedFile;
@endphp
@if ($file)
    <img src="{{ asset('images/' . $file) }}"
         alt="Logo FoodFlow"
         width="{{ $width }}"
         height="{{ $height }}"
         loading="{{ $loading }}"
         decoding="async"
         {{ $attributes->merge(['class' => $class . ' object-contain']) }}>
@else
    <span {{ $attributes->merge(['class' => $class . ' flex items-center justify-center rounded-input bg-primary font-display font-bold text-white']) }}>F</span>
@endif
