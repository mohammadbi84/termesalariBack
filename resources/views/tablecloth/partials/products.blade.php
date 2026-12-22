@foreach ($tablecloths as $key => $tablecloth)
    @php
        $modelName = class_basename($tablecloth);

        $showRoutes = [
            'Tablecloth' => 'tablecloth.show',
            'Pillow' => 'pillow.show',
            'Prayermat' => 'prayermat.show',
            'Bedcover' => 'bedcover.show',
            'Fabric' => 'fabric.show',
        ];
        $showRouteName = $showRoutes[$modelName] ?? null;
        $showRoute =
            $showRouteName && \Illuminate\Support\Facades\Route::has($showRouteName)
                ? route($showRouteName, [$tablecloth->id])
                : '#';

        $firstImage = $tablecloth->images->sortBy('ordering')->first();
        $imageUrl = $firstImage ? asset('/storage/' . $firstImage->name) : asset('/storage/no-image.jpg');

        $prices = $tablecloth->prices->where('local', 'تومان')->first();

        $price = 0;
        $off = 0;
        if ($prices) {
            if ($prices->offPrice > 0) {
                if ($prices->offType == 'مبلغ') {
                    $price = $prices->price - $prices->offPrice;
                    $off = $prices->offPrice;
                } elseif ($prices->offType == 'درصد') {
                    $off = $prices->price * ($prices->offPrice / 100);
                    $price = $prices->price - $off;
                }
            } else {
                $price = $prices->price;
            }
        }

        $commentsCount = $tablecloth->comments->count();
        $score = $commentsCount > 0 ? $tablecloth->comments->sum('score') / $commentsCount : 0;
        $scorePercent = ($score * 100) / 5;

        $isFavorite = Auth::check() && $tablecloth->favorites->where('user_id', Auth::id())->count() > 0;
    @endphp

    <div class="col-12 col-sm-6 col-lg-4 col-item">
        <div class="product-card">
            @if ($tablecloth->quantity <= 0)
                <div class="discount-squer discount-squer-front"
                    style="position: absolute;top: -7px;left: 20px;z-index:1;">
                    <img src="{{ asset('shop/assets/svgs/outofstock.svg') }}" width="100" alt="discount">
                    <span class="d-flex"
                        style="font-size: 12px;font-weight: 800;position: absolute;right: 11px;top: 7px;">
                        <span class="me-1" style="font-size: 13px;">{{ __('products.out_of_stock') }}</span>
                    </span>
                </div>
            @endif

            <a href="{{ $showRoute }}">
                <div class="product-img-wrapper">
                    <img src="{{ $imageUrl }}" alt="">
                </div>
            </a>

            <div class="card-body">
                <h5 class="product-title">
                    @php
                        $name =
                            ($tablecloth->category->title ?? '') .
                            ' ' .
                            __('products.design') .
                            ' ' .
                            ($tablecloth->color_design->design->title ?? '') .
                            ' ' .
                            __('products.color') .
                            ' ' .
                            ($tablecloth->color_design->color->color ?? '');
                    @endphp
                    {{ Str::limit($name, 35) }}
                </h5>

                <div class="stars text-end">
                    <small class="text-muted ms-2">
                        {{ $tablecloth->category->title ?? '' }}
                    </small>
                </div>

                <small class="text-danger ms-2 mb-2 fs-16">
                    @if ($tablecloth->quantity > 0 && $tablecloth->quantity <= 5)
                        <i class="fas fa-bell" style="color: #ef3a4e"></i>
                    @endif
                    @if ($tablecloth->quantity == 0)
                        <span class="text-white">ا</span>
                    @elseif($tablecloth->quantity <= 5)
                        {{ __('products.less_than_5') }} .
                    @else
                        <span class="text-white">ا</span>
                    @endif
                </small>

                <div class="product-price w-100 d-flex justify-content-between align-items-center mb-2">
                    <div class="d-flex flex-grow-1 align-items-center justify-content-start gap-1">
                        <div class="text-center cell-div">
                            <span class="sell-count d-block">{{ $tablecloth->orderitems->sum('count') }}</span>
                            <span class="sell-text">{{ __('products.sales') }}</span>
                        </div>
                        <div class="text-center">
                            <span class="rate-count d-block">{{ round($scorePercent) }}%</span>
                            <span class="rate-text">{{ __('products.satisfaction') }}</span>
                        </div>
                        <div class="text-center">
                            <span class="rate-count d-block text-success">A</span>
                            <span class="rate-text">{{ __('products.guarantee') }}</span>
                        </div>
                    </div>

                    <div class="d-flex flex-column border-end border-2 pe-2 price-flex-col">
                        @if ($tablecloth->quantity != 0 && $prices)
                            @if ($prices->offPrice > 0)
                                <div class="row g-0">
                                    <div class="col-8 text-primary text-start ps-1">
                                        <del class="product-price-off">{{ number_format($prices->price) }}</del>
                                    </div>
                                    <div class="col-4">
                                        <span class="badge bg-primary product-off">
                                            @if ($prices->offType == 'مبلغ')
                                                {{ round(($prices->offPrice * 100) / $prices->price, 0) }}%
                                            @elseif($prices->offType == 'درصد')
                                                {{ $prices->offPrice }}%
                                            @endif
                                        </span>
                                    </div>
                                </div>
                                <div class="row g-0">
                                    <div class="col-9 product-price text-start ps-1">
                                        {{ number_format($price) }}
                                    </div>
                                    <div class="col-3 fs-small">
                                        @if (app()->getLocale() == 'en')
                                            <img src="{{ asset('shop/assets/svgs/price_e.svg') }}" alt="Price"
                                                width="20" height="20">
                                        @else
                                            <img src="{{ asset('shop/assets/svgs/price.svg') }}" alt="Price"
                                                width="20" height="20">
                                        @endif
                                    </div>
                                </div>
                            @else
                                <span class="price">
                                    {{ number_format($prices->price) }}
                                    @if (app()->getLocale() == 'en')
                                        <img src="{{ asset('shop/assets/svgs/price_e.svg') }}" alt="Price"
                                            width="20" height="20">
                                    @else
                                        <img src="{{ asset('shop/assets/svgs/price.svg') }}" alt="Price"
                                            width="20" height="20">
                                    @endif
                                </span>
                            @endif
                        @elseif ($tablecloth->quantity == 0)
                            <a href="#" class="btn btn-tell px-3">{{ __('products.notify_me') }}</a>
                        @else
                            <span class="price">تماس بگیرید</span>
                        @endif
                    </div>
                </div>

                <div class="row footer_row">
                    <div class="col-7 p-0 pe-2 py-2 pb-3 bg-white">
                        <div class="row g-0">
                            <div class="col-3 d-flex justify-content-start align-items-center">
                                <button
                                    class="buy-button add-to-cart favorites-btn @if ($isFavorite) active @endif"
                                    data-bs-toggle="tooltip" data-bs-placement="top"
                                    title="{{ __('products.add_to_favorites') }}" data-image="{{ $imageUrl }}"
                                    data-moddel="{{ $modelName }}"
                                    data-design="{{ $tablecloth->color_design->design->title ?? '' }}"
                                    data-color="{{ $tablecloth->color_design->color->color ?? '' }}"
                                    data-title="{{ $tablecloth->category->title ?? '' }}"
                                    data-price="{{ $prices->price ?? 0 }}" data-pay="{{ $price }}"
                                    data-off="{{ $off }}" data-offType="{{ $prices->offType ?? '' }}"
                                    data-local="{{ $prices->local ?? 'تومان' }}" data-id="{{ $tablecloth->id }}"
                                    data-model="{{ $modelName }}">
                                    <i
                                        class="@if ($isFavorite) fa-solid @else fa-regular @endif fa-heart text-danger"></i>
                                </button>
                            </div>

                            <div class="col-3 d-flex justify-content-start align-items-center">
                                <button class="buy-button add-to-cart compare" data-bs-toggle="tooltip"
                                    data-bs-placement="top" title="{{ __('products.compare_tooltip') }}"
                                    data-image="{{ $imageUrl }}" data-moddel="{{ $modelName }}"
                                    data-design="{{ $tablecloth->color_design->design->title ?? '' }}"
                                    data-color="{{ $tablecloth->color_design->color->color ?? '' }}"
                                    data-title="{{ $tablecloth->category->title ?? '' }}"
                                    data-price="{{ $prices->price ?? 0 }}" data-pay="{{ $price }}"
                                    data-off="{{ $off }}" data-offType="{{ $prices->offType ?? '' }}"
                                    data-local="{{ $prices->local ?? 'تومان' }}" data-id="{{ $tablecloth->id }}"
                                    data-model="{{ $modelName }}">
                                    <i class="fa-solid fa-shuffle"></i>
                                </button>
                            </div>

                            <div class="col-3 d-flex justify-content-start align-items-center">
                                <a href="{{ $showRoute }}" data-bs-toggle="tooltip" data-bs-placement="top"
                                    title="{{ __('products.view_product') }}"
                                    class="buy-button add-to-cart d-flex justify-content-center align-items-center text-decoration-none">
                                    <i class="fa-solid fa-eye" style="top: -1px"></i>
                                </a>
                            </div>

                            <div class="col-3 d-flex justify-content-start align-items-center">
                                <button data-bs-toggle="tooltip" data-bs-placement="top"
                                    title="{{ __('products.add_to_cart') }}"
                                    class="buy-button add-to-cart @if ($tablecloth->quantity != 0) addToCart @endif"
                                    data-image="{{ $imageUrl }}" data-id="{{ $tablecloth->id }}"
                                    data-moddel="{{ $modelName }}"
                                    data-design="{{ $tablecloth->color_design->design->title ?? '' }}"
                                    data-color="{{ $tablecloth->color_design->color->color ?? '' }}"
                                    data-title="{{ $tablecloth->category->title ?? '' }}"
                                    data-price="{{ $prices->price ?? 0 }}" data-pay="{{ $price }}"
                                    data-off="{{ $off }}" data-offType="{{ $prices->offType ?? '' }}"
                                    data-local="{{ $prices->local ?? 'تومان' }}">
                                    <i class="fa-solid fa-cart-plus"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endforeach

<div class="col-12 d-flex justify-content-center mt-4">
    {!! $tablecloths->withQueryString()->links() !!}
</div>
