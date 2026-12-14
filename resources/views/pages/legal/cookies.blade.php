<x-apx.legal title="Cookies" updated="14 December 2026"
    description="The cookies and browser storage APXTRACT uses: only what is strictly necessary, with no analytics or advertising trackers.">
    <p>APXTRACT uses cookies the site needs to work. Optional cookies (analytics and marketing) only ever run if you allow them in the cookie banner, and they are off until you do. We do not use any optional cookies yet, and the site loads no fonts, images or scripts from other companies.</p>
    <p><x-ui.button variant="default" size="sm" x-data @click="$dispatch('apx-cookie-settings')">Change cookie settings</x-ui.button></p>

    <h2>Necessary cookies</h2>
    <p>These cannot be switched off, because the site does not work without them. They are not used to track you.</p>
    <table>
        <thead><tr><th scope="col">Name</th><th scope="col">Purpose</th><th scope="col">Lasts</th></tr></thead>
        <tbody>
            <tr><td><code>{{ config('session.cookie') }}</code></td><td>Keeps you signed in and remembers your session.</td><td>{{ config('session.lifetime') }} minutes of inactivity, or until you sign out</td></tr>
            <tr><td><code>XSRF-TOKEN</code></td><td>Protects forms against cross-site request forgery.</td><td>Same as the session</td></tr>
            <tr><td><code>remember_web_*</code></td><td>Only if you tick "Remember me" when signing in.</td><td>Until you sign out</td></tr>
            <tr><td><code>{{ config('privacy.consent.cookie') }}</code></td><td>Remembers your cookie choices, so we do not ask on every page.</td><td>{{ config('privacy.consent.days') / 30 }} months, then we ask again</td></tr>
        </tbody>
    </table>

    <h2>Optional cookies</h2>
    <table>
        <thead><tr><th scope="col">Category</th><th scope="col">Purpose</th><th scope="col">In use</th></tr></thead>
        <tbody>
            @foreach (config('privacy.consent.categories') as $key => $text)
                <tr><td>{{ ucfirst($key) }}</td><td>{{ ucfirst(\Illuminate\Support\Str::after($text, ': ')) }}</td><td>Not yet. We will list each cookie and provider here before it is used.</td></tr>
            @endforeach
        </tbody>
    </table>

    <h2>Browser storage</h2>
    <table>
        <thead><tr><th scope="col">Name</th><th scope="col">Purpose</th></tr></thead>
        <tbody>
            <tr><td><code>apx-theme</code></td><td>Remembers light or dark mode if you choose one. Stays on your device; never sent to us.</td></tr>
        </tbody>
    </table>

    <p>You can delete cookies and site data in your browser settings at any time. If you block the session cookie, you will not be able to sign in. See also our <a href="{{ route('privacy') }}">privacy notice</a>.</p>
</x-apx.legal>
