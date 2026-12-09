@props(['status'])

@if ($status)
    <div {{ $attributes->merge(['class' => 'chip chip-ok !text-[12.5px] !py-1']) }}>
        {{ $status }}
    </div>
@endif
