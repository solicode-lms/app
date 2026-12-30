@props([
    'title' => null,
    'subtitle' => null,
    'icon' => null,
    'padded' => true,
])

<div {{ $attributes->merge(['class' => 'aui-card']) }}>
    @if ($title || isset($header) || isset($actions))
        <div class="aui-card-header">
            <div class="min-w-0 flex-1">
                @isset($header)
                    {{ $header }}
                @else
                    <div class="flex items-center gap-2">
                        @if ($icon)
                            <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-md text-xs"
                                  style="background-color: var(--aui-brand-soft); color: var(--aui-brand-soft-text);">
                                <i class="{{ $icon }}"></i>
                            </span>
                        @endif
                        <div class="min-w-0">
                            <h3 class="whitespace-normal break-words text-sm font-semibold leading-snug" style="color: var(--aui-text);">{{ $title }}</h3>
                            @if ($subtitle)
                                <p class="whitespace-normal break-words text-xs leading-snug" style="color: var(--aui-text-muted);">{{ $subtitle }}</p>
                            @endif
                        </div>
                    </div>
                @endisset
            </div>

            @isset($actions)
                <div class="flex shrink-0 items-center gap-2">
                    {{ $actions }}
                </div>
            @endisset
        </div>
    @endif

    <div @class(['aui-card-body' => $padded])>
        {{ $slot }}
    </div>

    @isset($footer)
        <div class="aui-card-footer">
            {{ $footer }}
        </div>
    @endisset
</div>
