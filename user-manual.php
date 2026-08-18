<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_login();

$pageTitle = 'User Manual';
$currentPage = 'manual';

require __DIR__ . '/includes/header.php';
?>

<div class="manual-layout">
  <aside class="manual-toc panel">
    <h2>Contents</h2>
    <nav>
      <a href="#overview">1. Overview</a>
      <a href="#login">2. Sign in</a>
      <a href="#dashboard">3. Dashboard</a>
      <a href="#visitors">4. Visitors</a>
      <a href="#scan">5. Scan QR</a>
      <a href="#entrance">6. Entrance QR</a>
      <a href="#blacklist">7. Blacklist</a>
      <a href="#activity">8. Activity Log</a>
      <a href="#users">9. Users</a>
      <a href="#settings">10. Settings</a>
      <a href="#workflow">11. Typical workflow</a>
      <a href="#tips">12. Tips & troubleshooting</a>
    </nav>
  </aside>

  <div class="manual-body stack">
    <section class="panel" id="overview">
      <h2>1. Overview</h2>
      <p>GateKeep Visitor is a visitor management system for reception and security staff. You can register visitors, print or show QR codes, check people in and out, block unwanted guests, and review activity history.</p>
      <ul>
        <li><strong>Staff</strong> — Dashboard, Visitors, Scan QR, Entrance QR, Blacklist, Activity Log</li>
        <li><strong>Admin</strong> — Everything above, plus Users and Settings</li>
      </ul>
    </section>

    <section class="panel" id="login">
      <h2>2. Sign in</h2>
      <ol>
        <li>Open the login page.</li>
        <li>Enter your username and password.</li>
        <li>Click <strong>Sign in</strong>.</li>
        <li>Use <strong>Logout</strong> in the sidebar when you finish your shift.</li>
      </ol>
    </section>

    <section class="panel" id="dashboard">
      <h2>3. Dashboard</h2>
      <p>The dashboard shows a live summary of visitor activity:</p>
      <ul>
        <li><strong>Total Visitors</strong> — All visitor profiles in the system</li>
        <li><strong>Currently Inside</strong> — Visitors who checked in and have not checked out</li>
        <li><strong>Today's Visits</strong> — Check-ins recorded today</li>
        <li><strong>Pending</strong> — Visits waiting for action</li>
      </ul>
      <p>Use <strong>Open scanner</strong> for quick access to Scan QR, or <strong>Visitor List</strong> to open Visitors.</p>
    </section>

    <section class="panel" id="visitors">
      <h2>4. Visitors</h2>
      <h3>Add a visitor</h3>
      <ol>
        <li>Go to <strong>Visitors</strong> → <strong>Add visitor</strong>.</li>
        <li>Fill in name (required), email, phone, company, purpose, and host.</li>
        <li>Click <strong>Create visitor</strong>.</li>
        <li>A personal QR code is generated automatically.</li>
      </ol>
      <h3>View / edit / delete</h3>
      <ul>
        <li>Click <strong>View</strong> to see details, QR code, and visit history.</li>
        <li>Use <strong>Edit</strong> to update information.</li>
        <li>Use <strong>Delete</strong> to remove a visitor (this also removes related visits).</li>
      </ul>
      <h3>Manual check-in / check-out</h3>
      <p>On the visitor detail page, click <strong>Check in</strong> or <strong>Check out</strong>. You can also search visitors by name, email, phone, company, or QR code.</p>
    </section>

    <section class="panel" id="scan">
      <h2>5. Scan QR</h2>
      <p>This page is for front-desk check-in and check-out.</p>
      <ol>
        <li>Set the <strong>Entrance</strong> name if needed (default comes from Settings).</li>
        <li>Allow camera access, then point the camera at the visitor’s personal QR code.</li>
        <li>Or paste/type the QR text in <strong>Manual entry</strong> and click <strong>Process code</strong>.</li>
        <li>Wait about <strong>2 seconds</strong>, then scan the next visitor.</li>
      </ol>
      <div class="manual-callout">
        <strong>Important:</strong> Scan the visitor’s personal QR (from Visitors → View), not the Entrance QR. Scanning the same visitor again while they are inside will check them out.
      </div>
    </section>

    <section class="panel" id="entrance">
      <h2>6. Entrance QR</h2>
      <p>The Entrance QR identifies the gate or door (for example, Main Entrance). Display it at the entrance for staff reference.</p>
      <ul>
        <li>It does <strong>not</strong> check a visitor in by itself.</li>
        <li>Visitor check-in/out always uses each visitor’s personal QR on <strong>Scan QR</strong>.</li>
        <li>Admins can rename the default entrance in <strong>Settings</strong>.</li>
      </ul>
    </section>

    <section class="panel" id="blacklist">
      <h2>7. Blacklist</h2>
      <ol>
        <li>Open <strong>Blacklist</strong>.</li>
        <li>Enter the person’s name and reason (email/phone optional).</li>
        <li>Click <strong>Add person</strong>.</li>
      </ol>
      <p>If a blacklisted person tries to check in (by form or QR scan), the system blocks the action and records it in the Activity Log.</p>
    </section>

    <section class="panel" id="activity">
      <h2>8. Activity Log</h2>
      <p>Shows recent system actions: logins, check-ins, check-outs, visitor changes, blacklist updates, and settings changes. Use the search box to filter by action, details, or user name.</p>
    </section>

    <section class="panel" id="users">
      <h2>9. Users <span class="badge badge-admin">Admin</span></h2>
      <ul>
        <li>Create staff or admin accounts.</li>
        <li>Activate / deactivate users.</li>
        <li>Reset passwords.</li>
      </ul>
      <p>You cannot deactivate your own account while logged in.</p>
    </section>

    <section class="panel" id="settings">
      <h2>10. Settings <span class="badge badge-admin">Admin</span></h2>
      <p>Configure:</p>
      <ul>
        <li>Site name and company name</li>
        <li>Default entrance name</li>
        <li>Timezone</li>
        <li>Check-out preference</li>
      </ul>
    </section>

    <section class="panel" id="workflow">
      <h2>11. Typical workflow</h2>
      <ol>
        <li><strong>Register</strong> the visitor under Visitors (or update an existing profile).</li>
        <li>Show or send the visitor’s <strong>personal QR</strong>.</li>
        <li>At the gate, open <strong>Scan QR</strong> and scan the code to check in.</li>
        <li>When leaving, scan the same personal QR again to check out.</li>
        <li>Review <strong>Dashboard</strong> and <strong>Activity Log</strong> as needed.</li>
      </ol>
    </section>

    <section class="panel" id="tips">
      <h2>12. Tips & troubleshooting</h2>
      <ul>
        <li><strong>Camera not working</strong> — Allow browser camera permission, or use Manual entry.</li>
        <li><strong>Scanner request failed</strong> — Refresh the page (Ctrl+F5) and sign in again.</li>
        <li><strong>Visitor QR not found</strong> — Use the code shown on Visitors → View, not the Entrance QR.</li>
        <li><strong>Access denied</strong> — The person may be on the Blacklist.</li>
        <li><strong>Same QR keeps scanning</strong> — After a successful scan, wait 2 seconds, then move to the next visitor’s code.</li>
      </ul>
    </section>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
