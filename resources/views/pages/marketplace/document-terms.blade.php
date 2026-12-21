<x-layouts::app :title="'Report: '.$media->name" :noindex="true">
    <div class="mx-auto max-w-[640px] px-[max(16px,3vw)] py-12">
        <x-apx.breadcrumbs :items="[__('Marketplace') => route('marketplace.index'), $listing->title => route('marketplace.show', $listing->slug), __('Report') => null]" />
        <h1 class="mt-5 text-3xl font-extrabold">{{ __('Before you download') }}</h1>
        <p class="mt-3 text-muted-foreground">{{ __('The seller marked') }} <b class="text-foreground">{{ $media->name }}</b> {{ __('as sensitive. By downloading it you agree to:') }}</p>
        <ul class="mt-3 list-disc space-y-1.5 pl-5">
            <li>{{ __('use it only to evaluate this listing;') }}</li>
            <li>{{ __('not share, publish or resell it;') }}</li>
            <li>{{ __('let us record that you downloaded it, with your account and the time.') }}</li>
        </ul>
        <form method="post" class="mt-6 flex flex-wrap gap-3">
            @csrf
            <input type="hidden" name="accept" value="1">
            <x-ui.button type="submit"><x-ui.icon name="download" /> {{ __('I agree, download') }}</x-ui.button>
            <x-ui.button variant="default" :href="route('marketplace.show', $listing->slug)">{{ __('Back to the listing') }}</x-ui.button>
        </form>
    </div>
</x-layouts::app>
