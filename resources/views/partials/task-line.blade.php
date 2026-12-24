{{-- One task inside a finished report (read only). Needs $t --}}
<li class="line {{ $t->status }}">
    <span class="mark" title="{{ $t->label() }}">@if ($t->status === 'done')<x-icon n="check" />@elseif ($t->status === 'stuck')!@endif</span>
    <div>
        <span class="ttl">{{ $t->title }}</span>
        <span class="tags">@unless ($t->status === 'done')<b class="st {{ $t->status }}">{{ $t->label() }}</b>@endunless
            @if ($t->site)<span>{{ $t->site->name }}</span>@endif
            @if ($t->age())<span>since {{ \App\Support\Days::show($t->since, 'j M') }}</span>@endif</span>
        @if ($t->note)<p class="note">{{ $t->note }}</p>@endif
        @if ($t->photos->isNotEmpty())<div class="pics">@foreach ($t->photos as $p)<a href="{{ route('photo', [$p, 'full']) }}" data-photo><img src="{{ route('photo', [$p, 'thumb']) }}" alt="Photo of {{ $t->title }}" loading="lazy"></a>@endforeach</div>@endif
    </div>
</li>
