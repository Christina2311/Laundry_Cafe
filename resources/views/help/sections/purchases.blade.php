<p><strong>Purchase Management</strong> has two tabs—<strong>Purchases</strong> and <strong>Suppliers</strong>—to bring new stock into inventory cleanly.</p>

<h3>Managing suppliers</h3>
<p>Open <strong>Suppliers</strong> to view existing vendors, search by name, or click <strong>+ Add Supplier</strong> to save a supplier name, optional contact number, and address.</p>
<figure class="jlc-help-shot"><img src="{{ asset('manual/20-suppliers.png') }}" alt="Suppliers list" loading="lazy"><figcaption>Suppliers directory under Purchase Management</figcaption></figure>

<h3>Creating a purchase order</h3>
<ol>
    <li>Click <strong>+ New Purchase</strong> from the <strong>Purchases</strong> tab.</li>
    <li>Select <strong>Source Type</strong> (Supplier, Store, or Other), pick the supplier or enter a source name, and set the <strong>Purchase Date</strong>.</li>
    <li>For each row, pick the <strong>Inventory Item</strong>, enter <strong>Quantity</strong>, select the purchase <strong>Unit</strong>, and enter <strong>Unit Cost (₱)</strong>. Base quantity and total calculate automatically.</li>
    <li>Click <strong>+ Add Item</strong> for more lines, then click <strong>Save Purchase</strong>. New purchases start as <strong>Pending</strong> without changing stock yet.</li>
</ol>
<figure class="jlc-help-shot"><img src="{{ asset('manual/19-purchase-create.png') }}" alt="New Purchase form" loading="lazy"><figcaption>Create Purchase Order form with live base-quantity and total calculation</figcaption></figure>

<h3>Receiving or cancelling purchases</h3>
<p>Open any purchase with <strong>View</strong>:</p>
<ul>
    <li>Click <strong>Receive Purchase</strong> once items arrive to add the converted base quantities into inventory stock and record stock movements.</li>
    <li><strong>Pending</strong> purchases can be edited or cancelled. <strong>Received</strong> purchases can be cancelled only if sufficient stock remains to deduct back out.</li>
</ul>
<figure class="jlc-help-shot"><img src="{{ asset('manual/18-purchases.png') }}" alt="Purchase Records list" loading="lazy"><figcaption>Purchase Management showing clickable status KPI cards, filters, and purchase records</figcaption></figure>
