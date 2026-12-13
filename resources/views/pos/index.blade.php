<x-app-layout>
    @php
        $config = [
            'products' => $products,
            'discounts' => $discounts,
            'usedTags' => $usedTags,
            'maxLoadKg' => $maxLoadKg ?? 8,
            'storeUrl' => route('pos.store'),
            'icons' => asset('icons'),
        ];
    @endphp

    <div class="jlc-pos-workspace" x-data="posPage(@js($config))"
        x-on:keydown.escape.window="picking ? picking = null : cartOpen = false">

        {{-- Split-Screen POS (Menu + Live Order Summary) --}}
        <div class="jlc-pos-split" x-show="!isLaundry">

            {{-- Left: Catalog Pane --}}
            <div class="jlc-pos-main">
                <header class="jlc-pos-top">
                    <div>
                        <h1>Point of Sale</h1>
                    </div>

                    <div class="jlc-pos-top-actions">
                        <a href="{{ route('laundry.index') }}" class="jlc-btn-secondary">Laundry Queue</a>
                        <button type="button" class="jlc-btn-primary jlc-pos-mobile-cart-btn" x-on:click="cartOpen = true">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4zM3 6h18M16 10a4 4 0 0 1-8 0" /></svg>
                            <span>Order</span>
                            <span class="jlc-pos-count-badge" x-show="itemCount" x-text="itemCount" x-cloak></span>
                        </button>
                    </div>
                </header>

                <section class="jlc-modern-card jlc-pos-catalog">
                    {{-- Search Bar & Quick Laundry Button --}}
                    <div class="jlc-pos-toolbar-modern">
                        <label class="jlc-pos-search-wrap">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M11 18a7 7 0 1 0 0-14 7 7 0 0 0 0 14zM20 20l-4-4" /></svg>
                            <input type="search" placeholder="Search café items, flavors, or sizes..." aria-label="Search products"
                                x-model="search" x-on:input="page = 1">
                            <button type="button" class="jlc-search-clear" aria-label="Clear search"
                                x-show="search" x-cloak x-on:click="search = ''; page = 1">&times;</button>
                        </label>

                        <button type="button" class="jlc-btn-laundry" x-on:click="openLaundry()">
                            <img src="{{ asset('icons/icons_laundry.png') }}" alt="">
                            <span x-text="savedLoad ? 'Edit Laundry Load' : '+ New Laundry Load'"></span>
                        </button>
                    </div>

                    {{-- Category Chips --}}
                    <div class="jlc-pos-cats" role="tablist" aria-label="Product categories">
                        <template x-for="name in categories" :key="name">
                            <button type="button" role="tab"
                                class="jlc-pos-chip"
                                :class="{ 'is-active': category === name, 'is-laundry-chip': name === 'Laundry' }"
                                :aria-selected="category === name"
                                x-on:click="selectCategory(name)">
                                <img :src="icon(name)" alt="">
                                <span x-text="categoryLabel(name)"></span>
                                <small class="jlc-chip-count" x-text="categoryCount(name)"></small>
                            </button>
                        </template>
                    </div>

                    {{-- Product Grid --}}
                    <div class="jlc-pos-grid" x-show="visible.length">
                        <template x-for="product in visible" :key="product.key">
                            <button type="button" class="jlc-pos-item" x-on:click="select(product)">
                                <div class="jlc-pos-item-top">
                                    <span class="jlc-pos-item-icon">
                                        <img :src="icon(product.category)" alt="">
                                    </span>
                                    <span class="jlc-pill is-neutral" x-text="product.category"></span>
                                </div>

                                <div class="jlc-pos-item-body">
                                    <strong x-text="product.name"></strong>
                                    <small x-text="product.description || 'Tap to add to order'"></small>
                                </div>

                                <div class="jlc-pos-item-prices">
                                    <template x-for="variant in product.variants" :key="variant.id">
                                        <span class="jlc-price-tag">
                                            <em x-show="product.variants.length > 1" x-text="variant.label"></em>
                                            <b x-text="peso(Math.round(variant.price * 100))"></b>
                                        </span>
                                    </template>
                                </div>
                            </button>
                        </template>
                    </div>

                    <div class="jlc-empty-state" x-show="!filtered.length" x-cloak>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M11 18a7 7 0 1 0 0-14 7 7 0 0 0 0 14zM20 20l-4-4" /></svg>
                        <p x-text="products.length ? 'No products match your search or category.' : 'No active products yet. Add café products under Inventory Management.'"></p>
                        <button type="button" class="jlc-text-link" x-show="search || category !== 'All'"
                            x-on:click="search = ''; category = 'All'; page = 1">Reset filters &rarr;</button>
                    </div>

                    {{-- Pagination --}}
                    <div class="jlc-card-foot" x-show="totalPages > 1" x-cloak>
                        <nav class="jlc-pager" aria-label="Menu pagination">
                            <span class="jlc-pager-info" x-text="'Page ' + page + ' of ' + totalPages + ' (' + filtered.length + ' items)'"></span>
                            <div class="jlc-pager-controls">
                                <button type="button" class="jlc-pager-btn"
                                    :class="{ 'is-disabled': page === 1 }"
                                    :disabled="page === 1"
                                    x-on:click="goTo(page - 1)">&larr; Previous</button>

                                <span class="jlc-pages">
                                    <template x-for="entry in pageList" :key="entry.key">
                                        <span>
                                            <button type="button" x-show="entry.number" x-text="entry.number"
                                                :class="{ 'is-current': entry.number === page }"
                                                x-on:click="goTo(entry.number)"></button>
                                            <span x-show="!entry.number">&hellip;</span>
                                        </span>
                                    </template>
                                </span>

                                <button type="button" class="jlc-pager-btn"
                                    :class="{ 'is-disabled': page === totalPages }"
                                    :disabled="page === totalPages"
                                    x-on:click="goTo(page + 1)">Next &rarr;</button>
                            </div>
                        </nav>
                    </div>
                </section>
            </div>

            {{-- Right: Live Order Summary / Cart Panel (Sticky on Desktop, Slide-Over on Mobile/Tablet) --}}
            <div class="jlc-pos-cart-backdrop" :class="{ 'is-open': cartOpen }" x-on:click.self="cartOpen = false">
                <aside class="jlc-pos-cart-pane" aria-label="Order summary">
                    <div class="jlc-cart-head">
                        <div>
                            <div class="jlc-head-title-row">
                                <h2>Current Order</h2>
                                <span class="jlc-pill is-sky" x-show="itemCount" x-text="itemCount + (itemCount === 1 ? ' item' : ' items')" x-cloak></span>
                            </div>
                            <p x-text="cart.length ? 'Review items and process payment' : 'Select products to start an order'"></p>
                        </div>

                        <div class="jlc-cart-head-actions">
                            <button type="button" class="jlc-cart-clear-btn" x-show="cart.length" x-cloak
                                :disabled="saving" x-on:click="resetCart()">Clear</button>
                            <button type="button" class="jlc-cart-close-btn" aria-label="Close cart" x-on:click="cartOpen = false">&times;</button>
                        </div>
                    </div>

                    <div class="jlc-cart-body">
                        {{-- Dine In / Take Out --}}
                        <div class="jlc-seg-toggle is-full" x-show="!cart.length || hasCafe">
                            <button type="button" :class="{ 'is-active': orderType === 'dine_in' }"
                                x-on:click="orderType = 'dine_in'">Dine In</button>
                            <button type="button" :class="{ 'is-active': orderType === 'take_out' }"
                                x-on:click="orderType = 'take_out'">Take Out</button>
                        </div>

                        {{-- Attached Laundry Load Banner --}}
                        <div class="jlc-cart-laundry-bar" x-show="savedLoad" x-cloak>
                            <div>
                                <strong x-text="(savedLoad?.mode === 'self_service' ? 'Self Service' : 'Drop Off') + (savedLoad?.tag ? ' · ' + savedLoad.tag : '')"></strong>
                                <small x-text="(savedLoad?.weight ? savedLoad.weight + ' kg' : '') + (savedLoad?.customer ? ' · ' + savedLoad.customer : '')"></small>
                            </div>
                            <button type="button" class="jlc-text-link" x-on:click="openLaundry()">Edit</button>
                        </div>

                        {{-- Empty Cart State --}}
                        <div class="jlc-empty-state is-compact" x-show="!cart.length">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4zM3 6h18M16 10a4 4 0 0 1-8 0" /></svg>
                            <p>Cart is empty. Tap any product or add a laundry load.</p>
                        </div>

                        {{-- Cart Lines --}}
                        <div class="jlc-cart-lines-modern" x-show="cart.length" x-cloak>
                            <template x-for="line in cart" :key="line.key">
                                <div class="jlc-cart-line">
                                    <div class="jlc-cart-line-info">
                                        <strong x-text="line.name"></strong>
                                        <small x-text="(line.detail ? line.detail + ' · ' : '') + peso(line.unitCents)"></small>
                                        <small class="jlc-cart-note" x-show="line.note" x-text="'Note: ' + line.note"></small>
                                    </div>

                                    <div class="jlc-qty-stepper">
                                        <button type="button" :class="{ 'is-remove': line.quantity === 1 }"
                                            aria-label="Decrease quantity"
                                            x-on:click="changeQuantity(line, -1)">&minus;</button>
                                        <span x-text="line.quantity"></span>
                                        <button type="button" aria-label="Increase quantity"
                                            x-on:click="changeQuantity(line, 1)">+</button>
                                    </div>

                                    <b class="jlc-cart-line-total" x-text="peso(line.unitCents * line.quantity)"></b>
                                </div>
                            </template>
                        </div>
                    </div>

                    {{-- Totals & Payment Footer --}}
                    <div class="jlc-cart-footer">
                        <div class="jlc-cart-totals">
                            <div class="jlc-total-row">
                                <span>Subtotal</span>
                                <span class="jlc-tabular" x-text="peso(subtotalCents)"></span>
                            </div>

                            <div class="jlc-discount-strip" x-show="discounts.length">
                                <span class="jlc-discount-label">Discount</span>
                                <div class="jlc-discount-pills">
                                    <button type="button" :class="{ 'is-active': discountId === null }"
                                        x-on:click="discountId = null">None</button>
                                    <template x-for="discount in discounts" :key="discount.id">
                                        <button type="button" :class="{ 'is-active': discountId === discount.id }"
                                            x-on:click="discountId = discount.id" x-text="discount.name"></button>
                                    </template>
                                </div>
                            </div>

                            <div class="jlc-total-row is-discount" x-show="discountCents > 0" x-cloak>
                                <span>Discount Applied</span>
                                <span class="jlc-tabular" x-text="'-' + peso(discountCents)"></span>
                            </div>

                            <div class="jlc-total-row is-grand">
                                <span>Total</span>
                                <strong class="jlc-tabular" x-text="peso(totalCents)"></strong>
                            </div>
                        </div>

                        {{-- Payment Method --}}
                        <div class="jlc-pay-header">
                            <span class="jlc-discount-label">Payment Method</span>
                            <span class="jlc-pill is-sky" x-show="canPayLater" x-cloak>Pay Later available</span>
                        </div>

                        <div class="jlc-seg-toggle is-full">
                            <button type="button" :class="{ 'is-active': paymentMethod === 'cash' }"
                                x-on:click="paymentMethod = 'cash'; gcashReference = ''; gcashConfirmed = false">Cash</button>
                            <button type="button" :class="{ 'is-active': paymentMethod === 'gcash' }"
                                x-on:click="paymentMethod = 'gcash'; amountReceived = ''">GCash</button>
                            <button type="button" x-show="canPayLater" x-cloak
                                :class="{ 'is-active': paymentMethod === 'pay_later' }"
                                x-on:click="choosePayLater()">Pay Later</button>
                        </div>

                        <p class="jlc-pay-hint" x-show="paymentMethod === 'pay_later'" x-cloak>
                            <strong>Pay on Pickup (Unpaid):</strong> Order is saved to Laundry Operations under <em>Unpaid Orders</em> until collected.
                        </p>

                        <p class="jlc-pay-mixed-note" x-show="hasLaundry && hasCafe" x-cloak>
                            Pay Later is only for laundry-only orders. Mixed Café + Laundry orders must be paid now.
                        </p>

                        {{-- Cash Fields --}}
                        <div class="jlc-pay-box" x-show="paymentMethod === 'cash'">
                            <label class="jlc-field">
                                <span>Amount Received</span>
                                <input type="number" min="0" step="0.01" inputmode="decimal" placeholder="0.00"
                                    x-model="amountReceived" x-on:keydown.enter="placeOrder()">
                            </label>

                            <div class="jlc-quick-cash" x-show="cart.length">
                                <button type="button" x-on:click="exactTender()">Exact</button>
                                <button type="button" x-on:click="quickTender(100)">&#8369;100</button>
                                <button type="button" x-on:click="quickTender(200)">&#8369;200</button>
                                <button type="button" x-on:click="quickTender(500)">&#8369;500</button>
                                <button type="button" x-on:click="quickTender(1000)">&#8369;1,000</button>
                            </div>

                            <div class="jlc-change-row" :class="{ 'is-short': cashShortCents > 0, 'is-ready': cart.length && cashShortCents === 0 && amountReceived !== '' }">
                                <span x-text="cashShortCents > 0 ? 'Short by' : 'Change'"></span>
                                <strong class="jlc-tabular" x-text="cashShortCents > 0 ? peso(cashShortCents) : peso(changeCents)"></strong>
                            </div>
                        </div>

                        {{-- GCash Fields --}}
                        <div class="jlc-pay-box" x-show="paymentMethod === 'gcash'" x-cloak>
                            <label class="jlc-field">
                                <span>GCash Reference (last 4 digits)</span>
                                <input type="text" inputmode="numeric" maxlength="4" autocomplete="off" placeholder="0000"
                                    x-model="gcashReference"
                                    x-on:input="gcashReference = $event.target.value.replace(/\D/g, '').slice(0, 4)"
                                    x-on:keydown.enter="placeOrder()">
                            </label>

                            <label class="jlc-confirm-check">
                                <input type="checkbox" x-model="gcashConfirmed">
                                <span>I confirmed that the GCash payment was received.</span>
                            </label>
                        </div>

                        <button type="button" class="jlc-btn-primary jlc-place-order-btn"
                            :disabled="saving || !cart.length"
                            x-on:click="placeOrder()"
                            x-text="saving ? 'Placing Order…' : (paymentMethod === 'pay_later' ? 'Save Unpaid Order' : 'Place Order')"></button>
                    </div>
                </aside>
            </div>
        </div>

        {{-- New Laundry View --}}
        @include('pos._laundry')

        {{-- Product Customization Modal --}}
        <div class="jlc-overlay jlc-overlay-center" x-show="picking" x-cloak x-on:click.self="picking = null">
            <div class="jlc-pos-modal" role="dialog" aria-modal="true" aria-label="Product choices">
                <template x-if="picking">
                    <div>
                        <header class="jlc-modal-head">
                            <div>
                                <h2 x-text="picking.name"></h2>
                                <p x-text="picking.description || picking.category"></p>
                            </div>
                            <button type="button" class="jlc-cart-close-btn" aria-label="Close" x-on:click="picking = null">&times;</button>
                        </header>

                        <div class="jlc-modal-body">
                            {{-- Variants / Sizes --}}
                            <template x-if="picking.variants.length > 1">
                                <fieldset class="jlc-modal-group">
                                    <legend>Select Size <span class="jlc-pill is-sky">Required</span></legend>
                                    <div class="jlc-modal-choices">
                                        <template x-for="item in picking.variants" :key="item.id">
                                            <button type="button" class="jlc-modal-option"
                                                :class="{ 'is-active': variantId === item.id }"
                                                :aria-pressed="variantId === item.id" x-on:click="chooseVariant(item.id)">
                                                <strong x-text="item.label"></strong>
                                                <small x-text="peso(Math.round(item.price * 100))"></small>
                                            </button>
                                        </template>
                                    </div>
                                </fieldset>
                            </template>

                            {{-- Required Modifiers --}}
                            <template x-for="group in requiredGroups" :key="group.id">
                                <fieldset class="jlc-modal-group">
                                    <legend>
                                        <span x-text="group.name"></span>
                                        <span class="jlc-pill is-sky">Required</span>
                                    </legend>
                                    <div class="jlc-modal-choices">
                                        <template x-for="option in group.options" :key="option.id">
                                            <button type="button" class="jlc-modal-option"
                                                :class="{ 'is-active': chosen.includes(option.id) }"
                                                :aria-pressed="chosen.includes(option.id)"
                                                x-on:click="toggleOption(group, option.id)">
                                                <strong x-text="option.name"></strong>
                                                <small x-text="Number(option.price) > 0 ? '+ ' + peso(Math.round(option.price * 100)) : 'Free'"></small>
                                            </button>
                                        </template>
                                    </div>
                                </fieldset>
                            </template>

                            {{-- Optional Modifiers --}}
                            <template x-for="group in optionalGroups" :key="group.id">
                                <fieldset class="jlc-modal-group">
                                    <legend>
                                        <span x-text="group.name"></span>
                                        <span class="jlc-pill is-neutral">Optional</span>
                                    </legend>
                                    <div class="jlc-modal-choices">
                                        <template x-for="option in group.options" :key="option.id">
                                            <button type="button" class="jlc-modal-option"
                                                :class="{ 'is-active': chosen.includes(option.id) }"
                                                :aria-pressed="chosen.includes(option.id)"
                                                x-on:click="toggleOption(group, option.id)">
                                                <strong x-text="option.name"></strong>
                                                <small x-text="Number(option.price) > 0 ? '+ ' + peso(Math.round(option.price * 100)) : 'Free'"></small>
                                            </button>
                                        </template>
                                    </div>
                                </fieldset>
                            </template>

                            <label class="jlc-field">
                                <span>Special Instruction (Optional)</span>
                                <textarea rows="2" maxlength="200" placeholder="e.g. Less ice, extra hot, oat milk..."
                                    x-model="note"></textarea>
                            </label>
                        </div>

                        <footer class="jlc-modal-foot">
                            <div class="jlc-qty-stepper">
                                <button type="button" aria-label="Decrease quantity"
                                    x-on:click="modalQty = Math.max(1, modalQty - 1)">&minus;</button>
                                <span x-text="modalQty"></span>
                                <button type="button" aria-label="Increase quantity"
                                    x-on:click="modalQty = Math.min(99, modalQty + 1)">+</button>
                            </div>

                            <div class="jlc-modal-btns">
                                <button type="button" class="jlc-btn-secondary" x-on:click="picking = null">Cancel</button>
                                <button type="button" class="jlc-btn-primary" :disabled="!canAdd"
                                    x-on:click="confirmChoice()">
                                    <span x-text="'Add to Order · ' + peso(modalUnitCents * modalQty)"></span>
                                </button>
                            </div>
                        </footer>
                    </div>
                </template>
            </div>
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
