@props([
    'name',
    'title',
    'subtitle' => null,
    'icon' => 'package',
    'iconColor' => '#2563EB',
    'maxWidth' => 'w-full md:w-[70vw] lg:w-[44vw] lg:min-w-[540px]',
    'initiallyOpen' => false,
])

<div
    x-data="spSideDrawer({ name: @js($name), initiallyOpen: @js((bool) $initiallyOpen) })"
    x-init="init()"
    x-on:open-drawer.window="if ($event.detail === name || $event.detail?.name === name) openDrawer()"
    x-on:close-drawer.window="if (!$event.detail || $event.detail === name || $event.detail?.name === name) closeDrawer()"
    x-on:keydown.escape.window="if (open) closeDrawer()"
    x-show="open"
    x-cloak
    class="fixed inset-x-0 top-16 bottom-0 z-[45] lg:z-30 flex justify-end overflow-hidden"
    role="dialog"
    aria-modal="true"
    aria-labelledby="drawer-title-{{ $name }}"
>
    {{-- Arrière-plan assombri laissant la page précédente visible --}}
    <div
        x-show="open"
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        @click="closeDrawer()"
        class="absolute inset-0 bg-slate-900/50 backdrop-blur-[1px]"
    ></div>

    {{-- Panneau latéral coulissant depuis la droite --}}
    <div
        x-show="open"
        x-transition:enter="transform transition ease-out duration-300"
        x-transition:enter-start="translate-x-full"
        x-transition:enter-end="translate-x-0"
        x-transition:leave="transform transition ease-in duration-200"
        x-transition:leave-start="translate-x-0"
        x-transition:leave-end="translate-x-full"
        @click.stop
        class="relative {{ $maxWidth }} h-full bg-white shadow-2xl border-l border-slate-200 flex flex-col pb-[env(safe-area-inset-bottom)]"
    >
        {{-- En-tête fixe --}}
        <div class="shrink-0 px-5 sm:px-6 py-4 border-b border-slate-200 bg-white flex items-center justify-between gap-3">
            <div class="flex items-center gap-3.5 min-w-0">
                <div class="w-11 h-11 rounded-full flex items-center justify-center text-white shrink-0 shadow-sm"
                     style="background-color: {{ $iconColor }};">
                    <x-icon :name="$icon" class="w-5 h-5" />
                </div>
                <div class="min-w-0">
                    <h2 id="drawer-title-{{ $name }}" class="text-xl font-extrabold text-[#14213D] truncate leading-tight">
                        {{ $title }}
                    </h2>
                    @if ($subtitle)
                        <p class="text-xs text-slate-500 mt-0.5 truncate">{{ $subtitle }}</p>
                    @endif
                </div>
            </div>

            <button
                type="button"
                @click="closeDrawer()"
                aria-label="Fermer le panneau"
                class="w-9 h-9 rounded-xl inline-flex items-center justify-center text-slate-500 hover:text-slate-800 hover:bg-slate-100 transition shrink-0"
            >
                <x-icon name="x" class="w-5 h-5" />
            </button>
        </div>

        {{-- Corps + pied de page fournis par le formulaire enfant --}}
        <div class="flex-1 flex flex-col min-h-0">
            {{ $slot }}
        </div>
    </div>
</div>

@once
    <script>
        function spSideDrawer(cfg) {
            return {
                name: cfg.name,
                open: false,

                init() {
                    if (cfg.initiallyOpen) {
                        this.$nextTick(() => this.openDrawer());
                    }
                },

                openDrawer() {
                    if (this.open) return;
                    this.open = true;
                    window.__spDrawerOpenCount = (window.__spDrawerOpenCount || 0) + 1;
                    window.__spDrawerOpen = true;
                    document.body.style.overflow = 'hidden';
                    this.$nextTick(() => {
                        const firstInput = this.$el.querySelector('input:not([type="hidden"]), select, textarea');
                        if (firstInput && typeof firstInput.focus === 'function') {
                            firstInput.focus({ preventScroll: true });
                        }
                    });
                },

                closeDrawer() {
                    if (!this.open) return;
                    this.open = false;
                    window.__spDrawerOpenCount = Math.max(0, (window.__spDrawerOpenCount || 1) - 1);
                    window.__spDrawerOpen = window.__spDrawerOpenCount > 0;
                    if (!window.__spDrawerOpen) {
                        document.body.style.overflow = '';
                    }
                    window.dispatchEvent(new CustomEvent('drawer-closed', { detail: this.name }));
                },
            };
        }
    </script>
@endonce
