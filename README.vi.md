# Quản lý peer WireGuard trên OPNsense

Bản thử nghiệm độc lập 0.2.0 dành cho OPNsense CE 26.7 amd64. Plugin chưa được OPNsense phê duyệt. Hãy thử trên máy lab trước và chuẩn bị đường quản trị dự phòng.

## Cài đặt

Sao lưu cấu hình, kiểm tra các thay đổi WireGuard đang chờ áp dụng rồi tải gói và SHA256SUMS từ [GitHub Releases](https://github.com/lephuhung/os-wg-peer-manager/releases). So sánh kết quả lệnh đầu tiên với SHA256SUMS trước khi cài. Gói chưa có chữ ký của OPNsense.

```sh
sha256 -q os-wg-peer-manager-0.2.0.pkg
pkg add ./os-wg-peer-manager-0.2.0.pkg
pkg check -s os-wg-peer-manager
```

Khi nâng cấp bản 0.1.4 đã cài thủ công, thay lệnh cài bằng `pkg add -f ./os-wg-peer-manager-0.2.0.pkg`. Bản mới dùng hệ thống đóng gói của OPNsense. Cài đặt sẽ nạp lại configd, menu và lịch chạy. Các peer đã quản lý vẫn giữ thời hạn cũ.

## Sử dụng

1. Mở **VPN → WireGuard → Peer Manager**. Nút ngôn ngữ tải lại trang nên hãy lưu cấu hình vừa tạo trước khi chuyển.
2. Chọn instance có sẵn. Điền endpoint, mạng client cần truy cập và DNS nếu cần. Plugin không tự sửa firewall, NAT hoặc route.
3. Để tạo peer, nhập tên và thời hạn. Plugin cấp địa chỉ từ dải IPv4 /16 đến /30. Quét QR hoặc tải tệp ngay. Nếu lưu khóa riêng, cả cấu hình và bản sao lưu firewall đều có thể chứa khóa.
4. Để quản lý peer cũ, chọn **Tiếp nhận** hoặc lọc danh sách rồi bấm **Tiếp nhận peer hợp lệ**. Hộp xác nhận hiển thị tối đa 10 tên đầu tiên. Kiểm tra tổng số trước khi đồng ý vì thao tác áp dụng cho tất cả peer hợp lệ trong bộ lọc, tối đa 250 peer mỗi lần. IP, khóa và trạng thái được giữ nguyên. Mặc định không đặt hạn. Không thể tạo lại khóa riêng chỉ từ public key.
5. Nếu peer trùng khóa máy chủ, trùng khóa trên cùng instance, không có đúng một liên kết hoặc chưa xác minh được trạng thái, hãy kiểm tra trong WireGuard gốc.
6. **Gia hạn** không tự bật lại peer. Muốn xóa vĩnh viễn, tắt peer rồi đợi xác minh khóa đã được gỡ. Chỉ cấp quyền quản lý cho quản trị viên tin cậy.

Tác vụ kiểm tra mỗi phút phụ thuộc đồng hồ, cron, configd và trạng thái interface. Khi có lỗi hoặc thay đổi chưa áp dụng, hãy kiểm tra trực tiếp danh sách khóa đang chạy. Tránh sửa đồng thời ở cả hai giao diện.

Gỡ bằng `pkg delete os-wg-peer-manager`. Các peer gốc và dữ liệu quản lý còn lưu trong cấu hình. Tác vụ tự động thu hồi sẽ dừng nên cần xử lý các quyền tạm thời trước khi gỡ.

Xem [hướng dẫn build và giới hạn thử nghiệm](README.md). Chỉ gửi dữ liệu mô phỏng khi báo lỗi.
