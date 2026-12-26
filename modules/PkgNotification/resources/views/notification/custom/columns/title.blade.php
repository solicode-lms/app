<div class="flex items-center gap-2">
    <span class="h-2 w-2 shrink-0 rounded-full"
          :style="item.is_read ? { backgroundColor: 'var(--aui-border-strong)' } : { backgroundColor: 'var(--aui-brand)' }"
          :title="item.is_read ? '{{ __('Lue') }}' : '{{ __('Non lue') }}'"></span>
    <span class="font-medium"
          :style="item.is_read ? { color: 'var(--aui-text-secondary)' } : { color: 'var(--aui-text)' }"
          x-text="item.title || '—'"></span>
</div>
