@extends('layouts.public')

@section('title', 'SoliLMS — Instance Active LMS · Solicode Tanger')

@section('content')
    {{-- =======================================================================
         HERO (2 colonnes) — Valeur concrète pour les 3 acteurs clés
         ======================================================================= --}}
    <section class="relative overflow-hidden">
        <div class="mx-auto max-w-7xl px-4 pt-5 pb-8 sm:px-6 sm:pt-6 sm:pb-10 lg:px-8 lg:pt-8 lg:pb-12">
            <div class="grid grid-cols-1 items-center gap-7 lg:grid-cols-12 lg:gap-10">

                {{-- Colonne gauche : Positionnement & Promesse --}}
                <div class="space-y-4 sm:space-y-5 lg:col-span-6">
                    <div class="inline-flex items-center gap-2 rounded-full border px-3.5 py-1 text-xs font-semibold"
                         style="background-color: var(--aui-brand-soft); color: var(--aui-brand); border-color: var(--aui-brand-border);">
                        <i class="fas fa-compass text-[11px]"></i>
                        <span>SoliLMS · Instance Active LMS à Solicode Tanger</span>
                    </div>

                    <h1 class="text-3xl font-extrabold tracking-tight sm:text-4xl lg:text-5xl lg:leading-[1.12]"
                        style="color: var(--aui-text);">
                        Lever les blocages de la formation par projets,
                        <span style="color: var(--aui-brand);">pour chaque acteur.</span>
                    </h1>

                    <p class="max-w-xl text-base leading-relaxed sm:text-lg"
                       style="color: var(--aui-text-secondary);">
                        <strong style="color: var(--aui-text);">SoliLMS</strong> est l'instance d'<strong style="color: var(--aui-text);">Active LMS</strong> déployée à <strong style="color: var(--aui-text);">Solicode Tanger</strong>. Elle facilite le quotidien de tout l'établissement de formation : aider les apprenants à savoir exactement quoi travailler, faire gagner du temps aux formateurs pour mieux accompagner, et offrir une vue claire au responsable de formation.
                    </p>

                    <div class="flex flex-wrap items-center gap-3 pt-1">
                        <a href="{{ url('/admin') }}" class="aui-btn aui-btn-primary px-5 py-2.5 text-sm font-semibold">
                            <span>Accéder à mon espace</span>
                            <i class="fas fa-arrow-right text-xs"></i>
                        </a>
                        <a href="#pourquoi-active-lms" class="aui-btn aui-btn-secondary px-5 py-2.5 text-sm font-semibold">
                            <span>Découvrir Active LMS</span>
                        </a>
                    </div>

                    <div class="flex flex-wrap items-center gap-x-5 gap-y-2 pt-2 text-xs font-medium"
                         style="color: var(--aui-text-muted);">
                        <span class="inline-flex items-center gap-1.5">
                            <i class="fas fa-check-circle" style="color: var(--aui-brand);"></i>
                            Parcours Programmer, Structurer &amp; Professionnaliser
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <i class="fas fa-check-circle" style="color: var(--aui-brand);"></i>
                            Web &amp; Mobile
                        </span>
                    </div>
                </div>

                {{-- Colonne droite : Zone interactive des 3 acteurs clés (rotation auto + verrouillage au clic) --}}
                <div class="lg:col-span-6"
                     x-data="{
                         activeIndex: 0,
                         isLocked: false,
                         timer: null,
                         actors: [
                             {
                                 id: 'apprenant',
                                 tabLabel: 'Apprenant',
                                 title: 'Apprenant',
                                 badge: 'Clarté & Autonomie',
                                 badgeClass: 'aui-badge-indigo',
                                 icon: 'fa-user-graduate',
                                 iconBg: 'var(--aui-brand-soft)',
                                 iconColor: 'var(--aui-brand)',
                                 defi: 'Ne pas toujours savoir quoi travailler, comment préparer une évaluation ou quand demander de l\'aide.',
                                 reponse: 'Un parcours clair étape par étape, des tutoriels guidés, un bouton simple pour demander de l\'aide et des notes transparentes.'
                             },
                             {
                                 id: 'formateur',
                                 tabLabel: 'Formateur',
                                 title: 'Formateur',
                                 badge: 'Temps & Accompagnement',
                                 badgeClass: 'aui-badge-emerald',
                                 icon: 'fa-chalkboard-teacher',
                                 iconBg: 'var(--aui-success-soft)',
                                 iconColor: 'var(--aui-success)',
                                 defi: 'Suivre un grand groupe aux rythmes différents, repérer les apprenants bloqués et perdre du temps en tâches répétitives.',
                                 reponse: 'Voir en un coup d\'œil qui a besoin d\'aide, lancer l\'entraide en classe au bon moment et réutiliser ses retours sans tout réécrire.'
                             },
                             {
                                 id: 'responsable',
                                 tabLabel: 'Responsable',
                                 title: 'Responsable de Formation',
                                 badge: 'Suivi & Fiabilité',
                                 badgeClass: 'aui-badge-amber',
                                 icon: 'fa-chart-line',
                                 iconBg: 'var(--aui-warning-soft)',
                                 iconColor: 'var(--aui-warning)',
                                 defi: 'Vérifier l\'avancement de tous les groupes et s\'assurer que chaque apprenant maîtrise vraiment son code, sans tout compiler à la main.',
                                 reponse: 'Suivre la progression de chaque groupe en temps réel et obtenir des bilans de notes fiables sans ressaisie.'
                             }
                         ],
                         get current() {
                             return this.actors[this.activeIndex];
                         },
                         startRotation() {
                             this.stopRotation();
                             this.timer = setInterval(() => {
                                 if (!this.isLocked) {
                                     this.activeIndex = (this.activeIndex + 1) % this.actors.length;
                                 }
                             }, 6000);
                         },
                         stopRotation() {
                             if (this.timer) {
                                 clearInterval(this.timer);
                                 this.timer = null;
                             }
                         },
                         selectActor(index) {
                             this.activeIndex = index;
                             this.isLocked = true;
                             this.stopRotation();
                         },
                         toggleRotation() {
                             if (this.isLocked) {
                                 this.isLocked = false;
                                 this.startRotation();
                             } else {
                                 this.isLocked = true;
                                 this.stopRotation();
                             }
                         },
                         init() {
                             this.startRotation();
                         },
                         destroy() {
                             this.stopRotation();
                         }
                     }">
                    <div class="aui-card overflow-hidden">
                        {{-- En-tête + Sélecteur interactif des 3 acteurs --}}
                        <div class="border-b px-5 py-4 space-y-3.5"
                             style="background-color: var(--aui-surface-subtle); border-color: var(--aui-border);">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-2.5">
                                    <span class="flex h-8 w-8 items-center justify-center rounded-lg text-xs"
                                          style="background-color: var(--aui-brand-soft); color: var(--aui-brand);">
                                        <i class="fas fa-layer-group"></i>
                                    </span>
                                    <h2 class="text-sm font-bold sm:text-base" style="color: var(--aui-text);">
                                        Un outil pensé pour chaque acteur
                                    </h2>
                                </div>

                                <button type="button"
                                        @click="toggleRotation()"
                                        class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-xs font-medium transition"
                                        style="background-color: var(--aui-surface); border-color: var(--aui-border); color: var(--aui-text-secondary);"
                                        :title="isLocked ? 'Reprendre le défilement automatique' : 'Mettre en pause le défilement'">
                                    <i class="fas text-[10px]" :class="isLocked ? 'fa-play' : 'fa-pause'" style="color: var(--aui-brand);"></i>
                                    <span x-text="isLocked ? 'Lecture fixe' : 'Auto'"></span>
                                </button>
                            </div>

                            {{-- Onglets cliquables des 3 acteurs --}}
                            <div class="grid grid-cols-3 gap-1.5 rounded-xl border p-1"
                                 style="background-color: var(--aui-bg); border-color: var(--aui-border);"
                                 role="tablist"
                                 aria-label="Choisir un acteur">
                                <template x-for="(actor, idx) in actors" :key="actor.id">
                                    <button type="button"
                                            role="tab"
                                            :aria-selected="activeIndex === idx"
                                            @click="selectActor(idx)"
                                            class="flex items-center justify-center gap-1.5 rounded-lg px-2.5 py-2 text-xs font-semibold transition sm:text-sm"
                                            :style="activeIndex === idx
                                                ? { backgroundColor: 'var(--aui-surface)', color: 'var(--aui-brand)', boxShadow: 'var(--aui-shadow-xs)' }
                                                : { color: 'var(--aui-text-muted)' }">
                                        <i class="fas text-xs" :class="actor.icon"></i>
                                        <span class="truncate" x-text="actor.tabLabel"></span>
                                    </button>
                                </template>
                            </div>
                        </div>

                        {{-- Contenu spacieux et lisible de l'acteur actif --}}
                        <div class="p-5 space-y-4 min-h-[250px] flex flex-col justify-between">
                            <div class="space-y-3.5">
                                <div class="flex flex-wrap items-center justify-between gap-3">
                                    <div class="flex items-center gap-3">
                                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-base"
                                              :style="{ backgroundColor: current.iconBg, color: current.iconColor }">
                                            <i class="fas" :class="current.icon"></i>
                                        </span>
                                        <h3 class="text-lg font-bold sm:text-xl" style="color: var(--aui-text);" x-text="current.title"></h3>
                                    </div>
                                    <span class="aui-badge" :class="current.badgeClass" x-text="current.badge"></span>
                                </div>

                                <div class="rounded-xl border p-4 space-y-1.5"
                                     style="background-color: var(--aui-surface-subtle); border-color: var(--aui-border);">
                                    <span class="block text-xs font-semibold uppercase tracking-wide" style="color: var(--aui-text-muted);">
                                        Le défi au quotidien
                                    </span>
                                    <p class="text-sm leading-relaxed sm:text-base" style="color: var(--aui-text-secondary);" x-text="current.defi"></p>
                                </div>

                                <div class="rounded-xl border p-4 space-y-1.5"
                                     style="background-color: var(--aui-brand-soft); border-color: var(--aui-brand-border);">
                                    <span class="block text-xs font-semibold uppercase tracking-wide" style="color: var(--aui-brand);">
                                        Avec Active LMS
                                    </span>
                                    <p class="text-sm leading-relaxed sm:text-base font-medium" style="color: var(--aui-text);" x-text="current.reponse"></p>
                                </div>
                            </div>

                            {{-- Barre d'indicateurs & consigne discrète --}}
                            <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t text-xs"
                                 style="border-color: var(--aui-border); color: var(--aui-text-muted);">
                                <div class="flex items-center gap-2">
                                    <template x-for="(actor, idx) in actors" :key="'dot-' + actor.id">
                                        <button type="button"
                                                @click="selectActor(idx)"
                                                class="h-2 rounded-full transition-all"
                                                :style="activeIndex === idx
                                                    ? { width: '1.75rem', backgroundColor: 'var(--aui-brand)' }
                                                    : { width: '0.5rem', backgroundColor: 'var(--aui-border)' }"
                                                :aria-label="'Afficher ' + actor.title"></button>
                                    </template>
                                </div>
                                <span x-text="isLocked ? 'Acteur maintenu pour votre lecture' : 'Cliquez sur un acteur pour fixer la lecture'"></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- =======================================================================
         SECTION 1 — À propos de Solicode Tanger (#solicode) — Layout UI/UX 2 colonnes
         ======================================================================= --}}
    <section id="solicode" class="border-y"
             style="background-color: var(--aui-surface); border-color: var(--aui-border);">
        <div class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8 lg:py-16">
            <div class="grid grid-cols-1 items-center gap-10 lg:grid-cols-12 lg:gap-12">

                {{-- Colonne gauche : Identité du centre & Instance SoliLMS --}}
                <div class="space-y-5 lg:col-span-5">
                    <div class="inline-flex items-center gap-2">
                        <span class="aui-badge aui-badge-indigo">Le centre</span>
                        <span class="text-xs font-medium" style="color: var(--aui-text-muted);">
                            <i class="fas fa-map-marker-alt mr-1" style="color: var(--aui-brand);"></i>Tanger · Web &amp; Mobile
                        </span>
                    </div>

                    <h2 class="text-2xl font-bold tracking-tight sm:text-3xl lg:leading-tight"
                        style="color: var(--aui-text);">
                        Solicode Tanger — Former des développeurs par la pratique réelle
                    </h2>

                    <p class="text-base leading-relaxed" style="color: var(--aui-text-secondary);">
                        <strong style="color: var(--aui-text);">Solicode Tanger</strong> est un centre de formation intensive dédié aux métiers du développement Web et Mobile, fondé sur l'apprentissage actif par la pratique et la réalisation de projets proches du travail en entreprise.
                    </p>

                    {{-- Carte mise en avant de l'instance SoliLMS --}}
                    <div class="rounded-xl border p-4 flex items-start gap-3.5"
                         style="background-color: var(--aui-brand-soft); border-color: var(--aui-brand-border);">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-sm text-white shadow-sm"
                              style="background-color: var(--aui-brand);">
                            <i class="fas fa-cubes"></i>
                        </span>
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-sm font-bold" style="color: var(--aui-text);">Instance SoliLMS</h3>
                                <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold"
                                      style="background-color: var(--aui-surface); color: var(--aui-brand);">
                                    Propulsée par Active LMS
                                </span>
                            </div>
                            <p class="text-sm leading-relaxed" style="color: var(--aui-text-secondary);">
                                Pour soutenir cette exigence au quotidien, Solicode Tanger s'appuie sur <strong style="color: var(--aui-text);">SoliLMS</strong>, son espace dédié de suivi des parcours, des projets et de l'accompagnement.
                            </p>
                        </div>
                    </div>

                    {{-- Repères rapides --}}
                    <div class="grid grid-cols-2 gap-3 pt-1">
                        <div class="rounded-xl border px-4 py-3"
                             style="background-color: var(--aui-surface-subtle); border-color: var(--aui-border);">
                            <div class="flex items-center gap-2 text-xs font-semibold" style="color: var(--aui-brand);">
                                <i class="fas fa-laptop-code"></i>
                                <span>100 % Pratique</span>
                            </div>
                            <p class="mt-1 text-xs leading-relaxed" style="color: var(--aui-text-secondary);">
                                Apprendre en construisant des projets concrets.
                            </p>
                        </div>
                        <div class="rounded-xl border px-4 py-3"
                             style="background-color: var(--aui-surface-subtle); border-color: var(--aui-border);">
                            <div class="flex items-center gap-2 text-xs font-semibold" style="color: var(--aui-success);">
                                <i class="fas fa-users"></i>
                                <span>Entraide active</span>
                            </div>
                            <p class="mt-1 text-xs leading-relaxed" style="color: var(--aui-text-secondary);">
                                Accompagnement proche et partage en classe.
                            </p>
                        </div>
                    </div>
                </div>

                {{-- Colonne droite : Roadmap visuelle des 3 parcours de formation --}}
                <div class="lg:col-span-7">
                    <div class="aui-card overflow-hidden">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b px-6 py-4"
                             style="background-color: var(--aui-surface-subtle); border-color: var(--aui-border);">
                            <div class="flex items-center gap-2.5">
                                <span class="flex h-8 w-8 items-center justify-center rounded-lg text-xs"
                                      style="background-color: var(--aui-brand-soft); color: var(--aui-brand);">
                                    <i class="fas fa-route"></i>
                                </span>
                                <div>
                                    <h3 class="text-sm font-bold sm:text-base" style="color: var(--aui-text);">
                                        Trois parcours progressifs vers l'autonomie
                                    </h3>
                                </div>
                            </div>
                            <span class="aui-badge aui-badge-indigo">Progression Solicode</span>
                        </div>

                        <div class="p-6">
                            <ol class="relative space-y-4">
                                {{-- Étape 01 : Programmer --}}
                                <li class="group flex items-start gap-4 rounded-xl border p-4 transition"
                                    style="background-color: var(--aui-surface-subtle); border-color: var(--aui-border);">
                                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-sm font-extrabold"
                                         style="background-color: var(--aui-brand-soft); color: var(--aui-brand);">
                                        01
                                    </div>
                                    <div class="min-w-0 flex-1 space-y-1">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <h4 class="text-base font-bold" style="color: var(--aui-text);">
                                                Programmer
                                            </h4>
                                            <span class="text-xs font-semibold" style="color: var(--aui-brand);">
                                                <i class="fas fa-code mr-1"></i>Fondations
                                            </span>
                                        </div>
                                        <p class="text-sm leading-relaxed" style="color: var(--aui-text-secondary);">
                                            Maîtriser les bases du code, la logique algorithmique et les premiers projets Web pas à pas.
                                        </p>
                                    </div>
                                </li>

                                {{-- Étape 02 : Structurer --}}
                                <li class="group flex items-start gap-4 rounded-xl border p-4 transition"
                                    style="background-color: var(--aui-surface-subtle); border-color: var(--aui-border);">
                                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-sm font-extrabold"
                                         style="background-color: var(--aui-success-soft); color: var(--aui-success);">
                                        02
                                    </div>
                                    <div class="min-w-0 flex-1 space-y-1">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <h4 class="text-base font-bold" style="color: var(--aui-text);">
                                                Structurer
                                            </h4>
                                            <span class="text-xs font-semibold" style="color: var(--aui-success);">
                                                <i class="fas fa-sitemap mr-1"></i>Architecture
                                            </span>
                                        </div>
                                        <p class="text-sm leading-relaxed" style="color: var(--aui-text-secondary);">
                                            Apprendre à structurer l'application et le code avec les notions de base natives (sans framework), en appliquant une architecture propre et de bonnes pratiques.
                                        </p>
                                    </div>
                                </li>

                                {{-- Étape 03 : Professionnaliser --}}
                                <li class="group flex items-start gap-4 rounded-xl border p-4 transition"
                                    style="background-color: var(--aui-surface-subtle); border-color: var(--aui-border);">
                                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-sm font-extrabold"
                                         style="background-color: var(--aui-warning-soft); color: var(--aui-warning);">
                                        03
                                    </div>
                                    <div class="min-w-0 flex-1 space-y-1">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <h4 class="text-base font-bold" style="color: var(--aui-text);">
                                                Professionnaliser
                                            </h4>
                                            <span class="text-xs font-semibold" style="color: var(--aui-warning);">
                                                <i class="fas fa-rocket mr-1"></i>Insertion métier
                                            </span>
                                        </div>
                                        <p class="text-sm leading-relaxed" style="color: var(--aui-text-secondary);">
                                            Utiliser les frameworks et les méthodes de l'entreprise pour réaliser des projets professionnels complets, puis les présenter avec assurance devant son formateur.
                                        </p>
                                    </div>
                                </li>
                            </ol>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- =======================================================================
         SECTION 2 — Les 3 phases d'apprentissage d'un projet (#phases)
         ======================================================================= --}}
    <section id="phases" class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8 lg:py-20">
        <div class="mx-auto max-w-3xl text-center space-y-3">
            <span class="aui-badge aui-badge-indigo">Notre méthode</span>
            <h2 class="text-2xl font-bold tracking-tight sm:text-3xl" style="color: var(--aui-text);">
                Trois phases d'apprentissage, du tutoriel au projet réel
            </h2>
            <p class="text-base leading-relaxed" style="color: var(--aui-text-secondary);">
                Dans chaque parcours (<strong style="color: var(--aui-text);">Programmer</strong>, <strong style="color: var(--aui-text);">Structurer</strong>, <strong style="color: var(--aui-text);">Professionnaliser</strong>), chaque projet suit trois phases simples et complémentaires dans SoliLMS.
            </p>
        </div>

        <div class="mt-12 grid grid-cols-1 gap-6 md:grid-cols-3">
            {{-- Phase 1 · Découvrir — Atelier Tutoriels --}}
            <article class="aui-card flex flex-col overflow-hidden transition hover:-translate-y-0.5">
                <div class="relative aspect-video w-full overflow-hidden border-b"
                     style="background-color: var(--aui-surface-subtle); border-color: var(--aui-border);">
                    <img src="{{ asset('images/public/phase-1-decouvrir.jpg') }}?v={{ filemtime(public_path('images/public/phase-1-decouvrir.jpg')) }}"
                         alt="Phase 1 Découvrir — Atelier Tutoriels"
                         loading="lazy"
                         class="h-full w-full object-cover">
                    <span class="absolute left-3 top-3 rounded-full px-3 py-1 text-xs font-semibold text-white shadow-sm"
                          style="background-color: var(--aui-brand);">
                        Phase 1 · Découvrir
                    </span>
                </div>
                <div class="flex flex-1 flex-col p-6">
                    <p class="text-xs font-semibold uppercase tracking-wide" style="color: var(--aui-brand);">
                        Atelier Tutoriels
                    </p>
                    <h3 class="mt-1 text-lg font-bold" style="color: var(--aui-text);">
                        Découvrir par la pratique guidée
                    </h3>
                    <p class="mt-3 flex-1 text-sm leading-relaxed" style="color: var(--aui-text-secondary);">
                        Chaque apprenant avance à son rythme sur des tutoriels guidés. Dès que la moitié de la classe est prête, les apprenants s'entraident et présentent leur code ensemble, et chacun peut signaler un blocage sans stress.
                    </p>
                </div>
            </article>

            {{-- Phase 2 · Apprendre (Prototyper) — Atelier de Prototypage --}}
            <article class="aui-card flex flex-col overflow-hidden transition hover:-translate-y-0.5">
                <div class="relative aspect-video w-full overflow-hidden border-b"
                     style="background-color: var(--aui-surface-subtle); border-color: var(--aui-border);">
                    <img src="{{ asset('images/public/phase-2-prototyper.jpg') }}?v={{ filemtime(public_path('images/public/phase-2-prototyper.jpg')) }}"
                         alt="Phase 2 Apprendre (Prototyper) — Atelier de Prototypage"
                         loading="lazy"
                         class="h-full w-full object-cover">
                    <span class="absolute left-3 top-3 rounded-full px-3 py-1 text-xs font-semibold text-white shadow-sm"
                          style="background-color: var(--aui-brand);">
                        Phase 2 · Apprendre (Prototyper)
                    </span>
                </div>
                <div class="flex flex-1 flex-col p-6">
                    <p class="text-xs font-semibold uppercase tracking-wide" style="color: var(--aui-brand);">
                        Atelier de Prototypage
                    </p>
                    <h3 class="mt-1 text-lg font-bold" style="color: var(--aui-text);">
                        Valider ses acquis sur un prototype
                    </h3>
                    <p class="mt-3 flex-1 text-sm leading-relaxed" style="color: var(--aui-text-secondary);">
                        L'apprenant construit seul un premier prototype concret avec les notions vues en tutoriels. Un passage en code en direct avec le formateur confirme qu'il maîtrise bien les bases avant de démarrer le projet final.
                    </p>
                </div>
            </article>

            {{-- Phase 3 · Réaliser — Atelier Projet Fil Rouge --}}
            <article class="aui-card flex flex-col overflow-hidden transition hover:-translate-y-0.5">
                <div class="relative aspect-video w-full overflow-hidden border-b"
                     style="background-color: var(--aui-surface-subtle); border-color: var(--aui-border);">
                    <img src="{{ asset('images/public/phase-3-realiser.jpg') }}?v={{ filemtime(public_path('images/public/phase-3-realiser.jpg')) }}"
                         alt="Phase 3 Réaliser — Atelier Projet Fil Rouge"
                         loading="lazy"
                         class="h-full w-full object-cover">
                    <span class="absolute left-3 top-3 rounded-full px-3 py-1 text-xs font-semibold text-white shadow-sm"
                          style="background-color: var(--aui-brand);">
                        Phase 3 · Réaliser
                    </span>
                </div>
                <div class="flex flex-1 flex-col p-6">
                    <p class="text-xs font-semibold uppercase tracking-wide" style="color: var(--aui-brand);">
                        Atelier Projet Fil Rouge
                    </p>
                    <h3 class="mt-1 text-lg font-bold" style="color: var(--aui-text);">
                        Construire et présenter son projet
                    </h3>
                    <p class="mt-3 flex-1 text-sm leading-relaxed" style="color: var(--aui-text-secondary);">
                        L'apprenant développe son Projet Fil Rouge complet, dépose son travail et le présente devant son formateur. Les critères, les notes et les commentaires restent clairs et accessibles à chaque étape.
                    </p>
                </div>
            </article>
        </div>
    </section>

    {{-- =======================================================================
         SECTION 3 — Ce qu'apporte Active LMS pour Solicode Tanger (#pourquoi-active-lms)
         4 acteurs opérationnels + note discrète confort développeur (Thème Sombre)
         ======================================================================= --}}
    <section id="pourquoi-active-lms" class="border-t"
             style="background-color: var(--aui-surface); border-color: var(--aui-border);">
        <div class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8 lg:py-20">
            <div class="mx-auto max-w-3xl text-center space-y-3">
                <span class="aui-badge aui-badge-indigo">Pourquoi Active LMS</span>
                <h2 class="text-2xl font-bold tracking-tight sm:text-3xl" style="color: var(--aui-text);">
                    Ce qu'apporte Active LMS pour Solicode Tanger
                </h2>
                <p class="text-base leading-relaxed" style="color: var(--aui-text-secondary);">
                    Déployée sous le nom <strong style="color: var(--aui-text);">SoliLMS</strong> à Solicode Tanger, la plateforme <strong style="color: var(--aui-text);">Active LMS</strong> lève chaque jour les freins rencontrés sur le terrain par les équipes et les apprenants.
                </p>
            </div>

            {{-- Grille 2 x 2 des 4 acteurs opérationnels --}}
            <div class="mt-12 grid grid-cols-1 gap-6 md:grid-cols-2">
                {{-- 1. Formateur --}}
                <div class="aui-card flex flex-col p-6 space-y-4">
                    <div class="flex items-center gap-3">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-sm"
                              style="background-color: var(--aui-success-soft); color: var(--aui-success);">
                            <i class="fas fa-chalkboard-teacher"></i>
                        </span>
                        <div>
                            <span class="text-xs font-semibold uppercase tracking-wide" style="color: var(--aui-text-muted);">
                                Formateur
                            </span>
                            <h3 class="text-base font-bold" style="color: var(--aui-text);">
                                Gagner du temps pour mieux accompagner
                            </h3>
                        </div>
                    </div>

                    <div class="rounded-lg border p-3.5 text-sm leading-relaxed"
                         style="background-color: var(--aui-surface-subtle); border-color: var(--aui-border); color: var(--aui-text-secondary);">
                        <span class="mb-1 block text-xs font-semibold uppercase tracking-wide" style="color: var(--aui-text-muted);">
                            Le défi sur le terrain
                        </span>
                        Dans une classe nombreuse, chacun avance à son propre rythme. Il est difficile de repérer vite les apprenants bloqués sans presser les autres, tout en perdant du temps à réécrire les mêmes commentaires et à ressaisir les présences.
                    </div>

                    <div class="rounded-lg border p-3.5 text-sm leading-relaxed"
                         style="background-color: var(--aui-brand-soft); border-color: var(--aui-brand-border); color: var(--aui-text);">
                        <span class="mb-1 block text-xs font-semibold uppercase tracking-wide" style="color: var(--aui-brand);">
                            Avec Active LMS
                        </span>
                        Le formateur voit tout de suite qui a besoin d'aide, lance l'entraide entre apprenants au bon moment, propose des exercices bonus aux plus rapides et réutilise ses retours en un clic.
                    </div>
                </div>

                {{-- 2. Apprenant --}}
                <div class="aui-card flex flex-col p-6 space-y-4">
                    <div class="flex items-center gap-3">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-sm"
                              style="background-color: var(--aui-brand-soft); color: var(--aui-brand);">
                            <i class="fas fa-user-graduate"></i>
                        </span>
                        <div>
                            <span class="text-xs font-semibold uppercase tracking-wide" style="color: var(--aui-text-muted);">
                                Apprenant
                            </span>
                            <h3 class="text-base font-bold" style="color: var(--aui-text);">
                                Savoir où l'on va et progresser sereinement
                            </h3>
                        </div>
                    </div>

                    <div class="rounded-lg border p-3.5 text-sm leading-relaxed"
                         style="background-color: var(--aui-surface-subtle); border-color: var(--aui-border); color: var(--aui-text-secondary);">
                        <span class="mb-1 block text-xs font-semibold uppercase tracking-wide" style="color: var(--aui-text-muted);">
                            Le défi sur le terrain
                        </span>
                        Sans repères simples sur quoi apprendre, comment préparer les évaluations et à quelles dates, un apprenant peut vite se sentir perdu ou stressé avant de présenter son code.
                    </div>

                    <div class="rounded-lg border p-3.5 text-sm leading-relaxed"
                         style="background-color: var(--aui-brand-soft); border-color: var(--aui-brand-border); color: var(--aui-text);">
                        <span class="mb-1 block text-xs font-semibold uppercase tracking-wide" style="color: var(--aui-brand);">
                            Avec Active LMS
                        </span>
                        Chaque apprenant voit clairement son parcours (<strong>Programmer</strong>, <strong>Structurer</strong>, <strong>Professionnaliser</strong>), ses tutoriels avec aide IA encadrée, un bouton libre « Besoin d'aide », son calendrier d'évaluation et le détail transparent de ses notes.
                    </div>
                </div>

                {{-- 3. Responsable de Formation --}}
                <div class="aui-card flex flex-col p-6 space-y-4">
                    <div class="flex items-center gap-3">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-sm"
                              style="background-color: var(--aui-warning-soft); color: var(--aui-warning);">
                            <i class="fas fa-chart-line"></i>
                        </span>
                        <div>
                            <span class="text-xs font-semibold uppercase tracking-wide" style="color: var(--aui-text-muted);">
                                Responsable de Formation
                            </span>
                            <h3 class="text-base font-bold" style="color: var(--aui-text);">
                                Suivre l'avancement et fiabiliser les bilans
                            </h3>
                        </div>
                    </div>

                    <div class="rounded-lg border p-3.5 text-sm leading-relaxed"
                         style="background-color: var(--aui-surface-subtle); border-color: var(--aui-border); color: var(--aui-text-secondary);">
                        <span class="mb-1 block text-xs font-semibold uppercase tracking-wide" style="color: var(--aui-text-muted);">
                            Le défi sur le terrain
                        </span>
                        S'assurer que tous les groupes avancent bien sur le programme, que chaque apprenant travaille activement et maîtrise vraiment son code (au-delà de l'IA), puis préparer les relevés finaux sans tout compiler à la main.
                    </div>

                    <div class="rounded-lg border p-3.5 text-sm leading-relaxed"
                         style="background-color: var(--aui-brand-soft); border-color: var(--aui-brand-border); color: var(--aui-text);">
                        <span class="mb-1 block text-xs font-semibold uppercase tracking-wide" style="color: var(--aui-brand);">
                            Avec Active LMS
                        </span>
                        Un tableau de bord clair montre la progression par filière et par groupe, les validations réelles en code en direct et prépare automatiquement les bilans de notes.
                    </div>
                </div>

                {{-- 4. Surveillant Général --}}
                <div class="aui-card flex flex-col p-6 space-y-4">
                    <div class="flex items-center gap-3">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-sm"
                              style="background-color: var(--aui-info-soft); color: var(--aui-info);">
                            <i class="fas fa-clipboard-check"></i>
                        </span>
                        <div>
                            <span class="text-xs font-semibold uppercase tracking-wide" style="color: var(--aui-text-muted);">
                                Surveillant Général
                            </span>
                            <h3 class="text-base font-bold" style="color: var(--aui-text);">
                                Suivre les présences sans double saisie
                            </h3>
                        </div>
                    </div>

                    <div class="rounded-lg border p-3.5 text-sm leading-relaxed"
                         style="background-color: var(--aui-surface-subtle); border-color: var(--aui-border); color: var(--aui-text-secondary);">
                        <span class="mb-1 block text-xs font-semibold uppercase tracking-wide" style="color: var(--aui-text-muted);">
                            Le défi sur le terrain
                        </span>
                        Recopier les absences d'un outil à l'autre ou retrouver des séances restées ouvertes fait perdre du temps et expose aux oublis.
                    </div>

                    <div class="rounded-lg border p-3.5 text-sm leading-relaxed"
                         style="background-color: var(--aui-brand-soft); border-color: var(--aui-brand-border); color: var(--aui-text);">
                        <span class="mb-1 block text-xs font-semibold uppercase tracking-wide" style="color: var(--aui-brand);">
                            Avec Active LMS
                        </span>
                        Les présences et les absences de chaque groupe sont visibles en temps réel au même endroit, avec la possibilité de fermer facilement les séances oubliées.
                    </div>
                </div>
            </div>

            {{-- Note discrète confort développeur (Thème Sombre & guides intégrés) --}}
            <div class="mt-8 flex flex-col items-start justify-between gap-4 rounded-xl border px-5 py-4 sm:flex-row sm:items-center"
                 style="background-color: var(--aui-surface-subtle); border-color: var(--aui-border);">
                <div class="flex items-start gap-3">
                    <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-xs"
                          style="background-color: var(--aui-brand-soft); color: var(--aui-brand);">
                        <i class="fas fa-moon"></i>
                    </span>
                    <p class="text-sm leading-relaxed" style="color: var(--aui-text-secondary);">
                        <strong style="color: var(--aui-text);">Confort quotidien des développeurs :</strong>
                        pour réduire la fatigue visuelle pendant les longues séances de code, <strong style="color: var(--aui-text);">Active LMS</strong> inclut un <strong style="color: var(--aui-text);">Thème Sombre</strong> (en plus d'Indigo et Teal) ainsi que des guides pratiques intégrés pour chaque profil.
                    </p>
                </div>
                <button type="button"
                        @click="$store.activeUi.setTheme($store.activeUi.theme === 'dark' ? 'indigo' : 'dark')"
                        class="aui-btn aui-btn-secondary aui-btn-sm shrink-0">
                    <i class="fas text-xs" :class="$store.activeUi.theme === 'dark' ? 'fa-sun' : 'fa-moon'"></i>
                    <span x-text="$store.activeUi.theme === 'dark' ? 'Revenir au thème clair' : 'Tester le Thème Sombre'"></span>
                </button>
            </div>
        </div>
    </section>

    {{-- =======================================================================
         BANDEAU CTA FINAL
         ======================================================================= --}}
    <section class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
        <div class="aui-card flex flex-col items-start justify-between gap-6 p-8 sm:flex-row sm:items-center sm:p-10"
             style="background-color: var(--aui-brand-soft); border-color: var(--aui-brand-border);">
            <div class="space-y-1.5">
                <h2 class="text-xl font-bold tracking-tight sm:text-2xl" style="color: var(--aui-text);">
                    Accédez à votre espace SoliLMS
                </h2>
                <p class="text-sm sm:text-base" style="color: var(--aui-text-secondary);">
                    Connectez-vous pour retrouver votre tableau de bord, vos projets et votre suivi personnalisé.
                </p>
            </div>
            <a href="{{ url('/admin') }}" class="aui-btn aui-btn-primary shrink-0 px-6 py-3 text-sm font-semibold">
                <span>Accéder à SoliLMS</span>
                <i class="fas fa-arrow-right text-xs"></i>
            </a>
        </div>
    </section>
@endsection
