@props(['class' => ''])

<div {{ $attributes->merge(['class' => "bg-telemetry-surface rounded-3xl min-w-0 p-4 sm:p-6 border border-telemetry-line shadow-sm motion-safe:transition-colors hover:border-telemetry-line-strong $class"]) }}>
    {{ $slot }}
</div>
