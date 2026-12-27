@php
    $hasCustomClickHandler = $attributes->has('onclick')
        || $attributes->has('x-on:click')
        || $attributes->has('x-on:click.prevent')
        || $attributes->has('@click')
        || $attributes->has('@click.prevent');

    $clickTargetGuide = $guide;
    $clickTargetSection = $section;
    $defaultClass = match ($variant) {
        'navbar' => 'aui-btn aui-btn-ghost aui-btn-icon',
        'button' => 'aui-btn aui-btn-soft aui-btn-sm',
        default => 'aui-btn aui-btn-secondary aui-btn-sm',
    };
@endphp

<button type="button"
        {{ $attributes->merge(['class' => $defaultClass]) }}
        data-guide-button="{{ $variant === 'navbar' ? 'navbar' : 'inline' }}"
        data-guide-slug="{{ $resolvedGuide }}"
        data-guide-section="{{ $resolvedSection }}"
        @unless($hasCustomClickHandler)
            onclick="if (typeof window.openSoliLmsGuide === 'function') { window.openSoliLmsGuide(@js($clickTargetGuide), @js($clickTargetSection), @js($extraContext)); } else if (@js($fallbackUrl)) { window.location.href = @js($fallbackUrl); }"
        @endunless
        title="{{ $variant === 'navbar' ? __('Consulter le guide utilisateur') : $label }}"
        aria-label="{{ $label }}">
    <i class="far fa-question-circle"></i>
    @if ($variant === 'button')
        <span>{{ $label }}</span>
    @endif
</button>
