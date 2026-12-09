@props(['status'])
<span {{ $attributes->merge(['class' => 'chip '.$status->chip()]) }}><span class="dot"></span>{{ $status->label() }}</span>
