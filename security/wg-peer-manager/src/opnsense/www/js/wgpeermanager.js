/* WireGuard Peer Manager. Configuration and QR generation stay on this device. */
"use strict";
$(function () {
    if (!document.getElementById("wgp-create")) return;
    const app = document.getElementById("wgp-app");
    const language = localStorage.getItem("wgpm.language") || (navigator.language.startsWith("vi") ? "vi" : "en");
    const locale = language === "vi" ? "vi-VN" : "en-GB";
    const vi = {
        "Verify native changes first": "Kiểm tra thay đổi ở WireGuard gốc trước",
        "Operation incomplete.": "Thao tác chưa hoàn tất.",
        "You do not have permission to perform this operation.": "Tài khoản chưa có quyền thực hiện thao tác này.",
        "Connection lost. Refresh and check the peer list before retrying.": "Mất kết nối. Hãy làm mới danh sách để kiểm tra trước khi gửi lại.",
        "Tunnel network ": "Dải tunnel: ",
        "Select a future expiration time.": "Chọn thời gian hết hạn trong tương lai.",
        "Current expiry ": "Hạn hiện tại ",
        "No expiry set": "Hiện không hết hạn",
        "Time zone ": "Múi giờ ",
        ". Quick extensions start at the later of now and the current expiry. ": ". Gia hạn tính từ hạn còn hiệu lực hoặc từ hiện tại. ",
        "After saving, select Enable to restore access.": "Sau khi lưu, chọn Bật để cấp lại quyền.",
        "Invalid date or time.": "Ngày giờ không hợp lệ.",
        "Expiry updated for ": "Đã cập nhật thời hạn cho ",
        " The peer remains disabled.": " Peer vẫn đang tắt.",
        "Saved. The scheduler will retry verification every minute.": "Đã lưu. chưa xác minh áp dụng. Tác vụ nền sẽ thử lại mỗi phút.",
        "Configuration ": "Cấu hình: ",
        "Clean up": "Dọn dữ liệu",
        "Remove stored data and keys for deleted peer ": "Xóa metadata và khóa đã lưu của peer đã xóa ",
        "? Existing backups retain this information.": "? Bản sao lưu cũ vẫn giữ dữ liệu.",
        "Removed stored peer data.": "Đã dọn dữ liệu còn lại của peer.",
        "Stored data remains for a deleted WireGuard peer (": "Peer đã xóa ở WireGuard gốc còn dữ liệu trong plugin (",
        "Created here": "Tạo bằng plugin",
        "Native WireGuard": "WireGuard gốc",
        "Adopted": "Đã tiếp nhận",
        "Link changed": "Liên kết đã đổi",
        "No instance": "Chưa gắn instance",
        "Enabled": "Đang bật",
        "Disabled": "Đã tắt",
        "Expired · Pending": "Quá hạn · Chờ tắt",
        "Expired · Disabled": "Hết hạn · Đã tắt",
        " · Pending apply": " · Chờ áp dụng",
        " · Unverified": " · Chưa xác minh",
        "Unverified": "Chưa xác minh",
        "Not loaded": "Chưa nạp",
        "Recent": "Vừa hoạt động",
        "Last": "Lần cuối",
        "No handshake": "Chưa bắt tay",
        "Unmanaged": "Không quản lý",
        "Adopt": "Tiếp nhận",
        "Adopt ": "Tiếp nhận ",
        ") on ": ") trên ",
        "? Keep keys, IP and status. No expiry by default. A private key cannot be recovered from a public key.": "? Giữ nguyên khóa, IP và trạng thái. Chưa đặt thời hạn. Không thể xuất lại khóa riêng từ public key.",
        "Adopted ": "Đã tiếp nhận ",
        ". Select Renew to set an expiry.": ". Chọn Gia hạn để đặt thời hạn nếu cần.",
        "Check the key and instance in WireGuard.": "Kiểm tra khóa và instance ở WireGuard gốc.",
        "Read-only · Link to one instance.": "Chỉ đọc · Cần đúng một instance.",
        "No expiry": "Không hết hạn",
        "Disable": "Tắt",
        "Enable": "Bật",
        "Renew before enabling": "Cần gia hạn trước khi bật",
        "Disabled and verified removal from WireGuard.": "Đã tắt và xác minh peer đã được gỡ khỏi WireGuard.",
        "Enabled and verified in WireGuard.": "Đã bật và xác minh peer đã được nạp vào WireGuard.",
        "Renew": "Gia hạn",
        "Delete permanently": "Xóa vĩnh viễn",
        "Disable and verify removal from WireGuard before deleting": "Tắt peer và xác minh đã gỡ khỏi WireGuard trước khi xóa",
        "Permanently delete ": "Xóa vĩnh viễn ",
        "? This removes the peer and stored keys from the current configuration. The address may be reused. Backups are unchanged.": "? Peer và khóa đã lưu sẽ bị xóa khỏi cấu hình hiện tại. IP có thể được cấp lại. Bản sao lưu cũ không thay đổi.",
        "Deleted ": "Đã xóa ",
        " and its management data.": " và dữ liệu quản lý.",
        "Client profile saved.": "Đã lưu thông tin xuất cấu hình client.",
        "Peer created and verified in WireGuard. Download the configuration or scan the QR code below.": "Đã tạo và xác minh peer được nạp vào WireGuard. Tải .conf hoặc quét QR bên dưới.",
        "Refreshed. Check for existing peers before trying again.": "Đã làm mới. Kiểm tra peer đã tạo trước khi gửi yêu cầu mới.",
        "No enabled WireGuard instance found. Check your configuration.": "Không có instance WireGuard đang bật. Hãy kiểm tra cấu hình sẵn có.",
        "The scheduler has not checked in for three minutes or an apply failed. Check System → Settings → Cron and the configd log.": "Chưa xác minh tác vụ hết hạn trong 3 phút gần đây, hoặc áp dụng WireGuard đang lỗi. Kiểm tra System → Settings → Cron và log configd.",
        "Create a WireGuard peer": "Tạo peer WireGuard",
        "Existing instance": "Instance có sẵn",
        "Client export settings saved per instance": "Thông tin xuất cấu hình client — lưu dùng lại cho mỗi instance",
        "Public endpoint and port": "Endpoint công khai kèm cổng",
        "Client routes (AllowedIPs)": "Các mạng client cần truy cập (AllowedIPs)",
        "Use private networks for split tunneling or 0.0.0.0/0 for all IPv4 traffic. These routes apply to the client.": "Dùng các mạng nội bộ cho split tunnel. 0.0.0.0/0 cho toàn bộ IPv4. Đây là cấu hình định tuyến client.",
        "DNS (optional)": "DNS (tùy chọn)",
        "Save client profile": "Lưu thông tin dùng chung",
        "Peer name": "Tên peer",
        "Example: phone-01": "Ví dụ: phone-01",
        "Expires after": "Hết hạn sau",
        "1 hour": "1 giờ",
        "24 hours": "24 giờ",
        "7 days": "7 ngày",
        "30 days": "30 ngày",
        "Custom date and time": "Chọn ngày giờ",
        "Expiration date and time": "Ngày giờ hết hạn",
        "Time zone": "Múi giờ",
        ". The scheduler checks for expired peers every minute.": ". Peer tự tắt trong vòng 1 phút sau hạn khi tác vụ nền hoạt động.",
        "Store the private key on OPNsense for future downloads and QR codes": "Lưu khóa riêng trên OPNsense để tải lại .conf / QR sau này",
        "By default the configuration is shown once. Storing the key includes it in the firewall configuration and backups.": "Nếu không chọn, cấu hình chỉ có trong lần tạo này. Nếu chọn, khóa riêng sẽ nằm trong cấu hình và bản sao lưu OPNsense.",
        "Create peer and export": "Tạo peer và xuất cấu hình",
        "Scan with WireGuard or download the .conf file. This configuration contains the private key.": "Quét QR bằng ứng dụng WireGuard hoặc tải file .conf. Cấu hình chứa khóa riêng của peer.",
        "Too long for a QR code. Download the .conf file instead.": "Cấu hình quá dài để hiển thị QR. Hãy tải file .conf.",
        "WireGuard configuration": "Cấu hình WireGuard",
        "Download .conf": "Tải .conf",
        "Close and clear": "Đóng và xóa khỏi màn hình",
        "Manage peers": "Quản lý peer",
        "Refresh": "Làm mới",
        "Adopt native peers to manage them here. Renew expired peers before enabling them.": "Peer WireGuard gốc chỉ được quản lý sau khi tiếp nhận. Peer hết hạn cần gia hạn trước khi bật lại.",
        "Name, IP or instance": "Tên, IP hoặc instance",
        "Search peers": "Tìm peer",
        "Filter peers": "Lọc peer",
        "All peers": "Tất cả peer",
        "Managed": "Đang quản lý",
        "Expired": "Hết hạn",
        "Needs attention": "Cần kiểm tra",
        "Last updated": "Dữ liệu tại",
        ". Recent means a handshake in the last three minutes. RX/TX is measured at the server.": ". Bắt tay trong 3 phút gần đây là dấu hiệu hoạt động. RX/TX tính từ phía máy chủ.",
        "Status": "Trạng thái",
        "Handshake · RX/TX": "Bắt tay · RX/TX",
        "Actions": "Thao tác",
        "Open native WireGuard peers": "Mở danh sách peer WireGuard đầy đủ",
        "Renew peer": "Gia hạn peer",
        "Close": "Đóng",
        "Quick extension": "Gia hạn nhanh",
        "+1 hour": "+1 giờ",
        "+24 hours": "+24 giờ",
        "+7 days": "+7 ngày",
        "+30 days": "+30 ngày",
        "Expiry date": "Ngày hết hạn",
        "Expiry time": "Giờ hết hạn",
        "Cancel": "Hủy",
        "Save expiry": "Lưu thời hạn",
        "Operation incomplete. Check the peer list and configd before retrying.": "Thao tác chưa hoàn tất. Kiểm tra danh sách peer và dịch vụ configd. không gửi lại mù.",
        "Instance no longer exists.": "Instance không còn tồn tại.",
        "Peer ownership or public key has changed.": "Peer không thuộc plugin hoặc public key đã thay đổi.",
        "Peer changed or is not linked to exactly one instance. Refresh the list.": "Peer đã thay đổi hoặc không thuộc đúng một instance. Hãy làm mới.",
        "Disable and confirm the correct peer before deleting.": "Hãy tắt peer và xác nhận đúng peer trước khi xóa.",
        "Unable to verify key removal. Peer retained.": "Chưa xác minh khóa đã được gỡ khỏi WireGuard. Chưa xóa peer.",
        "Only data for deleted native peers can be removed.": "Chỉ được dọn dữ liệu của peer đã xóa ở WireGuard gốc.",
        "WireGuard status unavailable.": "Chưa đọc được trạng thái WireGuard.",
        "Key still in use. Review pending changes in WireGuard.": "Khóa vẫn đang được sử dụng. Kiểm tra Apply tại WireGuard gốc.",
        "Request already saved. Review peers before creating another.": "Yêu cầu này đã được lưu. Kiểm tra danh sách peer trước khi tạo tiếp.",
        "WireGuard or the instance is disabled.": "WireGuard hoặc instance đang tắt.",
        "Save the client profile first.": "Hãy lưu thông tin xuất client của instance trước.",
        "Peer name already exists.": "Tên peer đã tồn tại.",
        "Unable to generate WireGuard keys.": "Không sinh được khóa bằng WireGuard.",
        "Invalid enabled flag.": "Trạng thái bật/tắt không hợp lệ.",
        "Renew the expired peer before enabling it.": "Peer đã hết hạn. Hãy gia hạn trước khi bật lại.",
        "No private key stored. Use the original download.": "Peer không lưu khóa riêng. Dùng file đã tải khi tạo peer.",
        "Saved but not yet verified. The scheduler will retry every minute.": "Đã lưu nhưng chưa xác minh áp dụng. Tác vụ nền sẽ thử lại mỗi phút.",
        "Invalid UUID.": "UUID không hợp lệ.",
        "Use 1–32 ASCII letters, digits, periods, hyphens or underscores.": "Tên gồm 1–32 ký tự: chữ không dấu, số, dấu chấm, gạch ngang hoặc gạch dưới.",
        "Invalid WireGuard key.": "Khóa WireGuard không hợp lệ.",
        "Invalid expiry.": "Thời gian hết hạn không hợp lệ.",
        "Choose a time in the next ten years.": "Hạn phải ở tương lai, tối đa 10 năm.",
        "Use CIDR notation such as 198.51.100.0/24.": "Mạng phải có dạng CIDR, ví dụ 198.51.100.0/24.",
        "Invalid netmask.": "Netmask không hợp lệ.",
        "Include the endpoint port, for example vpn.example.com:51820.": "Endpoint phải là tên miền hoặc IP kèm cổng, ví dụ vpn.example.com:51820.",
        "Invalid endpoint port.": "Cổng endpoint không hợp lệ.",
        "Invalid IPv6 endpoint.": "IPv6 endpoint không hợp lệ.",
        "Specify 1 to 64 client routes (AllowedIPs).": "Nhập 1–64 mạng client cần truy cập (AllowedIPs).",
        "Specify at most four DNS addresses.": "Tối đa 4 địa chỉ DNS.",
        "Enter IP addresses for DNS.": "DNS phải là địa chỉ IP.",
        "No free IPv4 address in an instance subnet from /16 to /30.": "Không còn IP trong dải IPv4 /16–/30 của instance.",
        "Invalid MTU for client export.": "MTU không hợp lệ để xuất cấu hình client.",
        "Adopt eligible peers": "Tiếp nhận peer hợp lệ",
        "Matches the instance key": "Trùng khóa máy chủ",
        "Duplicate peer key": "Trùng khóa peer",
        "Invalid key or address": "Khóa hoặc địa chỉ không hợp lệ",
        "Expires": "Hết hạn",
        "Filter to 250 peers or fewer.": "Hãy lọc tối đa 250 peer mỗi lần.",
        "Adopt all eligible peers in the current filter?": "Tiếp nhận tất cả peer hợp lệ trong bộ lọc hiện tại?",
        "Keep keys, addresses and status. No expiry by default.": "Giữ nguyên khóa, IP và trạng thái. Mặc định không hết hạn.",
        "Peers adopted": "Số peer đã tiếp nhận",
        "Confirm the selected peers.": "Xác nhận các peer đã chọn.",
        "Select 1 to 250 eligible peers.": "Chọn từ 1 đến 250 peer hợp lệ.",
        "Peer conflict. Refresh and review your selection.": "Có xung đột. Làm mới và kiểm tra danh sách đã chọn.",
        "Changing language reloads the page and clears unsaved settings and exports. Continue?": "Đổi ngôn ngữ sẽ tải lại trang, xóa nội dung chưa lưu và cấu hình đang hiển thị. Tiếp tục?"
    };
    const t = text => language === "vi" && Object.hasOwn(vi, text) ? vi[text] : text;
    app.lang = language;
    // Translate only the static template, before inserting any peer data.
    if (language === "vi") {
        const walker = document.createTreeWalker(app, NodeFilter.SHOW_TEXT);
        while (walker.nextNode()) {
            const node = walker.currentNode;
            const key = node.data.trim();
            if (key && Object.hasOwn(vi, key)) node.data = node.data.replace(key, vi[key]);
        }
        app.querySelectorAll("[aria-label], [placeholder]").forEach(el => {
            for (const key of ["aria-label", "placeholder"]) {
                if (el.hasAttribute(key)) el.setAttribute(key, t(el.getAttribute(key)));
            }
        });
        $("#wgp-language").text("English").attr("lang", "en");
    }
    $("#wgp-language").on("click", () => {
        if (!window.confirm(t("Changing language reloads the page and clears unsaved settings and exports. Continue?"))) return;
        localStorage.setItem("wgpm.language", language === "vi" ? "en" : "vi");
        window.location.reload();
    });
    let instances = [];
    let currentExport = null;
    let busy = false;
    let requestId = null;
    const timezone = Intl.DateTimeFormat().resolvedOptions().timeZone;
    $("#wgp-timezone").text(timezone);

    function message(text, warning = false) {
        $("#wgp-feedback").prop("hidden", false).toggleClass("wgp-warning", warning).text(text);
        $("#wgp-message").removeClass("alert-success alert-warning").addClass(warning ? "alert-warning" : "alert-success").text(text).show();
    }
    async function request(action, data, method = "POST", controller = "peer") {
        try {
            const response = await $.ajax({url: "/api/wgpeermanager/" + controller + "/" + action, method,
                data: data || {}, dataType: "json", cache: false, timeout: 180000});
            if (response.status !== "ok") throw new Error(response.message || t("Operation incomplete."));
            return response;
        } catch (error) {
            if (error.status === 403) throw new Error(t("You do not have permission to perform this operation."));
            throw new Error(t(error.responseJSON?.message || error.message) ||
                t("Connection lost. Refresh and check the peer list before retrying."));
        }
    }
    function lock(value) {
        busy = value;
        $("#wgp-adopt, #wgp-language, #wgp-create-button, #wgp-save-profile, #wgp-refresh, #wgp-server, #wgp-peers button:not([data-blocked]), #wgp-renew button").prop("disabled", value);
    }
    async function perform(callback) {
        if (busy) return;
        lock(true);
        try { await callback(); }
        catch (error) {
            if (renew.open) $("#wgp-renew-error").text(error.message);
            else message(error.message, true);
        }
        finally { lock(false); }
    }
    function profile() {
        return {endpoint: $("#wgp-endpoint").val(), routes: $("#wgp-routes").val(), dns: $("#wgp-dns").val()};
    }
    function loadProfile() {
        const instance = instances.find(item => item.uuid === $("#wgp-server").val());
        if (!instance) return;
        $("#wgp-subnet").text(t("Tunnel network ") + instance.subnet);
        $("#wgp-endpoint").val(instance.endpoint);
        $("#wgp-routes").val(instance.routes);
        $("#wgp-dns").val(instance.dns);
        $("#wgp-profile").prop("open", !instance.endpoint || !instance.routes);
    }
    function localDate(epoch) {
        if (!epoch) return "";
        const date = new Date(epoch * 1000);
        return new Date(date.getTime() - date.getTimezoneOffset() * 60000).toISOString().slice(0, 16);
    }
    function epoch(value) {
        if (!value) return "0";
        const milliseconds = new Date(value).getTime();
        if (!Number.isFinite(milliseconds) || milliseconds <= Date.now()) throw new Error(t("Select a future expiration time."));
        return String(Math.floor(milliseconds / 1000));
    }
    const renew = document.getElementById("wgp-renew");
    const pad = n => String(n).padStart(2, "0");
    function deadline(seconds) {
        const d = new Date(seconds * 1000);
        return [pad(d.getDate()) + "/" + pad(d.getMonth() + 1) + "/" + d.getFullYear(),
            pad(d.getHours()) + ":" + pad(d.getMinutes())];
    }
    let selected = null;
    function setFields(seconds) {
        const [day, clock] = localDate(seconds).split("T");
        $("#wgp-day").val(day);
        $("#wgp-clock").val(clock);
    }
    function editDeadline(peer) {
        selected = peer;
        $("#wgp-renew-peer").text(peer.name + " · " + peer.address);
        $("#wgp-current").text(peer.expires ? t("Current expiry ") + deadline(peer.expires).join(" · ") : t("No expiry set"));
        $("#wgp-renew-error").empty();
        $("#wgp-renew-hint").text(t("Time zone ") + timezone + t(". Quick extensions start at the later of now and the current expiry. ") +
            (peer.enabled ? "" : t("After saving, select Enable to restore access.")));
        $("#wgp-forever").prop("checked", false).trigger("change");
        if (peer.expires > Date.now() / 1000) setFields(peer.expires);
        else $("#wgp-day, #wgp-clock").val("");
        renew.showModal();
    }
    $("#wgp-renew [data-close]").on("click", () => renew.close());
    renew.addEventListener("cancel", event => { if (busy) event.preventDefault(); });
    $("#wgp-day, #wgp-clock, #wgp-forever").on("input change", () => {
        $("#wgp-day, #wgp-clock").prop("disabled", $("#wgp-forever").prop("checked"));
        $("#wgp-renew-error").empty();
        $("#wgp-renew [data-hours]").attr("aria-pressed", "false");
    });
    $("#wgp-renew [data-hours]").on("click", function () {
        const base = Math.max(Date.now() / 1000, selected.expires);
        $("#wgp-forever").prop("checked", false).trigger("change");
        $(this).attr("aria-pressed", "true");
        setFields(Math.ceil(base / 60) * 60 + Number(this.dataset.hours) * 3600);
    });
    $("#wgp-renew-form").on("submit", function (event) {
        event.preventDefault();
        const peer = selected;
        perform(async () => {
            const value = $("#wgp-day").val() + "T" + $("#wgp-clock").val();
            const expires = $("#wgp-forever").prop("checked") ? "0" : epoch(value);
            if (expires !== "0" && localDate(Number(expires)) !== value) throw new Error(t("Invalid date or time."));
            const result = await request("update/" + peer.uuid, {expires});
            renew.close();
            await refresh();
            applied(result, t("Expiry updated for ") + peer.name + "." + (peer.enabled ? "" : t(" The peer remains disabled.")));
        });
    });
    function applied(result, success) {
        if (result.apply?.status === "ok") message(success);
        else message(t(result.apply?.message) || t("Saved. The scheduler will retry verification every minute."), true);
    }
    function showExport(result) {
        currentExport = {name: result.name, config: result.config};
        $("#wgp-export-name").text(t("Configuration ") + result.name);
        $("#wgp-conf").val(result.config);
        $("#wgp-qr").empty();
        $("#wgp-qr-error").hide();
        try { $("#wgp-qr").qrcode({text: result.config, width: 300, height: 300}); }
        catch (error) { $("#wgp-qr").empty(); $("#wgp-qr-error").show(); }
        $("#wgp-export").show();
    }
    async function refresh(initial = false) {
        const result = await request("list", {}, "GET");
        instances = result.instances;
        const previous = $("#wgp-server").val();
        $("#wgp-server").empty();
        instances.forEach(instance => $("#wgp-server").append($("<option>").val(instance.uuid).text(instance.name)));
        if (instances.some(instance => instance.uuid === previous)) $("#wgp-server").val(previous);
        if (initial) loadProfile();
        $("#wgp-health").toggle(!result.scheduler_ok);
        $("#wgp-checked").text(new Date(result.now * 1000).toLocaleString(locale));
        $("#wgp-orphans").empty();
        for (const id of result.orphans) {
            const clean = button(t("Clean up"), "danger").on("click", () => perform(async () => {
                if (!window.confirm(t("Remove stored data and keys for deleted peer ") + id + t("? Existing backups retain this information."))) return;
                await admin("cleanup", id);
                clearExport();
                await refresh();
                message(t("Removed stored peer data."));
            }));
            $("#wgp-orphans").append($("<div>", {class: "alert alert-warning"})
                .text(t("Stored data remains for a deleted WireGuard peer (") + id + "). ").append(clean));
        }
        $("#wgp-peers").empty();
        for (const peer of result.rows) {
            const row = $("<tr>").data("peer", peer);
            const origin = {created: t("Created here"), native: t("Native WireGuard"), adopted: t("Adopted"), conflict: t("Link changed")};
            const identity = $("<td>").append($("<strong>").text(peer.name), $("<div>").text(peer.address),
                $("<small>").text((peer.server || t("No instance")) + " · " + origin[peer.origin]));
            if (peer.can_export) {
                identity.append($("<button>", {type: "button", class: "wgp-download"}).text(".conf / QR")
                    .on("click", () => perform(async () => showExport(await request("export/" + peer.uuid)))));
            }
            row.append(identity);
            let state = peer.enabled ? t("Enabled") : t("Disabled");
            if (peer.expired) state = peer.enabled ? t("Expired · Pending") : t("Expired · Disabled");
            if (peer.applied === false) state += t(" · Pending apply");
            if (peer.applied === null && peer.connections.length <= 1) state += t(" · Unverified");
            row.append($("<td>").text(state));
            const stats = $("<td>");
            for (const link of peer.connections) {
                let label = link.loaded === null ? t("Unverified") : t("Not loaded");
                if (link.loaded) label = link.handshake ? (result.now - link.handshake <= 180 ? t("Recent") : t("Last")) : t("No handshake");
                stats.append($("<div>").text(link.interface + " · " + label));
                if (link.handshake) stats.append($("<div>").text(new Date(link.handshake * 1000).toLocaleString(locale)));
                if (link.loaded) stats.append($("<small>").text("RX " + bytes(link.rx) + " / TX " + bytes(link.tx)));
            }
            row.append(stats);
            if (!peer.managed) {
                row.append($("<td>").text(t("Unmanaged")));
                const cell = $("<td>");
                if (peer.issue) {
                    const issues = {self: t("Matches the instance key"), duplicate: t("Duplicate peer key"), invalid: t("Invalid key or address")};
                    cell.addClass("text-warning").text(issues[peer.issue]);
                } else if (peer.adoptable && peer.applied !== true) {
                    cell.text(t("Verify native changes first"));
                } else if (peer.adoptable) {
                    cell.append(button(t("Adopt")).on("click", () => perform(async () => {
                        if (!window.confirm(t("Adopt ") + peer.name + " (" + peer.address + t(") on ") + peer.server +
                            t("? Keep keys, IP and status. No expiry by default. A private key cannot be recovered from a public key."))) return;
                        await admin("adopt", peer.uuid, peer.revision);
                        await refresh();
                        message(t("Adopted ") + peer.name + t(". Select Renew to set an expiry."));
                    })));
                } else {
                    cell.text(peer.origin === "conflict" ? t("Check the key and instance in WireGuard.") : t("Read-only · Link to one instance."));
                }
                $("#wgp-peers").append(row.append(cell));
                continue;
            }
            const expiry = $("<td>").attr("data-label", t("Expires"));
            if (peer.expires) {
                const [day, clock] = deadline(peer.expires);
                const stamp = $("<time>", {class: "wgp-deadline", datetime: new Date(peer.expires * 1000).toISOString(), title: timezone})
                    .toggleClass("wgp-expired", peer.expired).text(day);
                stamp.append($("<span>", {class: "wgp-hour"}).append($("<i>", {class: "fa fa-clock-o", "aria-hidden": "true"}), clock));
                expiry.append(stamp);
            } else expiry.text(t("No expiry"));
            row.append(expiry);
            const toggle = button(peer.enabled ? t("Disable") : t("Enable")).addClass("wgp-switch").toggleClass("wgp-stop", peer.enabled);
            if (!peer.enabled && peer.expired) block(toggle, t("Renew before enabling"));
            toggle.on("click", () => perform(async () => {
                const result = await request("update/" + peer.uuid, {enabled: peer.enabled ? "0" : "1"});
                await refresh(); applied(result, peer.enabled ? t("Disabled and verified removal from WireGuard.") : t("Enabled and verified in WireGuard."));
            }));
            const extend = button(t("Renew")).addClass("wgp-extend").on("click", () => editDeadline(peer));
            const remove = button(t("Delete permanently")).addClass("wgp-remove");
            if (peer.enabled || peer.applied !== true) block(remove, t("Disable and verify removal from WireGuard before deleting"));
            remove.on("click", () => perform(async () => {
                if (!window.confirm(t("Permanently delete ") + peer.name + " (" + peer.address + t(") on ") + peer.server +
                    t("? This removes the peer and stored keys from the current configuration. The address may be reused. Backups are unchanged."))) return;
                await admin("remove", peer.uuid, peer.revision);
                clearExport();
                await refresh();
                message(t("Deleted ") + peer.name + t(" and its management data."));
            }));
            row.append($("<td>").append($("<div>", {class: "wgp-actions"}).append(toggle, extend, remove)));
            $("#wgp-peers").append(row);
        }
        filterRows();
    }
    function admin(action, id, revision) {
        return request(action + "/" + id, {revision, confirm: id}, "POST", "admin");
    }
    function block(control, reason) {
        control.attr({"data-blocked": "true", title: reason}).prop("disabled", true);
    }
    function button(label, style = "default") {
        return $("<button>", {type: "button", class: "btn btn-sm btn-" + style}).text(label);
    }
    function bytes(value) {
        const units = ["B", "KiB", "MiB", "GiB", "TiB"];
        let index = 0;
        while (value >= 1024 && index < units.length - 1) { value /= 1024; index++; }
        return value.toLocaleString(locale, {maximumFractionDigits: 1}) + " " + units[index];
    }
    function filterRows() {
        const query = $("#wgp-search").val().trim().toLocaleLowerCase();
        const mode = $("#wgp-filter").val();
        const rows = $("#wgp-peers tr");
        let count = 0;
        const eligible = [];
        rows.each(function () {
            const p = $(this).data("peer");
            const matches = {all: true, native: p.origin === "native", managed: p.managed, expired: p.expired,
                attention: p.issue || p.origin === "conflict" || p.applied !== true || (p.expired && p.enabled)};
            const visible = matches[mode] && [p.name, p.server, p.address].join(" ").toLocaleLowerCase().includes(query);
            $(this).toggle(visible);
            if (visible) count++;
            if (visible && p.adoptable && p.applied === true) eligible.push(p);
        });
        $("#wgp-adopt").prop("hidden", !eligible.length).data("selection", eligible)
            .text(t("Adopt eligible peers") + " (" + eligible.length + ")");
        $("#wgp-count").text(count + " / " + rows.length + " peer");
    }
    $("#wgp-adopt").on("click", () => perform(async () => {
        const rows = $("#wgp-adopt").data("selection");
        if (!rows?.length) return;
        if (rows.length > 250) throw new Error(t("Filter to 250 peers or fewer."));
        const preview = rows.slice(0, 10).map(p => p.name + " · " + p.address + " · " + p.server).join("\n");
        if (!window.confirm(t("Adopt all eligible peers in the current filter?") + " (" + rows.length + ")\n" +
            preview + (rows.length > 10 ? "\n…" : "") + "\n" + t("Keep keys, addresses and status. No expiry by default."))) return;
        const selection = JSON.stringify(Object.fromEntries(rows.map(p => [p.uuid, p.revision])));
        const result = await request("adopt_batch", {selection, confirm: "adopt"}, "POST", "admin");
        await refresh();
        message(t("Peers adopted") + " " + result.adopted);
    }));
    $("#wgp-search").on("input", filterRows);
    $("#wgp-filter").on("change", filterRows);
    $("#wgp-server").on("change", loadProfile);
    $("#wgp-duration").on("change", function () {
        const custom = $(this).val() === "custom";
        $("#wgp-custom").prop("hidden", !custom);
        $("#wgp-expiry").prop("disabled", !custom).prop("required", custom);
    });
    $("#wgp-save-profile").on("click", () => perform(async () => {
        await request("profile/" + $("#wgp-server").val(), profile());
        await refresh(); message(t("Client profile saved."));
    }));
    $("#wgp-create").on("submit", function (event) {
        event.preventDefault();
        if (!this.reportValidity()) return;
        perform(async () => {
            const duration = $("#wgp-duration").val();
            const expires = duration === "custom" ? epoch($("#wgp-expiry").val()) :
                duration === "0" ? "0" : String(Math.floor(Date.now() / 1000) + Number(duration));
            // Keep this id after an uncertain response to prevent duplicate peers on retry.
            if (!requestId) requestId = crypto.randomUUID();
            const server = $("#wgp-server").val();
            await request("profile/" + server, profile());
            const result = await request("create", {request_id: requestId, server, name: $("#wgp-name").val(),
                expires, store_key: $("#wgp-store").prop("checked") ? "1" : "0"});
            requestId = null;
            showExport(result);
            $("#wgp-name").val("");
            await refresh(); applied(result, t("Peer created and verified in WireGuard. Download the configuration or scan the QR code below."));
        });
    });
    $("#wgp-refresh").on("click", () => perform(async () => {
        await refresh(); requestId = null; message(t("Refreshed. Check for existing peers before trying again."));
    }));
    $("#wgp-download").on("click", function () {
        if (!currentExport) return;
        const url = URL.createObjectURL(new Blob([currentExport.config], {type: "text/plain;charset=utf-8"}));
        const link = document.createElement("a"); link.href = url; link.download = currentExport.name + ".conf";
        document.body.appendChild(link); link.click(); link.remove();
        setTimeout(() => URL.revokeObjectURL(url), 1000);
    });
    function clearExport() {
        currentExport = null; $("#wgp-conf").val(""); $("#wgp-qr").empty(); $("#wgp-export").hide();
    }
    $("#wgp-hide-export").on("click", clearExport);
    $(window).on("pagehide", clearExport);
    perform(async () => {
        await refresh(true);
        if (!instances.length) message(t("No enabled WireGuard instance found. Check your configuration."), true);
    });
});
