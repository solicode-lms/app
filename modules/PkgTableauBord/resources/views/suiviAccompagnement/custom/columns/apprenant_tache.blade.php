<div class="flex flex-col gap-0.5">
    <span class="text-sm font-semibold" style="color: var(--aui-text);"
          x-text="item.apprenant_nom || ('#' + (item.realisation_tache_id || item.id))"></span>

    <div class="flex flex-wrap items-center gap-1.5 text-xs" x-show="item.tache_titre || item.etat_nom">
        <span style="color: var(--aui-text-secondary);" x-show="item.tache_titre">
            <span style="color: var(--aui-text-muted);" x-show="item.tache_ordre !== null && item.tache_ordre !== undefined" x-text="'#' + item.tache_ordre + ' '"></span>
            <span x-text="item.tache_titre"></span>
        </span>
        <span class="aui-badge"
              x-show="item.etat_nom"
              :class="{
                  'aui-badge-warning': ['BESOIN_AIDE', 'EN_REMEDIATION', 'PAUSED'].includes(item.etat_code),
                  'aui-badge-brand': item.etat_code === 'IN_PROGRESS',
                  'aui-badge-danger': item.etat_code === 'ABSENT',
                  'aui-badge-success': ['APPROVED', 'VALIDE_INTERMEDIAIRE'].includes(item.etat_code),
                  'aui-badge-info': item.etat_code === 'REVISION_NECESSAIRE',
                  'aui-badge-neutral': !['BESOIN_AIDE', 'EN_REMEDIATION', 'PAUSED', 'IN_PROGRESS', 'ABSENT', 'APPROVED', 'VALIDE_INTERMEDIAIRE', 'REVISION_NECESSAIRE'].includes(item.etat_code)
              }"
              x-text="item.etat_nom"></span>
    </div>

    <span class="text-xs" style="color: var(--aui-text-muted);" x-show="item.projet_titre || item.groupe_code">
        <span x-text="[item.projet_titre, item.groupe_code].filter(Boolean).join(' · ')"></span>
    </span>

    <span class="inline-flex items-center gap-1 text-xs" style="color: var(--aui-brand);" x-show="item.is_admin_viewer && item.formateur_nom">
        <i class="fas fa-chalkboard-teacher"></i>
        <span x-text="item.formateur_nom"></span>
    </span>
</div>
