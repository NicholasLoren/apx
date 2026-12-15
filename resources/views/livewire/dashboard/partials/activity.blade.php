{{-- Audit entries as a readable feed, for record pages. Needs $activity. --}}
@if ($activity->isEmpty())
    <x-ui.empty icon="history" title="Nothing recorded yet">Changes to this record show here, with who made them.</x-ui.empty>
@else
    <ol class="divide-y divide-border-soft">
        @foreach ($activity as $e)
            @php [$verb, $detail] = $e->describe(); @endphp
            <li class="flex items-start gap-3 py-2.5 text-[15px]">
                <x-ui.icon name="history" class="mt-1 size-4 flex-none text-muted-foreground" />
                <span class="min-w-0 flex-1"><b class="font-semibold">{{ $e->actor?->name ?? 'System' }}</b> {{ $verb }}
                    @if ($detail) <span class="block truncate text-sm text-muted-foreground">{{ $detail }}</span> @endif</span>
                <time class="flex-none text-sm text-muted-foreground" datetime="{{ $e->created_at->toIso8601String() }}" title="{{ $e->created_at->timezone('Africa/Kampala')->format('j M Y, H:i') }}">{{ $e->created_at->diffForHumans(short: true) }}</time>
            </li>
        @endforeach
    </ol>
@endif
