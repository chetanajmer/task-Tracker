@extends('site.layout')
@use('App\Support\Platform')
@section('body')
@php($trial = Platform::trialDays())
@php($cta = $trial ? "Try it free for $trial ".Str::plural('day', $trial) : 'Create your account')
<main class="home">
<section class="hero"><div><h1>Know what your team did today, without calling anyone.</h1><p class="lead">Designers and site supervisors tick off their work on the phone. In the evening one tap sends the report, and you read the whole team’s day in a minute.</p>
    <p class="go2"><a class="btn" href="{{ route('register') }}">{{ $cta }}</a><span>{{ $trial ? 'No payment needed to start' : Platform::rupees(Platform::price()).' a month' }}</span></p></div>
    <div class="phones"><img class="ph a" src="/site/manager.webp" alt="Manager’s screen: three of five reports in, with stuck work on top" width="390" height="844"><img class="ph b" src="/site/staff.webp" alt="Staff screen: today’s tasks with ticks" width="390" height="844"></div></section>
<section class="how"><h2>How a day goes</h2><ol>
    <li><time>10 am</time><h3>Everyone adds today’s work</h3><p>Type it or tap a common one like “Site visit”. Yesterday’s unfinished work is already there, and tasks you give show up too.</p></li>
    <li><time>All day</time><h3>Tick it when it is done</h3><p>Add a site photo or a note. If something is stuck, mark it, and you see it straight away.</p></li>
    <li><time>7 pm</time><h3>Send the report in one tap</h3><p>There is no form to fill in. The ticked list is the report, with a line for tomorrow’s plan.</p></li></ol></section>
<section class="feat"><h2>What the manager gets</h2><ul>
    <li><h3>One page for the whole team</h3><p>Who has sent, who hasn’t, and what each person finished.</p></li><li><h3>Stuck work first</h3><p>“Tile code not confirmed” reaches you before the mason sits idle.</p></li><li><h3>WhatsApp reminders</h3><p>One tap opens a message to whoever hasn’t sent a report.</p></li>
    <li><h3>Every site’s history</h3><p>Open a project and see the work and photos, day by day.</p></li><li><h3>The week at a glance</h3><p>Sent, late, missed and leave for each person.</p></li><li><h3>Excel download</h3><p>Take a full month out whenever you need it.</p></li></ul></section>
@include('site.price')
<section class="ask"><h2>Questions</h2>
    <details><summary>Does my team need to install something?</summary><p>No. They open a link, log in with their mobile number and PIN, and can add it to the home screen like an app.</p></details>
    <details><summary>Will I be charged every month by itself?</summary><p>No. You pay for the months you choose, and nothing is taken again until you pay yourself.</p></details>
    <details><summary>What happens to our reports if we stop paying?</summary><p>The app pauses and your data stays. It opens again when you renew.</p></details>
    <details><summary>Can other companies see our work?</summary><p>No. Each company sees only its own people, sites, reports and photos.</p></details></section>
</main>
@endsection
