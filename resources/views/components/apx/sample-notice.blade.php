{{-- APX · Marks content that is sample data until its module exists. Always visible, never hidden in a tooltip. --}}
<p {{ $attributes->class('flex items-start gap-2 rounded border border-dashed border-border bg-card px-3 py-2 text-[13px] text-muted-foreground') }}>
    <x-ui.icon name="flask-conical" class="mt-px size-4 flex-none" />
    <span>{{ $slot }}</span>
</p>
