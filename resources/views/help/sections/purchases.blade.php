<p><strong>Purchase Management</strong> has two tabs—<strong>Purchases</strong> and <strong>Suppliers</strong>—to bring new stock into inventory cleanly.</p>

<h3>Managing suppliers</h3>
<p>Open <strong>Suppliers</strong> to view existing vendors, search by name or filter by status, or click <strong>+ Add Supplier</strong> to save a supplier name, optional digits-only contact number, and address. Suppliers can be <strong>Archived</strong> (and restored anytime) so they no longer appear in new purchase forms while keeping past purchase history intact.</p>
<figure class="jlc-help-shot"><img src="{{ asset('manual/20-suppliers.png') }}" alt="Suppliers list" loading="lazy"><figcaption>Suppliers directory under Purchase Management</figcaption></figure>

<h3>Creating a purchase order</h3>
<ol>
    <li>Click <strong>+ New Purchase</strong> from the <strong>Purchases</strong> tab.</li>
    <li>Select <strong>Source Type</strong> (Supplier, Store, or Other), pick the supplier or enter a source name, and set the <strong>Purchase Date</strong>. Type the <strong>Receipt / Invoice No.</strong> if there is one, so you can search for the purchase by receipt later.</li>
    <li>For each row, pick the <strong>Inventory Item</strong> by clicking the field and typing part of its name (the row automatically displays its <strong>Café</strong> or <strong>Laundry</strong> area), enter <strong>Quantity</strong>, select the buying <strong>Unit</strong> (such as <em>Bottle</em> or <em>mL</em>), and enter <strong>Cost per Unit (₱)</strong> for <em>1 of that chosen unit</em> (the unit suffix next to the box, like <code>/ btl</code> or <code>/ mL</code>, shows which unit you are pricing). Base quantity, line total, and cost per base unit (e.g., <code>₱0.50 / mL</code>) calculate automatically. If the purchase pushes either area over its weekly or monthly budget, a live <strong>⚠</strong> warning appears without blocking saving.</li>
    <li>Click <strong>+ Add Item</strong> for more lines, then click <strong>Save Purchase</strong>. New purchases start as <strong>Pending</strong> without changing stock yet.</li>
</ol>
<figure class="jlc-help-shot"><img src="{{ asset('manual/19-purchase-create.png') }}" alt="New Purchase form" loading="lazy"><figcaption>Create Purchase Order form with live base-quantity and total calculation</figcaption></figure>

<h3>Receiving or cancelling purchases</h3>
<p>Open any purchase with <strong>View</strong>:</p>
<ul>
    <li>Click <strong>Receive Purchase</strong> once items arrive to add the converted base quantities into inventory stock and record stock movements. The purchase page then lists the stock it added under <strong>Stock Movements</strong>.</li>
    <li><strong>Pending</strong> purchases can be edited or cancelled. <strong>Received</strong> purchases can be cancelled only if sufficient stock remains to deduct back out.</li>
</ul>
<figure class="jlc-help-shot"><img src="{{ asset('manual/18-purchases.png') }}" alt="Purchase Records list" loading="lazy"><figcaption>Purchase Management showing clickable status KPI cards, filters, and purchase records</figcaption></figure>

<h3>Store area budgets</h3>
<p>The <strong>Café Budget</strong> and <strong>Laundry Budget</strong> cards sit at the top of <strong>Purchase Management</strong>. Each tracks spent received purchases against the limit you set, what remains (or how much is over), and the total budget.</p>
<p>To set or change a budget, click <strong>Edit budget</strong> on the card, choose <strong>Weekly (Mon–Sun)</strong> or <strong>Monthly</strong>, enter the <strong>Amount (₱)</strong>, and click <strong>Save</strong>. Going over budget displays a warning on the cards and on new purchase forms without blocking you from saving.</p>
