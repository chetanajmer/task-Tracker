@extends('site.layout')
@use('App\Support\Platform')
@php($titles = ['pricing' => 'Products and pricing', 'contact' => 'Contact us', 'terms' => 'Terms and conditions', 'privacy' => 'Privacy policy', 'refund' => 'Refunds and cancellations'])
@php($app = config('app.name'))
@php($who = Platform::get('legal_name'))
@php($mail = Platform::get('email'))
@php($trial = Platform::trialDays())
@php($rs = Platform::rupees(Platform::price()))
@section('title', $titles[$page])
@section('body')
<main class="doc"><h1>{{ $titles[$page] }}</h1>
@if (! in_array($page, ['contact', 'pricing']))<p class="muted">Last updated 24 December 2026</p>@endif
@if ($page === 'contact')
    <p>{{ $app }} is a product of <b>{{ $who }}</b>. Write to us about the app, a payment, a refund or your account. We reply within one working day, Monday to Saturday, 10 am to 7 pm.</p>
    <dl class="facts3">@if ($mail)<dt>Email</dt><dd><a href="mailto:{{ $mail }}">{{ $mail }}</a></dd>@endif @if (Platform::get('address'))<dt>Address</dt><dd>{{ Platform::get('address') }}</dd>@endif<dt>Business name</dt><dd>{{ $who }}</dd>@if (Platform::get('gstin'))<dt>GSTIN</dt><dd>{{ Platform::get('gstin') }}</dd>@endif</dl>
@elseif ($page === 'pricing')
    <p>{{ $app }} is an online service (software) for interior design and site teams to record daily work and send daily reports. It is sold by <b>{{ $who }}</b>. All prices are in Indian rupees (INR) and include taxes.</p>
    <div class="scroll"><table><thead><tr><th>Product</th><th>Access</th><th>Price (INR)</th></tr></thead><tbody>
        @if ($trial)<tr><td>{{ $app }}, free trial</td><td>{{ $trial }} {{ Str::plural('day', $trial) }}</td><td>₹0</td></tr>@endif
        @foreach ([1, 3, 6, 12] as $m)<tr><td>{{ $app }}, whole team</td><td>{{ $m }} {{ Str::plural('month', $m) }}</td><td><b>{{ Platform::rupees(Platform::price() * $m) }}</b></td></tr>@endforeach</tbody></table></div>
    <h2>Included</h2><ul><li>Any number of people and sites</li><li>Daily task lists, one-tap daily reports and tomorrow’s plan</li><li>Site photos, notes, replies and stuck-work alerts</li><li>Weekly view, site history and monthly Excel download</li><li>Works in the browser on phone and computer</li><li>Support by email</li></ul>
    <h2>How buying works</h2><p>Create an account, open Billing, choose a period and pay through Cashfree Payments by UPI, card, netbanking or wallet. Access starts as soon as the payment succeeds, and a receipt is kept under Billing. There is no setup fee and no automatic charge.</p><p><a class="btn" href="{{ route('register') }}">Create your account</a></p>
@elseif ($page === 'terms')
    <p>By creating an account on {{ $app }}, run by {{ $who }}, you agree to these terms.</p>
    <h2>The service</h2><p>{{ $app }} is an online tool for recording a team’s daily work and reports. A company’s admin creates logins for the team and manages them.</p>
    <h2>Your account</h2><p>Keep your PIN private. The company is responsible for what its people do in its account, and for telling its staff that their work entries and photos are visible to its managers.</p>
    @if ($trial)<h2>Free trial</h2><p>A new company can use every feature free for {{ $trial }} {{ Str::plural('day', $trial) }}. No payment details are needed. After that the app pauses until a period is paid for.</p>@endif
    <h2>Price and payment</h2><p>The price is {{ $rs }} a month for one company, in Indian rupees including taxes, unless we have agreed a different price with you. Current prices are on the <a href="{{ route('pricing') }}">pricing page</a>. Payments are handled by Cashfree Payments; we never see or store your card or bank details. Each payment buys the period shown and is not repeated automatically. If you pay early, the new period starts after the current one. A price change does not affect a period you have already paid for.</p>
    <h2>Fair use</h2><p>Don’t use the service for anything unlawful, upload content you have no right to use, or try to reach another company’s data. We may suspend accounts that do.</p>
    <h2>Closing an account</h2><p>You can stop at any time.@if ($mail) To close the account and delete its data, write to {{ $mail }} from the company, giving the admin’s registered mobile number.@endif</p>
    <h2>Availability and liability</h2><p>We work to keep the service running, but it is provided “as is”. Our total liability is limited to what you paid us in the last 12 months.</p>
    <h2>Law</h2><p>Indian law applies. Disputes go to the courts where our business address, shown on the <a href="{{ route('contact') }}">contact page</a>, is located.</p>
@elseif ($page === 'privacy')
    <p>This explains what {{ $who }} collects through {{ $app }} and why.</p>
    <h2>What we keep</h2><p>Names, mobile numbers and roles of the people in a company. The tasks, sites, notes, photos, leave and reports they enter. Payment records such as amount, date and order number. Location data hidden inside uploaded photos is removed. If someone turns on notifications, we keep the address their browser gives us for that device until they log out.</p>
    <h2>How it is used</h2><p>Only to run the service, take payments and help you when you ask. We don’t sell data or show ads.</p>
    <h2>Who can see it</h2><p>A person sees their own work. Managers of the same company see their team’s work. Other companies can’t see any of it. Payments are processed by Cashfree Payments, which receives the payer’s name and mobile number. Notifications travel encrypted through the browser maker’s service, such as Google, Apple or Mozilla.</p>
    <h2>Safety</h2><p>Connections are encrypted and PINs are stored so that they can’t be read back. Photos open only for people who are allowed to see them.</p>
    <h2>Cookies</h2><p>We use only the cookies that keep you logged in and protect forms.</p>
    <h2>Deleting data</h2><p>Staff can ask their company’s admin. Companies can write to us{{ $mail ? " at $mail" : '' }} to have their account and data deleted.</p>
@else
    <h2>Cancellation</h2><p>There is no automatic renewal, so there is nothing to cancel. If you don’t pay again, the plan simply ends on its last day.</p>
    <h2>Refunds</h2><p>If the app doesn’t suit you, write to us within 7 days of your first payment and we refund it in full. Later payments are not refunded, except when you were charged twice or by mistake.</p>
    <h2>How to ask</h2><p>{{ $mail ? "Email $mail" : 'Write to us through the contact page' }} with your registered mobile number and the order number from your receipt. We answer within 2 working days. An approved refund goes back to the way you paid within 5 to 7 working days.</p>
    <h2>Money deducted but no access</h2><p>This usually corrects itself in a few minutes. If it doesn’t, send us the order number and we will either start your access or refund the payment within 5 to 7 working days.</p>
    <h2>Delivery</h2><p>{{ $app }} is an online service. Access starts right after payment. Nothing is shipped.</p>
@endif
</main>
@endsection
