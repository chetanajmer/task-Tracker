@props(['u'])
<span class="face f{{ $u->id % 8 }}" aria-hidden="true">{{ $u->initials() }}</span>
