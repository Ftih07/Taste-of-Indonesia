@php($hours = config('marketplace.accept_within_hours'))
<x-legal.page title="Refund policy" description="When orders on Taste of Indonesia are refunded, how to ask for a refund and how long it takes.">
    <p>Food is prepared fresh, so refunds work a little differently from other shopping. This policy explains what happens in each case. It doesn't limit your rights under the Australian Consumer Law: if food is unsafe, not as described, or not delivered, you're entitled to a remedy.</p>

    <h2>Before the store accepts your order</h2>
    <p>Your card is only authorised, not charged. If the store declines the order, or doesn't accept it within {{ $hours }} hours, it is cancelled automatically and the authorisation is released. Nothing is refunded because nothing was taken; your bank may take a few days to remove the pending amount. To cancel an order the store hasn't accepted yet, message the store or support straight away.</p>

    <h2>After the store accepts it</h2>
    <p>Your card is charged when the store accepts. From then on the store starts preparing your food, so we can't offer refunds for change of mind. But:</p>
    <ul>
        <li><strong>If the order is cancelled</strong> by the store or by us (for example the store can't fulfil it or a courier can't deliver), you get a <strong>full refund automatically</strong>, including fees.</li>
        <li><strong>If something is wrong</strong>, such as missing or incorrect items, food that is unsafe or not as described, or an order that never arrived, tell us within 48 hours. We'll refund the affected items, or the whole order where that's fair.</li>
    </ul>

    <h2>How to ask for a refund</h2>
    <ol>
        <li>Open the order under <a href="{{ route('orders.index') }}">My orders</a>.</li>
        <li>Message the store or our support team in chat, or email <x-legal.field key="email" placeholder="contact email" />, with the order number, what went wrong and a photo if you can.</li>
        <li>We'll reply within 2 business days. If a refund is approved, you get an email confirming the amount.</li>
    </ol>

    <h2>How refunds are paid</h2>
    <p>Refunds go back to the card you paid with. Your bank usually shows them within 5–10 business days. You'll see each refund on your order page.</p>

    <h2>Questions</h2>
    <p>Contact <x-legal.field key="entity" placeholder="Business name" /> at <x-legal.field key="email" placeholder="contact email" />.</p>
</x-legal.page>
