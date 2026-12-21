<p><strong>Inventory Management</strong> uses a two-group navigation bar at the top: switch between <strong>Stock &amp; Supplies</strong> (Inventory Items, Categories, Units, Conversions, Stock History, Low Stock) and <strong>Menu &amp; Services</strong> (Menu Items, Café Products, Recipes, Modifiers, Laundry Services).</p>
<p>Stock quantities are updated automatically whenever purchases are received or orders are placed—never edited manually—ensuring a complete audit trail.</p>

<h3>Inventory Items</h3>
<p>Lists each item's <strong>Area</strong> (<strong>Café</strong> or <strong>Laundry</strong>), category, current stock, reorder level, stock health badge (<strong>Sufficient</strong>, <strong>Low Stock</strong>, or <strong>Out of Stock</strong>), and active status. Filter by search, area, category, status, or stock level, or click <strong>Download PDF</strong>.</p>
<figure class="jlc-help-shot"><img src="{{ asset('manual/10-inventory-items.png') }}" alt="Inventory Management items list" loading="lazy"><figcaption>Inventory Management with segmented navigation bar and stock list</figcaption></figure>
<ol>
    <li>Click <strong>+ Add Inventory Item</strong>.</li>
    <li>Enter the <strong>Inventory Item Name</strong> and choose a <strong>Category</strong>.</li>
    <li>Choose the <strong>Base Measurement Unit</strong>: always pick the <strong>smallest serving unit</strong> used in recipes (such as <strong>mL</strong>, <strong>g</strong>, or <strong>pcs</strong> — not <em>Bottle</em> or <em>Pack</em>). An amber tip appears if a container unit is selected by mistake.</li>
    <li>Enter the <strong>Reorder Level</strong> in that base unit.</li>
    <li><em>Optional container conversion:</em> If you buy the item in bottles, packs, boxes, kg, or L, tick <strong>Also bought in larger containers or packs?</strong>, select the <strong>Buying / Container Unit</strong> (e.g., <strong>Bottle (btl)</strong>), and enter the <strong>Contents per 1 Container</strong> (e.g., <strong>750</strong> mL).</li>
    <li>Save. New items start at 0 stock until added via a received purchase.</li>
</ol>
<p><strong>Example (Syrup Bottle):</strong> Set Base Unit to <strong>mL</strong> and tick container conversion <strong>1 Bottle (btl) = 750 mL</strong>. When you later buy 2 bottles, stock adds <strong>1,500 mL</strong>; when a recipe uses <strong>30 mL</strong> per drink, POS deducts 30 mL instead of a whole bottle.</p>
<figure class="jlc-help-shot"><img src="{{ asset('manual/11-inventory-item-create.png') }}" alt="Create Inventory Item form" loading="lazy"><figcaption>Create Inventory Item form with Base Unit guidance and inline container conversion</figcaption></figure>

<h3>Categories, Units &amp; Conversions</h3>
<ul>
    <li><strong>Categories:</strong> Group ingredients and supplies (such as Coffee Ingredients, Beverage Ingredients, Food Ingredients, Laundry Supplies) and assign each to the <strong>Café</strong> or <strong>Laundry</strong> area for purchase budget tracking.</li>
    <li><strong>Units:</strong> Define standard units and abbreviations (e.g., Kilogram / kg, Milliliter / mL).</li>
    <li><strong>Conversions:</strong> Define how purchase or recipe units convert to an item's base unit (for example, 1 kg = 1000 g) with a live conversion preview.</li>
</ul>

<h3>Stock History &amp; Low Stock Monitoring</h3>
<ul>
    <li><strong>Stock History:</strong> Read-only audit log of every stock in/out movement (purchases, café sales, laundry consumption, refunds, cancellations).</li>
    <li><strong>Low Stock:</strong> Displays 4 summary KPI cards (<strong>Total Items</strong>, <strong>Out of Stock</strong>, <strong>Low Stock</strong>, <strong>Sufficient Stock</strong>) with <strong>Edit Item</strong> and <strong>Download PDF</strong> actions.</li>
</ul>
<figure class="jlc-help-shot"><img src="{{ asset('manual/12-low-stock.png') }}" alt="Low Stock Monitoring page" loading="lazy"><figcaption>Low Stock Monitoring summary cards and item table</figcaption></figure>
