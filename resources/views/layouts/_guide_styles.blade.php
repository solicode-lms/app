@once
    <style>
        #gapp-guide-modal {
            z-index: 1060;
        }
        #gapp-guide-modal .modal-dialog.solilms-guide-modal-dialog {
            max-width: 1120px;
            margin: 1rem auto;
        }
        #gapp-guide-modal .modal-content {
            border-radius: 0.75rem;
            overflow: hidden;
            border: 1px solid #e2e8f0;
        }
        .solilms-guide-header {
            background: linear-gradient(135deg, #f8fafc 0%, #f0f9ff 100%);
            border-bottom: 1px solid #e2e8f0;
        }
        .solilms-guide-title-icon {
            width: 32px;
            height: 32px;
            border-radius: 0.5rem;
            background: #e0f2fe;
            color: #0369a1;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .solilms-guide-workspace {
            display: flex;
            flex-wrap: nowrap;
            min-height: 410px;
        }
        .solilms-guide-workspace.is-full-mode {
            max-height: 68vh;
        }
        .solilms-guide-sidebar {
            width: 265px;
            flex: 0 0 265px;
            background: #f8fafc;
            border-right: 1px solid #e2e8f0;
            padding: 0.85rem 0.75rem;
        }
        .solilms-guide-content-pane {
            flex: 1 1 auto;
            min-width: 0;
            padding: 1.05rem 1.25rem;
            background: #ffffff;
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
            color: #334155;
            font-size: 0.84rem;
            margin-bottom: 0.2rem;
            transition: background-color 0.15s ease, border-color 0.15s ease;
        }
        .solilms-guide-toc-link:hover {
            background-color: #ffffff;
            border-color: #e2e8f0;
            color: #0f172a;
        }
        .solilms-guide-toc-link.is-active,
        .solilms-guide-toc-link.active {
            background-color: #e0f2fe !important;
            border-color: #bae6fd !important;
            color: #0c4a6e !important;
            font-weight: 600;
        }
        .solilms-guide-step-num {
            width: 22px;
            height: 22px;
            border-radius: 50%;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            color: #475569;
            font-size: 0.74rem;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .solilms-guide-toc-link.is-active .solilms-guide-step-num,
        .solilms-guide-toc-link.active .solilms-guide-step-num {
            background: #0369a1;
            border-color: #0369a1;
            color: #ffffff;
        }
        .solilms-guide-step {
            padding-bottom: 1rem;
            margin-bottom: 1rem;
            border-bottom: 1px dashed #cbd5e1;
        }
        .solilms-guide-step:last-child,
        .solilms-guide-workspace.is-single-mode .solilms-guide-step {
            border-bottom: 0;
            margin-bottom: 0;
            padding-bottom: 0;
        }
        .solilms-guide-markdown h1 {
            font-size: 1.2rem;
            font-weight: 700;
            color: #0f172a;
            margin: 0 0 0.9rem;
            padding-bottom: 0.6rem;
            border-bottom: 1px solid #e2e8f0;
        }
        .solilms-guide-markdown blockquote {
            display: none;
        }
        .solilms-guide-cards-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.95rem;
        }
        .solilms-guide-card {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-top: 3px solid #0ea5e9;
            border-radius: 0.65rem;
            padding: 0.85rem 1rem;
        }
        .solilms-guide-card.is-secondary {
            border-top-color: #6366f1;
        }
        .solilms-guide-card.is-wide {
            grid-column: 1 / -1;
            border-top-color: #17a2b8;
            background: #f0f9ff;
            padding: 0.7rem 1rem;
        }
        .solilms-guide-card h2,
        .solilms-guide-card h3 {
            font-size: 0.96rem;
            font-weight: 700;
            color: #0f172a;
            margin: 0 0 0.55rem;
            padding: 0;
            border: 0;
            background: transparent;
        }
        .solilms-guide-card h2.solilms-guide-anchor-highlight,
        .solilms-guide-markdown h1.solilms-guide-anchor-highlight {
            background-color: #fff3cd;
            border-radius: 0.25rem;
            padding: 0.2rem 0.45rem;
            box-shadow: 0 0 0 2px rgba(255, 193, 7, 0.35);
        }
        .solilms-guide-card ul,
        .solilms-guide-card ol {
            padding-left: 1.15rem;
            margin-bottom: 0;
        }
        .solilms-guide-card li {
            font-size: 0.88rem;
            line-height: 1.48;
            color: #334155;
            margin-bottom: 0.4rem;
        }
        .solilms-guide-card li:last-child {
            margin-bottom: 0;
        }
        .solilms-guide-card p {
            font-size: 0.88rem;
            line-height: 1.48;
            color: #334155;
            margin-bottom: 0.45rem;
        }
        .solilms-guide-card p:last-child {
            margin-bottom: 0;
        }
        .solilms-guide-markdown code {
            background-color: #e0f2fe;
            color: #0c4a6e;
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
                border-bottom: 1px solid #e2e8f0;
            }
            .solilms-guide-cards-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>

    <script>
        window.enhanceSoliLmsGuideCards = function (rootEl) {
            if (!rootEl) return;

            const steps = rootEl.querySelectorAll('.solilms-guide-step');
            steps.forEach((step) => {
                if (step.dataset.cardsEnhanced === '1') {
                    return;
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
