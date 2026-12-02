@php
    use App\Enums\Trend;
    use function Filament\Support\get_color_css_variables;

    /** @var \App\Models\Product $product */
    /** @var \App\Dto\PriceCacheDto $latestPrice */
    $latestPrice = $product->getPriceCache()->first();

    // PriceBuddies: link for the "Go to deal" button. The price cache only has a URL once a
    // price was scraped with it, so fall back to the product's first shop link.
    $dealUrl = $latestPrice?->getUrl() ?: $product->urls->first()?->buy_url;

    // PriceBuddies: lowest and highest price ever seen for this product, across all its shops.
    $allPrices = $product->getPriceCache()
        ->flatMap(fn ($cache) => $cache->getHistory()->values())
        ->map(fn ($price) => (float) $price)
        ->filter(fn (float $price) => $price > 0);

@endphp
<div
    style="{{ Filament\Support\get_color_css_variables(Trend::getColor($product->trend), shades: [300, 500, 400, 600, 800]) }}"
    {{ $attributes->merge(['class' => 'pb-expandable-stat display-block w-full rounded-xl bg-gray-100 dark:bg-gray-800/30 shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10']) }}
    x-data="{ expanded: false }"
>
    <div class="flex">
        <div
            class="flex-1 bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10 rounded-r-xl"
            :class="expanded ? 'rounded-bl-none' : ''"
            style="position: relative"
        >
            <a class="flex gap-2" href="{{ $product->view_url }}">
                <div @class(['w-20 h-20 min-w-20 m-2 rounded-md overflow-hidden p-1 flex items-center', 'cursor-grab' => $draggable]) @if ($draggable) x-sortable-handle @endif>
                    <x-product-image :product="$product" />
                </div>
                <div class="my-1 flex flex-col min-w-0 justify-center" style="width: calc(100% - 5rem)">
                    <h3
                        class="mb-1 mt-2 text-sm text-gray-500 dark:text-gray-400 font-bold truncate min-w-0"
                        style="max-width: 13rem"
                        title="{{ $product->title }}"
                    >
                        {{ $product->title }}
                    </h3>
                    <div>
                        @if ($latestPrice)
                            @if ($latestPrice->hasVisiblePrice())
                                <span class="text-3xl font-semibold leading-none">
                                    {{ $latestPrice->getUnitPriceFormatted() }}
                                </span>

                            @else
                                <span class="text-lg font-semibold text-gray-500 dark:text-gray-400">
                                    {{ __('Unavailable') }}
                                </span>
                            @endif
                            <span class="text-xs text-gray-500 dark:text-gray-400 font-bold display-block">
                                @if ($latestPrice->hasPriceFactor())
                                    {{ __('per :unit', ['unit' => $latestPrice->getUnitOfMeasure()]) }}
                                @endif
                                {{ '@'.$latestPrice->getStoreName() }}
                            </span>
                        @else
                            <span class="text-lg font-semibold text-gray-500 dark:text-gray-400">
                                {{ __('Unavailable') }}
                            </span>
                        @endif
                    </div>
                    @if ($latestPrice && $allPrices->isNotEmpty())
                        <span class="pb-card-range text-xs text-gray-500 dark:text-gray-400 block mt-1">
                            <span title="{{ __('Lowest price seen') }}">&#8595; {{ __('Lowest') }} <strong style="color: rgb(var(--success-500))">{{ $latestPrice->formatPrice($allPrices->min()) }}</strong></span>
                            <span class="mx-1">&middot;</span>
                            <span title="{{ __('Highest price seen') }}">&#8593; {{ __('Highest') }} <strong style="color: rgb(var(--danger-500))">{{ $latestPrice->formatPrice($allPrices->max()) }}</strong></span>
                        </span>
                    @endif
                    @if ($latestPrice?->hasPriceFactor())
                        <span class="text-xs text-gray-500 dark:text-gray-400 block mb-2 mt-1">
                            <x-price-factor-price :cache="$latestPrice" />
                        </span>
                    @endif
                    <div class="pb-card-badges block mb-2">
                        @include('components.product-badges', ['product' => $product])
                    </div>
                </div>
            </a>

            {{-- PriceBuddies: open the (cheapest) offer itself in a new tab. --}}
            @if ($dealUrl)
                <a
                    href="{{ $dealUrl }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    style="position: absolute; bottom: calc(40px + .5rem); right: .5rem"
                    class="pb-card-shop-link inline-flex items-center gap-1 rounded-lg px-2 py-1 text-xs font-semibold text-primary-600 dark:text-primary-400 bg-primary-50 dark:bg-primary-400/10 ring-1 ring-primary-600/20 dark:ring-primary-400/30 hover:bg-primary-100 dark:hover:bg-primary-400/20"
                    title="{{ __('Open the offer in a new tab') }}"
                >
                    <x-filament::icon icon="heroicon-m-arrow-top-right-on-square" class="h-4 w-4" />
                    {{ __('Go to deal') }}
                </a>
            @endif

            <div class="bg-custom-400/10 hover:bg-custom-400/20 rounded-br overflow-hidden">
                <x-range-chart :product="$product" height="40px"/>
            </div>

        </div>
        <div class="pb-expandable-stat__context">
            <button
                class="pb-expandable-stat__context-button h-full opacity-50 hover:opacity-100 py-3 bg-gray-100 dark:bg-gray-950 rounded-xl border dark:border-gray-500 border-neutral-500/50 dark:hover:border-neutral-700 border-t-0 border-r-0 rounded-tl-none rounded-br-none"
                :class="expanded ? 'items-end' : 'collapsed items-start'"
                @click="expanded = !expanded"
            >
                <x-filament::icon icon="heroicon-s-chevron-up" class="h-5 w-5"/>
            </button>
        </div>
    </div>

    @livewire('product-card-detail', ['product' => $product, 'showNextCheck' => false], key('product-card-detail-'.$product->id))
</div>
