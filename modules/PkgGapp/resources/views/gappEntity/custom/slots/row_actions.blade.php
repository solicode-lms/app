{{-- Slot natif Gapp (`row_actions`) : génération make:crud unitaire et lien Gapp Studio --}}
@if(!empty($canExecuteCli))
    <button type="button"
            class="aui-btn aui-btn-soft aui-btn-icon-sm"
            title="{{ __('Générer ce CRUD via gapp make:crud') }}"
            @click.prevent="window.dispatchEvent(new CustomEvent('gapp-native-make-crud', { detail: { id: item.id, name: item.name } }))">
        <i class="fas fa-cogs"></i>
    </button>
@endif

@if(auth()->user()?->hasAnyRole(['root', 'gapp']) && \Illuminate\Support\Facades\Route::has('vsDirectives.index'))
    <a :href="'{{ route('vsDirectives.index') }}?entity=' + item.id"
       class="aui-btn aui-btn-ghost aui-btn-icon-sm"
       title="{{ __('Ouvrir cette entité dans VS Directives') }}">
        <i class="fas fa-code"></i>
    </a>
@endif
