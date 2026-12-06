@extends('customer.layouts.app')

@section('head-tag')
    <title>Shoping Cart</title>

    <style>
        .total-price {
            font-size: 16px;
            font-weight: 600;
            color: #222;
        }

        .delete-box {
            position: absolute;
            right: 5px;
            bottom: 5px;

            width: 26px;
            height: 26px;

            display: flex;
            align-items: center;
            justify-content: center;

            cursor: pointer;
        }

        .delete-box a {
            color: #b9b9b9;
            font-size: 18px;
            line-height: 0;
            transition: 0.2s;
        }

        .delete-box a:hover {
            color: #e60023;
            transform: scale(1.15);
        }


        /* ///////////////////////////////////////////////////////////// */

        /* استایل دکمه‌ها تعداد*/
        .btn-qty {
            color: #4c4c4c;
            border: none;
            padding: 0 18px;
            font-size: 18px;
            cursor: pointer;
            transition: 0.4s;
            height: 40px;
        }

        .btn-qty:hover {
            border-radius: 2px;
            background-color: #717fe0;
            color: #fff;
        }

        .btn-qty:active {
            background-color: #717fe0;

        }

        /* استایل input */
        .qty-input {
            background-color: #f8f9fa;
            width: 50px;
            text-align: center;
            border: none;
            outline: none;
            font-size: 16px;
            height: 40px;
        }

        /* ///////////////////////////////////////////////////////////// */


        /* ROW */
        .table_row {
            position: relative;
        }

        /* IMAGE BOX */
        .cart-img-box {
            width: 100px;
            height: 125px;
            border-radius: 4px;
            overflow: hidden;
            background: #f4f4f4;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .cart-img-box img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        /* PRODUCT INFO */
        .product-info {
            font-size: 14px;
            color: #444;
        }

        .product-info strong {
            display: block;
            font-size: 15px;
            margin-bottom: 4px;
        }

        .product-attr {
            font-size: 11px;
            color: #666;
            margin-top: 4px;
        }

        /* PRICE */
        .price-box {
            font-size: 16px;
            font-weight: 600;
            color: #222;
        }

        .price-old {
            text-decoration: line-through;
            color: #999;
            font-size: 13px;
            margin-right: 6px;
        }

        .price-discount {
            color: #e60023;
            font-weight: bold;
            font-size: 12px;
        }

        /* TOTAL-PRICE */
        .total-price {
            font-size: 16px;
            font-weight: 600;
            color: #222;
        }

        /* DELETE */
        .delete-box {
            right: 5px;
            bottom: 5px;
            width: 24px;
            height: 24px;
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 999;
        }

        .delete-box a {
            color: #c0c0c0;
            font-size: 18px;
            line-height: 0;
            transition: 0.2s;
        }

        .delete-box a:hover {
            color: #e60023;
            transform: scale(1.2);
        }

        .column-5 {
            padding-right: 39px;
        }
    </style>
@endsection

@section('content')
    @include('admin.alerts.toast.success')
    @include('admin.alerts.toast.error')

    <!-- breadcrumb -->
    <div class="container">
        <div class="bread-crumb flex-w p-l-25 p-r-15 p-t-30 p-lr-0-lg">
            <a href="{{ route('customer.home') }}" class="stext-109 cl8 hov-cl1 trans-04">
                Home
                <i class="fa fa-angle-right m-l-9 m-r-10" aria-hidden="true"></i>
            </a>

            <span class="stext-109 cl4">
                Shoping Cart
            </span>
        </div>
    </div>


    <!-- Shoping Cart -->
    <form class="bg0 p-t-75 p-b-85">
        <div class="container">
            <div class="row">
                <div class="col-lg-10 col-xl-7 m-lr-auto m-b-50">
                    <div class="m-l-25 m-r--38 m-lr-0-xl">
                        <div class="wrap-table-shopping-cart">
                            <table class="table-shopping-cart">
                                <tr class="table_head">
                                    <th class="column-1">Product</th>
                                    <th class="column-2"></th>
                                    <th class="column-3">Price</th>
                                    <th class="column-4">Quantity</th>
                                    <th class="column-5">Total</th>
                                </tr>

                                @if ($cartItems->count() >= 1)
                                    @foreach ($cartItems as $item)
                                        @php
                                            $price = $item->productVariant?->price;
                                            $finalPrice = $price;
                                            $amazingSaleDiscount = null;

                                            // تخفیف شگفت انگیز
                                            $activeAmazingSale = $item->productVariant->has_amazing_sale
                                                ? $item->productVariant->activeAmazingSale
                                                : null;

                                            if ($activeAmazingSale) {
                                                $amazingSaleDiscount = $item->productVariant->discount_percentage;
                                                $finalPrice = $item->productVariant->final_price;
                                            }

                                            // قیمت نهایی تک آیتم
                                            $totalItemPrice = $item->quantity * $finalPrice;

                                        @endphp

                                        <tr class="table_row">

                                            <!-- IMAGE -->
                                            <td class="column-1">
                                                <div class="cart-img-box">
                                                    <img
                                                        src="{{ asset($item->productVariant->product->image['indexArray']['main']) }}">
                                                </div>
                                            </td>

                                            <!-- PRODUCT INFO -->
                                            <td class="column-2 product-info">
                                                <strong>{{ $item->productVariant?->product->name }}</strong>

                                                <div class="product-attr">
                                                    Color :
                                                    @if ($item->productVariant->color)
                                                        {{ $item->productVariant->color->name }}
                                                        <span
                                                            style="display:inline-block; width:10px; height:10px; border-radius:3px; margin-left:4px;
                                                        background: {{ $item->productVariant->color->hex_code }};">
                                                        </span>
                                                    @else
                                                        -
                                                    @endif
                                                    <br>
                                                    Size : {{ $item->productVariant->size->name ?? '-' }}
                                                </div>
                                            </td>

                                            <!-- PRICE -->
                                            <td class="column-3" style="vertical-align: middle;">
                                                @if ($activeAmazingSale)
                                                    <div class="price-discount">{{ $amazingSaleDiscount }}% OFF</div>
                                                    <span class="price-old">${{ number_format($price, 2) }}</span>
                                                    <span class="price-box">${{ number_format($finalPrice, 2) }}</span>
                                                @else
                                                    <span class="price-box">${{ number_format($price, 2) }}</span>
                                                @endif
                                            </td>

                                            <!-- QUANTITY -->
                                            <td class="column-4" style="vertical-align: middle;">
                                                <div class="d-flex align-items-center border overflow-hidden qty-wrapper"
                                                    style="width: max-content; border-radius: 2px;">

                                                    <button type="button" class="btn-qty minus">−</button>

                                                    <input type="number" value="{{ $item->quantity }}" min="1"
                                                        data-id="{{ $item->id }}"
                                                        class="qty-input mtext-104 cl3 txt-center">

                                                    <button type="button" class="btn-qty plus">+</button>
                                                </div>
                                            </td>

                                            <!-- TOTAL-ITEM + DELETE -->
                                            <td class="column-5">
                                                <span class="total-price">${{ number_format($totalItemPrice, 2) }}</span>
                                            </td>
                                            {{-- DELETE button --}}
                                            <td class="column-6">
                                                <div class="delete-box">
                                                    <a
                                                        href="{{ route('customer.sales-process.remove-from-cart', $item) }}">
                                                        <i class="fa fa-trash"></i>
                                                    </a>
                                                </div>
                                            </td>

                                        </tr>
                                    @endforeach
                                @endif


                            </table>


                        </div>

                        <div class="flex-w flex-sb-m bor15 p-t-18 p-b-15 p-lr-40 p-lr-15-sm">
                            @if ($cartItems->count() >= 1)
                                <div class="flex-w flex-m m-r-20 m-tb-5">
                                    <input class="stext-104 cl2 plh4 size-117 bor13 p-lr-20 m-r-10 m-tb-5" type="text"
                                        name="coupon" id="coupon" placeholder="Coupon Code"
                                        @if (session('applied_coupon')) readonly value="{{ session('applied_coupon') }}" @endif>

                                    <button type="button" id="couponButton"
                                        @if (session('applied_coupon')) disabled @endif>
                                        <div
                                            class="flex-c-m stext-101 cl2 size-118 bg8 bor13 hov-btn3 p-lr-15 trans-04 pointer m-tb-5">
                                            Apply coupon
                                        </div>
                                    </button>
                                    <p class="text-danger pl-3" id="errorMessage" style="font-size:14px"></p>
                                </div>
                            @else
                                <div class="flex-w flex-m m-r-20 m-tb-5">
                                    <p class="text-danger">no products were found in your shoping cart.</p>
                                </div>
                            @endif
                        </div>

                    </div>
                </div>

                <div class="col-sm-10 col-lg-7 col-xl-5 m-lr-auto m-b-50">
                    <div class="bor10 p-lr-37 p-t-30 p-b-40 m-l-63 m-r-40 m-lr-0-xl p-lr-15-sm">
                        <h4 class="mtext-109 cl2 p-b-30">
                            Cart Totals
                        </h4>

                        <div class="flex-w flex-t p-b-13">
                            <div class="size-209">
                                <span class="stext-110 cl2">
                                    Product prices(<span
                                        id="cartItemsCountValue">{{ $cartItems->sum('quantity') }}</span>):
                                </span>
                            </div>

                            <div class="size-208">
                                <span class="mtext-110 cl2" id="productPrices">
                                    ${{ rtrim(rtrim(number_format($totals['productPrices'], 2), '0'), '.') }}
                                </span>
                            </div>
                        </div>

                        <div class="flex-w flex-t @if (!($commonDiscount && $totals['commonDiscountAmount'] > 0)) bor12 @endif p-b-13"
                            id="productDiscountsRow">
                            <div class="size-209">
                                <span class="stext-110 cl2">
                                    Product discounts:
                                </span>
                            </div>

                            <div class="size-208">
                                <span class="mtext-110 cl2 text-danger" id="productDiscounts">
                                    ${{ rtrim(rtrim(number_format($totals['productDiscounts'], 2), '0'), '.') }}
                                </span>
                            </div>
                        </div>


                        <div class="flex-w flex-t bor12 p-b-13 bor12" id="commonDiscountRow"
                            @if (!($commonDiscount && $totals['commonDiscountAmount'] > 0)) hidden @endif>

                            <div class="size-209">
                                <span class="stext-110 cl2">
                                    Common discount:
                                </span>
                            </div>

                            <div class="size-208">
                                <span class="mtext-110 cl2 text-danger" id="commonDiscountPercentage">
                                    {{ $commonDiscount?->percentage }}%
                                </span>
                                - <span class="mtext-110 cl2 text-warning" id="commonDiscountAmount">
                                    ${{ number_format($totals['commonDiscountAmount'], 2) }}
                                </span>
                            </div>

                        </div>

                        <div class="flex-w flex-t p-b-13 pt-3" id="couponDiscountBox"
                            @if ($totals['couponDiscount'] <= 0) hidden @endif>
                            <div class="size-209">
                                <span class="stext-110 cl2">
                                    Coupon discount:
                                </span>
                            </div>

                            <div class="size-208">
                                <span class="mtext-110 cl2 text-danger" id="couponDiscountValue">
                                    ${{ number_format($totals['couponDiscount'], 2) }}
                                </span>
                            </div>
                        </div>

                        <div class="flex-w flex-t p-t-27 p-b-33">
                            <div class="size-208">
                                <span class="mtext-101 cl2">
                                    Total:
                                </span>
                            </div>

                            <div class="size-209 p-t-1">
                                <span class="mtext-110 cl2" id="totalCartPrice">
                                    ${{ rtrim(rtrim(number_format($totals['totalCartPrice'], 2), '0'), '.') }}
                                </span>
                            </div>
                        </div>

                        <a href="{{ route('customer.sales-process.address-and-delivery') }}"
                            class="flex-c-m stext-101 cl0 size-116 bg3 bor14 hov-btn3 p-lr-15 trans-04 pointer">
                            Proceed to Checkout
                        </a>
                    </div>

                    @if ($commonDiscount && $cartItems->count() >= 1)
                        <div id="common-discount-info-box"
                            class="alert alert {{ $totals['productPrices'] - $totals['productDiscounts'] >= $commonDiscount->minimal_order_amount ? 'alert-success' : 'alert-warning' }}
                            p-lr-20 p-t-15 p-b-20 m-l-63 m-r-40 m-lr-0-xl "
                            data-minimal="{{ $commonDiscount->minimal_order_amount }}"
                            data-percentage="{{ $commonDiscount->percentage }}"
                            data-maximum="{{ $commonDiscount->maximum_discount }}"
                            data-discount-ceiling="{{ $commonDiscount->discount_ceiling ?? '' }}"
                            style="font-size: 14px;">
                            <i class="fa fa-info-circle m-r-5"></i>

                            <span id="common-discount-text">
                                @if ($totals['productPrices'] - $totals['productDiscounts'] >= $commonDiscount->minimal_order_amount)
                                    {{-- حالت تبریک --}}
                                    You've unlocked a <strong>{{ $commonDiscount->percentage }}%</strong> common discount!
                                    @if ($commonDiscount->discount_ceiling)
                                        (Max discount:
                                        <strong>${{ number_format($commonDiscount->discount_ceiling, 2) }}</strong>)
                                    @endif
                                @else
                                    {{-- حالت شرط --}}

                                    Spend at least <strong>${{ number_format($commonDiscount->minimal_order_amount, 2) }}
                                    </strong> to get a <strong>{{ $commonDiscount->percentage }}%</strong> common
                                    discount.”
                                @endif
                            </span>

                        </div>
                    @endif
                </div>



            </div>
        </div>
    </form>
@endsection

@section('script')
    <!--===============================================================================================-->
    <script src="{{ asset('customer-assets/vendor/select2/select2.min.js') }}"></script>

    <script>
        $(".js-select2").each(function() {
            $(this).select2({
                minimumResultsForSearch: 20,
                dropdownParent: $(this).next('.dropDownSelect2')
            });
        })
    </script>
    <!--===============================================================================================-->
    <script src="{{ asset('customer-assets/vendor/MagnificPopup/jquery.magnific-popup.min.js') }}"></script>
    <!--===============================================================================================-->
    <script>
        $('.js-pscroll').each(function() {
            $(this).css('position', 'relative');
            $(this).css('overflow', 'hidden');
            var ps = new PerfectScrollbar(this, {
                wheelSpeed: 1,
                scrollingThreshold: 1000,
                wheelPropagation: false,
            });

            $(window).on('resize', function() {
                ps.update();
            })
        });
    </script>
    <!--===============================================================================================-->

    <script>
        // =============================
        // مدیریت تعداد محصول
        // =============================

        document.querySelectorAll('.qty-wrapper').forEach(wrapper => {

            let input = wrapper.querySelector('.qty-input')
            let btnPlus = wrapper.querySelector('.btn-qty.plus')
            let btnMinus = wrapper.querySelector('.btn-qty.minus')

            // تغییر دستی مقدار
            input.addEventListener('input', function() {
                if (input.value < 1) input.value = 1
                updateCartQuantity(input)
            })

            // دکمه +
            btnPlus.addEventListener('click', function() {
                let current = parseInt(input.value || 1);
                let next = current + 1;
                if (next > 10) next = 10; // محدودیت کاربر
                input.value = next;
                input.dispatchEvent(new Event('input'))
            })

            // دکمه -
            btnMinus.addEventListener('click', function() {
                let val = parseInt(input.value || 1) - 1
                input.value = val < 1 ? 1 : val
                input.dispatchEvent(new Event('input'))
            })

        })

        // =============================
        // آپدیت سبد خرید
        // =============================

        function updateCartQuantity(input) {

            let quantity = input.value
            let cartItemId = input.dataset.id
            let row = input.closest('.table_row')

            fetch("{{ route('customer.sales-process.update-shoping-cart') }}", {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json",
                        "Accept": "application/json",
                        "X-CSRF-TOKEN": "{{ csrf_token() }}"
                    },
                    body: JSON.stringify({
                        cart_item_id: cartItemId,
                        quantity: quantity
                    })
                })
                .then(res => res.json())
                .then(data => {
                    // اگر آیتم سبد درحال پرداخت بود
                    if (data.status === "error" && data.status_code === 409) {
                        alert(data.message)
                        input.value = data.previous_value
                        return
                    }

                    if (data.status === "error") {
                        alert("Only " + data.available + " left in stock")
                        input.value = data.available
                        return
                    }

                    // آپدیت تعداد محصول Product prices(x)
                    const itemsCountElement = document.getElementById('cartItemsCountValue');
                    if (itemsCountElement) {
                        itemsCountElement.innerText = data.totalProductsQuantity;
                    }

                    // total item
                    row.querySelector('.total-price').innerText = "$" + data.totalItemPrice

                    // cart summary

                    document.querySelector('#productPrices').innerText = "$" + data.productPrices
                    document.querySelector('#productDiscounts').innerText = "$" + data.productDiscounts
                    document.querySelector('#totalCartPrice').innerText = "$" + data.totalCartPrice

                    // مدیریت تخفیف عمومی
                    if (data.commonDiscountAmount > 0) {
                        document.querySelector('#commonDiscountRow').removeAttribute('hidden'); // نمایش
                        document.querySelector('#commonDiscountAmount').innerText = "$" + data.commonDiscountAmount;
                        document.querySelector('#commonDiscountPercentage').innerText = data.commonDiscountPercentage +
                            '%';

                        document.querySelector('#productDiscountsRow').classList.remove('bor12');
                    } else {
                        document.querySelector('#commonDiscountRow').setAttribute('hidden', ''); // مخفی کردن
                        document.querySelector('#productDiscountsRow').classList.add('bor12');
                    }

                    // مدیریت کوپن
                    if (data.couponApplied) {
                        document.querySelector('#couponDiscountBox').removeAttribute('hidden');
                        document.querySelector('#couponDiscountValue').innerText = '$' + data.couponDiscount;
                    } else if (document.querySelector('#couponDiscountBox').style.display !== 'none') {
                        document.querySelector('#couponDiscountBox').style.display = 'none';

                        document.querySelector('#couponButton').disabled = false;
                        document.querySelector('#coupon').value = '';
                        document.querySelector('#coupon').readOnly = false;
                    }

                    // آپدیت header cart
                    const headerQtyElement = document.querySelector(`#header-cart-qty-${data.cart_item_id}`);
                    if (headerQtyElement) {
                        headerQtyElement.innerText = data.new_quantity;
                    }
                    const headerTotal = document.querySelector('#totalHeaderCart');
                    if (headerTotal) {
                        headerTotal.innerText = "Total:" + " " + "$" + (data.productPrices - data.productDiscounts);
                    }


                    //  پیام تبریک و شرط برای سقف تخفیف عمومی و حداقل مبلغ خرید لازم alert
                    const infoBox = document.getElementById('common-discount-info-box');
                    const infoText = document.getElementById('common-discount-text');

                    if (infoBox && infoText) {

                        const minimal = parseFloat(infoBox.getAttribute('data-minimal'));
                        const percentage = infoBox.getAttribute('data-percentage');
                        const discountCeiling = parseFloat(infoBox.getAttribute('data-discount-ceiling'));
                        const currentPrice =
                            parseFloat(String(data.productPrices).replace(/,/g, '')) -
                            parseFloat(String(data.productDiscounts).replace(/,/g, ''));



                        let messageHTML = '';

                        if (currentPrice >= minimal) {
                            // حالت واجد شرایط 
                            infoBox.classList.remove('alert-warning');
                            infoBox.classList.add('alert-success');

                            messageHTML = `You've unlocked a <strong>${percentage}%</strong> common discount!`;

                            // اضافه کردن سقف تخفیف اگر وجود داشت و معتبر بود
                            if (!isNaN(discountCeiling) && discountCeiling > 0) {
                                messageHTML +=
                                    ` (Max discount: <strong>$${discountCeiling.toLocaleString(undefined, {minimumFractionDigits: 2})}</strong>)`;
                            }

                        } else {
                            // حالت عدم شرط 
                            infoBox.classList.remove('alert-success');
                            infoBox.classList.add('alert-warning');

                            messageHTML =
                                `Spend at least <strong>$${minimal.toLocaleString(undefined, {minimumFractionDigits: 2})}</strong> to get a <strong>${percentage}%</strong> common discount.`;
                        }

                        // به‌روزرسانی محتوای HTML پیام
                        infoText.innerHTML = messageHTML;
                    }

                })
        }

        // =============================
        // اعمال کوپن تخفیف روی total
        // =============================

        document.querySelector('#couponButton').addEventListener('click', function() {

            let input = document.querySelector('#coupon');
            let errorMessage = document.querySelector('#errorMessage');

            // درخواست AJAX

            fetch("{{ route('customer.sales-process.coupon') }}", {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json",
                        "Accept": "application/json",
                        "X-CSRF-TOKEN": "{{ csrf_token() }}"
                    },
                    body: JSON.stringify({
                        coupon: input.value,
                    })
                })
                .then(res => res.json())
                .then(data => {
                    if (data.status === "error") {
                        errorMessage.innerText = data.message;
                        return
                    }

                    if (data.status === 'success') {
                        document.querySelector('#couponDiscountBox').removeAttribute('hidden');
                        document.querySelector('#couponDiscountValue').innerText = "$" + data
                            .couponDiscountAmount;
                        document.querySelector('#totalCartPrice').innerText = "$" + data.finalPrice;

                        document.querySelector('#couponButton').disabled = true;
                        document.querySelector('#coupon').readOnly = true;
                    } else {
                        errorMessage.innerText = data.message;
                    }
                })
        })
    </script>
@endsection
