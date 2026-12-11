@php($hours = config('marketplace.accept_within_hours'))
<x-legal.page title="Terms of use" description="The terms for using Taste of Indonesia to find Indonesian food businesses and order from them in Australia.">
    <p>These terms apply when you use Taste of Indonesia (the "platform"), run by <x-legal.field key="entity" placeholder="Business name" /> (ABN <x-legal.field key="abn" placeholder="ABN" />), "we" or "us". By creating an account or placing an order you agree to them, together with our <a href="{{ route('legal.privacy') }}">privacy policy</a> and <a href="{{ route('legal.refunds') }}">refund policy</a>.</p>

    <h2>1. What we do</h2>
    <p>Taste of Indonesia is a directory and marketplace for Indonesian restaurants, shops and food businesses in Australia ("stores"). Stores are independent businesses. When you order, you buy from the store: the store prepares the food and is responsible for what it sells, including ingredients, allergen information, food safety and its own licences. We run the website, take payment on the store's behalf and, for some deliveries, arrange a courier.</p>

    <h2>2. Your account</h2>
    <ul>
        <li>Give accurate details and keep your password to yourself. You're responsible for what happens under your account.</li>
        <li>You must be at least 18, or have a parent or guardian's permission, to order.</li>
        <li>We may suspend accounts that break these terms, misuse the platform or harm other users.</li>
    </ul>

    <h2>3. Orders and payment</h2>
    <ul>
        <li>Prices are in Australian dollars and set by the store. Before you pay, checkout shows the items, any delivery fee, the Taste of Indonesia service fee (A${{ number_format(config('marketplace.order_fee'), 2) }} per order) and a card processing fee.</li>
        <li>When you place an order your card is <strong>authorised, not charged</strong>. You're charged only when the store accepts the order.</li>
        <li>If the store doesn't accept within {{ $hours }} hours, or declines, the order is cancelled and the authorisation is released, so you aren't charged.</li>
        <li>Card payments are processed by Stripe. We never see or store your full card number.</li>
        <li>An order confirmation and invoice are emailed to you, and you can follow the order under My orders.</li>
    </ul>

    <h2>4. Pickup and delivery</h2>
    <ul>
        <li>Pickup orders are collected from the store (or the pickup location shown at checkout) during its opening hours.</li>
        <li>Delivery is done by the store itself or by a courier we arrange. Delivery times are estimates. Make sure the address and phone number are right and someone can receive the order.</li>
        <li>Delivery fees depend on the distance from the store and the store's own rates, and are shown before you pay.</li>
    </ul>

    <h2>5. Cancellations and refunds</h2>
    <p>See our <a href="{{ route('legal.refunds') }}">refund policy</a>. Nothing in these terms limits your rights under the Australian Consumer Law.</p>

    <h2>6. Reviews and messages</h2>
    <ul>
        <li>Only customers who ordered from a store can review it. Reviews must be honest and about your own experience.</li>
        <li>Don't post anything unlawful, abusive, misleading, or other people's personal information, in reviews or chat. We may remove content that breaks these rules.</li>
        <li>You let us show your reviews and photos on the platform.</li>
    </ul>

    <h2>7. Stores selling on the platform</h2>
    <ul>
        <li>Stores must give accurate business details, keep menus, prices, stock and opening hours up to date, and comply with food safety, labelling and other laws that apply to them.</li>
        <li>Stores accept or decline each order. An accepted order should be prepared and handed over as described.</li>
        <li>Stores earn the order total minus the service fee. Refunds to customers come out of the order's earnings. We pay stores by bank transfer once orders are delivered or collected; the balance and every payout are shown on the store dashboard.</li>
        <li>We may pause a store's online ordering if it repeatedly fails to fulfil orders or breaks these terms.</li>
    </ul>

    <h2>8. Using the platform fairly</h2>
    <p>Don't misuse the platform: no fraud, scraping, attempts to get into other people's accounts or data, interfering with how the site works, or using it for anything unlawful.</p>

    <h2>9. Our responsibility</h2>
    <p>We provide the platform with due care and skill. Some guarantees under the Australian Consumer Law can't be excluded, and these terms don't try to. Otherwise, to the extent the law allows, we aren't liable for indirect losses, and stores are responsible for the food they sell.</p>

    <h2>10. Changes</h2>
    <p>We may update these terms. The date at the top shows the latest version; changes apply to orders placed after that date.</p>

    <h2>11. Law and contact</h2>
    <p>These terms are governed by the laws of {{ config('legal.state') }}, Australia. Questions? Email <x-legal.field key="email" placeholder="contact email" /> or write to <x-legal.field key="address" placeholder="postal address" />.</p>
</x-legal.page>
