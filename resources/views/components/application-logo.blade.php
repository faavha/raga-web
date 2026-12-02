@props(['iconOnly' => false])

<div {{ $attributes->class(['inline-flex items-center gap-2']) }}>
    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-emerald-950 text-lime-300">
        <svg viewBox="0 0 32 32" class="h-7 w-7" fill="none" aria-hidden="true"><path d="M3 24 13 7l5 8 4-6 7 15H3Z" stroke="currentColor" stroke-width="2.4" stroke-linejoin="round"/><path d="m8 24 7-8 5 4 5-3" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
    </span>
    @unless ($iconOnly)
        <span class="font-display text-base font-bold tracking-tight text-telemetry-ink lg:text-lg">RAGA</span>
    @endunless
</div>
