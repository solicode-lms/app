@php
    $hasCustomClickHandler = $attributes->has('onclick')
        || $attributes->has('x-on:click')
        || $attributes->has('x-on:click.prevent')
        || $attributes->has('@click')
        || $attributes->has('@click.prevent');
@endphp

@if ($variant === 'navbar')
    <li class="nav-item d-flex align-items-center mr-2">
        <button type="button"
                {{ $attributes->merge(['class' => 'btn btn-outline-info btn-sm d-inline-flex align-items-center']) }}
                data-guide-button="navbar"
                data-guide-slug="{{ $resolvedGuide }}"
                data-guide-section="{{ $resolvedSection }}"
                @unless($hasCustomClickHandler)
                    onclick="if (typeof window.openSoliLmsGuide === 'function') { window.openSoliLmsGuide(@js($resolvedGuide), @js($resolvedSection), @js($extraContext)); }"
                @endunless
                title="{{ __('Consulter le guide utilisateur') }}">
            <i class="far fa-question-circle mr-1"></i>
            <span>{{ $label }}</span>
        </button>
    </li>
@else
    <button type="button"
            {{ $attributes->merge(['class' => 'btn btn-outline-info btn-sm d-inline-flex align-items-center']) }}
            data-guide-button="inline"
            data-guide-slug="{{ $resolvedGuide }}"
            data-guide-section="{{ $resolvedSection }}"
            @unless($hasCustomClickHandler)
                onclick="if (typeof window.openSoliLmsGuide === 'function') { window.openSoliLmsGuide(@js($resolvedGuide), @js($resolvedSection), @js($extraContext)); }"
            @endunless
            title="{{ __('Aide contextuelle') }}">
        <i class="far fa-question-circle mr-1"></i>
        <span>{{ $label }}</span>
    </button>
@endif
