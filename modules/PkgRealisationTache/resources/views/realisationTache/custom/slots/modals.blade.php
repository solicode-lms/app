@include('PkgRealisationTache::realisationTache.custom._livrables_modal', [
    'channel' => $channel,
    'channelSlug' => $channelSlug,
    'livrablesChannel' => $channel . '.livrablesRealisations',
    'livrablesRealisationPermissions' => $livrablesRealisationPermissions ?? [],
    'realisationTachePermissions' => $realisationTachePermissions ?? [],
])

@include('PkgRealisationProjets::livrablesRealisation._fields', [
    'channel' => $channel . '.livrablesRealisations',
    'modalIdPrefix' => $modalIdPrefix . '-livrablesRealisations',
    'lockedFields' => ['realisation_projet_id', 'livrable_id'],
    'editableFields' => [],
    'livrables' => $livrables ?? collect(),
    'realisationProjets' => $realisationProjets ?? collect(),
])
