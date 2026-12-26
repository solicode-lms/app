@extends('PkgAutorisation::user._table')

@php
    $channel = $channel ?? 'user';
    $authUserId = (int) (auth()->id() ?? 0);
    $isCurrentRoot = (bool) auth()->user()?->hasRole('root');
@endphp

@section('user-actions-secondary')
    <template x-if="permissions.initPassword">
        <button type="button"
                title="{{ __('Initialiser le mot de passe') }}"
                class="aui-btn aui-btn-ghost aui-btn-icon-sm btn-action-secondary"
                @click.prevent="window.dispatchEvent(new CustomEvent('user:init-password', { detail: { user: item, channel: '{{ $channel }}' } }))">
            <i class="fas fa-unlock-alt"></i>
        </button>
    </template>

    @if($isCurrentRoot)
        <template x-if="permissions.impersonate && !item.is_root && Number(item.id) !== {{ $authUserId }}">
            <button type="button"
                    title="{{ __('Lien temporaire (20 s)') }}"
                    class="aui-btn aui-btn-ghost aui-btn-icon-sm btn-action-secondary"
                    style="color: var(--aui-status-warning-text);"
                    @click.prevent="window.dispatchEvent(new CustomEvent('user:open-impersonation', { detail: { user: item } }))">
                <i class="fas fa-user-secret"></i>
            </button>
        </template>
    @endif
@endsection
