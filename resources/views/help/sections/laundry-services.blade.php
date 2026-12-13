<h3>How service names map to POS Laundry modes</h3>
<p>Under <strong>Inventory Management &rarr; Menu &amp; Services &rarr; Laundry Services</strong>, the prefix of each service name determines where it appears on the <strong>New Laundry Load</strong> screen:</p>
<div class="overflow-x-auto jlc-help-table">
    <table>
        <thead><tr><th>Name prefix</th><th>Where it appears</th><th>Example</th></tr></thead>
        <tbody>
            <tr><td><code>Full Service -</code></td><td>Drop Off service cards</td><td>Full Service - Regular</td></tr>
            <tr><td><code>Self Service -</code></td><td>Self Service service cards</td><td>Self Service - Regular Wash</td></tr>
            <tr><td><code>Add On -</code></td><td>Add Ons (both modes)</td><td>Add On - Detergent</td></tr>
            <tr><td><code>Self Add On -</code></td><td>Self Service extras</td><td>Self Add On - Detergent</td></tr>
        </tbody>
    </table>
</div>

<h3>Creating or editing a service</h3>
<ol>
    <li>Click <strong>+ Add Laundry Service</strong> (or <strong>Edit</strong> on an existing service).</li>
    <li>Enter the <strong>Service Name</strong> and <strong>Service Price (₱)</strong>.</li>
    <li>Select one classification card under <strong>Service Classification</strong>: <strong>Count as laundry load</strong> (per-load with optional weight calculation) or <strong>Count as individual piece</strong> (per-piece pricing). Leave both unchecked for additional add-on services.</li>
</ol>
<figure class="jlc-help-shot"><img src="{{ asset('manual/17-laundry-services.png') }}" alt="Laundry Services management" loading="lazy"><figcaption>Laundry Services list showing pricing, types, consumables, and status</figcaption></figure>

<h3>Configuring consumables</h3>
<p>Click <strong>Consumables</strong> on any service to define which inventory supplies (such as Detergent, Fabcon, or Bleach) are deducted per load, per piece, or per service unit when an order is placed or paid.</p>
