@props([
    'amount' => null,
    'color' => 'primary',
    'symbolSize' => 'text-sm',
    'amountSize' => 'text-2xl',
])

@php
    // Emphasised amount (small symbol, large figure); only a Money\Money is accepted, so the
    // currency can never be guessed from a bare number. Colour comes from sn_text_color().
    $parts = $amount instanceof \Money\Money ? sn_money()->formatParts($amount) : null;
    $textColor = sn_text_color($color);
@endphp

<span {{ $attributes->class(['flex items-baseline font-bold', $textColor['class']]) }} @style($textColor['style'])>
    @if ($parts)
        <span class="{{ $symbolSize }} mr-0.5 leading-none">{{ $parts['symbol'] }}</span>
        <span class="{{ $amountSize }} leading-none">{{ $parts['amount'] }}</span>
    @else
        <span class="{{ $amountSize }} leading-none">—</span>
    @endif
</span>
