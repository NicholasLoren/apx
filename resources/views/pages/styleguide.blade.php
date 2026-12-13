<x-layouts::app title="APX UI styleguide" noindex>
    <x-apx.page-header eyebrow="APX UI · v0" title="Styleguide"
        lead="Every APX UI component in every variant and state. Review components here before screens use them." />

    @php
        $swatches = [
            ['bg-background', 'background', 'paper #FAFAF7'],
            ['bg-foreground', 'foreground', 'ink #0F1A16'],
            ['bg-primary', 'primary', 'malachite #0B5E48'],
            ['bg-accent', 'accent', 'copper #C4621D'],
            ['bg-muted', 'muted', '#F0F1EC'],
            ['bg-border', 'border', 'stone #E2E4DE'],
            ['bg-muted-foreground', 'muted-foreground', '#56615C'],
            ['bg-destructive', 'destructive', 'ruby #B42318'],
        ];
    @endphp

    <x-apx.section title="Tokens" intro="Semantic colours from resources/css/app.css. Components never use brand names or raw hex values.">
        <div class="grid grid-cols-2 gap-4 sm:grid-cols-4">
            @foreach ($swatches as [$class, $name, $value])
                <div>
                    <div class="h-16 rounded border border-border {{ $class }}"></div>
                    <p class="mt-2 text-sm font-medium">{{ $name }}</p>
                    <p class="text-xs text-muted-foreground">{{ $value }}</p>
                </div>
            @endforeach
        </div>
        <div class="mt-8 space-y-2">
            <p class="font-display text-4xl font-bold">Space Grotesk, display</p>
            <p class="text-base">Inter, body and interface text. The quick brown fox jumps over the lazy dog.</p>
        </div>
    </x-apx.section>

    <x-apx.section title="Button">
        <div class="space-y-4">
            <div class="flex flex-wrap items-center gap-3">
                @foreach (['primary', 'secondary', 'outline', 'ghost', 'accent', 'destructive', 'link'] as $variant)
                    <x-ui.button :variant="$variant">{{ ucfirst($variant) }}</x-ui.button>
                @endforeach
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <x-ui.button size="sm">Small</x-ui.button>
                <x-ui.button size="md">Medium</x-ui.button>
                <x-ui.button size="lg">Large</x-ui.button>
                <x-ui.button size="icon" variant="outline" aria-label="Search"><x-ui.icon name="search" /></x-ui.button>
                <x-ui.button><x-ui.icon name="calendar" /> With icon</x-ui.button>
                <x-ui.button disabled>Disabled</x-ui.button>
                <x-ui.button href="#button" variant="outline">Link button</x-ui.button>
            </div>
        </div>
    </x-apx.section>

    <x-apx.section title="Form controls">
        <div class="grid gap-6 md:grid-cols-2">
            <x-ui.field label="Text input" for="sg-text" hint="Hint text explains the field.">
                <x-ui.input id="sg-text" placeholder="Placeholder" aria-describedby="sg-text-hint" />
            </x-ui.field>
            <x-ui.field label="Invalid input" for="sg-invalid" error="This field is required.">
                <x-ui.input id="sg-invalid" invalid aria-describedby="sg-invalid-error" />
            </x-ui.field>
            <x-ui.field label="Select" for="sg-select">
                <x-ui.select id="sg-select" placeholder="Choose a district" :options="['kasese' => 'Kasese', 'tororo' => 'Tororo', 'mubende' => 'Mubende']" />
            </x-ui.field>
            <x-ui.field label="Disabled input" for="sg-disabled">
                <x-ui.input id="sg-disabled" value="Read only value" disabled />
            </x-ui.field>
            <x-ui.field label="Textarea" for="sg-textarea" class="md:col-span-2">
                <x-ui.textarea id="sg-textarea" placeholder="Describe the deposit…" />
            </x-ui.field>
            <div>
                <x-ui.checkbox name="sg-cb" label="Found in Uganda" description="Show only minerals in the national inventory." checked />
                <x-ui.checkbox name="sg-cb2" label="Include exploration-stage deposits" />
            </div>
            <fieldset>
                <legend class="text-sm font-medium">Listing type</legend>
                <x-ui.radio name="sg-radio" value="mine" label="Mine or claim" checked />
                <x-ui.radio name="sg-radio" value="ore" label="Ore or tailings" />
                <x-ui.radio name="sg-radio" value="equipment" label="Equipment" />
            </fieldset>
        </div>
    </x-apx.section>

    <x-apx.section title="Livewire form" intro="APX UI controls bound with wire:model, validated on the server when you leave each field.">
        <livewire:styleguide.form-demo />
    </x-apx.section>

    <x-apx.section title="Badge">
        <div class="flex flex-wrap gap-2">
            <x-ui.badge>Neutral</x-ui.badge>
            <x-ui.badge variant="primary">Primary</x-ui.badge>
            <x-ui.badge variant="success"><x-ui.icon name="badge-check" /> Verified</x-ui.badge>
            <x-ui.badge variant="warning"><x-ui.icon name="clock" /> Stale · 26 h</x-ui.badge>
            <x-ui.badge variant="danger">Rejected</x-ui.badge>
            <x-ui.badge variant="outline">Outline</x-ui.badge>
        </div>
    </x-apx.section>

    <x-apx.section title="Alert">
        <div class="grid gap-4 md:grid-cols-2">
            <x-ui.alert title="Information">Prices update every 15 minutes during trading hours.</x-ui.alert>
            <x-ui.alert variant="success" title="Listing published">Your listing is now visible in the marketplace.</x-ui.alert>
            <x-ui.alert variant="warning" title="Price is stale">The last update was more than 24 hours ago.</x-ui.alert>
            <x-ui.alert variant="danger" title="Upload failed">The file is larger than 20 MB.</x-ui.alert>
        </div>
    </x-apx.section>

    <x-apx.section title="Card">
        <div class="grid gap-4 md:grid-cols-3">
            <x-ui.card title="Card title" description="Optional description under the title.">
                <p class="text-sm">Card body content.</p>
            </x-ui.card>
            <x-ui.card title="With footer">
                <p class="text-sm">Cards can carry actions in a footer.</p>
                <x-slot:footer>
                    <x-ui.button size="sm">Primary</x-ui.button>
                    <x-ui.button size="sm" variant="ghost">Cancel</x-ui.button>
                </x-slot:footer>
            </x-ui.card>
            <x-ui.card>
                <p class="text-sm">A card with no header.</p>
            </x-ui.card>
        </div>
    </x-apx.section>
</x-layouts::app>
