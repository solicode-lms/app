@once
    <style>
        .solilms-guide-title-icon {
            width: 32px;
            height: 32px;
            border-radius: 0.5rem;
            background-color: var(--aui-brand-soft);
            color: var(--aui-brand-soft-text);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .solilms-guide-workspace {
            display: flex;
            flex-wrap: nowrap;
            min-height: 400px;
        }
        .solilms-guide-workspace.is-full-mode {
            max-height: 68vh;
        }
        .solilms-guide-sidebar {
            width: 255px;
            flex: 0 0 255px;
            background-color: var(--aui-surface-subtle);
            border-right: 1px solid var(--aui-border);
            padding: 0.85rem 0.75rem;
        }
        .solilms-guide-content-pane {
            flex: 1 1 auto;
            min-width: 0;
            padding: 1rem 1.25rem;
            background-color: var(--aui-surface);
        }
        .solilms-guide-workspace.is-full-mode .solilms-guide-sidebar,
        .solilms-guide-workspace.is-full-mode .solilms-guide-content-pane {
            overflow-y: auto;
            max-height: 68vh;
        }
        .solilms-guide-toc-link {
            border: 1px solid transparent;
            border-radius: 0.5rem;
            background: transparent;
            color: var(--aui-text-secondary);
            font-size: 0.82rem;
            margin-bottom: 0.2rem;
            transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
        }
        .solilms-guide-toc-link:hover {
            background-color: var(--aui-surface);
            border-color: var(--aui-border);
            color: var(--aui-text);
        }
        .solilms-guide-toc-link.is-active,
        .solilms-guide-toc-link.active {
            background-color: var(--aui-brand-soft) !important;
            border-color: var(--aui-brand-soft-border) !important;
            color: var(--aui-brand-soft-text) !important;
            font-weight: 600;
        }
        .solilms-guide-step-num {
            width: 22px;
            height: 22px;
            border-radius: 50%;
            background-color: var(--aui-surface);
            border: 1px solid var(--aui-border-strong);
            color: var(--aui-text-muted);
            font-size: 0.74rem;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .solilms-guide-toc-link.is-active .solilms-guide-step-num,
        .solilms-guide-toc-link.active .solilms-guide-step-num {
            background-color: var(--aui-brand);
            border-color: var(--aui-brand);
            color: var(--aui-text-inverse);
        }
        .solilms-guide-step {
            padding-bottom: 1rem;
            margin-bottom: 1rem;
            border-bottom: 1px dashed var(--aui-border-strong);
        }
        .solilms-guide-step:last-child,
        .solilms-guide-workspace.is-single-mode .solilms-guide-step {
            border-bottom: 0;
            margin-bottom: 0;
            padding-bottom: 0;
        }
        .solilms-guide-step-hero {
            display: flex;
            flex-direction: column;
            gap: 0.65rem;
            margin-bottom: 0.85rem;
            padding-bottom: 0.75rem;
            border-bottom: 1px solid var(--aui-border);
        }
        .solilms-guide-step-hero.has-media {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 290px;
            align-items: center;
            gap: 1rem;
        }
        .solilms-guide-step-hero-text {
            min-width: 0;
        }
        .solilms-guide-step-media {
            aspect-ratio: 16 / 9;
            width: 100%;
            overflow: hidden;
            border-radius: 0.65rem;
            border: 1px solid var(--aui-border);
            background-color: var(--aui-surface-subtle);
            box-shadow: var(--aui-shadow-xs);
        }
        .solilms-guide-step-media img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }
        .solilms-guide-markdown h1 {
            font-size: 1.12rem;
            font-weight: 700;
            color: var(--aui-text);
            margin: 0;
            line-height: 1.35;
        }
        .solilms-guide-step-hero:not(.has-media) h1 {
            padding-bottom: 0.1rem;
        }
        .solilms-guide-markdown blockquote {
            display: none;
        }
        .solilms-guide-cards-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.9rem;
        }
        .solilms-guide-card {
            background-color: var(--aui-surface-subtle);
            border: 1px solid var(--aui-border);
            border-top: 3px solid var(--aui-brand);
            border-radius: 0.65rem;
            padding: 0.85rem 1rem;
        }
        .solilms-guide-card.is-secondary {
            border-top-color: var(--aui-status-info);
        }
        .solilms-guide-card.is-wide {
            grid-column: 1 / -1;
            border-top-color: var(--aui-brand);
            background-color: var(--aui-brand-soft);
            padding: 0.7rem 1rem;
        }
        .solilms-guide-card h2,
        .solilms-guide-card h3 {
            font-size: 0.92rem;
            font-weight: 700;
            color: var(--aui-text);
            margin: 0 0 0.5rem;
            padding: 0;
            border: 0;
            background: transparent;
        }
        .solilms-guide-card h2.solilms-guide-anchor-highlight,
        .solilms-guide-markdown h1.solilms-guide-anchor-highlight {
            background-color: var(--aui-status-warning-soft);
            color: var(--aui-status-warning-text);
            border-radius: 0.25rem;
            padding: 0.2rem 0.45rem;
        }
        .solilms-guide-card ul,
        .solilms-guide-card ol {
            padding-left: 1.15rem;
            margin-bottom: 0;
            list-style-type: disc;
        }
        .solilms-guide-card ol {
            list-style-type: decimal;
        }
        .solilms-guide-card li {
            font-size: 0.84rem;
            line-height: 1.46;
            color: var(--aui-text-secondary);
            margin-bottom: 0.38rem;
        }
        .solilms-guide-card li:last-child {
            margin-bottom: 0;
        }
        .solilms-guide-card p {
            font-size: 0.84rem;
            line-height: 1.46;
            color: var(--aui-text-secondary);
            margin-bottom: 0.45rem;
        }
        .solilms-guide-card p:last-child {
            margin-bottom: 0;
        }
        .solilms-guide-markdown code {
            background-color: var(--aui-brand-soft);
            color: var(--aui-brand-soft-text);
            padding: 0.08rem 0.35rem;
            border-radius: 0.25rem;
            font-size: 0.85em;
            font-weight: 600;
        }
        @media (max-width: 991.98px) {
            .solilms-guide-workspace {
                flex-direction: column;
            }
            .solilms-guide-sidebar {
                width: 100%;
                flex: 0 0 auto;
                border-right: 0;
                border-bottom: 1px solid var(--aui-border);
            }
            .solilms-guide-step-hero.has-media {
                grid-template-columns: 1fr;
            }
            .solilms-guide-cards-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>

    <script>
        window.enhanceSoliLmsGuideCards = function (rootEl, stepMetaMap = {}) {
            if (!rootEl) return;

            const steps = rootEl.querySelectorAll('.solilms-guide-step');
            steps.forEach((step) => {
                if (step.dataset.cardsEnhanced === '1') {
                    return;
                }

                const stepSlug = step.dataset.stepSlug || '';
                const meta = (stepMetaMap && stepSlug && stepMetaMap[stepSlug]) ? stepMetaMap[stepSlug] : {};
                const imageUrl = step.dataset.imageUrl || meta.imageUrl || '';
                const imageAlt = step.dataset.imageAlt || meta.imageAlt || '';

                const h1El = Array.from(step.children).find((el) => el.tagName === 'H1');
                if (h1El && !step.querySelector('.solilms-guide-step-hero')) {
                    const hero = document.createElement('div');
                    hero.className = 'solilms-guide-step-hero' + (imageUrl ? ' has-media' : '');

                    const textWrap = document.createElement('div');
                    textWrap.className = 'solilms-guide-step-hero-text';
                    textWrap.appendChild(h1El);
                    hero.appendChild(textWrap);

                    if (imageUrl) {
                        const mediaWrap = document.createElement('div');
                        mediaWrap.className = 'solilms-guide-step-media';
                        const img = document.createElement('img');
                        img.src = imageUrl;
                        img.alt = imageAlt || h1El.textContent.trim();
                        img.loading = 'lazy';
                        mediaWrap.appendChild(img);
                        hero.appendChild(mediaWrap);
                    }

                    step.insertBefore(hero, step.firstChild);
                }

                const h2List = Array.from(step.children).filter((el) => el.tagName === 'H2');
                if (h2List.length === 0) {
                    step.dataset.cardsEnhanced = '1';
                    return;
                }

                const grid = document.createElement('div');
                grid.className = 'solilms-guide-cards-grid';

                const firstH2 = h2List[0];
                const children = Array.from(step.children);
                const startIdx = children.indexOf(firstH2);

                let currentCard = null;
                const cards = [];

                for (let i = startIdx; i < children.length; i++) {
                    const node = children[i];
                    if (node.tagName === 'H2') {
                        currentCard = document.createElement('div');
                        currentCard.className = 'solilms-guide-card';
                        if (cards.length === 1) {
                            currentCard.classList.add('is-secondary');
                        }
                        cards.push(currentCard);
                        grid.appendChild(currentCard);
                    }
                    if (currentCard) {
                        currentCard.appendChild(node);
                    }
                }

                if (cards.length >= 3 && cards.length % 2 === 1) {
                    cards[cards.length - 1].classList.add('is-wide');
                }

                step.appendChild(grid);
                step.dataset.cardsEnhanced = '1';
            });
        };
    </script>
@endonce
