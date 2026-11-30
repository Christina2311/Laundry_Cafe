<x-app-layout>
    @php
        $config = [
            'products' => $products,
            'discounts' => $discounts,
            'storeUrl' => route('pos.store'),
            'icons' => asset('icons'),
        ];
    @endphp

    <div class="jlc-pos" x-data="posPage(@js($config))"
        x-on:keydown.escape.window="picking ? picking = null : cartOpen = false">

        <header class="jlc-pos-header">
            <h1>POINT OF SALE</h1>
            <p>Create and process customer orders</p>
        </header>

        <div class="jlc-surface jlc-pos-card">

        {{-- Search and cart button --}}
        <div class="jlc-pos-toolbar">
            <label class="jlc-search">
                <input type="search" placeholder="Search products" aria-label="Search products"
                    x-model="search" x-on:input="page = 1">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M11 18a7 7 0 1 0 0-14 7 7 0 0 0 0 14zM20 20l-4-4" /></svg>
            </label>

            <button type="button" class="jlc-cart-button" aria-label="Open cart" x-on:click="cartOpen = true">
                <img src="{{ asset('icons/icons_shopping_bag.png') }}" alt="">
                <span x-show="itemCount" x-text="itemCount" x-cloak></span>
            </button>
        </div>

        {{-- Categories --}}
        <h2>Categories</h2>
        <div class="jlc-categories">
            <template x-for="name in categories" :key="name">
                <button type="button" class="jlc-chip" :class="{ 'is-active': category === name }"
                    x-on:click="category = name; page = 1">
                    <img :src="icon(name)" alt="">
                    <span x-text="name"></span>
                </button>
            </template>
        </div>

        {{-- Products --}}
        <div class="jlc-products">
            <template x-for="product in visible" :key="product.key">
                <button type="button" class="jlc-product" x-on:click="select(product)">
                    <img :src="icon(product.category)" alt="">
                    <strong x-text="product.name"></strong>
                    <small x-text="product.description"></small>
                    <span class="jlc-prices">
                        <template x-for="variant in product.variants" :key="variant.id">
                            <span>
                                <b x-show="product.variants.length > 1" x-text="variant.label"></b>
                                <b x-text="peso(Math.round(variant.price * 100))"></b>
                            </span>
                        </template>
                    </span>
                </button>
            </template>
        </div>

        <p class="jlc-pos-empty" x-show="!filtered.length" x-cloak
            x-text="products.length ? 'No products match your search.' : 'No active products yet. Add café products under Inventory Management.'"></p>

        <nav class="jlc-pager jlc-pos-pager" aria-label="Pagination">
            <button type="button" :class="{ 'is-disabled': page === 1 }" :aria-disabled="page === 1"
                x-on:click="goTo(page - 1)">&larr; Previous</button>

            <span class="jlc-pages">
                <template x-for="entry in pageList" :key="entry.key">
                    <span>
                        <button type="button" x-show="entry.number" x-text="entry.number"
                            :class="{ 'is-current': entry.number === page }" x-on:click="goTo(entry.number)"></button>
                        <span x-show="!entry.number">&hellip;</span>
                    </span>
                </template>
            </span>

            <button type="button" :class="{ 'is-disabled': page === totalPages }" :aria-disabled="page === totalPages"
                x-on:click="goTo(page + 1)">Next &rarr;</button>
        </nav>

        </div>

        {{-- Choice popup --}}
        <div class="jlc-overlay jlc-overlay-center" x-show="picking" x-cloak x-on:click.self="picking = null">
            <div class="jlc-popup" role="dialog" aria-modal="true" aria-label="Product choices">
                <template x-if="picking">
                    <div>
                        <h2 x-text="picking.name"></h2>

                        <template x-if="picking.variants.length > 1">
                            <fieldset>
                                <legend>Select Size</legend>
                                <div class="jlc-choices">
                                    <template x-for="item in picking.variants" :key="item.id">
                                        <button type="button" class="jlc-option"
                                            :class="{ 'is-active': variantId === item.id }"
                                            :aria-pressed="variantId === item.id" x-on:click="chooseVariant(item.id)">
                                            <span x-text="item.label"></span>
                                            <span x-text="peso(Math.round(item.price * 100))"></span>
                                        </button>
                                    </template>
                                </div>
                            </fieldset>
                        </template>

                        <template x-for="group in (variant ? variant.groups : [])" :key="group.id">
                            <fieldset>
                                <legend x-text="group.name + (group.required ? ' (Required)' : ' (Optional)')"></legend>
                                <div class="jlc-choices">
                                    <template x-for="option in group.options" :key="option.id">
                                        <button type="button" class="jlc-option"
                                            :class="{ 'is-active': chosen.includes(option.id) }"
                                            :aria-pressed="chosen.includes(option.id)"
                                            x-on:click="toggleOption(group, option.id)">
                                            <span x-text="option.name"></span>
                                            <span x-text="'+ ' + peso(Math.round(option.price * 100))"></span>
                                        </button>
                                    </template>
                                </div>
                            </fieldset>
                        </template>

                        <textarea rows="3" maxlength="200" placeholder="Special instruction (Optional)"
                            aria-label="Special instruction" x-model="note"></textarea>

                        <div class="jlc-popup-actions">
                            <button type="button" class="jlc-link-button" x-on:click="picking = null">Cancel</button>
                            <button type="button" class="jlc-button" :disabled="!canAdd"
                                x-on:click="confirmChoice()">Add to Cart</button>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        {{-- Cart --}}
        <div class="jlc-overlay jlc-overlay-right" x-show="cartOpen" x-cloak x-on:click.self="cartOpen = false">
            <aside class="jlc-cart" role="dialog" aria-modal="true" aria-label="Order summary">
                <div class="jlc-cart-title">
                    <h2>Order Summary</h2>
                    <button type="button" aria-label="Close cart" x-on:click="cartOpen = false">&times;</button>
                </div>

                <div class="jlc-segment" x-show="!cart.length || hasCafe">
                    <button type="button" :class="{ 'is-active': orderType === 'dine_in' }"
                        x-on:click="orderType = 'dine_in'">Dine In</button>
                    <button type="button" :class="{ 'is-active': orderType === 'take_out' }"
                        x-on:click="orderType = 'take_out'">Take Out</button>
                </div>

                <div class="jlc-cart-lines">
                    <p class="jlc-pos-empty" x-show="!cart.length">No items yet.</p>

                    <template x-for="line in cart" :key="line.key">
                        <div class="jlc-line">
                            <div>
                                <strong x-text="line.name"></strong>
                                <small x-text="(line.detail ? line.detail + ' · ' : '') + peso(line.unitCents)"></small>
                                <small x-show="line.note" x-text="'Note: ' + line.note"></small>
                            </div>
                            <div class="jlc-quantity">
                                <button type="button" aria-label="Decrease quantity"
                                    x-on:click="changeQuantity(line, -1)">&minus;</button>
                                <span x-text="line.quantity"></span>
                                <button type="button" aria-label="Increase quantity"
                                    x-on:click="changeQuantity(line, 1)">+</button>
                            </div>
                            <b x-text="peso(line.unitCents * line.quantity)"></b>
                        </div>
                    </template>
                </div>

                <button type="button" class="jlc-link-button jlc-clear" x-show="cart.length"
                    :disabled="saving" x-on:click="resetCart()">Clear cart</button>

                {{-- Laundry details --}}
                <div class="jlc-fields" x-show="hasLaundry">
                    <label>Customer Name
                        <input type="text" maxlength="150" x-model="customerName">
                    </label>
                    <label>Pickup Date &amp; Time (Optional)
                        <input type="datetime-local" x-model="pickup">
                    </label>
                    <label>Laundry Instructions (Optional)
                        <textarea rows="2" maxlength="2000" x-model="instructions"></textarea>
                    </label>
                </div>

                <div class="jlc-totals">
                    <div><span>Subtotal</span><span x-text="peso(subtotalCents)"></span></div>
                    <div><strong>Discount</strong><span x-text="peso(discountCents)"></span></div>

                    <div class="jlc-segment jlc-discounts">
                        <button type="button" :class="{ 'is-active': discountId === null }"
                            x-on:click="discountId = null">No Discount</button>
                        <template x-for="discount in discounts" :key="discount.id">
                            <button type="button" :class="{ 'is-active': discountId === discount.id }"
                                x-on:click="discountId = discount.id" x-text="discount.name"></button>
                        </template>
                    </div>

                    <div class="jlc-total"><span>Total</span><span x-text="peso(totalCents)"></span></div>
                </div>

                <div class="jlc-segment">
                    <button type="button" :class="{ 'is-active': paymentMethod === 'cash' }"
                        x-on:click="paymentMethod = 'cash'; gcashReference = ''; gcashConfirmed = false">Cash</button>
                    <button type="button" :class="{ 'is-active': paymentMethod === 'gcash' }"
                        x-on:click="paymentMethod = 'gcash'; amountReceived = ''">GCash</button>
                </div>

                <div class="jlc-fields" x-show="paymentMethod === 'cash'">
                    <label>Amount Received
                        <input type="number" min="0" step="0.01" inputmode="decimal" placeholder="₱ 0.00"
                            x-model="amountReceived" x-on:keydown.enter="placeOrder()">
                    </label>
                    <div class="jlc-change"><strong>Change</strong><span x-text="peso(changeCents)"></span></div>
                </div>

                <div class="jlc-fields" x-show="paymentMethod === 'gcash'">
                    <label>GCash Reference Number (4 digits)
                        <input type="text" inputmode="numeric" maxlength="4" autocomplete="off" placeholder="0000"
                            x-model="gcashReference"
                            x-on:input="gcashReference = $event.target.value.replace(/\D/g, '').slice(0, 4)"
                            x-on:keydown.enter="placeOrder()">
                    </label>
                </div>

                <label class="jlc-confirm" x-show="paymentMethod === 'gcash'">
                    <input type="checkbox" x-model="gcashConfirmed">
                    I confirmed that the GCash payment was received.
                </label>

                <button type="button" class="jlc-button jlc-place" :disabled="saving || !cart.length"
                    x-on:click="placeOrder()" x-text="saving ? 'Placing Order…' : 'Place Order'"></button>
            </aside>
        </div>

        {{-- Alert messages --}}
        <div class="jlc-alerts jlc-pos-alerts" aria-live="polite">
            <template x-for="alert in alerts" :key="alert.id">
                <div class="jlc-alert" :class="'jlc-alert-' + alert.type">
                    <div>
                        <strong x-text="alert.title"></strong>
                        <p x-text="alert.message"></p>
                    </div>
                    <button type="button" aria-label="Close alert" x-on:click="dismiss(alert.id)">&times;</button>
                </div>
            </template>
        </div>
    </div>
</x-app-layout>