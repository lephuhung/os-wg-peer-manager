<div id="wgp-app">
<div id="wgp-message" class="alert" role="status" style="display:none"></div>
<div id="wgp-health" class="alert alert-warning" style="display:none">
    The scheduler has not checked in for three minutes or an apply failed. Check System → Settings → Cron and the configd log.
</div>
<div class="content-box" style="padding:20px">
    <button type="button" id="wgp-language" class="btn btn-sm btn-default pull-right" lang="vi">Tiếng Việt</button>
    <h3>Create a WireGuard peer</h3>
    <form id="wgp-create" autocomplete="off">
        <div class="form-group">
            <label for="wgp-server">Existing instance</label>
            <select id="wgp-server" class="form-control" required></select>
            <p id="wgp-subnet" class="help-block"></p>
        </div>
        <details id="wgp-profile">
            <summary>Client export settings saved per instance</summary>
            <div class="form-group">
                <label for="wgp-endpoint">Public endpoint and port</label>
                <input id="wgp-endpoint" class="form-control" placeholder="vpn.example.com:51820" required maxlength="260">
            </div>
            <div class="form-group">
                <label for="wgp-routes">Client routes (AllowedIPs)</label>
                <input id="wgp-routes" class="form-control" placeholder="198.51.100.0/24, 192.0.2.0/24" required maxlength="2048">
                <p class="help-block">Use private networks for split tunneling or 0.0.0.0/0 for all IPv4 traffic. These routes apply to the client.</p>
            </div>
            <div class="form-group">
                <label for="wgp-dns">DNS (optional)</label>
                <input id="wgp-dns" class="form-control" placeholder="198.51.100.1" maxlength="200">
            </div>
            <button id="wgp-save-profile" type="button" class="btn btn-default">Save client profile</button>
        </details>
        <hr>
        <div class="wgp-create-fields">
            <div>
                <label for="wgp-name">Peer name</label>
                <input id="wgp-name" type="text" class="form-control" placeholder="Example: phone-01" pattern="[A-Za-z0-9_.\-]{1,32}" maxlength="32" required>
            </div>
            <div>
                <label for="wgp-duration">Expires after</label>
                <select id="wgp-duration" class="form-control" aria-describedby="wgp-expiry-note">
                    <option value="0">No expiry</option>
                    <option value="3600">1 hour</option>
                    <option value="86400">24 hours</option>
                    <option value="604800">7 days</option>
                    <option value="2592000">30 days</option>
                    <option value="custom">Custom date and time</option>
                </select>
            </div>
            <div id="wgp-custom" hidden>
                <label for="wgp-expiry">Expiration date and time</label>
                <input id="wgp-expiry" type="datetime-local" class="form-control" aria-describedby="wgp-expiry-note" disabled>
            </div>
        </div>
        <p id="wgp-expiry-note" class="help-block"><i class="fa fa-clock-o" aria-hidden="true"></i>
            Time zone <span id="wgp-timezone"></span>. The scheduler checks for expired peers every minute.</p>
        <div class="checkbox">
            <label><input id="wgp-store" type="checkbox"> Store the private key on OPNsense for future downloads and QR codes</label>
            <p class="help-block">By default the configuration is shown once. Storing the key includes it in the firewall configuration and backups.</p>
        </div>
        <button id="wgp-create-button" type="submit" class="btn btn-primary">Create peer and export</button>
    </form>
</div>
<div id="wgp-export" class="content-box" style="padding:20px;display:none">
    <h3 id="wgp-export-name"></h3>
    <div class="alert alert-info">Scan with WireGuard or download the .conf file. This configuration contains the private key.</div>
    <div id="wgp-qr" style="background:white;padding:16px;display:inline-block"></div>
    <p id="wgp-qr-error" class="text-warning" style="display:none">Too long for a QR code. Download the .conf file instead.</p>
    <textarea id="wgp-conf" class="form-control" rows="12" readonly spellcheck="false" aria-label="WireGuard configuration"></textarea>
    <p style="margin-top:12px">
        <button id="wgp-download" type="button" class="btn btn-primary">Download .conf</button>
        <button id="wgp-hide-export" type="button" class="btn btn-default">Close and clear</button>
    </p>
</div>
<div class="content-box" style="padding:20px">
    <h3>Manage peers <button id="wgp-refresh" type="button" class="btn btn-default btn-sm pull-right">Refresh</button></h3>
    <p>Adopt native peers to manage them here. Renew expired peers before enabling them.</p>
    <div class="form-inline">
        <input type="search" class="form-control" id="wgp-search" placeholder="Name, IP or instance" aria-label="Search peers">
        <select class="form-control" id="wgp-filter" aria-label="Filter peers">
            <option value="all">All peers</option>
            <option value="native">Native WireGuard</option>
            <option value="managed">Managed</option>
            <option value="expired">Expired</option>
            <option value="attention">Needs attention</option>
        </select>
        <button type="button" id="wgp-adopt" class="btn btn-default" hidden>Adopt eligible peers</button>
        <span id="wgp-count" aria-live="polite"></span>
    </div>
    <p class="help-block">Last updated <span id="wgp-checked"></span>. Recent means a handshake in the last three minutes. RX/TX is measured at the server.</p>
    <div id="wgp-feedback" role="status" aria-live="polite" hidden></div>
    <div id="wgp-orphans"></div>
    <div class="wgp-grid">
        <table class="table table-striped" id="wgp-table">
            <thead><tr><th>Peer / IP</th><th>Status</th><th>Handshake · RX/TX</th><th>Expires</th><th>Actions</th></tr></thead>
            <tbody id="wgp-peers"></tbody>
        </table>
    </div>
    <a href="/ui/wireguard/general#peers">Open native WireGuard peers</a>
</div>
<dialog id="wgp-renew" aria-labelledby="wgp-renew-title">
    <form id="wgp-renew-form">
        <header>
            <h3 id="wgp-renew-title">Renew peer</h3>
            <button type="button" class="wgp-close" aria-label="Close" data-close>&times;</button>
        </header>
        <div class="wgp-renew-body">
            <strong id="wgp-renew-peer"></strong>
            <p id="wgp-current"></p>
            <div class="wgp-presets" role="group" aria-label="Quick extension">
                <button type="button" data-hours="1">+1 hour</button>
                <button type="button" data-hours="24">+24 hours</button>
                <button type="button" data-hours="168">+7 days</button>
                <button type="button" data-hours="720">+30 days</button>
            </div>
            <div class="wgp-fields">
                <label>Expiry date<input type="date" id="wgp-day" required></label>
                <label>Expiry time<input type="time" id="wgp-clock" required></label>
            </div>
            <label class="wgp-unlimited"><input id="wgp-forever" type="checkbox"> No expiry</label>
            <small id="wgp-renew-hint"></small>
            <div role="alert" id="wgp-renew-error"></div>
        </div>
        <footer>
            <button type="button" class="btn btn-default" data-close>Cancel</button>
            <button type="submit" class="btn btn-primary">Save expiry</button>
        </footer>
    </form>
</dialog>
</div>
<style>
#wgp-app [hidden] {display:none !important}
#wgp-adopt {margin:4px 0}
#wgp-create .wgp-create-fields {display:flex; flex-wrap:wrap; gap:12px 16px; max-width:980px}
#wgp-create .wgp-create-fields > div {flex:1 1 212px; min-width:0}
#wgp-create .wgp-create-fields label {display:block; font-size:14px; font-weight:600; line-height:20px; margin:0 0 6px}
#wgp-create .wgp-create-fields .form-control {
    display:block; width:100%; max-width:none; min-width:0; box-sizing:border-box; height:38px;
    margin:0; padding:7px 11px; font-size:14px; line-height:22px; border:1px solid #bcc6cf;
    border-radius:5px; box-shadow:none;
}
#wgp-create .wgp-create-fields select.form-control {padding-right:30px; cursor:pointer}
#wgp-create .wgp-create-fields .form-control:focus {border-color:#326ca1; outline:2px solid #326ca133; outline-offset:1px}
#wgp-expiry-note {margin:8px 0 16px; font-size:13px; line-height:1.5}
#wgp-expiry-note i {margin-right:3px}
#wgp-timezone {font-weight:600}
.wgp-grid {container-type:inline-size; overflow-x:auto}
#wgp-table {width:100%; margin:8px 0 16px; font-size:13px}
#wgp-table th, #wgp-table td {vertical-align:middle; padding:12px 9px; line-height:1.5; text-align:left}
#wgp-table th {font-size:12px; white-space:normal}
#wgp-table td {overflow-wrap:anywhere}
#wgp-table td:first-child {min-width:116px; max-width:260px}
#wgp-table td:last-child {width:1%; min-width:243px}
#wgp-table td:nth-child(4) {min-width:103px; font-variant-numeric:tabular-nums}
#wgp-table small, .wgp-hour {display:block; font-size:12px; opacity:.82}
#wgp-table .wgp-deadline {white-space:nowrap; font-weight:600}
#wgp-table .wgp-hour {display:flex; align-items:center; gap:5px; font-weight:400}
#wgp-table .wgp-expired {color:#b4422b}
#wgp-table .wgp-actions, .wgp-presets {display:flex; gap:6px; align-items:center}
#wgp-table .wgp-actions button, .wgp-presets button {
    font:inherit; font-weight:600; font-size:12px; line-height:18px; padding:6px 10px;
    border-radius:5px; border:1px solid; white-space:nowrap; background:none; box-shadow:none;
}
#wgp-table .wgp-actions .wgp-switch {background:#187350; border-color:#187350; color:white; min-width:47px}
#wgp-table .wgp-actions .wgp-stop {background:#f5f6f8; color:#38475a; border-color:#bec8d2}
#wgp-table .wgp-actions .wgp-extend, .wgp-presets button {background:#f1f6fc; color:#22588c; border-color:#b8cfe7}
#wgp-table .wgp-actions .wgp-remove {background:transparent; color:#ba352a; border-color:#e8afa9}
#wgp-table .wgp-actions button:enabled:hover, .wgp-presets button:hover {filter:brightness(.91)}
#wgp-table .wgp-actions .wgp-remove:enabled:hover {background:#b53128; color:white}
#wgp-table .wgp-actions button:disabled {opacity:.5; cursor:not-allowed}
#wgp-table .wgp-download {font-size:12px; padding:0; display:block; background:none; border:0; color:#24659d; text-decoration:underline}
#wgp-feedback:not([hidden]) {padding:8px 12px; border-left:3px solid #378469; margin:10px 0}
#wgp-feedback.wgp-warning {border-left-color:#c26720}
#wgp-renew {padding:0; width:420px; max-width:calc(100vw - 28px); max-height:90vh; margin:auto;
    border:0; border-radius:10px; color:#293745; background:white; box-shadow:0 18px 54px #182d4540}
#wgp-renew::backdrop {background:rgba(13,25,40,.45)}
#wgp-renew header, #wgp-renew footer {display:flex; align-items:center; padding:15px 20px; gap:8px; position:static; background:#fff}
#wgp-renew header {justify-content:space-between; border-bottom:1px solid #e2e6ea}
#wgp-renew h3 {font-size:17px; margin:0; font-weight:600}
#wgp-renew .wgp-close {border:0; background:transparent; color:#506173; font-size:24px; line-height:1}
#wgp-renew .wgp-renew-body {padding:18px 20px; overflow-wrap:anywhere}
#wgp-current, #wgp-renew-hint {color:#596979; font-size:13px}
#wgp-current {margin:4px 0 14px}
#wgp-renew .wgp-presets {flex-wrap:wrap}
#wgp-renew .wgp-presets button {flex:1; padding:6px}
#wgp-renew .wgp-presets button[aria-pressed="true"] {background:#235f96; border-color:#235f96; color:white}
#wgp-renew .wgp-fields {display:grid; grid-template-columns:1.3fr 1fr; gap:12px; margin-top:18px}
#wgp-renew .wgp-fields label {min-width:0; font-weight:600}
#wgp-renew .wgp-fields input {display:block; width:100%; min-width:0; border:1px solid #bcc6cf; border-radius:5px;
    background:white; color:#243748; padding:7px 8px; height:38px; margin-top:5px; font-size:14px; font-weight:400}
#wgp-renew .wgp-fields input:disabled {background:#f1f3f5; color:#83909b}
#wgp-renew .wgp-unlimited {display:flex; gap:7px; align-items:center; margin:12px 0; font-weight:400}
#wgp-forever {margin:0}
#wgp-renew-error:not(:empty) {color:#ad2525; margin-top:10px}
#wgp-renew footer {justify-content:flex-end; border-top:1px solid #e2e6ea}
@container (max-width:790px) {
    #wgp-table th, #wgp-table td {padding:10px 5px; font-size:12px}
    #wgp-table td:first-child {min-width:98px}
    #wgp-table td:last-child {min-width:214px}
    #wgp-table .wgp-actions button {padding:6px 7px}
    #wgp-table .wgp-actions .wgp-switch {min-width:40px}
}
@container (max-width:655px) {
    #wgp-table, #wgp-table tbody {display:block}
    #wgp-table thead {position:absolute; clip-path:inset(50%); height:1px; overflow:hidden}
    #wgp-table tbody tr {display:grid; grid-template-columns:1fr 1fr; border:1px solid #ccd4dc; border-radius:7px; margin:10px 0; padding:8px}
    #wgp-table tbody td {border:0; width:auto; min-width:0; padding:6px; font-size:13px}
    #wgp-table tbody td:last-child {grid-column:1/-1; border-top:1px solid #dce1e5; padding-top:10px}
    #wgp-table td:nth-child(4)::before {content:attr(data-label); display:block; font-size:12px; opacity:.8}
    #wgp-table .wgp-actions {flex-wrap:wrap}
    #wgp-table .wgp-actions button {flex:auto}
}
</style>
