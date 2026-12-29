@auth
    @php
        $notifUser = \Illuminate\Support\Facades\Auth::user();
        $initialFeed = [
            'changed' => true,
            'v' => '',
            'items' => [],
            'unread_count' => 0,
            'latest_unread_id' => 0,
            'sound_state' => [
                'user_mode' => 'all',
                'effective_mode' => 'all',
                'sound_volume' => 100,
                'user_muted' => false,
                'muted_by_trainer' => false,
                'effective_muted' => false,
                'trainer_name' => null,
                'groupe_label' => null,
                'muted_at_human' => null,
            ],
        ];

        if ($notifUser instanceof \Modules\PkgAutorisation\Models\User
            && \Illuminate\Support\Facades\Schema::hasTable('notifications')) {
            try {
                $initialFeed = app(\Modules\PkgNotification\Services\NotificationService::class)
                    ->getTopbarFeedForUser($notifUser, 8);
            } catch (\Throwable) {
                // Ne jamais bloquer le rendu de la topbar si PkgNotification est indisponible.
            }
        }

        $notifJsConfig = [
            'userId' => $notifUser?->id ?? 0,
            'feedUrl' => app('router')->has('notifications.getUserNotifications')
                ? route('notifications.getUserNotifications')
                : '',
            'markAsReadUrlTemplate' => app('router')->has('notifications.markAsRead')
                ? route('notifications.markAsRead', ['id' => ':id'])
                : '',
            'markAllUrl' => app('router')->has('notifications.markAllAsRead')
                ? route('notifications.markAllAsRead')
                : '',
            'soundPreferenceUrl' => app('router')->has('notifications.soundPreference')
                ? route('notifications.soundPreference')
                : '',
            'notificationIconUrl' => asset('images/logo.png'),
            'pollIntervalMs' => 20000,
            'backgroundPollIntervalMs' => 30000,
            'initialFeedVersion' => $initialFeed['v'] ?? '',
            'initialItems' => $initialFeed['items'],
            'initialUnreadCount' => $initialFeed['unread_count'],
            'initialLatestUnreadId' => $initialFeed['latest_unread_id'],
            'initialSoundState' => $initialFeed['sound_state'],
        ];
    @endphp

    <div class="relative inline-flex items-center gap-1"
         data-aui-topbar-notifications
         x-data='auiTopbarNotifications(@json($notifJsConfig))'
         @keydown.escape.window="open = false"
         @click.outside="open = false">

        {{-- Indicateur d'état sonore : pilule verrouillée si muté par le formateur, sinon bascule rapide 1 clic --}}
        <template x-if="soundState.muted_by_trainer">
            <button type="button"
                    @click="toggleOpen()"
                    data-aui-trainer-mute-badge
                    class="inline-flex items-center gap-1.5 rounded-full border px-2 py-1 text-[11px] font-medium transition"
                    style="background-color: var(--aui-status-amber-soft); border-color: var(--aui-status-amber-border); color: var(--aui-status-amber-text);"
                    :title="soundState.trainer_name
                        ? `Son coupé par votre formateur (${soundState.trainer_name}${soundState.groupe_label ? ' · ' + soundState.groupe_label : ''})`
                        : 'Son coupé par votre formateur'"
                    :aria-label="soundState.trainer_name
                        ? `Son coupé par votre formateur (${soundState.trainer_name})`
                        : 'Son coupé par votre formateur'">
                <i class="fas fa-volume-mute text-[11px]"></i>
                <span class="hidden md:inline">{{ __('Muet · Formateur') }}</span>
            </button>
        </template>

        <template x-if="!soundState.muted_by_trainer">
            <button type="button"
                    @click="quickToggleMute()"
                    :disabled="savingSound"
                    data-aui-sound-toggle
                    class="aui-btn aui-btn-ghost aui-btn-icon-sm relative aui-tooltip"
                    :data-aui-tooltip="soundState.user_mode === 'muted'
                        ? '{{ __('Son coupé — cliquer pour réactiver') }}'
                        : (soundState.user_mode === 'priority_only'
                            ? '{{ __('Son : prioritaires uniquement — cliquer pour couper') }}'
                            : '{{ __('Son activé — cliquer pour couper') }}')"
                    :aria-label="soundState.user_mode === 'muted'
                        ? '{{ __('Réactiver le son des notifications') }}'
                        : '{{ __('Couper le son des notifications') }}'">
                <i class="fas text-xs"
                   :class="soundState.user_mode === 'muted'
                       ? 'fa-volume-mute'
                       : (soundState.user_mode === 'priority_only' ? 'fa-volume-down' : 'fa-volume-up')"
                   :style="soundState.user_mode === 'muted'
                       ? 'color: var(--aui-text-muted);'
                       : (soundState.user_mode === 'priority_only' ? 'color: var(--aui-status-warning);' : 'color: var(--aui-brand);')"></i>
                <span x-show="soundState.user_mode === 'priority_only'"
                      x-cloak
                      class="absolute -bottom-0.5 -right-0.5 rounded px-0.5 text-[8px] font-bold leading-none"
                      style="background-color: var(--aui-status-warning-soft); color: var(--aui-status-warning-text);">P</span>
                <span x-show="audioBlocked && !soundState.effective_muted"
                      x-cloak
                      title="{{ __('Son bloqué par le navigateur — cliquez pour activer') }}"
                      class="absolute -top-0.5 -right-0.5 h-2 w-2 rounded-full ring-2 ring-white"
                      style="background-color: var(--aui-status-warning);"></span>
            </button>
        </template>

        {{-- Bouton Cloche Notifications --}}
        <button type="button"
                @click="toggleOpen()"
                data-aui-notifications-trigger
                class="aui-btn aui-btn-ghost aui-btn-icon relative aui-tooltip"
                aria-label="{{ __('Notifications') }}"
                data-aui-tooltip="{{ __('Notifications') }}"
                :aria-expanded="open ? 'true' : 'false'">
            <i class="far fa-bell"></i>
            <span x-show="unreadCount > 0"
                  x-cloak
                  x-text="unreadCount > 99 ? '99+' : unreadCount"
                  data-aui-notifications-badge
                  class="aui-tabular absolute -right-0.5 -top-0.5 inline-flex min-w-[1.1rem] items-center justify-center rounded-full px-1 py-0.2 text-[10px] font-bold leading-tight text-white"
                  style="background-color: var(--aui-status-danger);"></span>
        </button>

        {{-- Invitation discrète (uniquement si permission bureau pas encore choisie) --}}
        <div x-show="showDesktopPrompt"
             x-cloak
             x-transition.opacity.duration.150ms
             data-aui-desktop-prompt
             class="fixed right-3 top-14 flex w-[calc(100vw-1.5rem)] max-w-xs items-start gap-2 rounded-xl border px-3 py-2.5 text-xs sm:absolute sm:right-0 sm:top-full sm:mt-1.5 sm:w-80"
             style="z-index: calc(var(--aui-z-dropdown) + 9); background-color: var(--aui-surface); border-color: var(--aui-brand-soft-border); box-shadow: var(--aui-shadow-md);">
            <i class="fas fa-bell mt-0.5 shrink-0 text-xs" style="color: var(--aui-brand);"></i>
            <div class="min-w-0 flex-1 space-y-1.5">
                <p class="leading-snug" style="color: var(--aui-text);">
                    {{ __('Activez les alertes bureau pour voir et entendre vos notifications même dans VS Code.') }}
                </p>
                <div class="flex items-center gap-2">
                    <button type="button"
                            @click="requestDesktopNotifications()"
                            data-aui-desktop-prompt-accept
                            class="aui-btn aui-btn-primary aui-btn-xs">
                        <i class="fas fa-check text-[10px]"></i>
                        <span>{{ __('Activer') }}</span>
                    </button>
                    <button type="button"
                            @click="dismissDesktopPrompt()"
                            class="text-[11px] font-medium hover:underline"
                            style="color: var(--aui-text-muted);">
                        {{ __('Plus tard') }}
                    </button>
                </div>
            </div>
            <button type="button"
                    @click="dismissDesktopPrompt()"
                    class="shrink-0 rounded p-0.5 opacity-60 hover:opacity-100"
                    aria-label="{{ __('Fermer') }}">
                <i class="fas fa-times text-[11px]"></i>
            </button>
        </div>

        {{-- Panneau déroulant Notifications ActiveUI --}}
        <div x-show="open"
             x-cloak
             x-transition:enter="transition ease-out duration-120"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100"
             x-transition:leave="transition ease-in duration-90"
             x-transition:leave-start="opacity-100 scale-100"
             x-transition:leave-end="opacity-0 scale-95"
             data-aui-notifications-dropdown
             class="fixed right-3 top-14 w-[calc(100vw-1.5rem)] max-w-sm overflow-hidden rounded-xl border sm:absolute sm:right-0 sm:top-full sm:mt-1.5 sm:w-96"
             style="z-index: calc(var(--aui-z-dropdown) + 10); background-color: var(--aui-surface); border-color: var(--aui-border); box-shadow: var(--aui-shadow-lg);">

            {{-- En-tête --}}
            <div class="flex items-center justify-between gap-2 border-b px-4 py-2.5"
                 style="background-color: var(--aui-surface-subtle); border-color: var(--aui-border);">
                <div class="flex items-center gap-2">
                    <span class="text-xs font-semibold" style="color: var(--aui-text);">{{ __('Notifications') }}</span>
                    <span x-show="unreadCount > 0"
                          x-cloak
                          x-text="unreadCount"
                          class="aui-badge aui-badge-brand aui-tabular px-1.5 py-0 text-[10px]"></span>
                </div>

                <button type="button"
                        x-show="unreadCount > 0"
                        x-cloak
                        @click="markAllAsRead()"
                        :disabled="markingAll"
                        class="text-[11px] font-medium transition hover:underline"
                        style="color: var(--aui-brand);">
                    <i class="fas fa-check-double mr-1 text-[10px]"></i>{{ __('Tout marquer comme lu') }}
                </button>
            </div>

            {{-- Bandeau état sonore : Verrou Formateur ou Contrôle 3 modes --}}
            <div class="border-b px-3.5 py-2.5" style="border-color: var(--aui-border);">
                <template x-if="soundState.muted_by_trainer">
                    <div data-aui-trainer-mute-banner
                         class="flex items-start gap-2.5 rounded-lg border px-3 py-2 text-xs"
                         style="background-color: var(--aui-status-amber-soft); border-color: var(--aui-status-amber-border); color: var(--aui-status-amber-text);">
                        <i class="fas fa-volume-mute mt-0.5 shrink-0"></i>
                        <div class="min-w-0 space-y-0.5">
                            <p class="font-semibold">
                                {{ __('Son coupé par votre formateur') }}
                                <span x-show="soundState.trainer_name"
                                      x-text="soundState.groupe_label ? `(${soundState.trainer_name} · ${soundState.groupe_label})` : `(${soundState.trainer_name})`"></span>
                            </p>
                            <p class="text-[11px] opacity-90">
                                {{ __('Le réglage sonore personnel est verrouillé tant que le silence groupe est actif.') }}
                            </p>
                        </div>
                    </div>
                </template>

                <template x-if="!soundState.muted_by_trainer">
                    <div class="space-y-2">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="text-[11px] font-medium" style="color: var(--aui-text-secondary);">
                                <i class="fas fa-music mr-1 text-[10px]" style="color: var(--aui-brand);"></i>{{ __('Son :') }}
                            </span>

                            <div class="flex items-center gap-1.5">
                                <div class="aui-segmented" role="group" aria-label="{{ __('Mode sonore des notifications') }}">
                                    <button type="button"
                                            @click="setSoundMode('all')"
                                            :disabled="savingSound"
                                            class="aui-segmented-btn px-2 py-0.5 text-[11px]"
                                            :class="{ 'is-active': soundState.user_mode === 'all' }"
                                            title="{{ __('Jouer un son pour toutes les notifications') }}">
                                        {{ __('Tous') }}
                                    </button>
                                    <button type="button"
                                            @click="setSoundMode('priority_only')"
                                            :disabled="savingSound"
                                            class="aui-segmented-btn px-2 py-0.5 text-[11px]"
                                            :class="{ 'is-active': soundState.user_mode === 'priority_only' }"
                                            title="{{ __('Couper les notifications normales et garder uniquement les prioritaires') }}">
                                        {{ __('Prioritaires') }}
                                    </button>
                                    <button type="button"
                                            @click="setSoundMode('muted')"
                                            :disabled="savingSound"
                                            class="aui-segmented-btn px-2 py-0.5 text-[11px]"
                                            :class="{ 'is-active': soundState.user_mode === 'muted' }"
                                            title="{{ __('Couper tous les sons de notification') }}">
                                        {{ __('Muet') }}
                                    </button>
                                </div>

                                <button type="button"
                                        @click="testSound()"
                                        x-show="!soundState.effective_muted && soundVolume > 0"
                                        class="aui-btn aui-btn-secondary aui-btn-xs px-2 py-0.5 text-[11px]"
                                        title="{{ __('Tester le son') }}">
                                    <i class="fas fa-play text-[9px]"></i>
                                </button>
                            </div>
                        </div>

                        {{-- Curseur de volume personnel (0 % à 100 %) --}}
                        <div class="flex items-center gap-2"
                             :class="{ 'opacity-55': soundState.user_mode === 'muted' }">
                            <label for="aui-notif-volume-range"
                                   class="flex shrink-0 items-center gap-1 text-[11px] font-medium"
                                   style="color: var(--aui-text-secondary);">
                                <i class="fas text-[11px]"
                                   :class="soundVolume <= 0 || soundState.user_mode === 'muted'
                                       ? 'fa-volume-off'
                                       : (soundVolume < 50 ? 'fa-volume-down' : 'fa-volume-up')"
                                   style="color: var(--aui-brand);"></i>
                                <span>{{ __('Volume') }}</span>
                            </label>
                            <input id="aui-notif-volume-range"
                                   type="range"
                                   min="0"
                                   max="100"
                                   step="5"
                                   x-model.number="soundVolume"
                                   @input="onVolumeInput()"
                                   @change="saveVolume()"
                                   :disabled="savingSound || soundState.user_mode === 'muted'"
                                   data-aui-sound-volume
                                   aria-label="{{ __('Volume du son des notifications') }}"
                                   class="aui-range flex-1" />
                            <span class="aui-tabular w-9 shrink-0 text-right text-[11px] font-semibold"
                                  style="color: var(--aui-text);"
                                  x-text="`${soundVolume}%`"></span>
                        </div>
                    </div>
                </template>

                {{-- Alertes bureau (navigateur inactif / VS Code) --}}
                <template x-if="desktopNotifSupported">
                    <div class="mt-2 flex items-center justify-between gap-2 border-t pt-2 text-[11px]"
                         style="border-color: var(--aui-border);">
                        <span style="color: var(--aui-text-secondary);">
                            <i class="fas fa-desktop mr-1 text-[10px]" style="color: var(--aui-brand);"></i>{{ __('Alertes bureau (VS Code)') }}
                        </span>

                        <template x-if="desktopPermission === 'denied'">
                            <span class="text-[10px]" style="color: var(--aui-status-warning-text);">
                                {{ __('Bloquées dans le navigateur') }}
                            </span>
                        </template>

                        <template x-if="desktopPermission !== 'denied'">
                            <button type="button"
                                    @click="toggleDesktopNotifications()"
                                    data-aui-desktop-toggle
                                    class="aui-btn aui-btn-xs"
                                    :class="desktopPermission === 'granted' && desktopNotifEnabled ? 'aui-btn-soft' : 'aui-btn-secondary'">
                                <i class="fas text-[9px]"
                                   :class="desktopPermission === 'granted' && desktopNotifEnabled ? 'fa-check' : 'fa-bell'"></i>
                                <span x-text="desktopPermission === 'granted'
                                    ? (desktopNotifEnabled ? '{{ __('Activées') }}' : '{{ __('Désactivées') }}')
                                    : '{{ __('Autoriser') }}'"></span>
                            </button>
                        </template>
                    </div>
                </template>

                <template x-if="audioBlocked && !soundState.effective_muted">
                    <button type="button"
                            @click="unlockAudio()"
                            data-aui-audio-unlock
                            class="mt-2 flex w-full items-center justify-between gap-2 rounded-lg border px-2.5 py-1.5 text-left text-[11px] font-medium transition"
                            style="background-color: var(--aui-status-amber-soft); border-color: var(--aui-status-amber-border); color: var(--aui-status-amber-text);">
                        <span>
                            <i class="fas fa-volume-up mr-1"></i>{{ __('Son en attente d’autorisation navigateur') }}
                        </span>
                        <span class="underline">{{ __('Activer') }}</span>
                    </button>
                </template>
            </div>

            {{-- Liste des notifications --}}
            <div class="max-h-80 divide-y overflow-y-auto" style="border-color: var(--aui-border);">
                <template x-if="loading && notifications.length === 0">
                    <div class="flex items-center justify-center gap-2 py-8 text-xs" style="color: var(--aui-text-muted);">
                        <span class="aui-spinner h-4 w-4"></span>
                        <span>{{ __('Chargement...') }}</span>
                    </div>
                </template>

                <template x-if="!loading && notifications.length === 0">
                    <div class="px-4 py-8 text-center">
                        <i class="far fa-bell-slash mb-2 text-xl" style="color: var(--aui-text-muted);"></i>
                        <p class="text-xs font-medium" style="color: var(--aui-text-secondary);">{{ __('Aucune notification') }}</p>
                        <p class="mt-0.5 text-[11px]" style="color: var(--aui-text-muted);">{{ __('Vous êtes à jour.') }}</p>
                    </div>
                </template>

                <template x-for="item in notifications" :key="'notif-' + item.id">
                    <div class="group flex items-start gap-2.5 px-4 py-2.5 transition-colors hover:bg-[var(--aui-surface-subtle)]"
                         :style="!item.is_read ? 'background-color: color-mix(in srgb, var(--aui-brand-soft) 45%, transparent);' : ''">
                        <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full"
                              :style="item.is_read ? 'background-color: var(--aui-border-strong);' : 'background-color: var(--aui-brand);'"></span>

                        <div class="min-w-0 flex-1 cursor-pointer" @click="markAsRead(item, Boolean(item.data_lien))">
                            <div class="flex items-center justify-between gap-2">
                                <p class="truncate text-xs"
                                   :class="item.is_read ? 'font-medium' : 'font-semibold'"
                                   style="color: var(--aui-text);"
                                   x-text="item.title"></p>
                                <span x-show="item.is_priority"
                                      x-cloak
                                      class="aui-badge aui-badge-warning shrink-0 px-1.5 py-0 text-[9px]">
                                    <i class="fas fa-bolt mr-0.5 text-[8px]"></i>{{ __('Prioritaire') }}
                                </span>
                            </div>

                            <p x-show="item.message_excerpt"
                               class="mt-0.5 line-clamp-2 text-[11px] leading-snug"
                               style="color: var(--aui-text-secondary);"
                               x-text="item.message_excerpt"></p>

                            <div class="mt-1 flex items-center gap-2 text-[10px]" style="color: var(--aui-text-muted);">
                                <span x-text="item.sent_at_human || ''"></span>
                                <span x-show="item.data_lien" style="color: var(--aui-brand);">
                                    <i class="fas fa-external-link-alt text-[9px]"></i> {{ __('Ouvrir') }}
                                </span>
                            </div>
                        </div>

                        <button type="button"
                                x-show="!item.is_read"
                                @click.stop="markAsRead(item, false)"
                                class="aui-btn aui-btn-ghost aui-btn-icon-sm shrink-0 opacity-60 hover:opacity-100"
                                title="{{ __('Marquer comme lue') }}"
                                aria-label="{{ __('Marquer comme lue') }}">
                            <i class="fas fa-check text-[10px]" style="color: var(--aui-brand);"></i>
                        </button>
                    </div>
                </template>
            </div>

            {{-- Pied de panneau --}}
            @if (app('router')->has('notifications.index'))
                <div class="border-t px-4 py-2 text-center"
                     style="background-color: var(--aui-surface-subtle); border-color: var(--aui-border);">
                    <a href="{{ route('notifications.index') }}"
                       class="inline-flex items-center gap-1.5 text-xs font-medium hover:underline"
                       style="color: var(--aui-brand);">
                        <span>{{ __('Voir toutes les notifications') }}</span>
                        <i class="fas fa-arrow-right text-[10px]"></i>
                    </a>
                </div>
            @endif
        </div>
    </div>
@endauth
