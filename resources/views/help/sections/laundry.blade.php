<p>The <strong>Laundry Operations</strong> page tracks all Drop Off and Self Service orders from drop-off to payment collection and pickup.</p>

<h3>Queue KPI cards &amp; tabs</h3>
<div class="overflow-x-auto jlc-help-table">
    <table>
        <thead><tr><th>Card / Tab</th><th>What it shows</th></tr></thead>
        <tbody>
            <tr><td><strong>Unpaid Orders</strong></td><td>Pay Later orders still waiting for payment</td></tr>
            <tr><td><strong>To Collect</strong></td><td>Total unpaid peso balance across Pay Later orders</td></tr>
            <tr><td><strong>In Progress</strong></td><td>Active laundry orders currently being processed</td></tr>
            <tr><td><strong>Ready for Pickup</strong></td><td>Drop Off loads finished and waiting for customer claim</td></tr>
        </tbody>
    </table>
</div>
<p>Every KPI card and queue pill tab (<strong>Active</strong>, <strong>Ready for Pickup</strong>, <strong>Unpaid</strong>, <strong>Claimed</strong>, <strong>All</strong>) filters the list directly. You can also search by customer name, basket tag, or order number, or click <strong>New Laundry Order</strong> to jump straight to New Laundry Load.</p>
<figure class="jlc-help-shot"><img src="{{ asset('manual/08-laundry.png') }}" alt="Laundry Operations screen" loading="lazy"><figcaption>Laundry Operations queue with clickable summary cards, tabs, and actions</figcaption></figure>

<h3>Order details &amp; status flow</h3>
<ul>
    <li>Click any <strong>order number</strong> to open the full order summary, itemized services, payment info, and <strong>Status Timeline</strong>.</li>
    <li><strong>Drop Off stages:</strong> Pending &rarr; Ready for Pickup &rarr; Claimed.</li>
    <li><strong>Self Service stages:</strong> Pending &rarr; Claimed (paid Self Service orders complete when paid).</li>
</ul>

<h3>Collecting Pay Later payments, claiming &amp; cancelling</h3>
<ol>
    <li>For unpaid orders, click <strong>Collect Payment</strong> in the Actions column, choose <strong>Cash</strong> (with quick-tender buttons) or <strong>GCash</strong> (4-digit reference + confirmation), and submit. Supplies for Pay Later orders are reserved upon checkout and deducted from stock once payment is collected.</li>
    <li>Once paid and ready, click <strong>Mark as Claimed</strong> and confirm. Releasing an order frees its basket tag for reuse.</li>
    <li>If a Pay Later order was entered by mistake (before claiming), click its order number, then <strong>Cancel Order</strong> at the bottom of the details window and type the <strong>Reason</strong> (required). The reason is saved in the order's <strong>Status History</strong>. This voids the order, takes it out of <strong>To Collect</strong>, and frees its basket tag. Only an Owner can cancel an order that is already paid, and claimed orders can no longer be cancelled.</li>
</ol>
