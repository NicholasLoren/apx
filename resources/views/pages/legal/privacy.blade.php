@php
    $months = config('privacy.consultations_months');
    $auditDays = config('privacy.audit_network_days');
    $unverifiedDays = config('privacy.unverified_account_days');
    $contact = 'privacy@apxtract.com';
@endphp

<x-apx.legal title="Privacy notice" updated="14 December 2026"
    description="How APXTRACT collects, uses, keeps and protects personal data, and how to use your rights under the GDPR and Uganda's Data Protection and Privacy Act 2019.">
    <p>This notice explains what personal data APXTRACT collects, why, how long we keep it and what rights you have. It applies to this website and the APXTRACT dashboard. We follow Uganda's Data Protection and Privacy Act 2019 and, for people in the European Economic Area and the United Kingdom, the General Data Protection Regulation (GDPR).</p>

    <h2 id="who">Who we are</h2>
    <p>APXTRACT, Kampala, Uganda, is the controller of the personal data described here. Contact us about privacy at <a href="mailto:{{ $contact }}">{{ $contact }}</a>.</p>

    <h2 id="what">What we collect and why</h2>
    <table>
        <thead><tr><th scope="col">When</th><th scope="col">What</th><th scope="col">Why, and our legal basis</th></tr></thead>
        <tbody>
            <tr><td>You create an account</td><td>Name, email, password (stored only as a secure hash), roles, two-factor settings if you turn them on</td><td>To run your account and keep it secure. Basis: contract.</td></tr>
            <tr><td>You sign in with Google or X</td><td>Your name, the email the provider shares with us, and the provider's id for your account. We do not receive your provider password, and we keep no access tokens or profile photo.</td><td>To create your account and sign you in. Basis: contract.</td></tr>
            <tr><td>You request a consultation</td><td>Name, work email, the service you chose and your project details</td><td>To answer your request and prepare a quote. Basis: steps you asked for before a contract.</td></tr>
            <tr><td>You take certain actions</td><td>An audit record of what was done, when, by which account, with IP address and browser type</td><td>Security and accountability for publishing, verification, prices, payments and role changes. Basis: legitimate interests in running a secure, trustworthy marketplace.</td></tr>
            <tr><td>You use the site</td><td>A session cookie and a security token (see <a href="{{ route('cookies') }}">cookies</a>)</td><td>To keep you signed in and protect forms. Strictly necessary.</td></tr>
        </tbody>
    </table>
    <p>When the marketplace, payments and identity checks (KYC) open, this notice will be updated before any new data is collected. We do not sell personal data, and we do not use it for advertising.</p>

    <h2 id="sharing">Who we share it with</h2>
    <ul>
        <li>APXTRACT staff who need it for their work, with access limited by role.</li>
        <li>Service providers who host and run the platform for us (hosting, file storage, email delivery), under contracts that require them to protect it. We will name them here once they are chosen.</li>
        <li>Google or X, only if you choose to sign in with them: they learn that you used their account to sign in to APXTRACT, under their own privacy policies.</li>
        <li>Authorities, where the law requires it.</li>
    </ul>
    <p>If personal data is stored or processed outside Uganda, we will say where and use safeguards the law requires.</p>

    <h2 id="retention">How long we keep it</h2>
    <ul>
        <li><b>Accounts:</b> until you delete your account. Accounts whose email is never verified are deleted after {{ $unverifiedDays }} days.</li>
        <li><b>Consultation requests:</b> anonymised {{ $months }} months after their last update, or at once if you delete your account.</li>
        <li><b>Audit records:</b> kept for accountability, but the IP address and browser details are removed after {{ $auditDays }} days.</li>
        <li><b>Sessions:</b> end when you sign out or after a period without activity.</li>
    </ul>

    <h2 id="rights">Your rights</h2>
    <p>You can:</p>
    <ul>
        <li><b>Get a copy of your data</b>: use <i>Download my data</i> on your <a href="{{ route('account') }}">account page</a>.</li>
        <li><b>Correct it</b>: edit your profile on your account page, or ask us.</li>
        <li><b>Delete it</b>: use <i>Delete my account</i> on your account page. Your account is erased at once and your consultation requests are anonymised.</li>
        <li><b>Object to or restrict</b> how we use it, or withdraw any consent you gave, by emailing us.</li>
        <li><b>Complain</b> to Uganda's Personal Data Protection Office, or to the data protection authority where you live.</li>
    </ul>
    <p>Email <a href="mailto:{{ $contact }}">{{ $contact }}</a> for anything the account page does not cover. We answer within 30 days, free of charge, after confirming it is you.</p>

    <h2 id="security">Security</h2>
    <p>Passwords are hashed, connections are encrypted, staff access follows permissions and is logged, and uploaded documents are stored privately. If a breach puts your data at risk, we will tell the regulator and, where the risk to you is high, we will tell you.</p>

    <h2 id="changes">Changes</h2>
    <p>We will post changes here with a new date. If a change matters to how we use your data, we will tell signed-in users before it takes effect.</p>
</x-apx.legal>
