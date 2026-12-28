{{-- Slot natif Gapp (`row_actions`) : génération make:crud unitaire et lien Gapp Studio --}}
@if(!empty($canExecuteCli))
    <button type="button"
            class="aui-btn aui-btn-soft aui-btn-icon-sm"
            title="{{ __('Générer ce CRUD via gapp make:crud') }}"
            @click.prevent="window.dispatchEvent(new CustomEvent('gapp-native-make-crud', { detail: { id: item.id, name: item.name } }))">
        <i class="fas fa-cogs"></i>
    </button>
@endif

<a :href="'{{ route('gappStudio.index') }}?e_model_id=' + item.id"
   class="aui-btn aui-btn-ghost aui-btn-icon-sm"
   title="{{ __('Ouvrir cette entité dans Gapp Studio') }}">
    <i class="fas fa-external-link-alt"></i>
</a>
