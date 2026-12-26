@extends('layouts.admin-tw')

@section('title', 'Insertion des Questions par IA : ' . ($affectation->qcm->titre ?? 'QCM'))

@section('content')
@php
    $uaPayloads = $uas->map(static function ($ua) use ($affectation, $tutosContent) {
        $chapitres = $ua->chapitres->map(static function ($chapitre) use ($tutosContent) {
            return [
                'nom' => $chapitre->nom,
                'description' => $chapitre->description,
                'lien' => $chapitre->lien,
                'tuto' => $chapitre->lien ? ($tutosContent[$chapitre->id] ?? null) : null,
            ];
        })->values()->all();

        return [
            'id' => (string) $ua->id,
            'code' => (string) ($ua->code ?? ''),
            'nom' => (string) ($ua->nom ?? 'Inconnue'),
            'count' => (int) $affectation->qcm->questions()->where('unite_apprentissage_id', $ua->id)->count(),
            'chapitres' => $chapitres,
        ];
    })->values()->all();
@endphp

<div x-data="iaPromptWorkspace(@js([
        'uas' => $uaPayloads,
        'importUrl' => route('affectationQcmProjets.importIaProcess', ['id' => $affectation->id]),
        'countsUrl' => route('affectationQcmProjets.getQuestionsCount', ['id' => $affectation->id]),
        'csrfToken' => csrf_token(),
    ]))"
     class="space-y-5">

    {{-- En-tête de page --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <div class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wider" style="color: var(--aui-brand);">
                <i class="fas fa-robot"></i>
                <span>{{ __('Assistant IA · Génération QCM') }}</span>
            </div>
            <h1 class="mt-1 text-xl font-bold" style="color: var(--aui-text);">
                {{ $affectation->qcm->titre ?? 'QCM' }}
            </h1>
        </div>

        <a href="{{ route('qcms.index', ['modal' => 'edit', 'id' => $affectation->qcm_id]) }}"
           class="aui-btn aui-btn-secondary">
            <i class="fas fa-arrow-left"></i>
            <span>{{ __('Retour aux QCM') }}</span>
        </a>
    </div>

    {{-- Panneau de configuration global sticky --}}
    <div class="aui-card sticky top-16 z-10 border-t-2" style="border-top-color: var(--aui-brand);">
        <div class="aui-card-body">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
                <div>
                    <label for="param-count" class="aui-label">
                        <i class="fas fa-list-ol mr-1"></i> {{ __('Nb. questions') }}
                    </label>
                    <input id="param-count"
                           type="number"
                           min="1"
                           max="100"
                           x-model.number="params.count"
                           @input="saveParams()"
                           class="aui-input aui-tabular text-center font-semibold">
                </div>

                <div>
                    <label for="param-lang" class="aui-label">
                        <i class="fas fa-language mr-1"></i> {{ __('Langue') }}
                    </label>
                    <select id="param-lang" x-model="params.lang" @change="saveParams()" class="aui-select">
                        <option value="Français">Français</option>
                        <option value="Anglais">Anglais</option>
                        <option value="Arabe">Arabe</option>
                    </select>
                </div>

                <div>
                    <label for="param-level" class="aui-label">
                        <i class="fas fa-graduation-cap mr-1"></i> {{ __('Niveau de langue') }}
                    </label>
                    <select id="param-level" x-model="params.level" @change="saveParams()" class="aui-select">
                        <option value="Débutant (A1/A2)">Débutant (A1/A2)</option>
                        <option value="Intermédiaire (B1/B2)">Intermédiaire (B1/B2)</option>
                        <option value="Avancé (C1/C2)">Avancé (C1/C2)</option>
                    </select>
                </div>

                <div>
                    <label for="param-tone" class="aui-label">
                        <i class="fas fa-comment-dots mr-1"></i> {{ __('Ton / Style') }}
                    </label>
                    <select id="param-tone" x-model="params.tone" @change="saveParams()" class="aui-select">
                        <option value="Pédagogique et professionnel">Pédagogique</option>
                        <option value="Académique et strict">Académique strict</option>
                        <option value="Ludique et encourageant">Ludique &amp; Encourageant</option>
                    </select>
                </div>

                <div>
                    <label for="param-diff" class="aui-label">
                        <i class="fas fa-brain mr-1"></i> {{ __('Difficulté technique') }}
                    </label>
                    <select id="param-diff" x-model="params.diff" @change="saveParams()" class="aui-select">
                        <option value="Normal (Équilibré)">Normal (Équilibré)</option>
                        <option value="Facile (Concepts de base)">Facile (Bases)</option>
                        <option value="Difficile (Détails et pièges)">Difficile (Pièges)</option>
                    </select>
                </div>
            </div>
        </div>
    </div>

    {{-- Accordéon des Unités d'Apprentissage --}}
    @if($uas && $uas->count() > 0)
        <div class="space-y-3">
            @foreach($uas as $ua)
                @php $uaIdStr = (string) $ua->id; @endphp
                <div class="aui-card overflow-hidden">
                    <button type="button"
                            class="flex w-full items-center justify-between gap-3 px-4 py-3 text-left transition-colors"
                            style="background-color: var(--aui-surface-subtle);"
                            @click="openUaId = (openUaId === '{{ $uaIdStr }}' ? null : '{{ $uaIdStr }}')">
                        <div class="flex min-w-0 items-center gap-2.5">
                            <i class="fas fa-book shrink-0" style="color: var(--aui-brand);"></i>
                            <span class="truncate text-sm font-semibold" style="color: var(--aui-text);">
                                {{ $ua->code }} — {{ $ua->nom ?? 'Inconnue' }}
                            </span>
                        </div>

                        <div class="flex shrink-0 items-center gap-2.5">
                            <span class="aui-badge aui-badge-info aui-tabular">
                                <i class="fas fa-question-circle"></i>
                                <span x-text="(counts['{{ $uaIdStr }}'] ?? 0) + ' questions'"></span>
                            </span>
                            <i class="fas text-xs transition-transform"
                               :class="openUaId === '{{ $uaIdStr }}' ? 'fa-chevron-up' : 'fa-chevron-down'"
                               style="color: var(--aui-text-muted);"></i>
                        </div>
                    </button>

                    <div x-show="openUaId === '{{ $uaIdStr }}'" x-cloak class="aui-card-body space-y-4 border-t" style="border-color: var(--aui-border);">
                        {{-- Contexte des chapitres --}}
                        <div class="rounded-lg border-l-4 p-3 text-xs"
                             style="border-color: var(--aui-border); border-left-color: var(--aui-brand); background-color: var(--aui-surface-subtle);">
                            <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                                <span class="font-semibold" style="color: var(--aui-text);">
                                    <i class="fas fa-info-circle mr-1" style="color: var(--aui-brand);"></i>
                                    {{ __("Chapitres de l'Unité") }}
                                </span>
                                <a href="{{ route('questions.index', ['filters' => ['unite_apprentissage_id' => $ua->id, 'qcm_id' => $affectation->qcm_id]]) }}"
                                   class="aui-btn aui-btn-soft aui-btn-xs">
                                    <i class="fas fa-external-link-alt"></i>
                                    <span>{{ __('Gérer les questions') }}</span>
                                </a>
                            </div>

                            <ul class="space-y-1" style="color: var(--aui-text-secondary);">
                                @forelse($ua->chapitres as $chapitre)
                                    <li class="flex flex-wrap items-center gap-1.5">
                                        <i class="fas fa-angle-right text-[10px]" style="color: var(--aui-text-muted);"></i>
                                        <strong style="color: var(--aui-text);">{{ $chapitre->nom }}</strong>
                                        <span>: {{ $chapitre->description ?? 'Aucune description' }}</span>
                                        @if($chapitre->lien)
                                            <a href="{{ $chapitre->lien }}" target="_blank" rel="noopener noreferrer" class="aui-badge aui-badge-info">
                                                <i class="fas fa-external-link-alt"></i>
                                                <span>Tuto</span>
                                            </a>
                                        @endif
                                    </li>
                                @empty
                                    <li style="color: var(--aui-text-muted);">{{ __('Aucun chapitre rattaché.') }}</li>
                                @endforelse
                            </ul>
                        </div>

                        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                            {{-- Étape 1 : Prompt --}}
                            <div class="space-y-2.5">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <h3 class="text-xs font-bold uppercase tracking-wide" style="color: var(--aui-brand);">
                                        <i class="fas fa-copy mr-1"></i> {{ __('1. Copier le Prompt') }}
                                    </h3>
                                    <div class="flex items-center gap-1.5">
                                        <button type="button" @click="openIA('chatgpt', '{{ $uaIdStr }}')" class="aui-btn aui-btn-secondary aui-btn-xs">ChatGPT</button>
                                        <button type="button" @click="openIA('claude', '{{ $uaIdStr }}')" class="aui-btn aui-btn-secondary aui-btn-xs">Claude</button>
                                        <button type="button" @click="openIA('gemini', '{{ $uaIdStr }}')" class="aui-btn aui-btn-secondary aui-btn-xs">Gemini</button>
                                    </div>
                                </div>

                                <textarea readonly
                                          :value="buildPrompt('{{ $uaIdStr }}')"
                                          rows="9"
                                          class="aui-textarea font-mono text-xs"></textarea>

                                <button type="button"
                                        @click="copyPrompt('{{ $uaIdStr }}')"
                                        class="aui-btn aui-btn-soft w-full justify-center">
                                    <i class="fas fa-copy"></i>
                                    <span>{{ __('Copier le prompt') }}</span>
                                </button>
                            </div>

                            {{-- Étape 2 : Import JSON --}}
                            <div class="space-y-2.5">
                                <h3 class="text-xs font-bold uppercase tracking-wide" style="color: var(--aui-status-success-text);">
                                    <i class="fas fa-file-import mr-1"></i> {{ __('2. Importer les Questions (JSON)') }}
                                </h3>

                                <textarea rows="9"
                                          x-model="jsonPayloads['{{ $uaIdStr }}']"
                                          @paste="setTimeout(() => formatJsonPayload('{{ $uaIdStr }}'), 30)"
                                          class="aui-textarea font-mono text-xs"
                                          placeholder='[{"question":"...","reponses":["A","B","C","D"],"bonneReponse":1,"points":1,"unite_apprentissage_code":"{{ $ua->code }}"}]'></textarea>

                                <template x-if="feedbacks['{{ $uaIdStr }}']">
                                    <div class="rounded-lg border px-3 py-2 text-xs"
                                         :style="feedbacks['{{ $uaIdStr }}'].ok
                                             ? 'background-color: var(--aui-status-success-soft); border-color: var(--aui-status-success-border); color: var(--aui-status-success-text);'
                                             : 'background-color: var(--aui-status-danger-soft); border-color: var(--aui-status-danger-border); color: var(--aui-status-danger-text);'"
                                         x-text="feedbacks['{{ $uaIdStr }}'].message"></div>
                                </template>

                                <div class="flex flex-wrap items-center gap-2">
                                    <button type="button"
                                            @click="submitJson('{{ $uaIdStr }}')"
                                            :disabled="submittingId === '{{ $uaIdStr }}'"
                                            class="aui-btn aui-btn-primary flex-1 justify-center">
                                        <i class="fas" :class="submittingId === '{{ $uaIdStr }}' ? 'fa-spinner fa-spin' : 'fa-save'"></i>
                                        <span x-text="submittingId === '{{ $uaIdStr }}' ? 'Traitement...' : 'Enregistrer les Questions'"></span>
                                    </button>

                                    <button type="button"
                                            x-show="(insertedQuestions['{{ $uaIdStr }}'] || []).length > 0"
                                            x-cloak
                                            @click="openPreview('{{ $uaIdStr }}')"
                                            class="aui-btn aui-btn-soft">
                                        <i class="fas fa-eye"></i>
                                        <span>{{ __('Voir les questions') }}</span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @else
        <div class="rounded-lg border px-4 py-3 text-sm"
             style="background-color: var(--aui-status-warning-soft); border-color: var(--aui-status-warning-border); color: var(--aui-status-warning-text);">
            <i class="fas fa-exclamation-triangle mr-2"></i>
            {{ __("Aucune Unité d'Apprentissage n'a été trouvée pour le projet rattaché à ce QCM.") }}
        </div>
    @endif

    <div class="flex justify-center pt-2">
        <a href="{{ route('qcms.index', ['modal' => 'edit', 'id' => $affectation->qcm_id]) }}"
           class="aui-btn aui-btn-primary">
            <i class="fas fa-check-circle"></i>
            <span>{{ __('Terminer') }}</span>
        </a>
    </div>

    {{-- Modale ActiveUI de prévisualisation des questions insérées --}}
    <x-ui.modal name="ia-questions-preview" title="Questions insérées" size="lg">
        <div class="space-y-2">
            <template x-if="previewQuestions.length === 0">
                <p class="text-sm" style="color: var(--aui-text-muted);">{{ __('Aucune question trouvée.') }}</p>
            </template>
            <template x-for="(q, idx) in previewQuestions" :key="idx">
                <div class="rounded-lg border-l-4 border px-3 py-2 text-sm"
                     style="border-color: var(--aui-border); border-left-color: var(--aui-brand); background-color: var(--aui-surface-subtle);">
                    <strong x-text="(idx + 1) + '. '"></strong>
                    <span x-text="q.question ?? q.titre ?? q"></span>
                </div>
            </template>
        </div>
    </x-ui.modal>
</div>
@endsection

@push('scripts')
<script>
function iaPromptWorkspace(config) {
    const uaMap = {};
    const initialCounts = {};
    const initialJsonPayloads = {};

    (config.uas || []).forEach((ua) => {
        uaMap[ua.id] = ua;
        initialCounts[ua.id] = ua.count || 0;
        initialJsonPayloads[ua.id] = JSON.stringify([
            {
                question: '...',
                reponses: ['A', 'B', 'C', 'D'],
                bonneReponse: 1,
                points: 1,
                unite_apprentissage_code: ua.code || '',
            }
        ], null, 2);
    });

    return {
        openUaId: config.uas && config.uas.length > 0 ? config.uas[0].id : null,
        counts: initialCounts,
        jsonPayloads: initialJsonPayloads,
        feedbacks: {},
        insertedQuestions: {},
        previewQuestions: [],
        submittingId: null,
        params: {
            count: Number(localStorage.getItem('prompt_param_count') || 40),
            lang: localStorage.getItem('prompt_param_lang') || 'Français',
            level: localStorage.getItem('prompt_param_level') || 'Intermédiaire (B1/B2)',
            tone: localStorage.getItem('prompt_param_tone') || 'Pédagogique et professionnel',
            diff: localStorage.getItem('prompt_param_diff') || 'Normal (Équilibré)',
        },

        saveParams() {
            localStorage.setItem('prompt_param_count', String(this.params.count || 40));
            localStorage.setItem('prompt_param_lang', this.params.lang);
            localStorage.setItem('prompt_param_level', this.params.level);
            localStorage.setItem('prompt_param_tone', this.params.tone);
            localStorage.setItem('prompt_param_diff', this.params.diff);
        },

        buildPrompt(uaId) {
            const ua = uaMap[uaId];
            if (!ua) return '';

            const chapLines = (ua.chapitres || [])
                .map((c) => `- ${c.nom} : ${c.description || ''}`)
                .join('\n');

            const tutoBlocks = (ua.chapitres || [])
                .filter((c) => c.tuto)
                .map((c) => `\n📍 **Chapitre : ${c.nom}**\n${String(c.tuto).slice(0, 3000)}`)
                .join('\n');

            return `# 🧠 **Prompt — Génération de QCM JSON**

Génère un **QCM** au **format JSON** strict, sans texte avant ou après.

Sujets à évaluer :
- **Unité d'Apprentissage** : ${ua.nom}
${chapLines}

Format attendu :
[{"question":"...","reponses":["A","B","C","D"],"bonneReponse":1,"points":1,"unite_apprentissage_code":"${ua.code}"}]

Règles obligatoires :
1. Renvoie UNIQUEMENT le tableau JSON.
2. "reponses" : 4 propositions.
3. "bonneReponse" : Chiffre de 1 à 4.
4. "unite_apprentissage_code" : Toujours "${ua.code}".
5. Langue : ${this.params.lang}
6. Ton : ${this.params.tone}
7. Niveau de langue : ${this.params.level}
8. Difficulté et Détail : ${this.params.diff}

Génère ${this.params.count || 40} questions.
${tutoBlocks ? '\n---\n📄 **Contenu de référence :**' + tutoBlocks : ''}`;
        },

        copyPrompt(uaId) {
            const text = this.buildPrompt(uaId);
            navigator.clipboard?.writeText(text).then(() => {
                Alpine.store('activeUi')?.notify({
                    type: 'success',
                    message: 'Prompt copié dans le presse-papier.',
                });
            });
        },

        openIA(provider, uaId) {
            const text = this.buildPrompt(uaId);
            navigator.clipboard?.writeText(text);
            const urls = {
                chatgpt: 'https://chatgpt.com/?q=' + encodeURIComponent(text),
                claude: 'https://claude.ai/new?q=' + encodeURIComponent(text),
                gemini: 'https://gemini.google.com/',
            };
            if (urls[provider]) {
                window.open(urls[provider], '_blank', 'noopener,noreferrer');
            }
        },

        formatJsonPayload(uaId) {
            let raw = (this.jsonPayloads[uaId] || '').trim();
            raw = raw.replace(/^```json\s*/i, '').replace(/\s*```$/i, '');
            try {
                this.jsonPayloads[uaId] = JSON.stringify(JSON.parse(raw), null, 2);
            } catch (e) {
                this.jsonPayloads[uaId] = raw;
            }
        },

        async submitJson(uaId) {
            this.submittingId = uaId;
            delete this.feedbacks[uaId];

            try {
                const response = await fetch(config.importUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': config.csrfToken,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({
                        json_payload: this.jsonPayloads[uaId] || '',
                        ua_id: uaId,
                    }),
                });
                const data = await response.json();

                if (!response.ok || !data.success) {
                    throw new Error(data.error || data.message || `Erreur HTTP ${response.status}`);
                }

                this.feedbacks[uaId] = {
                    ok: true,
                    message: `${data.message} (${data.count} ajoutée(s))`,
                };
                this.insertedQuestions[uaId] = data.questions || [];
                await this.refreshCounts();
            } catch (err) {
                this.feedbacks[uaId] = {
                    ok: false,
                    message: err.message || "Erreur lors de l'importation JSON.",
                };
            } finally {
                this.submittingId = null;
            }
        },

        async refreshCounts() {
            try {
                const res = await fetch(config.countsUrl, { headers: { 'Accept': 'application/json' } });
                if (!res.ok) return;
                const data = await res.json();
                Object.keys(this.counts).forEach((uaId) => {
                    this.counts[uaId] = data[uaId] || 0;
                });
            } catch (e) {}
        },

        openPreview(uaId) {
            this.previewQuestions = this.insertedQuestions[uaId] || [];
            Alpine.store('activeUi')?.openModal('ia-questions-preview');
        },
    };
}
</script>
@endpush
