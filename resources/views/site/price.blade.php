@use('App\Support\Platform')
@php($trial = Platform::trialDays())
<section class="price" id="price"><div><h2>One price for the whole team</h2><p>Add as many people and sites as you like. All features are included.</p></div>
    <div class="tag"><p class="amt"><b>{{ Platform::rupees(Platform::price()) }}</b> a month</p><p>Price in Indian rupees (INR), including taxes. Pay for 1, 3, 6 or 12 months by UPI, card, netbanking or wallet through Cashfree.</p><a class="btn" href="{{ route('register') }}">{{ $trial ? "Try it free for $trial ".Str::plural('day', $trial) : 'Create your account' }}</a></div></section>
