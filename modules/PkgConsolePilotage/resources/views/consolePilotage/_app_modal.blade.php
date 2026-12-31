{{-- Overlay 2 : Modale applicative embarquée (<x-ui.modal size="xl">, embedded=1, Zéro Sortie) --}}
<x-ui.modal name="console-app-modal" id="console-app-modal" size="xl" :flush="true" :title="__('Vue embarquée')">
    <x-slot:headerActions>
        <template x-if="appModal.fullUrl">
            <a :href="appModal.fullUrl"
               target="_blank"
               rel="noopener"
               class="aui-btn aui-btn-ghost aui-btn-xs"
               title="{{ __('Ouvrir en pleine page') }}">
                <i class="fas fa-external-link-alt"></i>
                <span>{{ __('Pleine page') }}</span>
            </a>
        </template>
    </x-slot:headerActions>

    <div class="flex h-[75vh] w-full flex-col">
        <template x-if="appModal.embedUrl">
            <iframe :src="appModal.embedUrl"
                    class="h-full w-full border-0"
                    style="background-color: var(--aui-bg);"
                    loading="lazy"></iframe>
        </template>
    </div>
</x-ui.modal>
