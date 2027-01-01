{{-- Composant unifié « Tuile Avatar + Anneau SVG fin » partagé sur les 4 onglets apprenants --}}
@php
    $avatarContext = $avatarContext ?? 'activite';
@endphp

<article class="aui-avatar-tile"
         tabindex="0"
         :class="[
             row?.statut_code === 'ABSENT' ? 'aui-avatar-tile--absent' : '',
             isStudentSelected(row) ? 'aui-avatar-tile--selected' : ''
         ]"
         @click="selectStudent(row)"
         @dblclick="row.actions?.can_edit && row.actions?.realisation_tache_id && openEditRealisationTache(row.actions.realisation_tache_id)">

    {{-- Anneau SVG fin + Photo/Initiales + Pastille Présence + Badge Prioritaire Unique --}}
    <div class="relative flex h-14 w-14 items-center justify-center">
        <svg viewBox="0 0 56 56" class="h-14 w-14 -rotate-90" aria-hidden="true">
            <circle cx="28" cy="28" r="24"
                    fill="none"
                    stroke="var(--aui-border)"
                    stroke-width="2.75"
                    opacity="0.35" />
            <circle cx="28" cy="28" r="24"
                    fill="none"
                    stroke-width="3"
                    stroke-linecap="round"
                    :stroke="avatarRingStroke(row, '{{ $avatarContext }}')"
                    :stroke-dasharray="avatarRingDasharray(row)" />
        </svg>

        <div class="absolute inset-[5px] flex items-center justify-center overflow-hidden rounded-full text-xs font-bold"
             :class="avatarInnerToneClass(row)">
            <template x-if="row.avatar_url">
                <img :src="row.avatar_url"
                     :alt="row.apprenant_nom || 'Apprenant'"
                     class="h-full w-full object-cover"
                     x-on:error="$el.style.display='none'; if ($el.nextElementSibling) $el.nextElementSibling.style.display='inline-flex';">
            </template>
            <span class="inline-flex h-full w-full items-center justify-center"
                  :style="row.avatar_url ? 'display: none;' : ''"
                  x-text="row.avatar_initials || 'AP'"></span>
        </div>

        {{-- Pastille de présence en bas à droite --}}
        <span class="aui-avatar-presence-dot"
              :style="{ backgroundColor: row?.statut_code === 'ABSENT' ? 'var(--aui-status-neutral)' : 'var(--aui-status-success)' }"
              :aria-label="row?.statut_code === 'ABSENT' ? '{{ __('Absent') }}' : '{{ __('Présent') }}'"></span>

        {{-- Badge prioritaire unique en haut à droite (hiérarchie : Aide > Doublon/Inactif/>48h > Live Coding > À valider) --}}
        <template x-if="row.has_raised_hand">
            <span class="aui-avatar-hand-badge" aria-label="{{ __("Besoin d'aide") }}">
                <i class="fas fa-hand-paper"></i>
            </span>
        </template>
        <template x-if="!row.has_raised_hand && (row.statut_code === 'MULTIPLE' || row.statut_code === 'SANS_TACHE_30' || row.is_over_48h)">
            <span class="aui-avatar-priority-badge aui-avatar-priority-badge--amber"
                  :aria-label="row.is_over_48h ? '{{ __('Attente > 48h') }}' : statutLabel(row)">
                <i class="fas fa-exclamation"></i>
            </span>
        </template>
        <template x-if="!row.has_raised_hand && !(row.statut_code === 'MULTIPLE' || row.statut_code === 'SANS_TACHE_30' || row.is_over_48h) && (row.is_live_coding_presenter || row.is_presenter)">
            <span class="aui-avatar-priority-badge aui-avatar-priority-badge--brand"
                  aria-label="{{ __('Live Coding actif') }}">
                <i class="fas fa-chalkboard-teacher"></i>
            </span>
        </template>
        <template x-if="!row.has_raised_hand && !(row.statut_code === 'MULTIPLE' || row.statut_code === 'SANS_TACHE_30' || row.is_over_48h) && !(row.is_live_coding_presenter || row.is_presenter) && Number(row.validation_count || 0) > 0">
            <span class="aui-avatar-priority-badge aui-avatar-priority-badge--info aui-tabular"
                  x-text="row.validation_count"
                  aria-label="{{ __('Tâche(s) à valider') }}"></span>
        </template>
    </div>

    {{-- Identité compacte + micro-repère palier --}}
    <div class="w-full min-w-0 text-center">
        <div class="truncate text-[11.5px] font-semibold leading-tight" style="color: var(--aui-text);"
             x-text="formatCompactStudentName(row.apprenant_nom)"></div>
        <div class="mt-0.5 flex items-center justify-center gap-1 truncate text-[10px]" style="color: var(--aui-text-muted);">
            <template x-if="row.statut_code === 'ABSENT'">
                <span>{{ __('Absent') }}</span>
            </template>
            <template x-if="row.statut_code !== 'ABSENT'">
                <span class="inline-flex items-center gap-1 truncate">
                    <span class="h-1.5 w-1.5 shrink-0 rounded-full"
                          :style="{ backgroundColor: avatarRingStroke(row, '{{ $avatarContext }}') }"></span>
                    <span class="truncate"
                          x-text="row.parcours_code ? parcoursShortPalier(row.parcours_code) : statutLabel(row)"></span>
                </span>
            </template>
        </div>
    </div>

    {{-- Carte rectangle au survol : Nom et Prénom complet en haut, puis retour à la ligne pour statut et tâche --}}
    <div class="aui-avatar-hovercard" role="tooltip">
        <div class="text-[11.5px] font-semibold leading-snug whitespace-normal break-words" style="color: var(--aui-text);"
             x-text="row.apprenant_nom || 'Apprenant'"></div>
        <div class="mt-1 flex flex-wrap items-center gap-1">
            <span class="aui-badge shrink-0"
                  :class="row.is_live_coding_presenter || row.is_presenter ? 'aui-badge-brand' : toneBadgeClass(row.tone)"
                  x-text="statutLabel(row)"></span>
            <template x-if="row.parcours_code && row.statut_code !== 'ABSENT'">
                <span :class="parcoursBadgeClass(row.parcours_code)"
                      x-text="parcoursPalierLabel(row.parcours_code)"></span>
            </template>
        </div>
        <div class="aui-avatar-hovercard-line2"
             x-text="studentAvatarHoverTask(row)"></div>
    </div>
</article>
