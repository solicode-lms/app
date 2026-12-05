<div class="small-box mb-0" style="background-color: {{ $bgColor }}; color: {{ $textColor }};">
    <div class="inner">
        <h3>
            {{ $payload['count'] ?? 0 }}
            @if(isset($payload['total']))
                <small class="font-weight-normal" style="opacity: 0.85;">/ {{ $payload['total'] }}</small>
            @endif
        </h3>
        <p class="font-weight-bold mb-1">{{ $title }}</p>
        @if(!empty($subtitle))
            <p class="small mb-0" style="opacity: 0.9;">{{ $subtitle }}</p>
        @endif
    </div>
    <div class="icon">
        <i class="{{ str_contains($icon, 'fa-') && !str_contains($icon, 'fas ') && !str_contains($icon, 'far ') ? 'fas ' . $icon : $icon }}"></i>
    </div>
    @if(!empty($payload['link']))
        <a href="{{ $payload['link'] }}" class="small-box-footer" style="color: {{ $textColor }};">
            {{ __('Voir les détails') }} <i class="fas fa-arrow-circle-right ml-1"></i>
        </a>
    @endif
</div>
