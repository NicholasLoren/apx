<div>
    @if ($notice)
        <x-ui.alert variant="success" role="status" class="mb-4" wire:key="n-{{ md5($notice) }}">{{ $notice }}</x-ui.alert>
    @endif

    <x-ui.card flush>
        <div x-data="{ status: $wire.entangle('status').live }">
            <x-ui.tabs model="status" :selected="$status" :items="['pending' => __('Waiting'), 'approved' => __('Approved'), 'rejected' => __('Rejected'), 'all' => __('All')]"
                       :counts="['pending' => $counts['pending'], 'all' => $counts['all']]" :label="__('Request status')" controls="request-rows" class="border-b border-border px-[7px]" />
        </div>
        <div id="request-rows" role="tabpanel">
            @forelse ($rows as $req)
                <article wire:key="rr-{{ $req->id }}" class="flex flex-wrap items-start gap-4 border-b border-border-soft px-[15px] py-4 last:border-0">
                    <x-ui.avatar :user="$req->user" class="size-10" />
                    <div class="min-w-0 flex-1 basis-80">
                        <h2 class="text-base font-bold [font-stretch:100%] tracking-normal">{{ $req->user->name }} <span class="font-normal text-muted-foreground">{{ __('wants to be') }}</span> {{ $req->role->label() }}</h2>
                        <p class="text-sm text-muted-foreground">{{ __(':email · asked :diff_for_humans', ['email' => $req->user->email, 'diff_for_humans' => $req->created_at->diffForHumans()]) }}</p>
                        @if ($req->note)
                            <blockquote class="mt-2 border-l-2 border-border pl-3 text-[15px] whitespace-pre-line">{{ $req->note }}</blockquote>
                        @endif
                        @if ($req->status !== 'pending')
                            <p class="mt-2 text-sm text-muted-foreground">{{ __(':value by :value2 on :value3', ['value' => ucfirst($req->status), 'value2' => $req->decider?->name ?? 'a removed user', 'value3' => $req->decided_at?->apxDate()]) }}@if ($req->reason): {{ $req->reason }}@endif</p>
                        @endif
                    </div>
                    @if ($req->status === 'pending')
                        <div class="flex gap-2">
                            @if ($req->user_id === auth()->id())
                                <p class="text-sm text-muted-foreground">{{ __('Someone else decides your own request.') }}</p>
                            @else
                                <x-ui.button size="sm" wire:click="approve({{ $req->id }})" wire:confirm="Give {{ $req->user->name }} the {{ $req->role->label() }} role?"><x-ui.icon name="check" /> {{ __('Approve') }}</x-ui.button>
                                <x-ui.button size="sm" variant="default" wire:click="startReject({{ $req->id }})">{{ __('Reject') }}</x-ui.button>
                            @endif
                        </div>
                    @endif
                </article>
            @empty
                <x-ui.empty icon="user-check" :title="$status === 'pending' ? __('Nothing waiting') : __('No requests')">{{ __('Requests to become a professional, company or lister appear here.') }}</x-ui.empty>
            @endforelse
        </div>
        @if ($rows->hasPages()) <x-ui.pager :rows="$rows" :sizes="false" /> @endif
    </x-ui.card>

    <x-ui.modal model="rejecting" :title="__('Reject the request')">
        <form wire:submit="reject" id="reject-form">
            <x-ui.field :label="__('Reason')" for="reject-reason" :hint="__('The person sees this. Say what they can change to be approved.')">
                <x-ui.textarea id="reject-reason" wire:model="reason" rows="3" :invalid="$errors->has('reason')" aria-describedby="reject-reason-hint reject-reason-error" />
            </x-ui.field>
        </form>
        <x-slot:footer>
            <x-ui.button variant="default" wire:click="$set('rejecting', null)">{{ __('Cancel') }}</x-ui.button>
            <x-ui.button type="submit" form="reject-form" variant="destructive">{{ __('Reject') }}</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
</div>
