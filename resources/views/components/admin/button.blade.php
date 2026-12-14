@props(['variant' => 'blue'])

<button {{ $attributes->class(['junmi-button', 'junmi-button--yellow' => $variant === 'yellow'])->merge(['type' => 'button']) }}>{{ $slot }}</button>
