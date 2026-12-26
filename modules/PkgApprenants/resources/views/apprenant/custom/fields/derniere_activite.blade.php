@php
    use Carbon\Carbon;

    $derniereActivite = $entity->derniere_activite ? Carbon::parse($entity->derniere_activite) : null;
    $dureeDepuisDerniereActivite = $derniereActivite ? $derniereActivite->diffInMinutes(now()) / 60 : null;
@endphp

<div class="flex flex-col gap-1.5 text-xs">
    {{-- Dernière activité --}}
    @if($derniereActivite)
        <div class="inline-flex items-start gap-1.5" title="Dernière activité : {{ $derniereActivite->format('d/m/Y H:i') }}">
            <i class="fas fa-history mt-0.5" style="color: var(--aui-text-muted);"></i>
            <div>
                <div class="font-medium" style="color: var(--aui-text);">
                    <x-duree-affichage :heures="$dureeDepuisDerniereActivite" />
                </div>
                <span class="text-[11px]" style="color: var(--aui-text-muted);">Dernière activité</span>
            </div>
        </div>
    @else
        <div class="inline-flex items-center gap-1.5" style="color: var(--aui-text-muted);">
            <i class="fas fa-history"></i>
            <span>Aucune activité enregistrée</span>
        </div>
    @endif

    {{-- Dernière tâche terminée --}}
    @if(!is_null($entity->duree_sans_terminer_tache))
        <div class="inline-flex items-start gap-1.5" title="Depuis la dernière tâche terminée">
            <i class="fas fa-check mt-0.5" style="color: var(--aui-success);"></i>
            <div>
                <div class="font-medium" style="color: var(--aui-text);">
                    <x-duree-affichage :heures="$entity->duree_sans_terminer_tache" />
                </div>
                <span class="text-[11px]" style="color: var(--aui-text-muted);">Dernière tâche terminée</span>
            </div>
        </div>
    @else
        <div class="inline-flex items-center gap-1.5" style="color: var(--aui-text-muted);">
            <i class="fas fa-check"></i>
            <span>Aucune tâche terminée</span>
        </div>
    @endif
</div>
