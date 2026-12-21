<h3>Logging in</h3>
<ol>
    <li>Open the system in your browser. The login page shows the <strong>Welcome back!</strong> sign-in panel.</li>
    <li>Enter your <strong>Email</strong> and <strong>Password</strong>, then click <strong>Log In</strong>.</li>
    <li>Owners land on the <strong>Dashboard</strong>. Staff accounts land directly on <strong>Point Of Sale</strong>.</li>
</ol>
<figure class="jlc-help-shot"><img src="{{ asset('manual/01-login.png') }}" alt="Login page" loading="lazy"><figcaption>Login screen</figcaption></figure>
<p>If your email or password is incorrect, an error appears below the Email field. If you forget your password, ask the Owner to reset it under <strong>User Management</strong>. There is no Forgot Password link. After 5 wrong tries in a row, the page asks you to wait 1 minute before trying again.</p>

<h3>The left sidebar</h3>
<div class="overflow-x-auto jlc-help-table">
    <table>
        <thead><tr><th>Menu</th><th>Who sees it</th><th>What it does</th></tr></thead>
        <tbody>
            <tr><td>Dashboard</td><td>Owner</td><td>Revenue, expenses, and trends for the date range you pick, finance snapshot, best sellers, sales mix, and stock overview</td></tr>
            <tr><td>Point Of Sale</td><td>Owner, Staff</td><td>Take café orders and add Drop Off or Self Service laundry loads</td></tr>
            <tr><td>Laundry</td><td>Owner, Staff</td><td>Track active loads, view order details, collect Pay Later payments, and mark orders claimed</td></tr>
            <tr><td>Inventory Management</td><td>Owner</td><td>Manage items, categories, units, conversions, stock history, low stock, menu, recipes, modifiers, and laundry services</td></tr>
            <tr><td>Purchase Management</td><td>Owner</td><td>Record purchases, receive incoming stock, and manage suppliers</td></tr>
            <tr><td>Finance Report</td><td>Owner</td><td>Analyze revenue, cash vs. digital collections, expenses, discounts, and export PDFs</td></tr>
            <tr><td>User Management</td><td>Owner</td><td>Create, edit, reset passwords for, and archive Owner or Staff accounts</td></tr>
            <tr><td>Settings</td><td>Owner, Staff</td><td>Update your profile and password; Owners also configure POS discounts, expense categories, and store settings</td></tr>
            <tr><td>Help</td><td>Owner, Staff</td><td>This user manual (Staff see only the screens they use)</td></tr>
        </tbody>
    </table>
</div>
<p>Click the ☰ button next to the shop logo at the top-left to collapse or expand the sidebar for extra screen space. The sidebar is not shown on <strong>Point Of Sale</strong>, which has its own links at the top.</p>

<h3>Logging out</h3>
<ol>
    <li>Click your name and avatar badge at the bottom of the left sidebar. On <strong>Point Of Sale</strong>, click your initials at the top-right instead.</li>
    <li>Click <strong>Log Out</strong>.</li>
    <li>In the <strong>Log out?</strong> confirmation dialog, click <strong>Log Out</strong> again to sign out, or <strong>Cancel</strong> to stay.</li>
</ol>
<figure class="jlc-help-shot"><img src="{{ asset('manual/26-logout-confirm.png') }}" alt="Logout confirmation dialog" loading="lazy"><figcaption>Log out confirmation modal</figcaption></figure>

<h3>When the screen is left unattended</h3>
<p>After {{ config('system.idle_minutes') }} minutes with no taps, clicks or typing, the system signs you out so nobody else can use your account. One minute before, a <strong>Still there?</strong> alert counts down the seconds. Click <strong>Stay signed in</strong> to keep working. An order that was not yet placed is lost, so finish or place it before stepping away.</p>
<figure class="jlc-help-shot"><img src="{{ asset('manual/27-idle-warning.png') }}" alt="The Still there? alert with the Stay signed in button" loading="lazy"><figcaption>The Still there? alert with the Stay signed in button</figcaption></figure>
