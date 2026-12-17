# PHP Lab 03 - MiniShop & FoundIt

Bài thực hành PHP thuần kết nối MySQL bằng PDO, chạy local.
- **MiniShop**: bài mẫu tham khảo từ file Instruction.
- **FoundIt**: bài mình tự làm theo Requirement (web quản lý đồ thất lạc trong trường).

## Cách chạy trên máy bằng XAMPP

1. Cài XAMPP (PHP 8.2+), mở XAMPP Control Panel rồi bấm **Start** cả **Apache** và **MySQL**.
2. Giải nén/copy thư mục `PHPLab03` vào `C:\xampp\htdocs\PHPLab03`.
3. Chạy file `setup.cmd` trong thư mục để tự tạo database và dữ liệu mẫu (chạy lại cũng không bị mất dữ liệu cũ).
4. Mở trình duyệt vào: http://localhost/PHPLab03/ rồi chọn bài muốn xem.

Nếu cài XAMPP ở thư mục khác `C:\xampp`, mở terminal tại thư mục dự án và chạy:
```bat
<đường-dẫn-xampp>\php\php.exe tools\setup.php
```

Nếu MySQL có đặt mật khẩu hoặc đổi port, copy `config.example.php` thành `config.php` trong từng thư mục `MiniShop/` và `FoundIt/` rồi sửa lại thông tin DB trước khi chạy setup. Tên DB mặc định là `phplab03_minishop` và `phplab03_foundit`. *(Lưu ý: không import lại file schema của MiniShop vào DB đang chạy vì bên trong có `DROP TABLE`).*

**Chạy nhanh không cần Apache:** chỉ cần bật MySQL, chạy setup, rồi gõ lệnh sau tại thư mục `PHPLab03`:
```bat
php -S localhost:8000 -t .
```
Sau đó vào http://localhost:8000/ (không mở file `.php` bằng cách nhấp đúp trực tiếp).

## Tài khoản dùng để test

| Ứng dụng | Username | Mật khẩu | Quyền |
|---|---|---|---|
| Cả hai | `admin` | `Admin@123` | admin |
| Cả hai | `student` | `Student@123` | user |
| FoundIt | `student_b` | `StudentB@123` | user thứ 2 (test phân quyền sở hữu) |

*Đăng ký tài khoản mới ngoài trang chủ sẽ mặc định là quyền `user`. Mật khẩu đã được hash bằng `password_hash`; file `config.php` và thư mục ảnh upload được bỏ qua trong Git.*

## Cấu trúc thư mục

- `MiniShop/`: kết nối PDO, tìm kiếm/sắp xếp/phân trang, đăng ký/đăng nhập, admin CRUD sản phẩm, avatar và upload ảnh.
- `FoundIt/`: xem danh sách công khai, tìm theo tiêu đề/nơi nhặt, lọc danh mục/trạng thái (8 tin/trang); ẩn email với khách; đăng/sửa/xóa/đổi trạng thái tin theo chủ sở hữu hoặc admin; có trang tin của tôi, hồ sơ và quản lý tài khoản.
- `sample-images/`: ảnh mẫu và file test (trong đó `shell.jpg` chỉ là file text vô hại dùng để test chặn upload ảnh giả).
- `docs/`: chứa báo cáo `REPORT.md`, kết quả test (`TEST-RESULTS.md`, `test-results.json`) và ảnh chụp màn hình (`evidence/`).
- `submission/`: file báo cáo PDF và gói source nộp bài.
- `tests/` & `tools/`: script kiểm tra HTTP/giao diện, khởi tạo dữ liệu và xuất báo cáo.

## Kiểm tra & Test

Chạy 101 test case HTTP, kiểm tra cú pháp PHP và test trực tiếp trên trình duyệt localhost (đối chiếu 16 tình huống T01–T16 trong báo cáo).

Chạy lại bộ test HTTP:
```bat
python tests\http_checks.py http://localhost/PHPLab03/
```
*(Script mặc định đường dẫn XAMPP ở `C:/xampp`, nếu cài chỗ khác thì sửa biến `PHP` và `DEPLOY` trong script. Với script Playwright thì cần cài `playwright-cli` và chỉnh lại đường dẫn đầu file cho khớp máy).*

