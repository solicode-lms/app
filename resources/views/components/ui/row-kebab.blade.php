@props([
    'label' => __('Plus d’actions'),
])

<div class="relative inline-flex"
     data-aui-row-kebab
     x-data="{
         open: false,
         hasItems: true,
         menuStyle: '',
         _scrollHandler: null,
         init() {
             this.$nextTick(() => this.refreshHasItems());
         },
         refreshHasItems() {
             const menu = this.$refs.menu;
             if (!menu) return;
             const actionCount = menu.querySelectorAll('a, button').length;
             this.hasItems = actionCount > 0;
         },
         toggle() {
             if (this.open) {
                 this.close();
                 return;
             }
             this.refreshHasItems();
             if (!this.hasItems) return;
             this.open = true;
             this.$nextTick(() => {
                 this.positionMenu();
                 this.bindScrollClose();
             });
         },
         positionMenu() {
             const trigger = this.$refs.trigger;
             const menu = this.$refs.menu;
             if (!trigger || !menu) return;
             const rect = trigger.getBoundingClientRect();
             const menuRect = menu.getBoundingClientRect();
             const menuWidth = menuRect.width || 210;
             const menuHeight = menuRect.height || 160;
             const margin = 8;

             let left = rect.right - menuWidth;
             if (left < margin) {
                 left = Math.min(rect.left, window.innerWidth - menuWidth - margin);
             }
             left = Math.max(margin, Math.min(left, window.innerWidth - menuWidth - margin));

             const spaceBelow = window.innerHeight - rect.bottom - margin;
             const top = (spaceBelow >= menuHeight || rect.top < menuHeight + margin)
                 ? Math.min(rect.bottom + 4, window.innerHeight - menuHeight - margin)
                 : Math.max(margin, rect.top - menuHeight - 4);

             this.menuStyle = `top: ${Math.round(top)}px; left: ${Math.round(left)}px;`;
         },
         bindScrollClose() {
             this.unbindScrollClose();
             this._scrollHandler = () => this.close();
             window.addEventListener('scroll', this._scrollHandler, true);
             window.addEventListener('resize', this._scrollHandler, { passive: true });
         },
         unbindScrollClose() {
             if (!this._scrollHandler) return;
             window.removeEventListener('scroll', this._scrollHandler, true);
             window.removeEventListener('resize', this._scrollHandler);
             this._scrollHandler = null;
         },
         close() {
             this.open = false;
             this.unbindScrollClose();
         },
         destroy() {
             this.unbindScrollClose();
         }
     }"
     @keydown.escape.window="if (open) close()"
     x-show="hasItems">
    <button type="button"
            x-ref="trigger"
            class="aui-kebab-trigger"
            :aria-expanded="open ? 'true' : 'false'"
            aria-haspopup="menu"
            title="{{ $label }}"
            aria-label="{{ $label }}"
            @click.stop="toggle()">
        <i class="fas fa-ellipsis-v text-xs"></i>
    </button>

    <template x-teleport="body">
        <div x-ref="menu"
             x-show="open"
             x-cloak
             x-transition.opacity.duration.100ms
             @click.outside="close()"
             role="menu"
             class="aui-kebab-menu"
             :style="menuStyle">
            {{ $slot }}
        </div>
    </template>
</div>
