{{-- FR-46: each check by name, with its date and who made it; needed checks not done yet say so. --}}
@if ($rows)
    <ul class="grid gap-2 text-[15px]">
        @foreach ($rows as $r)
            <li class="flex gap-2">
                @if ($r['state'] === 'done') <x-ui.icon name="circle-check" class="mt-0.5 size-4 flex-none text-up" />
                @else <x-ui.icon name="circle-dashed" class="mt-0.5 size-4 flex-none text-muted-foreground" /> @endif
                <span>
                    <b>{{ $r['label'] }}</b>
                    @if ($r['state'] === 'done') {{ $r['line'] }}@if ($r['expires']), valid until {{ $r['expires']->apxDate() }}@endif
                    @elseif ($r['state'] === 'expired') <span class="text-muted-foreground">expired ({{ $r['line'] }})</span>
                    @else <span class="text-muted-foreground">not checked yet</span> @endif
                </span>
            </li>
        @endforeach
    </ul>
@else
    <p class="text-sm text-muted-foreground">No checks recorded on this listing.</p>
@endif
