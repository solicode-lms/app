<div>
    <template x-if="item.lien_livrable">
        <a :href="item.lien_livrable" target="_blank" rel="noopener" class="inline-flex items-center gap-1 text-xs font-medium hover:underline" style="color: var(--aui-brand);">
            <i class="fas fa-external-link-alt text-[10px]"></i>
            <span>{{ __('Lien') }}</span>
        </a>
    </template>
    <template x-if="!item.lien_livrable">
        <span style="color: var(--aui-text-muted);">—</span>
    </template>
</div>
