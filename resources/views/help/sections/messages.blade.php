<p>Notifications appear in the top-right or inline banners: <strong>Green</strong> means saved, <strong>Yellow</strong> means review missing details, and <strong>Red</strong> means an action could not be completed. Top-right pop-ups dismiss automatically after <strong>3 seconds</strong> (or can be closed early with <strong>&times;</strong>). When a cash order has change, its message stays for <strong>30 seconds</strong>.</p>
<div class="overflow-x-auto jlc-help-table">
    <table>
        <thead><tr><th>Message</th><th>Meaning</th><th>What to do</th></tr></thead>
        <tbody>
            <tr><td>Order #0012 placed</td><td>Order saved and payment recorded</td><td>Give any cash change displayed</td></tr>
            <tr><td>Enter a reason for cancelling this order</td><td>Every cancelled order needs a reason</td><td>Type a short reason (at least 3 characters), then confirm again</td></tr>
            <tr><td>The expense date cannot be in the future</td><td>The date entered is later than today</td><td>Correct the date, then save again</td></tr>
            <tr><td>Order #0012 saved (Unpaid)</td><td>Pay Later order (including any café items) saved</td><td>Collect payment on the Laundry page at pickup</td></tr>
            <tr><td>Stock not deducted</td><td>Product or service lacks an active recipe/consumables</td><td>Inform the Owner so recipes or consumables can be configured</td></tr>
            <tr><td>Check the order</td><td>A required checkout field is missing (amount received, GCash 4-digit ref, etc.)</td><td>Fill in the highlighted requirement and try again</td></tr>
            <tr><td>Not enough … in stock</td><td>Inventory stock is below what the order needs</td><td>Owner records and receives a purchase or verifies stock counts</td></tr>
            <tr><td>Basket tag in use</td><td>An active open laundry order already uses that tag</td><td>Choose another tag number or click <strong>Assign Tag</strong> with the field cleared</td></tr>
            <tr><td>Self service is limited to … kg per load</td><td>Entered weight exceeds the configured limit per load</td><td>Increase load count, split loads, or switch to Drop Off</td></tr>
            <tr><td>Collect payment before marking as claimed</td><td>Unpaid laundry order cannot be released yet</td><td>Click <strong>Collect Payment</strong> first, then <strong>Mark as Claimed</strong></td></tr>
            <tr><td>Still there?</td><td>No activity for {{ config('system.idle_minutes') - 1 }} minutes</td><td>Click <strong>Stay signed in</strong></td></tr>
            <tr><td>You were signed out after {{ config('system.idle_minutes') }} minutes with no activity</td><td>The screen was left unattended</td><td>Log in again to continue</td></tr>
            <tr><td>Too many login attempts</td><td>Several wrong passwords in a row</td><td>Wait the time shown, then try again</td></tr>
            <tr><td>Use up remaining stock before archiving</td><td>Inventory item still has positive stock</td><td>Use or adjust stock down to 0 before archiving</td></tr>
        </tbody>
    </table>
</div>
