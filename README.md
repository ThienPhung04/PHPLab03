# PHP Lab 03 - MiniShop và FoundIt

Hai bài PHP thuần dùng MySQL/PDO, chạy local. MiniShop là bài tham khảo từ Instruction; FoundIt là bài làm theo Requirement: quản lý đồ thất lạc trong trường.

## Chạy trên máy khác bằng XAMPP

1. Cài XAMPP có PHP 8.2+, bật Apache và MySQL trong XAMPP Control Panel.
2. Giải nén folder `PHPLab03` vào `C:\xampp\htdocs\PHPLab03`.
3. Chạy `setup.cmd` trong folder. Công cụ tạo hai database riêng và dữ liệu minh họa; chạy lại không xóa dữ liệu đã có.
4. Mở http://localhost/PHPLab03/ rồi chọn bài muốn xem.

Nếu XAMPP không nằm ở `C:\xampp`, dùng terminal trong folder dự án và chạy đường dẫn PHP tương ứng:

```bat
C:\xampp\php\php.exe tools\setup.php
```

Nếu MySQL có mật khẩu hoặc cổng khác, sao chép `config.example.php` thành `config.php` trong từng folder MiniShop và FoundIt, sửa thông tin DB trước khi chạy setup. Hai tên DB được công cụ setup giới hạn là `phplab03_minishop` và `phplab03_foundit`. Không import lại schema MiniShop vào DB đang dùng: schema tham khảo có lệnh DROP TABLE.

Có thể chạy không cần Apache: bật MySQL, chạy setup, rồi `php -S localhost:8000 -t .` tại folder PHPLab03 và mở http://localhost:8000/. Không mở file PHP bằng cách nhấp đúp trong Explorer.

## Tài khoản mẫu

| Ứng dụng | Username | Mật khẩu | Quyền |
|---|---|---|---|
| Cả hai | admin | Admin@123 | admin |
| Cả hai | student | Student@123 | user |
| FoundIt | student_b | StudentB@123 | user thứ hai, kiểm tra ownership |

Đây là tài khoản demo local. Đăng ký công khai luôn tạo quyền user. Mật khẩu được hash bằng password_hash; config.php và ảnh upload không được theo dõi trong Git.

## Nội dung

- `MiniShop/`: kết nối PDO, tìm kiếm/sắp xếp/phân trang, đăng ký/đăng nhập, admin CRUD sản phẩm, avatar và upload ảnh.
- `FoundIt/`: danh sách công khai, tìm tiêu đề/nơi nhặt, lọc nhóm/trạng thái, 8 tin/trang; chi tiết ẩn email với khách; đăng/sửa/xóa/đổi trạng thái theo chủ sở hữu hoặc admin; trang tin của tôi, hồ sơ và quản trị tài khoản.
- `sample-images/`: ảnh minh họa và fixture kiểm tra ảnh giả/ảnh quá 2 MB. shell.jpg là văn bản thử nghiệm vô hại, không phải ảnh hợp lệ.
- `docs/REPORT.md`: báo cáo chỉnh sửa được; `submission/`: báo cáo PDF và gói mã nguồn.
- `docs/TEST-RESULTS.md`, `docs/test-results.json`: kết quả 101 kiểm tra HTTP; `docs/evidence/`: ảnh chụp ứng dụng thật.
- `tests/`: kiểm tra HTTP và luồng giao diện; `tools/`: khởi tạo dữ liệu và tạo báo cáo.

## Kiểm chứng

Đã chạy 101 kiểm tra HTTP đạt, kiểm tra cú pháp PHP và thao tác trình duyệt thật trên localhost. 16 tình huống T01-T16 được đối chiếu trong báo cáo. Các bài kiểm tra tạo tài khoản riêng và chỉ dọn dữ liệu của lần chạy đó.

```bat
python tests\http_checks.py http://localhost/PHPLab03/
```

Script kiểm thử được cấu hình cho XAMPP tại C:/xampp; sửa PHP và DEPLOY trong script nếu cài nơi khác. Script Playwright cần playwright-cli, sửa đường dẫn fixture/output đầu file theo máy trước khi chạy; trình duyệt CLI có thể dùng thư mục làm việc khác terminal.

## Git và nộp bài

Folder làm việc hiện tại có repo Git local, các commit tách phần mẫu, phần FoundIt và tài liệu/kiểm thử. Chưa có remote GitHub. Gói ZIP chỉ chứa source và tài liệu, không chứa thư mục .git. Tự tạo repository rồi thêm remote và push nhánh theo yêu cầu của lớp; nếu dùng bản ZIP thì git init trước. Điền MSSV, lớp và URL GitHub trong báo cáo trước khi xuất lại PDF bằng `python tools/build_report.py` (cần reportlab, Pillow và font Arial/Consolas trên Windows).

Nguồn đề: hai DOCX Instruction và Requirement của PHPLab03. Không tìm thấy archive .abc trong folder nhận được; mã MiniShop được trích từ các đoạn mã đầy đủ trong Instruction, sau đó điều chỉnh tên DB/hash dữ liệu demo để chạy được.
