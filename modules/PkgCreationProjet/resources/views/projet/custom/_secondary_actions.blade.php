<div class="aui-crud-subbar-label">
    <i class="fas fa-book-open text-[11px]"></i>
    <span>{{ __('Aide & repères') }}</span>
</div>

<div class="aui-crud-subbar-group">
    <button type="button"
            class="aui-btn aui-btn-soft aui-btn-sm"
            data-guide-button="inline"
            onclick="if (typeof window.openSoliLmsGuide === 'function') { window.openSoliLmsGuide(); }"
            title="{{ __('Consulter le guide utilisateur') }}">
        <i class="far fa-question-circle"></i>
        <span>{{ __('Guide utilisateur') }}</span>
    </button>
</div>
