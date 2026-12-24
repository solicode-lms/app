@if(session()->has('impersonated_by_id'))
    <div class="alert alert-warning py-2 px-3 mb-0 rounded-0 border-bottom d-flex align-items-center justify-content-between small" role="alert">
        <div>
            <i class="fas fa-user-secret mr-2"></i>
            <strong>{{ __('Mode assistance Root actif') }}</strong>
            <span class="ml-1">
                — {{ __('Connecté en tant que :name (par :actor).', [
                    'name' => auth()->user()?->name ?? '',
                    'actor' => session('impersonated_by_name', 'Root'),
                ]) }}
            </span>
        </div>
        <span class="badge badge-dark">{{ __('Session temporaire') }}</span>
    </div>
@endif
