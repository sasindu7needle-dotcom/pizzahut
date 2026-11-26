{{-- 1–3 star rating. <x-star-rating :stars="2" class="h-16" /> --}}
@props(['stars' => 1, 'max' => 3])

<div {{ $attributes->merge(['class' => 'flex items-end justify-center gap-2']) }}
     role="img" aria-label="{{ $stars }} out of {{ $max }} stars">
    @for ($i = 1; $i <= $max; $i++)
        <svg viewBox="0 0 24 24" data-star data-on="{{ $i <= $stars ? '1' : '0' }}"
             class="star {{ $i <= $stars ? 'is-on' : '' }} {{ $i === 2 ? 'h-[1.25em] w-[1.25em] -translate-y-[0.2em]' : 'h-[1em] w-[1em]' }}"
             aria-hidden="true">
            <path d="M12 2.6l2.9 6 6.6.9-4.8 4.6 1.2 6.5L12 17.5 6.1 20.6l1.2-6.5L2.5 9.5l6.6-.9z"/>
        </svg>
    @endfor
</div>
