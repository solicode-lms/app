@props([
    'prog' => 'item.progression_cache',
    'ideal' => 'item.progression_ideal_cache',
    'nonValide' => 'item.pourcentage_non_valide_cache',
])

<div class="w-full"
     x-data="{
         get pReal() { return Math.max(0, Number({{ $prog }}) || 0); },
         get pIdeal() { return Math.max(0, Number({{ $ideal }}) || 0); },
         get pRawNonValide() { return Math.max(0, Number({{ $nonValide }}) || 0); },
         get atteint() { return Math.min(this.pReal, this.pIdeal); },
         get retardBrut() { return Math.max(0, this.pIdeal - this.pReal); },
         get nonValide() { return Math.min(this.pRawNonValide, this.retardBrut); },
         get retard() { return Math.max(0, this.retardBrut - this.nonValide); },
         get avance() { return Math.max(0, this.pReal - this.pIdeal); }
     }">
    <div class="flex h-3 w-full overflow-hidden rounded-full border"
         style="background-color: var(--aui-surface-muted); border-color: var(--aui-border);">
        <div x-show="atteint > 0"
             class="flex h-full items-center justify-center text-[10px] font-semibold text-white transition-all duration-200 aui-tabular"
             :style="'width: ' + Math.min(100, atteint) + '%; background-color: var(--aui-status-success);'"
             :title="'Progression atteinte (' + atteint + '%)'">
            <span x-show="atteint > 12" x-text="atteint + '%'"></span>
        </div>

        <div x-show="nonValide > 0"
             class="flex h-full items-center justify-center text-[10px] font-semibold text-white transition-all duration-200 aui-tabular"
             :style="'width: ' + Math.min(100, nonValide) + '%; background-color: var(--aui-status-danger);'"
             :title="'Tâches non validées (' + nonValide + '%)'">
            <span x-show="nonValide > 12" x-text="nonValide + '%'"></span>
        </div>

        <div x-show="retard > 0"
             class="flex h-full items-center justify-center text-[10px] font-semibold transition-all duration-200 aui-tabular"
             :style="'width: ' + Math.min(100, retard) + '%; background-color: var(--aui-status-warning); color: #1f2937;'"
             :title="'Retard par rapport à l\'idéal (' + retard + '%)'">
            <span x-show="retard > 12" x-text="'-' + retard + '%'"></span>
        </div>

        <div x-show="avance > 0"
             class="flex h-full items-center justify-center text-[10px] font-semibold text-white transition-all duration-200 aui-tabular"
             :style="'width: ' + Math.min(100, avance) + '%; background-color: var(--aui-status-info);'"
             :title="'Avance sur l\'idéal (' + avance + '%)'">
            <span x-show="avance > 12" x-text="'+' + avance + '%'"></span>
        </div>
    </div>
</div>
