<span class="aui-badge"
      :style="'background-color:' + (item.etat_color || 'var(--aui-status-neutral)') + '; color: var(--aui-text-inverse);'"
      x-text="item.etat_nom || '—'"></span>
