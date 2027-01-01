<select
    id="{{ $modalIdPrefix }}_etat_realisation_tache_id"
    name="etat_realisation_tache_id"
    class="aui-select select2 select2Color"
    :class="{ 'is-invalid': errors.etat_realisation_tache_id }"
    :required="mode !== 'bulk'"
    :disabled="isLocked('etat_realisation_tache_id') || isReadOnly('etat_realisation_tache_id')"
>
    <option value="">{{ __('Sélectionnez une option') }}</option>
    @foreach(($etatRealisationTaches ?? collect()) as $etatRealisationTache)
        <option value="{{ $etatRealisationTache->id }}" data-color="{{ $etatRealisationTache->sysColor?->hex }}">
            {{ $etatRealisationTache }}
        </option>
    @endforeach
</select>
<p class="mt-1 text-xs"
   style="color: var(--aui-text-muted);"
   x-show="mode === 'bulk' && ($store.rtModals?.get(channel)?.bulkHasMultipleFormateurs)"
   x-cloak>
    <i class="fas fa-info-circle mr-1" style="color: var(--aui-brand);"></i>
    <span>{{ __('Plusieurs formateurs de projet sélectionnés : l’état équivalent du formateur de chaque projet sera appliqué automatiquement.') }}</span>
</p>
