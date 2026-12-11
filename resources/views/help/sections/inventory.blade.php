<p>Inventory Management has tabs along the top: Inventory Items, Categories, Measurement Units, Unit Conversions, Stock History, Low Stock Monitoring, Menu Items, Café Products, Recipes, Modifier Groups and Laundry Services. The first page also shows the Cafe and Laundry budget cards (see section 9).</p>
<p>Stock is never typed in by hand. It goes up when a purchase is received and down when an order is placed, so every change has a record.</p>
<h3>Inventory Items</h3>
<p>The list shows each item's Area (Cafe or Laundry), Category, Current Stock, Reorder Level and Stock Level (Sufficient, Low Stock or Out of Stock). Filter by area, category, status or stock level, or search by name. <strong>Download PDF</strong> prints the list as filtered.</p>
<figure class="jlc-help-shot"><img src="{{ asset('manual/21-inventory-items.webp') }}" alt="Inventory Management with the tabs and the budget cards" loading="lazy"><figcaption>Inventory Management with the tabs and the budget cards</figcaption></figure>
<p>To add an item:</p>
<ol><li>Tap <strong>+ Add Inventory Item</strong>.</li><li>Type the <strong>Inventory Item Name</strong>, such as Detergent Powder.</li><li>Choose the <strong>Inventory Category</strong>. The category decides whether the item counts toward the Cafe or the Laundry budget.</li><li>Choose the <strong>Base Measurement Unit</strong>, the unit stock is counted in, such as g, ml or pcs. It cannot be changed easily once the item is in use, so choose carefully.</li><li>Type the <strong>Reorder Level</strong>. The item shows as Low Stock when it reaches or falls below this amount.</li><li>Save. Current Stock starts at 0 until a purchase is received.</li></ol>
<figure class="jlc-help-shot"><img src="{{ asset('manual/22-inventory-item-create.webp') }}" alt="The Create Inventory Item form" loading="lazy"><figcaption>The Create Inventory Item form</figcaption></figure>
<p>To stop using an item, archive it from the Actions column. An item that still has stock cannot be archived: use it up first.</p>
<h3>Categories</h3>
<p>Tap <strong>+ Add Category</strong>, type the <strong>Category Name</strong>, choose the <strong>Area</strong> (Cafe or Laundry) and an optional description. Items in the category use that area's budget.</p>
<h3>Measurement Units</h3>
<p>Tap <strong>+ Add Unit</strong> and type the <strong>Unit Name</strong> and <strong>Abbreviation</strong>, such as Kilogram and kg.</p>
<h3>Unit Conversions</h3>
<p>A conversion lets you buy in one unit and count stock in another. For example, if Coffee Beans are counted in grams and bought by the kilogram, add a conversion of 1 kg = 1000 g.</p>
<ol><li>Tap <strong>+ Add Conversion</strong>.</li><li>Choose the <strong>Inventory Item</strong> (type part of its name to find it). Its base unit shows as the <strong>Destination Base Unit</strong>.</li><li>Choose the <strong>From Measurement Unit</strong>, the unit you buy or measure in. It cannot be the same as the base unit.</li><li>Type the <strong>Conversion Factor</strong>: how many base units are in one From unit, such as 1000.</li><li>Save. The list shows the equivalent, such as 1 kg = 1000 g.</li></ol>
<figure class="jlc-help-shot"><img src="{{ asset('manual/26-conversion-create.webp') }}" alt="The Create Unit Conversion form" loading="lazy"><figcaption>The Create Unit Conversion form</figcaption></figure>
<h3>Stock History</h3>
<p>Every stock change is listed with the date and time, item, Stock In or Stock Out, reason, quantity, reference (Purchase #, Order # or Laundry #), who recorded it, and remarks. Filter by category, movement type, reason or date range. These records cannot be edited or deleted. Use them to answer "where did the stock go?"</p>
<figure class="jlc-help-shot"><img src="{{ asset('manual/27-stock-history.webp') }}" alt="Stock Movement History" loading="lazy"><figcaption>Stock Movement History</figcaption></figure>
<h3>Low Stock Monitoring</h3>
<p>Three cards count Out of Stock, Low Stock and Sufficient Stock items. Tap a card to list those items. <strong>Edit Item</strong> changes an item's reorder level. Archived items are not monitored. <strong>Download PDF</strong> gives a shopping list for the next purchase.</p>
<figure class="jlc-help-shot"><img src="{{ asset('manual/28-low-stock.webp') }}" alt="Low Stock Monitoring" loading="lazy"><figcaption>Low Stock Monitoring</figcaption></figure>
