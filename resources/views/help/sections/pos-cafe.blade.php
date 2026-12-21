<p>The Point Of Sale uses the full screen, without the sidebar. The bar at the top has links to <strong>Laundry Queue</strong> and <strong>Help</strong> (and <strong>Dashboard</strong> for the Owner). Click your initials for <strong>Settings</strong> and <strong>Log Out</strong>. The screen shows the searchable product catalog on the left and the live <strong>Current Order</strong> panel on the right. On smaller screens, tap the cart icon at the top-right to open the cart. The number on it is how many items are in the order.</p>

<h3>Taking a café order</h3>
<ol>
    <li>Click any category pill along the top (such as <strong>All</strong>, <strong>Coffee</strong>, <strong>Frappe</strong>, <strong>Iced Matcha</strong>, <strong>Milk Latte</strong>, <strong>Milktea</strong>, <strong>Soda Pop</strong>, <strong>Food B1T1</strong>, or <strong>Add Ons</strong>), or type in the search bar to filter items by name, flavor, or size. Click <strong>Reset filters</strong> beside the search bar to show everything again.</li>
    <li>Tap a product card. Simple single-price items add immediately; items with sizes or modifier options open a customization popup:
        <ul>
            <li>Under <strong>Select Size</strong> (if multiple variants exist), pick one option.</li>
            <li>Choose any <strong>Required</strong> or <strong>Optional</strong> modifiers (for example, add-ons with their extra ₱ price). To sell an add-on by itself, use the <strong>Add Ons</strong> category.</li>
            <li>Add an optional <strong>Special Instruction</strong> (up to 200 characters) and adjust quantity with <strong>−</strong> / <strong>+</strong>.</li>
            <li>Click <strong>Add to Order</strong> to place it into the cart.</li>
        </ul>
    </li>
    <li>In <strong>Current Order</strong>, select <strong>Dine In</strong> or <strong>Take Out</strong>, adjust quantities with <strong>−</strong> / <strong>+</strong>, or click <strong>Clear</strong> below the items to empty the order.</li>
</ol>
<figure class="jlc-help-shot"><img src="{{ asset('manual/04-pos-modal.png') }}" alt="Product customization modal on Point of Sale" loading="lazy"><figcaption>Customization modal showing variants, optional instruction, and quantity stepper</figcaption></figure>
<figure class="jlc-help-shot"><img src="{{ asset('manual/03-pos-cafe.png') }}" alt="Point of Sale workspace with Current Order cart and Cash payment" loading="lazy"><figcaption>Point of Sale workspace with café items, discounts, and Cash quick-tender buttons</figcaption></figure>

<h3>Discounts</h3>
<p>Under <strong>Discount</strong>, choose <strong>None</strong> or tap any active discount pill (such as <strong>Senior</strong>, <strong>PWD</strong>, or custom promos configured by the Owner in Settings). Subtotal, discount deduction, and Total update immediately.</p>

<h3>Taking payment</h3>
<div class="overflow-x-auto jlc-help-table">
    <table>
        <thead><tr><th>Method</th><th>Steps</th></tr></thead>
        <tbody>
            <tr><td><strong>Cash</strong></td><td>Enter the <strong>Amount Received</strong> or tap a quick-cash button (<strong>Exact</strong>, <strong>₱100</strong>, <strong>₱200</strong>, <strong>₱500</strong>, <strong>₱1,000</strong>). Change calculates automatically.</td></tr>
            <tr><td><strong>GCash</strong></td><td>Verify the digital wallet payment, type the <strong>4-digit reference number</strong>, and tick <strong>I confirmed that the GCash payment was received.</strong></td></tr>
        </tbody>
    </table>
</div>
<figure class="jlc-help-shot"><img src="{{ asset('manual/05-pos-gcash.png') }}" alt="GCash reference and confirmation in POS cart" loading="lazy"><figcaption>GCash payment fields in Current Order</figcaption></figure>
<p>Click <strong>Place Order</strong> to complete the sale. A confirmation alert shows the order number and change (or GCash confirmation), and the cart resets for the next customer.</p>

<h3>Important notes</h3>
<p>If an active recipe or consumable is missing for an item, the order still saves and a yellow <strong>Stock not deducted</strong> alert tells you which item needs configuration. If stock is insufficient for an ingredient, a red error stops the sale so inventory stays accurate.</p>
