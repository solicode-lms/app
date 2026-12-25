<div class="card card-outline card-info mb-0 gapp-studio-inspector">
    <div class="card-header py-2 px-3 bg-light d-flex justify-content-between align-items-center">
        <span class="font-weight-bold small"><i class="fas fa-book text-info mr-1"></i>{{ __('Inspecteur Guide MetaData') }}</span>
        <span class="badge badge-info ml-auto" x-text="currentGuide?.scope || '—'"></span>
    </div>

    <div class="card-body p-3 border-bottom gapp-studio-scroll">
        <template x-if="currentGuide">
            <div>
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <code class="font-weight-bold" style="font-size: 0.95rem;" x-text="currentGuide.name"></code>
                    <span class="badge" :class="currentGuide.supported_v3 ? 'badge-success' : 'badge-warning'"
                          x-text="currentGuide.supported_v3 ? 'Natif V3' : 'Non câblé V3'"></span>
                </div>
                <div class="small text-muted mb-2" x-text="(currentGuide.groupe || '') + ' · ' + (currentGuide.type || '')"></div>
                <p class="small mb-2" x-text="currentGuide.description || '—'"></p>
                <div class="alert alert-light border small py-2 px-2 mb-2">
                    <strong>{{ __('Aide saisie :') }}</strong>
                    <span x-text="currentGuide.aide_saisie || '—'"></span>
                </div>
                <div class="mb-2" x-show="currentGuide.example_value">
                    <div class="small font-weight-bold mb-1">{{ __('Exemple recommandé :') }}</div>
                    <pre class="bg-light border p-2 rounded small mb-2" x-text="currentGuide.example_value"></pre>
                    <button type="button" class="btn btn-xs btn-outline-info btn-block" @click="applyGuideExample()">
                        <i class="fas fa-magic mr-1"></i>{{ __("Appliquer l'exemple") }}
                    </button>
                </div>
            </div>
        </template>
    </div>

    <div class="card-body p-3 bg-light">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <span class="font-weight-bold small"><i class="fas fa-terminal mr-1"></i>{{ __('Actions CLI Gapp') }}</span>
            <span class="small text-muted" x-text="currentModel?.name || ''"></span>
        </div>

        <button type="button"
                class="btn btn-sm btn-outline-info btn-block text-left d-flex justify-content-between align-items-center mb-2"
                @click="requestCli('meta:export')"
                :disabled="!canExecuteCli || cliRunning">
            <span><i class="fas fa-file-export mr-1"></i><code>gapp meta:export .</code></span>
            <span class="badge badge-light border">JSON</span>
        </button>

        <button type="button"
                class="btn btn-sm btn-info btn-block text-left d-flex justify-content-between align-items-center mb-2"
                @click="requestCli('make:crud')"
                :disabled="!canExecuteCli || cliRunning || !currentModel">
            <span><i class="fas fa-bolt mr-1"></i><code>gapp make:crud</code></span>
            <span class="badge badge-light" x-text="currentModel?.generation_mode || 'business_only'"></span>
        </button>

        <div class="gapp-studio-console" x-ref="cliConsole" x-text="cliLogs"></div>
    </div>
</div>
