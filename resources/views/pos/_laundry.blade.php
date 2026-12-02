{{-- New Laundry: Drop Off and Self Service share one form --}}
<div class="jlc-laundry" x-show="isLaundry" x-cloak>
    <div class="jlc-surface jlc-load-card">
        <div class="jlc-load-head">
            <h2>Load Details</h2>

            <div class="jlc-segment">
                <button type="button" :class="{ 'is-active': load.mode === 'drop_off' }"
                    :aria-pressed="load.mode === 'drop_off'" x-on:click="setMode('drop_off')">Drop Off</button>
                <button type="button" :class="{ 'is-active': load.mode === 'self_service' }"
                    :aria-pressed="load.mode === 'self_service'" x-on:click="setMode('self_service')">Self Service</button>
            </div>
        </div>

        <label class="jlc-load-field">
            <span>Customer Name (Optional):</span>
            <input type="text" maxlength="150" placeholder="Joan" x-model="load.customer">
        </label>

        <div class="jlc-load-tag">
            <label class="jlc-load-field">
                <span x-text="load.mode === 'self_service' ? 'Basket Tag (Optional):' : 'Basket Tag:'"></span>
                <input type="text" inputmode="numeric" maxlength="7" placeholder="#0001" x-model="load.tag"
                    x-on:blur="load.tag = formatTag(load.tag) ?? load.tag">
            </label>
            <button type="button" class="jlc-assign" x-on:click="assignTag()">Assign</button>
        </div>

        <div class="jlc-load-row">
            <label class="jlc-load-field">
                <span x-text="load.mode === 'self_service' ? 'Load Weight (kg), max 8:' : 'Load Weight (kg):'"></span>
                <input type="number" min="0.01" step="0.01" inputmode="decimal" placeholder="0.00" x-model="load.weight">
            </label>

            <label class="jlc-load-field">
                <span>Service Type:</span>
                <select x-model="load.service">
                    <option value=""
                        x-text="load.mode === 'drop_off' ? 'Select Drop Off Service Type' : 'Select Self Service Type'"></option>
                    <template x-for="option in serviceOptions" :key="load.mode + option.value">
                        <option :value="option.value" :selected="load.service === option.value"
                            x-text="option.label + ' · ' + peso(option.cents)"></option>
                    </template>
                </select>
            </label>
        </div>

        <div class="jlc-load-extras" :class="{ 'is-self': load.mode === 'self_service' }">
            <template x-for="section in extraSections" :key="section.title">
                <section>
                    <h2 x-text="section.title"></h2>

                    <p class="jlc-pos-empty" x-show="!section.items.length">None set up yet.</p>

                    <template x-for="item in section.items" :key="item.id">
                        <div class="jlc-stepper">
                            <span>
                                <span x-text="item.label"></span>
                                <small x-text="peso(item.cents)"></small>
                            </span>
                            <div>
                                <button type="button" :aria-label="'Less ' + item.label"
                                    x-on:click="step(item.id, -1)">&minus;</button>
                                <b x-text="load.extras[item.id] || 0"></b>
                                <button type="button" :aria-label="'More ' + item.label"
                                    x-on:click="step(item.id, 1)">+</button>
                            </div>
                        </div>
                    </template>
                </section>
            </template>

            <label class="jlc-load-field jlc-load-notes">
                <span>Notes</span>
                <textarea rows="3" maxlength="2000" placeholder="Value" x-model="load.notes"></textarea>
            </label>
        </div>
    </div>

    <div class="jlc-load-actions">
        <button type="button" class="jlc-back" x-on:click="leaveLaundry()">Back</button>
        <button type="button" class="jlc-button" :disabled="saving" x-on:click="saveLoad()">Save Purchase</button>
    </div>
</div>
