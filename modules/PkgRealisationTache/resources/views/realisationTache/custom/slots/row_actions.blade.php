<template x-if="item.affectation_projet_id && item.tache_id">
    <button type="button"
            class="aui-kebab-item"
            @click.prevent="close(); if (String(filters['tache_id'] || '') === String(item.tache_id)) { filters['tache_id'] = ''; applyFilters(); } else { filters['RealisationProjet.Affectation_projet_id'] = String(item.affectation_projet_id); filters['tache_id'] = String(item.tache_id); applyFilters(); }">
        <i class="fas fa-users w-3.5 text-center"></i>
        <span x-text="String(filters['tache_id'] || '') === String(item.tache_id) ? '{{ __('Toutes les tâches du projet') }}' : '{{ __('Toutes les réalisations') }}'"></span>
    </button>
</template>
