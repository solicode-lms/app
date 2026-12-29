<div class="w-full space-y-2 text-xs">
    <div class="flex items-center justify-between border-b pb-2" style="border-color: var(--aui-border);">
        <span class="font-semibold" style="color: var(--aui-text);">
            {{ $unreadNotificationCount ?? 0 }} {{ __('Notification(s) non lue(s)') }}
        </span>
        @if (!empty($soundState['muted_by_trainer']))
            <span class="aui-badge aui-badge-amber">
                <i class="fas fa-volume-mute mr-1"></i>
                {{ __('Muet par formateur :name', ['name' => $soundState['trainer_name'] ?? 'Formateur']) }}
            </span>
        @endif
    </div>

    <div class="divide-y" style="border-color: var(--aui-border);">
        @forelse ($notifications ?? [] as $notification)
            <a href="{{ $notification->data['lien'] ?? route('notifications.index') }}"
               class="block py-2 transition hover:bg-[var(--aui-surface-subtle)]">
                <div class="flex items-center justify-between gap-2">
                    <span class="font-medium" style="color: var(--aui-text);">{{ $notification->title }}</span>
                    @if (!empty($notification->is_sound_alert) || ($notification->priority ?? 'normal') === 'high')
                        <span class="aui-badge aui-badge-warning px-1.5 py-0 text-[10px]">{{ __('Prioritaire') }}</span>
                    @endif
                </div>
                <div class="mt-0.5 text-[11px]" style="color: var(--aui-text-muted);">
                    {{ $notification->created_at?->diffForHumans() }}
                </div>
            </a>
        @empty
            <p class="py-4 text-center" style="color: var(--aui-text-muted);">
                {{ __('Aucune notification') }}
            </p>
        @endforelse
    </div>

    <div class="border-t pt-2 text-center" style="border-color: var(--aui-border);">
        <a href="{{ route('notifications.index') }}" class="font-medium hover:underline" style="color: var(--aui-brand);">
            {{ __('Voir toutes les notifications') }}
        </a>
    </div>
</div>
