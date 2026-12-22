{{-- Settings → Text messages: a test message, and the messages sent lately (FR-130). --}}
@php
    $kinds = ['test' => __('Test')] + App\Support\Settings\Catalogue::field('sms.messages')->options;
    $badge = ['sent' => 'success', 'failed' => 'danger', 'queued' => 'outline'];
@endphp

<x-ui.card :title="__('Send a test message')" :description="__('Save your changes first: the test uses the saved username and key. Each test is a real, charged message unless the username is sandbox.')">
    @if (! $smsReady)
        <x-ui.alert variant="info">{{ __('Add the Africa\'s Talking username and API key above, save, then send a test.') }}</x-ui.alert>
    @elseif ($canEdit)
        <form wire:submit="sendTestText" class="flex flex-wrap items-start gap-2" novalidate>
            <div class="min-w-0 flex-1 basis-64">
                <label for="test-phone" class="sr-only">{{ __('Send the test to') }}</label>
                <x-ui.phone-input id="test-phone" wire:model="testTo" :invalid="$errors->has('testTo')" />
                @error('testTo') <p class="mt-1.5 text-sm font-semibold text-destructive" role="alert">{{ $message }}</p> @enderror
            </div>
            <x-ui.button type="submit" variant="default"><x-ui.icon name="send" /> {{ __('Send test message') }}</x-ui.button>
        </form>
    @endif
    @if ($testResult)
        <x-ui.alert :variant="$testResult['ok'] ? 'success' : 'danger'" class="mt-4">{{ $testResult['message'] }}</x-ui.alert>
    @endif
</x-ui.card>

<x-ui.card :title="__('Messages sent')" :description="__('The last 20. In the past 30 days: :sent sent, :failed failed.', ['sent' => $textCounts['sent'] ?? 0, 'failed' => $textCounts['failed'] ?? 0])" flush>
    @if ($texts->isEmpty())
        <x-ui.empty icon="message-square" :title="__('No text messages yet')">{{ __('They show here once people agree to get texts and something happens on their orders.') }}</x-ui.empty>
    @else
        <x-ui.table :caption="__('Text messages sent')" min="680px">
            <x-slot:head>
                <x-ui.th>{{ __('When') }}</x-ui.th>
                <x-ui.th>{{ __('To') }}</x-ui.th>
                <x-ui.th>{{ __('Update') }}</x-ui.th>
                <x-ui.th>{{ __('Status') }}</x-ui.th>
                <x-ui.th align="right">{{ __('Cost') }}</x-ui.th>
            </x-slot:head>
            @foreach ($texts as $t)
                <tr wire:key="text-{{ $t->id }}" class="align-top">
                    <td class="px-3 py-2.5 whitespace-nowrap first:pl-[15px]">{{ $t->created_at->apxDateTime() }}</td>
                    <td class="px-3 py-2.5 font-mono text-sm whitespace-nowrap">{{ $t->maskedTo() }}</td>
                    <td class="px-3 py-2.5 text-sm">{{ $kinds[$t->kind] ?? $t->kind }}</td>
                    <td class="px-3 py-2.5">
                        <x-ui.badge :variant="$badge[$t->status] ?? 'outline'">{{ __(App\Models\TextMessage::STATUSES[$t->status] ?? $t->status) }}</x-ui.badge>
                        @if ($t->error) <p class="mt-1 max-w-sm text-sm text-muted-foreground">{{ $t->error }}</p> @endif
                    </td>
                    <td class="px-3 py-2.5 pr-[15px] text-right font-mono text-sm whitespace-nowrap">{{ $t->cost ?: '—' }}</td>
                </tr>
            @endforeach
        </x-ui.table>
    @endif
</x-ui.card>
