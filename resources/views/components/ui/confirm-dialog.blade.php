{{--
    APX UI · Confirmation dialog. One per page (both layouts include it). It answers
    every `wire:confirm` ("Move X to the trash?") and `wire:confirm.prompt`
    ("…|delete": the person types the word first), and `await apxConfirm({ message })`
    in scripts. Never use the browser's confirm(), alert() or prompt().
--}}
<div x-data x-show="$store.confirm.open" x-cloak class="fixed inset-0 z-[80] grid place-items-center p-4"
     @keydown.escape.window="$store.confirm.open && $store.confirm.answer(false)"
     role="alertdialog" aria-modal="true" aria-labelledby="apx-confirm-title" aria-describedby="apx-confirm-body">
    <div x-show="$store.confirm.open" x-transition.opacity class="absolute inset-0 bg-black/50" @click="$store.confirm.answer(false)"></div>
    <form x-show="$store.confirm.open" x-trap.noscroll="$store.confirm.open" x-transition.scale.96 @submit.prevent="$store.confirm.answer(true)"
          class="relative w-full max-w-[460px] rounded border border-border bg-card shadow-2xl">
        <div class="flex gap-3.5 px-5 pt-5">
            <span class="grid size-10 flex-none place-items-center rounded-full" :class="$store.confirm.danger ? 'bg-destructive/10 text-destructive' : 'bg-card-head text-muted-foreground'" aria-hidden="true">
                <x-ui.icon name="triangle-alert" class="size-5" x-show="$store.confirm.danger" />
                <x-ui.icon name="circle-help" class="size-5" x-show="! $store.confirm.danger" />
            </span>
            <div class="min-w-0 flex-1 pt-1.5">
                <h2 id="apx-confirm-title" class="text-lg leading-snug font-bold [font-stretch:100%] tracking-normal" x-text="$store.confirm.title"></h2>
                <p id="apx-confirm-body" class="mt-1.5 text-[15px] whitespace-pre-line text-muted-foreground" x-text="$store.confirm.body" x-show="$store.confirm.body"></p>
                <template x-if="$store.confirm.expected">
                    <div class="mt-4">
                        <label for="apx-confirm-typed" class="text-sm font-semibold">{{ __('Type') }} <b class="font-mono" x-text="$store.confirm.expected"></b> {{ __('to confirm') }}</label>
                        <input id="apx-confirm-typed" x-model="$store.confirm.typed" autocomplete="off" spellcheck="false" autocapitalize="off"
                               class="mt-1.5 h-11 w-full rounded border border-input bg-card px-3 font-mono text-base shadow-inset focus:border-ring focus:outline-none focus:ring-3 focus:ring-ring/20">
                    </div>
                </template>
            </div>
        </div>
        <div class="mt-5 flex flex-wrap justify-end gap-2.5 rounded-b border-t border-border bg-card-head px-5 py-3">
            <x-ui.button variant="default" @click="$store.confirm.answer(false)">{{ __('Cancel') }}</x-ui.button>
            <button type="submit" :disabled="! $store.confirm.ready" x-text="$store.confirm.label"
                    :class="$store.confirm.danger ? 'bg-destructive text-fill-foreground hover:brightness-95' : 'bg-primary text-primary-foreground hover:bg-primary-hover'"
                    class="inline-flex min-h-11 cursor-pointer items-center justify-center rounded border border-transparent px-[18px] text-[15px] font-semibold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring disabled:pointer-events-none disabled:opacity-50"></button>
        </div>
    </form>
</div>
