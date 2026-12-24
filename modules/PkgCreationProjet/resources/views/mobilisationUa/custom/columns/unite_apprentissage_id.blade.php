<div class="d-flex flex-column" style="gap: 4px;">
    <div class="d-flex flex-wrap align-items-center" style="gap: 6px;">
        <span class="badge badge-light border text-dark"
              x-show="item.uniteApprentissage_code"
              x-text="item.uniteApprentissage_code"></span>
        <span class="font-weight-bold text-dark"
              x-text="item.uniteApprentissage_nom || item.uniteApprentissage_toString || item.uniteApprentissage_code || '—'"></span>
    </div>
    <div class="d-flex flex-wrap align-items-center small" style="gap: 4px;">
        <span class="badge badge-info"
              x-text="'Prototype : ' + (item.bareme_evaluation_prototype ?? 0)"></span>
        <span class="badge badge-secondary"
              x-text="'Projet : ' + (item.bareme_evaluation_projet ?? 0)"></span>
        <span class="badge badge-light border text-muted"
              x-text="'Total : ' + (Number(item.bareme_evaluation_prototype || 0) + Number(item.bareme_evaluation_projet || 0))"></span>
    </div>
</div>
