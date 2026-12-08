<div class="card card-outline card-secondary mt-3">
    <div class="card-header">
        <h3 class="card-title">
            <i class="fas fa-history mr-1 text-secondary"></i>
            {{ __('Séries historisées (Hist-N3) & Règles figées (Hist-N4)') }}
        </h3>
        <div class="card-tools">
            <span class="badge badge-secondary">{{ ($snapshots ?? collect())->count() }} {{ __('capture(s)') }}</span>
        </div>
    </div>
    <div class="card-body p-0 table-responsive">
        <table class="table table-sm table-striped mb-0">
            <thead>
                <tr>
                    <th>{{ __('Période') }}</th>
                    <th>{{ __('Date capture') }}</th>
                    <th>{{ __('Valeur') }}</th>
                    <th>{{ __('Échantillon (N)') }}</th>
                    <th>{{ __('État') }}</th>
                    <th>{{ __('Règle figée (Hist-N4)') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse(($snapshots ?? collect()) as $snap)
                    <tr>
                        <td><strong>{{ $snap->periode_label }}</strong></td>
                        <td>{{ $snap->date_capture ? $snap->date_capture->format('d/m/Y H:i') : '--' }}</td>
                        <td><span class="badge badge-info">{{ $snap->valeur_calculee ?? '--' }}</span></td>
                        <td>{{ $snap->taille_echantillon ?? '--' }}</td>
                        <td><span class="badge badge-light border">{{ $snap->etat_donnee }}</span></td>
                        <td class="small text-muted">
                            <code class="text-dark">{{ \Illuminate\Support\Str::limit($snap->regle_appliquee, 110) }}</code>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-3">
                            {{ __('Aucun instantané historisé pour ce périmètre.') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
