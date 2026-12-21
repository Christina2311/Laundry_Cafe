<p>The café menu is managed under <strong>Inventory Management &rarr; Menu &amp; Services</strong> in four connected layers:</p>
<div class="overflow-x-auto jlc-help-table">
    <table>
        <thead><tr><th>Layer</th><th>What it defines</th><th>Example</th></tr></thead>
        <tbody>
            <tr><td><strong>Menu Items</strong></td><td>Display name and POS category grouping</td><td>Cafe Latte under Coffee</td></tr>
            <tr><td><strong>Café Products</strong></td><td>Sellable variants/sizes and their POS selling price</td><td>Cafe Latte Hot (₱90), Cafe Latte Iced (₱105)</td></tr>
            <tr><td><strong>Recipes</strong></td><td>Exact inventory ingredients deducted per serving</td><td>18 g coffee beans, 200 mL fresh milk</td></tr>
            <tr><td><strong>Modifiers</strong></td><td>Required or optional add-on/customization groups</td><td>Add Ons / Milk choices (+₱30)</td></tr>
        </tbody>
    </table>
</div>

<h3>Quick Café Product Setup (Recommended)</h3>
<p>Instead of visiting separate pages for Menu Items, Café Products, Recipes, Ingredients, and Inventory Items, click <strong>+ Quick Product Setup</strong> on the <strong>Menu Items</strong>, <strong>Café Products</strong>, or <strong>Recipes</strong> tab to configure everything on one screen:</p>
<ol>
    <li><strong>Menu Item:</strong> Choose <strong>Create New Menu Item</strong> (enter name, category or <strong>+ Add new category...</strong>, and optional description) or switch to <strong>Use Existing Menu Item</strong>.</li>
    <li><strong>Product Variants &amp; Recipes:</strong> Enter the <strong>POS Product Name</strong> (auto-filled for the first variant) and <strong>Selling Price (₱)</strong>, or click <strong>+ Add Another Variant</strong> for multiple sizes/styles (such as Iced and Hot).</li>
    <li><strong>Ingredients:</strong> Pick each <strong>Inventory Item</strong> (click the field and type part of its name), enter <strong>Qty per Serving</strong>, and confirm the <strong>Unit</strong> (click <strong>+ Add Ingredient Row</strong> for more lines). A live preview underneath shows the exact stock deducted per cup (for example, <code>= Deducts 30 mL per serving</code>, or an amber <strong>⚠</strong> warning if a whole container like <em>Bottle</em> is picked by mistake). Missing a raw ingredient? Click <strong>+ New Inventory Item</strong> right above the table to create it (including optional Bottle/Pack conversion) without leaving the page.</li>
    <li>Click <strong>Save Product Setup</strong> — the menu item, café product(s), and active recipe(s) are created together and immediately available on Point Of Sale.</li>
</ol>
<figure class="jlc-help-shot"><img src="{{ asset('manual/14-product-setup.png') }}" alt="Quick Café Product Setup one-step builder" loading="lazy"><figcaption>Quick Café Product Setup — configure menu item, variants, recipes, and ingredients in one step</figcaption></figure>

<h3>Editing Individual Layers</h3>
<p>Use the individual tabs when updating existing entries or adding a single item cleanly via <strong>+ Add Menu Item Only</strong>, <strong>+ Add Variant Only</strong>, or <strong>+ Add Recipe Only</strong>:</p>
<ol>
    <li>Under <strong>Menu Items</strong>, edit names, categories, or active status.</li>
    <li>Under <strong>Café Products</strong>, edit variant names, prices, or active status.</li>
    <li>Under <strong>Recipes</strong>, click <strong>Ingredients</strong> to adjust ingredient quantities/units (deactivate first, edit, then click <strong>Activate Recipe</strong>). Only one recipe can be active per product.</li>
    <li>Under <strong>Modifiers</strong>, add customization groups (<strong>Optional</strong> or <strong>Required</strong>) to a Café Product; both appear in the POS customization popup.</li>
</ol>
<figure class="jlc-help-shot"><img src="{{ asset('manual/13-menu-items.png') }}" alt="Menu Items list" loading="lazy"><figcaption>Menu Item Management under Menu &amp; Services</figcaption></figure>
<figure class="jlc-help-shot"><img src="{{ asset('manual/15-cafe-products.png') }}" alt="Café Products list" loading="lazy"><figcaption>Café Products showing selling prices and recipe status</figcaption></figure>
<figure class="jlc-help-shot"><img src="{{ asset('manual/16-recipes.png') }}" alt="Recipes list" loading="lazy"><figcaption>Recipe Management showing configured ingredient counts and active status</figcaption></figure>
