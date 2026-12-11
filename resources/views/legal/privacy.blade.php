<x-legal.page title="Privacy policy" description="What personal information Taste of Indonesia collects, why, who it is shared with and how to access or correct it.">
    <p><x-legal.field key="entity" placeholder="Business name" /> ("we") runs Taste of Indonesia. This policy explains how we handle personal information under the <em>Privacy Act 1988</em> (Cth) and the Australian Privacy Principles.</p>

    <h2>What we collect</h2>
    <ul>
        <li><strong>Account:</strong> your name, email address, password (stored only as a secure hash), phone number, address and profile photo if you add them. If you sign in with Google, we receive your name, email and profile photo from Google.</li>
        <li><strong>Orders:</strong> what you order, delivery address and map location, notes for the store, and order history.</li>
        <li><strong>Payments:</strong> processed by Stripe. We keep the payment status and Stripe's reference, never your full card number.</li>
        <li><strong>Messages and reviews:</strong> chats with stores and support, and the reviews and photos you post.</li>
        <li><strong>Stores:</strong> business details, owner contact details and the bank account for payouts (stored encrypted).</li>
        <li><strong>Events:</strong> if you register for an event such as Prosperity Expo, your name, email, organisation, role and contact number.</li>
        <li><strong>Usage:</strong> pages visited, IP address and browser type, to understand traffic and keep the site secure; and cookies needed to keep you signed in and protect your session.</li>
    </ul>

    <h2>Why we use it</h2>
    <ul>
        <li>To run your account, take payment, pass your order to the store and courier, and send order emails.</li>
        <li>To pay stores, handle refunds, support requests and disputes.</li>
        <li>To keep the platform secure, prevent fraud and improve it.</li>
        <li>To meet legal, tax and accounting obligations.</li>
    </ul>
    <p>We don't sell personal information, and we don't send marketing emails unless you've asked for them.</p>

    <h2>Who we share it with</h2>
    <ul>
        <li><strong>The store you order from:</strong> your name, contact details, address and order.</li>
        <li><strong>Couriers:</strong> your name, address, phone and delivery notes for delivery orders.</li>
        <li><strong>Service providers:</strong> Stripe (payments), Google (maps, distance and sign-in), our email provider and our hosting provider, only as needed to provide their service.</li>
        <li><strong>Authorities</strong> when the law requires it.</li>
    </ul>
    <p>Some of these providers (for example Stripe and Google) store information outside Australia, including in the United States. We use providers that protect it to standards comparable to the Australian Privacy Principles.</p>

    <h2>How long we keep it and how we protect it</h2>
    <p>We keep account information while your account is open, order and payment records for as long as tax law requires (generally five years), and page-view logs for one year. Access is limited to people who need it, connections are encrypted, and passwords and bank details are stored hashed or encrypted.</p>

    <h2>Your choices and rights</h2>
    <ul>
        <li>You can see and update most of your details on your profile page.</li>
        <li>You can ask for a copy of your personal information, or ask us to correct it, by emailing <x-legal.field key="email" placeholder="contact email" />. We'll reply within 30 days.</li>
        <li>You can delete your account yourself from your profile (<a href="{{ route('account.delete') }}">Delete account</a>). Your personal details are erased; order records are kept without them for as long as tax law requires, and reviews stay as "Deleted user".</li>
    </ul>

    <h2>Complaints</h2>
    <p>If you're unhappy with how we've handled your information, contact us first at <x-legal.field key="email" placeholder="contact email" /> or <x-legal.field key="address" placeholder="postal address" />. If we don't resolve it, you can complain to the Office of the Australian Information Commissioner at <a href="https://www.oaic.gov.au" rel="noopener" target="_blank">oaic.gov.au</a>.</p>

    <h2>Changes</h2>
    <p>We'll update this policy when our practices change; the date at the top shows the latest version.</p>
</x-legal.page>
