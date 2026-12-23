<x-layouts::app title="APX UI styleguide" noindex>
    <x-apx.page-header eyebrow="APX UI · v0" title="Styleguide"
        lead="Every APX UI component in every variant and state. Review components here before screens use them." />

    @php
        $swatches = [
            ['bg-background', 'background', '#f5f5f5 / Gray 950'],
            ['bg-card', 'card (panel)', '#ffffff / Gray 900'],
            ['bg-card-head', 'card-head', '#f5f5f5'],
            ['bg-foreground', 'foreground', '#1f1f1f'],
            ['bg-primary', 'primary (actions)', 'Bootstrap #337ab7'],
            ['bg-link', 'link', '#337ab7'],
            ['bg-up', 'up', '#1b7a34'],
            ['bg-down', 'down / destructive', '#c42b2b'],
            ['bg-bar', 'bar', '#222222'],
            ['bg-border', 'border', '#d2d2d2'],
            ['bg-muted-foreground', 'muted-foreground', '#5f5f5f'],
            ['bg-claim', 'claim', '#a15c07'],
        ];
    @endphp

    <x-apx.section title="Tokens" intro="Semantic colours from resources/css/app.css (Bootstrap 3 palette, D-06). Use the theme switch in the top bar to check dark mode.">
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
            <p class="font-display text-4xl font-extrabold [font-stretch:112%]">Archivo, display (112% width)</p>
            <p class="text-base">Archivo, body and interface text. The quick brown fox jumps over the lazy dog.</p>
            <p class="font-mono">IBM Plex Mono for figures: $9,813 /t ▲ 0.6%</p>
        </div>
    </x-apx.section>

    <x-apx.section title="Button">
        <div class="space-y-4">
            <div class="flex flex-wrap items-center gap-3">
                @foreach (['primary', 'default', 'ghost', 'ghost-danger', 'destructive', 'link'] as $variant)
                    <x-ui.button :variant="$variant">{{ ucfirst($variant) }}</x-ui.button>
                @endforeach
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <x-ui.button size="sm">Small</x-ui.button>
                <x-ui.button size="md">Medium</x-ui.button>
                <x-ui.button size="lg">Large</x-ui.button>
                <x-ui.button size="icon" variant="default" aria-label="Search"><x-ui.icon name="search" /></x-ui.button>
                <x-ui.button><x-ui.icon name="calendar" /> With icon</x-ui.button>
                <x-ui.button disabled>Disabled</x-ui.button>
                <x-ui.button href="#button" variant="default">Link button</x-ui.button>
                <x-ui.button ping>With ping</x-ui.button>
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
            <x-ui.field label="Password" for="sg-password">
                <x-ui.password-input id="sg-password" autocomplete="current-password" />
            </x-ui.field>
            <x-ui.field label="New password (with checks)" for="sg-new-password">
                <x-ui.password-input id="sg-new-password" new autocomplete="new-password" />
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

    <x-apx.section title="Numbers, money and phone numbers" intro="Use these for every number a person types. x-ui.number-input and x-ui.money-input add the thousands and decimal separators from Settings while you type, and send Livewire the plain number; arrow keys step by 1 (Shift: 10). x-ui.phone-input has a searchable country list with flags (the countries from Settings first), formats the number as you type, checks it when you leave the field and sends one international number such as +256772123456; validate it on the server with the phone rule. libphonenumber-js and the flags download only when a phone field appears.">
        <div class="grid gap-6 md:grid-cols-2">
            <x-ui.field label="Quantity" for="sg-number" hint="Any decimals, in tonnes.">
                <x-ui.number-input id="sg-number" suffix="t" placeholder="1,250" />
            </x-ui.field>
            <x-ui.field label="Year" for="sg-year" hint="Whole numbers only.">
                <x-ui.number-input id="sg-year" :decimals="0" />
            </x-ui.field>
            <x-ui.field label="Price in US dollars" for="sg-usd">
                <x-ui.money-input id="sg-usd" currency="USD" />
            </x-ui.field>
            <x-ui.field label="Price in Uganda shillings" for="sg-ugx" hint="UGX has no minor unit, so no decimals.">
                <x-ui.money-input id="sg-ugx" currency="UGX" />
            </x-ui.field>
            <x-ui.field label="Phone" for="sg-phone" hint="Type 0772 123456, or paste +44 20 7946 0958 to switch country.">
                <x-ui.phone-input id="sg-phone" />
            </x-ui.field>
            <x-ui.field label="Invalid amount" for="sg-bad-number" error="Enter the price, or choose Offers.">
                <x-ui.money-input id="sg-bad-number" currency="USD" invalid />
            </x-ui.field>
        </div>
    </x-apx.section>

    <x-apx.section title="Avatar" intro="x-ui.avatar shows a person's profile photo (uploaded on Your account, cropped square, stored as WebP) or their initials on the action colour. Decorative by default; pass label when no name is written next to it.">
        <div class="flex flex-wrap items-center gap-4">
            <x-ui.avatar name="Sarah Namuli" class="size-14 text-lg" label="Sarah Namuli" />
            <x-ui.avatar name="Joseph Okello" class="size-10 text-sm" />
            <x-ui.avatar name="Achieng" class="size-7 text-[11px]" />
            @auth <x-ui.avatar :user="auth()->user()" class="size-14 text-lg" :label="auth()->user()->name" /> @endauth
        </div>
    </x-apx.section>

    <x-apx.section title="Confirmation dialog" intro="x-ui.confirm-dialog answers every wire:confirm, so the browser's own confirm(), alert() and prompt() are never used. The question becomes the title; the button repeats the control's text. wire:confirm.prompt=&quot;…|delete&quot; asks the person to type a word first. Scripts call await apxConfirm({ message }).">
        <div class="flex flex-wrap gap-3">
            <x-ui.button variant="default" x-data @click="apxConfirm({ message: 'Publish the price update? Buyers see the new prices straight away.', label: 'Publish' }).then(ok => ok && $dispatch('toast', { message: 'Published.' }))">Publish</x-ui.button>
            <x-ui.button variant="ghost-danger" x-data @click="apxConfirm({ message: 'Move this listing to the trash? It can be restored for 30 days.', label: 'Move to trash', danger: true })"><x-ui.icon name="trash-2" /> Move to trash</x-ui.button>
            <x-ui.button variant="ghost-danger" x-data @click="apxConfirm({ message: 'Delete this account for good? This cannot be undone.', label: 'Delete forever', danger: true, expected: 'delete' })">Delete forever (type to confirm)</x-ui.button>
        </div>
    </x-apx.section>

    <x-apx.section title="Livewire form" intro="APX UI controls bound with wire:model, validated on the server when you leave each field.">
        <livewire:styleguide.form-demo />
    </x-apx.section>

    <x-apx.section title="Data" intro="Dashboard lists (x-ui.data-table): view tabs, filters with counts, chips and saved views, column and heading menus, row height, selection with bulk actions, row keys, the right-click menu (x-ui.context-menu), toasts with Undo (x-ui.toast), a quick-view drawer that steps through rows, and the pager.">
        <div data-dash-content><livewire:styleguide.data-demo /></div>
        <x-ui.context-menu />
        <x-ui.toast />
    </x-apx.section>

    <x-apx.section title="Image upload" intro="x-ui.image-upload: pick or drop photos, or paste the address of a photo on a public website (the server fetches it; Settings → Uploads can turn this off), then crop (free or a fixed shape), rotate, flip, zoom, adjust brightness, contrast and saturation, and choose the size before each one uploads. Arrows move the crop, + and − zoom, R rotates. The browser sends WebP and the server stores an optimised WebP without camera metadata. Here the photos stay in your browser.">
        <x-ui.image-upload :min="[640, 480]" hint="Or drop them here. Nothing is uploaded on this page." />
    </x-apx.section>

    <x-apx.section title="Help link" intro="x-ui.help-link opens the Help Center article for a screen or step (FR-03). Without a slug it picks the current screen's article from App\Support\Content\Help, or the Help Center. The dashboard shows it under every screen's title and as an icon in the top bar.">
        <div class="flex flex-wrap items-center gap-6">
            <x-ui.help-link slug="exchange-orders">How ordering works</x-ui.help-link>
            <x-ui.help-link slug="listing-media" />
            <x-ui.help-link icon-only label="Help" />
        </div>
    </x-apx.section>

    <x-apx.section title="3D model viewer" intro="x-ui.model-viewer shows an uploaded .glb (binary glTF 2.0). Nothing downloads until someone presses View in 3D; then three.js and the model load, centred and scaled to fit. Uploads are checked by App\Support\GlbFile: a single self-contained file, up to 25 MB, without Draco or meshopt compression.">
        <x-ui.model-viewer :src="asset('models/amethyst.glb')" label="Sample amethyst crystal" size="2 KB" class="max-w-[520px]" />
    </x-apx.section>

    <x-apx.section title="Record page" intro="One user, listing or consultation on its own page (x-ui.record): heading with labels and actions, a More menu that right-click also opens, previous and next in the list, tabs bound to a Livewire property, and a side column of related panels. Tabs here are static.">
        <div data-dash-content>
            <x-ui.record title="Kigezi tin concession" sub="L-14 · Kabale" :position="[3, 12]" prev="#" next="#" :tabs="['overview' => 'Overview', 'enquiries' => 'Enquiries', 'activity' => 'Activity']" tab="overview" one="listing">
                <x-slot:labels><x-ui.badge variant="success">Live</x-ui.badge> <x-ui.badge variant="primary">Concession</x-ui.badge></x-slot:labels>
                <x-slot:actions><x-ui.button size="sm" variant="default" class="h-[38px]"><x-ui.icon name="pencil" /> Edit</x-ui.button></x-slot:actions>
                <x-slot:more>
                    <x-ui.menu-item icon="pencil" key="E">Edit</x-ui.menu-item>
                    <x-ui.menu-item icon="link" copy="https://apxtract.test/marketplace/kigezi-tin">Copy link</x-ui.menu-item>
                    <hr class="my-1.5 border-border-soft">
                    <x-ui.menu-item icon="trash-2" key="Del" danger>Move to trash</x-ui.menu-item>
                </x-slot:more>
                <dl class="grid grid-cols-[150px_minmax(0,1fr)] gap-x-4 gap-y-3 text-[15px] [&>dt]:text-muted-foreground">
                    <dt>Price</dt><dd class="font-mono">USD 1,200,000</dd>
                    <dt>Area</dt><dd>48 km²</dd>
                    <dt>District</dt><dd>Kabale</dd>
                </dl>
                <x-slot:side>
                    <x-ui.card title="Seller"><p class="text-[15px]">Kigezi Mining Ltd</p></x-ui.card>
                    <x-ui.card title="Record"><p class="text-sm text-muted-foreground">Created 3 Dec 2026 · updated 2 days ago</p></x-ui.card>
                </x-slot:side>
            </x-ui.record>
        </div>
    </x-apx.section>

    <x-apx.section title="Badge">
        <div class="flex flex-wrap gap-2">
            <x-ui.badge>Neutral</x-ui.badge>
            <x-ui.badge variant="primary">Primary</x-ui.badge>
            <x-ui.badge variant="success"><x-ui.icon name="badge-check" /> Verified</x-ui.badge>
            <x-ui.badge variant="claim"><x-ui.icon name="clock" /> Stale · 26 h</x-ui.badge>
            <x-ui.badge variant="ore">Ore</x-ui.badge>
            <x-ui.badge variant="tail">Tailings</x-ui.badge>
            <x-ui.badge variant="ind">Industrial</x-ui.badge>
            <x-ui.badge variant="danger">Rejected</x-ui.badge>
            <x-ui.badge variant="outline">Outline</x-ui.badge>
        </div>
    </x-apx.section>

    <x-apx.section title="Tabs" intro="Underline tabs bound to an Alpine variable. No server request; arrow keys, Home and End work.">
        <div class="grid gap-6 md:grid-cols-2">
            <div x-data="{ kind: 'ore' }" class="rounded border border-border bg-card shadow-panel">
                <x-ui.tabs model="kind" label="Listing types" controls="sg-tabs-panel" class="rounded-t border-b border-border bg-card-head px-[11px]"
                           :items="['ore' => 'Ore', 'tailings' => 'Tailings', 'equipment' => 'Equipment', 'claims' => 'Claims']"
                           :counts="['ore' => 14, 'tailings' => 3, 'equipment' => 27, 'claims' => 6]" />
                <div id="sg-tabs-panel" role="tabpanel" class="p-[15px] text-sm">
                    Showing <strong x-text="kind">ore</strong> listings.
                </div>
            </div>
            <div x-data="{ view: 'profile' }">
                <x-ui.tabs model="view" label="Mineral sections" class="border-b border-border"
                           :items="['profile' => 'Profile', 'districts' => 'Districts', 'prices' => 'Prices', 'listings' => 'Listings']" />
                <p class="pt-3 text-sm text-muted-foreground">Without counts, on the page background.</p>
            </div>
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

    <x-apx.section title="Trader record" intro="x-apx.trader-record shows a trader's exchange record (FR-76) from App\Support\Exchange\Reputation::for($user): completed orders, completion rate, rating, how fast they reply and when they joined. Pass compact in tables.">
        <div class="grid gap-3">
            <x-apx.trader-record :record="['completed' => 14, 'rate' => 93, 'response_minutes' => 95, 'stars' => 4.6, 'ratings' => 11, 'since' => 'Mar 2026']" />
            <x-apx.trader-record compact :record="['completed' => 0, 'rate' => null, 'response_minutes' => null, 'stars' => null, 'ratings' => 0, 'since' => 'Dec 2026']" />
        </div>
    </x-apx.section>

    <x-apx.section title="Expert card" intro="x-apx.expert-card shows a live profile in the experts directory (FR-52): photo or company logo, title, headline, where, experience, disciplines and availability. It takes an App\Models\Profile. These examples are unsaved, so their links lead nowhere.">
        @php
            $demo = fn (array $a) => tap(new App\Models\Profile($a + ['availability' => 'available']), function ($p) use ($a) {
                $p->slug = Illuminate\Support\Str::slug($a['name']);
                $p->setRelation('districts', collect())->setRelation('owner', null)->setRelation('media', collect());
            });
        @endphp
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <x-apx.expert-card :profile="$demo(['name' => 'Grace Atim', 'kind' => 'individual', 'title' => 'Exploration geologist', 'headline' => 'Copper and cobalt exploration in the Rwenzori belt', 'years_experience' => 12])" />
            <x-apx.expert-card :profile="$demo(['name' => 'Rwenzori Geoscience Ltd', 'kind' => 'company', 'title' => 'Geological consultancy', 'years_experience' => 9, 'availability' => 'limited'])" />
        </div>
    </x-apx.section>
</x-layouts::app>
