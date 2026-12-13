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

<h3>Menu Items &amp; Café Products</h3>
<ol>
    <li>Under <strong>Menu Items</strong>, click <strong>+ Add Menu Item</strong>, enter the item name, select an existing <strong>Category</strong> from the dropdown (or choose <strong>+ Add new category...</strong> to create one), and save.</li>
    <li>Under <strong>Café Products</strong>, click <strong>+ Add Product</strong>, choose the parent menu item, enter the variant/product name and selling price (₱), and save.</li>
</ol>
<figure class="jlc-help-shot"><img src="{{ asset('manual/13-menu-items.png') }}" alt="Menu Items list" loading="lazy"><figcaption>Menu Item Management under Menu &amp; Services</figcaption></figure>
<figure class="jlc-help-shot"><img src="{{ asset('manual/15-cafe-products.png') }}" alt="Café Products list" loading="lazy"><figcaption>Café Products showing selling prices and recipe status</figcaption></figure>

<h3>Recipes &amp; Modifiers</h3>
<ol>
    <li>Open <strong>Recipes</strong>, create a recipe for a Café Product, click <strong>Ingredients</strong> to add each ingredient and unit, then click <strong>Activate Recipe</strong>. Only one recipe can be active per product.</li>
    <li>Open <strong>Modifiers</strong> to add customization groups (<strong>Optional</strong> or <strong>Required</strong>) to a Café Product. Both Optional and Required modifier groups appear in the POS customization popup.</li>
</ol>
<figure class="jlc-help-shot"><img src="{{ asset('manual/16-recipes.png') }}" alt="Recipes list" loading="lazy"><figcaption>Recipe Management showing configured ingredient counts and active status</figcaption></figure>
