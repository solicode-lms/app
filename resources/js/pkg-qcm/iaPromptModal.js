/**
 * Composant Alpine unifié pour l'assistant IA QCM (modale depuis AffectationQcmProjet / Edit QCM, ou page /prompt).
 */
export function iaPromptWorkspace(config = {}) {
    return {
        isModal: Boolean(config.isModal),
        promptDataUrlTemplate: String(config.promptDataUrlTemplate || ''),
        csrfToken: String(config.csrfToken || document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''),

        loading: false,
        loadError: '',
        affectationId: null,
        affectation: null,
        uas: [],
        openUaId: null,
        counts: {},
        totalQuestions: 0,
        questionsByUa: {},
        urls: {},

        jsonPayloads: {},
        feedbacks: {},
        recentInsertedIds: {},
        submittingId: null,

        previewTitle: 'Questions du QCM',
        previewUaId: 'all',
        previewFilter: 'all',

        params: {
            count: Number(localStorage.getItem('prompt_param_count') || 40),
            lang: localStorage.getItem('prompt_param_lang') || 'Français',
            level: localStorage.getItem('prompt_param_level') || 'Intermédiaire (B1/B2)',
            tone: localStorage.getItem('prompt_param_tone') || 'Pédagogique et professionnel',
            diff: localStorage.getItem('prompt_param_diff') || 'Normal (Équilibré)',
        },

        init() {
            if (!this.isModal && config.affectation) {
                this.hydratePayload(config);
            }
            if (this.isModal) {
                window.addEventListener('pkgqcm-open-ia-prompt', (ev) => {
                    const detail = ev?.detail || {};
                    if (detail.id) {
                        this.openForAffectation(detail.id, detail.title || '');
                    }
                });
            }
        },

        async openForAffectation(affectationId, titleHint = '') {
            this.affectationId = Number(affectationId);
            this.loadError = '';
            this.loading = true;
            this.feedbacks = {};
            this.recentInsertedIds = {};

            const store = window.Alpine?.store?.('activeUi');
            store?.openModal('ia-prompt-modal', {
                title: titleHint ? `Assistant IA · ${titleHint}` : 'Assistant IA · Génération QCM',
                subtitle: 'Chargement des unités d’apprentissage...',
                loading: true,
            });

            try {
                const url = this.promptDataUrlTemplate.replace(':id', String(this.affectationId));
                const response = await fetch(url, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                });
                const payload = await response.json();
                if (!response.ok || payload.success === false) {
                    throw new Error(payload.message || payload.error || `Erreur HTTP ${response.status}`);
                }
                this.hydratePayload(payload);
                store?.setModalMeta('ia-prompt-modal', {
                    title: `Assistant IA · ${this.affectation?.qcm_titre || titleHint || 'QCM'}`,
                    subtitle: this.affectation?.affectation_label || '',
                    loading: false,
                });
            } catch (err) {
                this.loadError = err?.message || 'Impossible de charger les données du prompt IA.';
                store?.setModalMeta('ia-prompt-modal', { subtitle: 'Erreur de chargement', loading: false });
            } finally {
                this.loading = false;
            }
        },

        hydratePayload(payload) {
            this.affectation = payload.affectation || null;
            this.affectationId = Number(this.affectation?.id || this.affectationId || 0);
            this.uas = Array.isArray(payload.uas) ? payload.uas : [];
            this.counts = payload.counts && typeof payload.counts === 'object' ? { ...payload.counts } : {};
            this.totalQuestions = Number(payload.total_questions ?? Object.values(this.counts).reduce((a, b) => a + Number(b || 0), 0));
            this.questionsByUa = payload.questions_by_ua && typeof payload.questions_by_ua === 'object' ? payload.questions_by_ua : {};
            this.urls = payload.urls || {};

            const payloads = {};
            this.uas.forEach((ua) => {
                payloads[ua.id] = this.jsonPayloads[`${this.affectationId}:${ua.id}`] || JSON.stringify([
                    {
                        question: '...',
                        reponses: ['A', 'B', 'C', 'D'],
                        bonneReponse: 1,
                        points: 1,
                        unite_apprentissage_code: ua.code || '',
                    },
                ], null, 2);
                if (this.counts[ua.id] === undefined) {
                    this.counts[ua.id] = Number(ua.count || 0);
                }
            });
            this.jsonPayloads = payloads;
            this.openUaId = this.uas.length > 0 ? this.uas[0].id : null;
        },

        findUa(uaId) {
            return this.uas.find((u) => String(u.id) === String(uaId)) || null;
        },

        saveParams() {
            localStorage.setItem('prompt_param_count', String(this.params.count || 40));
            localStorage.setItem('prompt_param_lang', this.params.lang);
            localStorage.setItem('prompt_param_level', this.params.level);
            localStorage.setItem('prompt_param_tone', this.params.tone);
            localStorage.setItem('prompt_param_diff', this.params.diff);
        },

        buildPrompt(uaId) {
            const ua = this.findUa(uaId);
            if (!ua) return '';

            const chapLines = (ua.chapitres || []).map((c) => `- ${c.nom} : ${c.description || ''}`).join('\n');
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
                window.Alpine?.store?.('activeUi')?.notify({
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
            let raw = String(this.jsonPayloads[uaId] || '').trim();
            raw = raw.replace(/^```json\s*/i, '').replace(/\s*```$/i, '');
            try {
                this.jsonPayloads[uaId] = JSON.stringify(JSON.parse(raw), null, 2);
            } catch (e) {
                this.jsonPayloads[uaId] = raw;
            }
        },

        jsonStatus(uaId) {
            const raw = String(this.jsonPayloads[uaId] || '').trim();
            if (!raw) return { valid: false, empty: true, count: 0, message: '' };
            try {
                const parsed = JSON.parse(raw);
                if (!Array.isArray(parsed)) {
                    return { valid: false, empty: false, count: 0, message: 'Le JSON doit être un tableau [...]' };
                }
                return { valid: true, empty: false, count: parsed.length, message: `JSON valide (${parsed.length} question(s))` };
            } catch (e) {
                return { valid: false, empty: false, count: 0, message: e?.message || 'JSON invalide' };
            }
        },

        async submitJson(uaId) {
            if (!this.urls.importUrl) return;
            this.submittingId = uaId;
            delete this.feedbacks[uaId];

            try {
                const response = await fetch(this.urls.importUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken,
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

                const createdIds = Array.isArray(data.created_question_ids) ? data.created_question_ids.map(Number) : [];
                this.recentInsertedIds[uaId] = [
                    ...(this.recentInsertedIds[uaId] || []),
                    ...createdIds,
                ];

                if (data.questions_by_ua) {
                    this.questionsByUa = data.questions_by_ua;
                }
                if (data.counts) {
                    this.counts = { ...this.counts, ...data.counts };
                } else {
                    await this.refreshCounts();
                }
                if (data.total_questions !== undefined) {
                    this.totalQuestions = Number(data.total_questions);
                }

                window.Alpine?.store?.('activeUi')?.notify({
                    type: 'success',
                    message: `${data.count} question(s) ajoutée(s) au QCM.`,
                });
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
            if (!this.urls.countsUrl) return;
            try {
                const res = await fetch(this.urls.countsUrl, { headers: { 'Accept': 'application/json' } });
                if (!res.ok) return;
                const data = await res.json();
                Object.keys(this.counts).forEach((uaId) => {
                    this.counts[uaId] = data[uaId] || 0;
                });
            } catch (e) {}
        },

        openPreview(uaId = 'all', filterMode = 'all') {
            this.previewUaId = String(uaId || 'all');
            this.previewFilter = filterMode || 'all';
            const ua = this.previewUaId === 'all' ? null : this.findUa(this.previewUaId);
            const title = ua
                ? `Questions · ${ua.code || ua.nom}`
                : `Questions du QCM · ${this.affectation?.qcm_titre || ''}`;

            this.previewTitle = title;
            window.Alpine?.store?.('activeUi')?.openModal('ia-questions-preview', {
                title,
                subtitle: ua ? ua.nom : (this.affectation?.affectation_label || ''),
            });
        },

        get previewScopeQuestions() {
            if (this.previewUaId === 'all') {
                return Object.values(this.questionsByUa || {}).flat();
            }
            return (this.questionsByUa && this.questionsByUa[this.previewUaId]) ? this.questionsByUa[this.previewUaId] : [];
        },

        get recentScopeIds() {
            if (this.previewUaId === 'all') {
                return new Set(Object.values(this.recentInsertedIds || {}).flat().map(Number));
            }
            return new Set((this.recentInsertedIds?.[this.previewUaId] || []).map(Number));
        },

        get filteredPreviewQuestions() {
            const list = this.previewScopeQuestions;
            if (this.previewFilter === 'recent') {
                const recent = this.recentScopeIds;
                return list.filter((q) => recent.has(Number(q.id)));
            }
            return list;
        },

        get previewTotalPoints() {
            return this.filteredPreviewQuestions.reduce((sum, q) => sum + Number(q.bareme || 0), 0);
        },

        isRecentQuestion(questionId) {
            return this.recentScopeIds.has(Number(questionId));
        },
    };
}
