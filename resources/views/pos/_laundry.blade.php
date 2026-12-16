{{-- New Laundry: Drop Off and Self Service share one form --}}
<div class="jlc-laundry-wrap" x-show="isLaundry" x-cloak>
    <header class="jlc-pos-top">
        <div>
            <h1 x-text="savedLoad ? 'Edit Laundry Load' : 'New Laundry Load'"></h1>
        </div>

        <div class="jlc-pos-top-actions">
            <button type="button" class="jlc-btn-secondary" x-on:click="leaveLaundry()">&larr; Back to Menu</button>
        </div>
    </header>

    <div class="jlc-modern-card jlc-laundry-card">
        <div class="jlc-card-head">
            <div>
                <h2>Load Details</h2>
                <p x-text="`Choose Drop Off or Self Service, then select services and enter weights (${minLoadKg}–${maxLoadKg} kg per load; under ${minLoadKg} kg still counts as 1 load).`"></p>
            </div>

            <div class="jlc-mode-switcher" role="tablist" aria-label="Laundry service mode">
                <button type="button" role="tab"
                    :class="{ 'is-active': load.mode === 'drop_off' }"
                    :aria-selected="load.mode === 'drop_off'"
                    x-on:click="setMode('drop_off')">
                    <strong>Drop Off</strong>
                    <small>Full Service (Wash, Dry, Fold)</small>
                </button>
                <button type="button" role="tab"
                    :class="{ 'is-active': load.mode === 'self_service' }"
                    :aria-selected="load.mode === 'self_service'"
                    x-on:click="setMode('self_service')">
                    <strong>Self Service</strong>
                    <small x-text="`${minLoadKg}–${maxLoadKg} kg / load`"></small>
                </button>
            </div>
        </div>

        <div class="jlc-laundry-body">
            <div class="jlc-laundry-grid-2">
                <label class="jlc-field">
                    <span>Customer Name (Optional)</span>
                    <input type="text" maxlength="150" placeholder="e.g. Joan Santos" x-model="load.customer">
                </label>

                <div class="jlc-tag-input-row">
                    <label class="jlc-field">
                        <span x-text="load.mode === 'self_service' ? 'Basket Tag (Optional)' : 'Basket Tag'"></span>
                        <input type="text" inputmode="numeric" maxlength="7" placeholder="#0001" x-model="load.tag"
                            x-on:input="load.tag = $el.value.replace(/[^#0-9]/g, '')"
                            x-on:blur="load.tag = formatTag(load.tag) ?? load.tag">
                    </label>
                    <button type="button" class="jlc-btn-secondary" x-on:click="assignTag()">Assign Tag</button>
                </div>
            </div>

            {{-- Service-First Selector with Per-Service Weight & Auto Load Pricing --}}
            <section class="jlc-laundry-services-box">
                <div class="jlc-services-box-head">
                    <div>
                        <h3 x-text="load.mode === 'self_service' ? `Self Service Options (${minLoadKg}–${maxLoadKg} kg / load)` : `Full Service Options (${minLoadKg}–${maxLoadKg} kg / load)`"></h3>
                        <p>Choose a service, then enter weight (optional) to auto-calculate loads or set the load/piece count directly.</p>
                    </div>
                    <div class="jlc-services-head-actions">
                        <div class="jlc-self-presets" x-show="load.mode === 'self_service'" x-cloak>
                            <button type="button" class="jlc-btn-secondary jlc-preset-btn" x-on:click="selectSelfPair('regular')">+ Regular Wash &amp; Dry</button>
                            <button type="button" class="jlc-btn-secondary jlc-preset-btn" x-on:click="selectSelfPair('bedsheet')">+ Bedsheet Wash &amp; Dry</button>
                        </div>
                        <span class="jlc-pill" :class="selectedServiceCount > 0 ? 'is-sky' : 'is-neutral'"
                            x-text="selectedServiceCount + ' selected'"></span>
                    </div>
                </div>

                <p class="jlc-mix-empty" x-show="!serviceOptions.length">No active laundry services configured for this mode.</p>

                <div class="jlc-service-grid" x-show="serviceOptions.length">
                    <template x-for="option in serviceOptions" :key="load.mode + '-' + option.id">
                        <div class="jlc-service-card-v2"
                            :class="{ 'is-selected': (load.services[option.id] || 0) > 0 }">
                            <div class="jlc-service-card-top">
                                <button type="button" class="jlc-service-toggle" x-on:click="toggleService(option.id)">
                                    <span class="jlc-service-info">
                                        <strong x-text="option.label"></strong>
                                        <small x-text="peso(option.cents) + (option.usesWeight ? ` / load (${minLoadKg}–${maxLoadKg} kg)` : (option.countsAsPiece ? ' / piece' : ' / load'))"></small>
                                    </span>
                                </button>

                                <span class="jlc-service-line-total"
                                    x-show="(load.services[option.id] || 0) > 0" x-cloak
                                    x-text="peso(option.cents * (load.services[option.id] || 0))"></span>
                            </div>

                            {{-- Per-Load Services: Optional Weight Input + Direct Load Input/Stepper --}}
                            <template x-if="option.usesWeight && (load.services[option.id] || 0) > 0">
                                <div class="jlc-service-weight-wrap">
                                    <div class="jlc-service-weight-bar">
                                        <label class="jlc-inline-weight">
                                            <span>kg</span>
                                            <input type="number" min="0.01" step="0.01" inputmode="decimal" placeholder="Optional"
                                                x-model="load.serviceWeights[option.id]"
                                                x-on:input="onServiceWeightInput(option.id)">
                                        </label>

                                        <div class="jlc-load-calc">
                                            <span class="jlc-pill is-sky"
                                                x-text="(load.services[option.id] || 1) + ((load.services[option.id] || 1) === 1 ? ' load' : ' loads')"></span>
                                            <div class="jlc-qty-stepper">
                                                <button type="button" :aria-label="'Decrease loads for ' + option.label"
                                                    x-on:click="stepService(option.id, -1)">&minus;</button>
                                                <input type="number" min="1" max="999" inputmode="numeric"
                                                    class="jlc-qty-input"
                                                    :aria-label="'Loads for ' + option.label"
                                                    :value="load.services[option.id] || 1"
                                                    x-on:change="setServiceLoads(option.id, $event.target.value)">
                                                <button type="button" :aria-label="'Increase loads for ' + option.label"
                                                    x-on:click="stepService(option.id, 1)">+</button>
                                            </div>
                                        </div>
                                    </div>
                                    <p class="jlc-weight-min-note" x-show="isUnderMinWeight(option.id)" x-cloak
                                        x-text="`Under ${minLoadKg} kg — billed as 1 standard load (${minLoadKg}–${maxLoadKg} kg).`"></p>
                                </div>
                            </template>

                            {{-- Per-Piece / Fixed Services: Direct Stepper --}}
                            <template x-if="!option.usesWeight && (load.services[option.id] || 0) > 0">
                                <div class="jlc-service-weight-bar">
                                    <span class="jlc-piece-label" x-text="option.countsAsPiece ? 'Pieces' : 'Loads'"></span>
                                    <div class="jlc-qty-stepper">
                                        <button type="button" :aria-label="'Decrease ' + option.label"
                                            x-on:click="stepService(option.id, -1)">&minus;</button>
                                        <input type="number" min="1" max="999" inputmode="numeric"
                                            class="jlc-qty-input"
                                            :aria-label="'Quantity for ' + option.label"
                                            :value="load.services[option.id] || 1"
                                            x-on:change="setServiceLoads(option.id, $event.target.value)">
                                        <button type="button" :aria-label="'Increase ' + option.label"
                                            x-on:click="stepService(option.id, 1)">+</button>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </template>
                </div>
            </section>

            <div class="jlc-laundry-extras-grid" :class="{ 'is-self': load.mode === 'self_service' }">
                <template x-for="section in extraSections" :key="section.title">
                    <section class="jlc-laundry-extra-box">
                        <h3 x-text="section.title"></h3>

                        <p class="jlc-mix-empty" x-show="!section.items.length">None configured yet.</p>

                        <div class="jlc-extra-list">
                            <template x-for="item in section.items" :key="item.id">
                                <div class="jlc-extra-row">
                                    <div class="jlc-extra-info">
                                        <strong x-text="item.label"></strong>
                                        <small x-text="peso(item.cents)"></small>
                                    </div>
                                    <div class="jlc-qty-stepper">
                                        <button type="button" :aria-label="'Less ' + item.label"
                                            x-on:click="step(item.id, -1)">&minus;</button>
                                        <span x-text="load.extras[item.id] || 0"></span>
                                        <button type="button" :aria-label="'More ' + item.label"
                                            x-on:click="step(item.id, 1)">+</button>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </section>
                </template>

                <label class="jlc-field jlc-laundry-notes-box">
                    <span>Special Notes (Optional)</span>
                    <textarea rows="3" maxlength="2000" placeholder="e.g. Separate whites, gentle wash, hang dry..." x-model="load.notes"></textarea>
                </label>
            </div>
        </div>

        <footer class="jlc-laundry-foot">
            <div class="jlc-laundry-estimate">
                <span x-text="totalLaundryWeight > 0 ? 'Estimated Load Total (' + totalLaundryWeight + ' kg)' : 'Estimated Load Total'"></span>
                <strong class="jlc-tabular" x-text="peso(loadTotalCents)"></strong>
            </div>

            <div class="jlc-laundry-foot-btns">
                <button type="button" class="jlc-btn-secondary" x-on:click="leaveLaundry()">Cancel</button>
                <button type="button" class="jlc-btn-secondary" :disabled="saving"
                    x-on:click="saveLoad('pay_later')"
                    x-text="'Pay Later (Unpaid)' + (loadTotalCents > 0 ? ' · ' + peso(loadTotalCents) : '')"></button>
                <button type="button" class="jlc-btn-primary" :disabled="saving"
                    x-on:click="saveLoad(hasCafe ? null : 'cash')"
                    x-text="(savedLoad ? (hasCafe ? 'Update Laundry Load' : 'Update & Pay Now') : (hasCafe ? 'Add Laundry to Order' : 'Add & Pay Now')) + (loadTotalCents > 0 ? ' · ' + peso(loadTotalCents) : '')"></button>
            </div>
        </footer>
    </div>
</div>
