<p><strong>Inventory Management</strong> uses a two-group navigation bar at the top: switch between <strong>Stock &amp; Supplies</strong> (Inventory Items, Categories, Units, Conversions, Stock History, Low Stock) and <strong>Menu &amp; Services</strong> (Menu Items, Café Products, Recipes, Modifiers, Laundry Services).</p>
<p>Stock quantities are updated automatically whenever purchases are received or orders are placed—never edited manually—ensuring a complete audit trail.</p>

<h3>Inventory Items</h3>
<p>Lists each item's category, current stock, reorder level, stock health badge (<strong>Sufficient</strong>, <strong>Low Stock</strong>, or <strong>Out of Stock</strong>), and active status. Filter by search, category, status, or stock level, or click <strong>Download PDF</strong>.</p>
<figure class="jlc-help-shot"><img src="{{ asset('manual/10-inventory-items.png') }}" alt="Inventory Management items list" loading="lazy"><figcaption>Inventory Management with segmented navigation bar and stock list</figcaption></figure>
<ol>
    <li>Click <strong>+ Add Inventory Item</strong>.</li>
    <li>Enter the <strong>Inventory Item Name</strong>, choose a <strong>Category</strong> and <strong>Base Measurement Unit</strong> (such as g, mL, or pcs), and set the <strong>Reorder Level</strong>.</li>
    <li>Save. New items start at 0 stock until added via a received purchase.</li>
</ol>
<figure class="jlc-help-shot"><img src="{{ asset('manual/11-inventory-item-create.png') }}" alt="Create Inventory Item form" loading="lazy"><figcaption>Create Inventory Item form</figcaption></figure>

<h3>Categories, Units &amp; Conversions</h3>
<ul>
    <li><strong>Categories:</strong> Group ingredients and supplies (such as Coffee Ingredients, Beverage Ingredients, Food Ingredients, Laundry Supplies).</li>
    <li><strong>Units:</strong> Define standard units and abbreviations (e.g., Kilogram / kg, Milliliter / mL).</li>
    <li><strong>Conversions:</strong> Define how purchase or recipe units convert to an item's base unit (for example, 1 kg = 1000 g) with a live conversion preview.</li>
</ul>

<h3>Stock History &amp; Low Stock Monitoring</h3>
<ul>
    <li><strong>Stock History:</strong> Read-only audit log of every stock in/out movement (purchases, café sales, laundry consumption, refunds, cancellations).</li>
    <li><strong>Low Stock:</strong> Displays 4 summary KPI cards (<strong>Total Items</strong>, <strong>Out of Stock</strong>, <strong>Low Stock</strong>, <strong>Sufficient Stock</strong>) with <strong>Edit Item</strong> and <strong>Download PDF</strong> actions.</li>
</ul>
<figure class="jlc-help-shot"><img src="{{ asset('manual/12-low-stock.png') }}" alt="Low Stock Monitoring page" loading="lazy"><figcaption>Low Stock Monitoring summary cards and item table</figcaption></figure>
