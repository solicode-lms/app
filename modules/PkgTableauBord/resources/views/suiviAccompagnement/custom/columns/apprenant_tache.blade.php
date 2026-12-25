<div class="d-flex flex-column" style="gap: 2px;">
    <span class="font-weight-bold text-dark"
          x-text="item.apprenant_nom || ('#' + (item.realisation_tache_id || item.id))"></span>

    <div class="small d-flex flex-wrap align-items-center" style="gap: 4px;" x-show="item.tache_titre || item.etat_nom">
        <span class="text-body" x-show="item.tache_titre">
            <span class="text-muted" x-show="item.tache_ordre !== null && item.tache_ordre !== undefined" x-text="'#' + item.tache_ordre + ' '"></span>
            <span x-text="item.tache_titre"></span>
        </span>
        <span class="badge"
              x-show="item.etat_nom"
              :class="{
                  'badge-warning': ['BESOIN_AIDE', 'EN_REMEDIATION', 'PAUSED'].includes(item.etat_code),
                  'badge-primary': item.etat_code === 'IN_PROGRESS',
                  'badge-danger': item.etat_code === 'ABSENT',
                  'badge-success': ['APPROVED', 'VALIDE_INTERMEDIAIRE'].includes(item.etat_code),
                  'badge-info': item.etat_code === 'REVISION_NECESSAIRE',
                  'badge-secondary': !['BESOIN_AIDE', 'EN_REMEDIATION', 'PAUSED', 'IN_PROGRESS', 'ABSENT', 'APPROVED', 'VALIDE_INTERMEDIAIRE', 'REVISION_NECESSAIRE'].includes(item.etat_code)
              }"
              x-text="item.etat_nom"></span>
    </div>

    <span class="small text-muted" x-show="item.projet_titre || item.groupe_code">
        <span x-text="[item.projet_titre, item.groupe_code].filter(Boolean).join(' · ')"></span>
    </span>

    <span class="small text-info" x-show="item.is_admin_viewer && item.formateur_nom">
        <i class="fas fa-chalkboard-teacher mr-1"></i><span x-text="item.formateur_nom"></span>
    </span>
</div>
