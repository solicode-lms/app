@if ($variant === 'navbar')
    <li class="nav-item d-flex align-items-center mr-2">
        <button type="button"
                {{ $attributes->merge(['class' => 'btn btn-outline-info btn-sm d-inline-flex align-items-center']) }}
                data-guide-button="navbar"
                data-guide-slug="{{ $resolvedGuide }}"
                data-guide-section="{{ $resolvedSection }}"
                onclick="if (typeof window.openSoliLmsGuide === 'function') { window.openSoliLmsGuide(@js($resolvedGuide), @js($resolvedSection)); }"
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
            onclick="if (typeof window.openSoliLmsGuide === 'function') { window.openSoliLmsGuide(@js($resolvedGuide), @js($resolvedSection)); }"
            title="{{ __('Aide contextuelle') }}">
        <i class="far fa-question-circle mr-1"></i>
        <span>{{ $label }}</span>
    </button>
@endif
