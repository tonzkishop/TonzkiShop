{{-- "TONZKI" wordmark styled after the logo, with the red "MC SHOP" racing tag.
     Pass dark for black surfaces (sidebar, brand panel); size it with text-* classes. --}}
@props(['dark' => false])

<span {{ $attributes->class(['t-wordmark', 't-wordmark-dark' => $dark]) }}>
    <span>T<span class="t-wordmark-onz">onz</span><span class="t-wordmark-ki">ki</span></span>
    <span class="t-race-tag t-race-tag-sm"><span class="t-race-tag-bar">MC Shop</span></span>
</span>
