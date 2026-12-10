# BÁO CÁO PHP LAB 03

## CRUD PDO and Authentication

**Bài mẫu: MiniShop | Bài vận dụng: FoundIt - Đồ thất lạc trong trường**

Họ tên: Thiên Phụng [bổ sung họ tên đầy đủ nếu cần]

MSSV: [tự điền] - Lớp: [tự điền]

GitHub: [tự điền URL repository Lab 03]

Ngày hoàn thiện: 10/12/2026. Môi trường kiểm chứng: Windows, Apache/XAMPP, PHP 8.2.12, MariaDB 10.4.32, Chromium.

Tài liệu gốc: PHPLab03 - CRUD PDO and Auth (Instruction) và PHPLab03 - CRUD PDO and Auth (Requirement). Phần mẫu MiniShop được phục hồi từ mã trong Instruction vì folder nhận được không có archive .abc. Phần vận dụng FoundIt được triển khai riêng bằng PHP thuần/PDO, không dùng framework hoặc ORM.

[PAGEBREAK]

## 1. Mục tiêu và phạm vi

Lab yêu cầu thực hành truy cập MySQL bằng PDO, truy vấn tham số hóa, xử lý biểu mẫu, xác thực bằng session và mật khẩu hash, phân quyền và upload ảnh. MiniShop là bước làm theo hướng dẫn. FoundIt áp dụng cùng kỹ thuật vào bài toán sinh viên đăng đồ nhặt được để người mất liên hệ nhận lại.

Khách xem danh sách và chi tiết, tìm kiếm/lọc nhưng không thấy email người đăng. Người đăng nhập tạo tin và quản lý tin của chính mình. Admin quản lý mọi tin và vai trò tài khoản. Tin có hai trạng thái: open và returned. Danh sách mặc định chỉ hiển thị open.

## 2. Tổ chức chương trình và cơ sở dữ liệu

```text
PHPLab03/
  MiniShop/           Bài mẫu: users, products
  FoundIt/           Bài vận dụng: users, items
    assets/          CSS, font Manrope local, favicon
    database/        schema.sql
    lib/             bootstrap, db, auth, functions, upload
    partials/        header, footer, item_form
    uploads/         avatars, items, .htaccess
    index.php        Tìm kiếm, lọc và phân trang
    item*.php        Chi tiết, tạo, sửa, xóa, trạng thái
    my_items.php     Tin của tài khoản hiện tại
    admin_users.php  Quản trị tài khoản
  sample-images/     Ảnh minh họa và fixture upload
  tools/setup.php    Khởi tạo CLI, không ghi đè DB có bảng
  tests/             Kiểm tra HTTP và giao diện
  docs/              Báo cáo và minh chứng
```

Mỗi ứng dụng có config.example.php; config.php chứa cấu hình thực tế và bị .gitignore loại trừ. Hai database riêng là phplab03_minishop và phplab03_foundit. Bảng FoundIt dùng utf8mb4, khóa chính tự tăng, UNIQUE username/email và foreign key items.user_id đến users.id.

| Bảng | Cột chính và ràng buộc |
|---|---|
| users | id, username UNIQUE, email UNIQUE, full_name, password_hash VARCHAR(255), role ENUM user/admin mặc định user, avatar, created_at |
| items | id, user_id FK, title, description, category, location, found_date DATE, status ENUM open/returned mặc định open, photo NOT NULL, created_at, updated_at |
| indexes | user_id, status/found_date và category/status/found_date hỗ trợ truy vấn danh sách |

Quan hệ 1-n: một user có nhiều items; mỗi item thuộc đúng một user. Dữ liệu khởi tạo gồm 3 tài khoản, 12 tin minh họa, 10 open và 2 returned, có đủ 5 nhóm. Ảnh là hình minh họa có nhãn demo, không phải ảnh tài sản thực.

## 3. Phần mẫu MiniShop

Đã thực hiện kết nối PDO, trang db_test, hiển thị 6 sản phẩm/trang, tìm kiếm, sắp xếp từ allowlist, đăng ký/đăng nhập/đăng xuất, sửa hồ sơ, admin thêm/sửa/xóa sản phẩm và upload ảnh. User thông thường không truy cập được form quản trị sản phẩm.

Tìm “chuột” trả một sản phẩm; chuỗi SQL injection được tìm như văn bản và không trả toàn bộ dữ liệu. Thử shell.jpg bị từ chối; admin tạo, sửa giá, xóa ảnh và xóa sản phẩm thành công. Đăng ký không nhận role admin từ request. Mật khẩu được lưu dưới dạng hash.

![MiniShop: kiểm tra kết nối cơ sở dữ liệu thực](evidence/minishop-db.png)

![MiniShop: tìm kiếm sản phẩm chuột](evidence/minishop-search.png)

![MiniShop: tài khoản user bị chặn khỏi chức năng admin](evidence/minishop-user-403.png)

## 4. Triển khai FoundIt

### 4.1. PDO và truy vấn an toàn

lib/db.php thiết lập DSN utf8mb4, ERRMODE_EXCEPTION, FETCH_ASSOC và tắt emulated prepares. Giá trị request được bind qua prepare/execute. Tên cột, trạng thái và category được giới hạn trước khi sử dụng. Lỗi kết nối không đưa thông tin máy chủ hoặc mật khẩu ra màn hình.

Danh sách tìm tiêu đề hoặc nơi nhặt bằng hai placeholder khác nhau để hoạt động đúng với native prepares; dùng COUNT cho tổng số trang và LIMIT/OFFSET bind PDO::PARAM_INT. Sắp xếp found_date DESC, id DESC để kết quả ổn định khi cùng ngày. Bộ lọc được giữ trên liên kết phân trang. Số trang quá lớn được đưa về trang cuối.

```php
// Trích cơ chế truy vấn; mã đầy đủ ở FoundIt/index.php
$where[] = '(i.title LIKE :title_query OR i.location LIKE :location_query)';
$params['title_query'] = '%' . $query . '%';
$params['location_query'] = '%' . $query . '%';
// LIMIT và OFFSET được bind bằng PDO::PARAM_INT, không nối request vào SQL.
```

![Danh sách FoundIt, mặc định chỉ tin đang tìm chủ, 8 tin/trang](evidence/foundit-catalog.png)

![Chuỗi injection không làm thay đổi điều kiện SQL](evidence/foundit-injection.png)

### 4.2. Xác thực và session

Đăng ký kiểm tra username 3-30 ký tự chữ/số/gạch dưới, email hợp lệ và duy nhất, họ tên 2-100 ký tự, mật khẩu tối thiểu 8 ký tự và xác nhận trùng. Role do server gán user, không lấy từ POST. UNIQUE trong DB xử lý thêm trường hợp hai request đăng ký đồng thời.

Đăng nhập dùng password_verify và một thông báo chung khi sai username hoặc mật khẩu. Thành công gọi session_regenerate_id(true), lưu user_id/role và đổi CSRF token. Cookie FoundIt có tên riêng FOUNDITSESSID, HttpOnly và SameSite=Lax; Secure được bật khi chạy HTTPS. Logout là POST có CSRF, xóa session và cookie. current_user đọc lại user từ DB mỗi request để thay đổi quyền có hiệu lực ngay.

Kiểm thử HTTP và trình duyệt đều xác nhận session ID trước/sau đăng nhập khác nhau. Không công bố giá trị cookie phiên đăng nhập trong báo cáo. Bằng chứng máy đọc được của kiểm tra nằm trong test-results.json; đây không phải ảnh chụp DevTools cookie.

### 4.3. Phân quyền và chống IDOR

require_login chặn khách; require_role chặn user khỏi trang admin. require_manage_item tìm tin trước: ID sai/không có trả 404; tin tồn tại nhưng người hiện tại không phải chủ và không phải admin trả 403. Các điều kiện này chạy tại endpoint GET và POST, không chỉ ẩn nút trên giao diện.

```php
function can_manage_item(?array $user, array $item): bool {
    return $user !== null && (is_admin($user)
        || (int) $user['id'] === (int) $item['user_id']);
}
```

Khi tạo, user_id lấy từ tài khoản đăng nhập. POST giả user_id không thay đổi chủ sở hữu. Khi sửa, user_id và status không lấy từ form chỉnh nội dung. Xóa/đổi trạng thái yêu cầu POST và CSRF hợp lệ; GET trả 405. Admin không thể tự hạ quyền trong trang quản trị tài khoản.

![User B mở URL sửa tin của user A: 403](evidence/foundit-ownership-403.png)

![Admin xem tin người khác và có quyền quản lý](evidence/foundit-admin-detail.png)

### 4.4. Validate và xử lý CRUD

Tiêu đề 3-120, mô tả 10-1000, nơi nhặt 2-100 ký tự được đo bằng mb_strlen. Category phải nằm trong 5 nhóm định nghĩa. Ngày phải đúng Y-m-d, tồn tại thực và không ở tương lai. Kiểm tra định dạng trước khi tạo DateTime để tránh lỗi với chuỗi chứa byte NUL. ID phải là số nguyên dương; dữ liệu dạng mảng được xử lý an toàn.

Tạo tin yêu cầu ảnh; sửa tin giữ ảnh cũ nếu không chọn mới. Khi có lỗi, trả 422, hiển thị lỗi và giữ dữ liệu người dùng nhập. Thành công dùng POST/Redirect/GET với 303 và exit. Mọi dữ liệu đưa ra HTML được escape để ngăn XSS. Trạng thái chỉ nhận open hoặc returned.

![Form tạo tin báo nhiều lỗi cùng lúc](evidence/foundit-create-errors.png)

![Form sửa giữ dữ liệu hiện có](evidence/foundit-edit.png)

![Tin đã được chuyển sang trạng thái returned](evidence/foundit-returned.png)

### 4.5. Upload ảnh qua năm cổng

1. Kiểm tra UPLOAD_ERR_OK và is_uploaded_file.

2. Đo dung lượng thực tế, lớn hơn 0 và không vượt 2 MB.

3. Kiểm tra MIME bằng finfo và ảnh hợp lệ bằng getimagesize; chỉ JPG/PNG/WEBP. Không tin tên file hoặc type do trình duyệt gửi.

4. Sinh tên ngẫu nhiên bằng random_bytes; đuôi do MIME được chấp nhận quyết định.

5. move_uploaded_file vào folder cố định; .htaccess chặn thực thi script trong uploads.

Khi thay ảnh: lưu ảnh mới, cập nhật DB thành công rồi xóa ảnh cũ. Nếu ghi DB thất bại, dọn ảnh vừa tải lên. Khi xóa tin, xóa bản ghi rồi dọn ảnh qua hàm giới hạn basename và folder. DB và filesystem không chung transaction nên cần xử lý bù và ghi log lỗi dọn file.

![Ảnh giả .jpg bị từ chối sau kiểm tra nội dung](evidence/foundit-upload-rejected.png)

### 4.6. Các trang bổ sung và giao diện

my_items chỉ liệt kê tin của tài khoản hiện tại và tổng hợp trạng thái. profile cho sửa thông tin/ảnh đại diện của chính user trong session. admin_users hiển thị số tin theo tài khoản và đổi role có CSRF. Trang chi tiết chỉ hiện email liên hệ khi đã đăng nhập. Giao diện dùng CSS thuần, font local, nhãn form, thông báo lỗi, focus rõ và bố cục thích ứng.

![Khách xem chi tiết: phải đăng nhập để xem email liên hệ](evidence/foundit-detail-guest.png)

![Trang quản trị tài khoản](evidence/foundit-admin-users.png)

![Giao diện ở chiều rộng 390 px, đã kiểm tra không tràn ngang](evidence/foundit-mobile.png)

## 5. Kiểm thử và đối chiếu yêu cầu

Kết quả: 101 kiểm tra HTTP đạt; kiểm tra cú pháp PHP không có lỗi. Đã thao tác Chromium thật cho cả hai ứng dụng: tìm kiếm, đăng nhập, tạo/sửa/xóa, upload sai, phân quyền, trạng thái và màn hình nhỏ. Ảnh minh chứng được chụp từ ứng dụng chạy thật, không dựng mockup.

| Mã | Tình huống và kết quả thực tế |
|---|---|
| T01 | Khách thấy open, 8 tin/trang; returned không xuất hiện mặc định. PASS |
| T02 | Lọc electronics và all trả đúng nhóm và trạng thái. PASS |
| T03 | Chuỗi SQL injection được xử lý như chuỗi tìm kiếm. PASS |
| T04 | Category/status sai quay về giá trị mặc định. PASS |
| T05 | ID không tồn tại, abc, âm, mảng trả 404. PASS |
| T06 | Khách mở tạo tin được chuyển tới đăng nhập. PASS |
| T07 | Tiêu đề 2 ký tự, thiếu nhóm, ngày tương lai: nhiều lỗi, không INSERT. PASS |
| T08 | Thiếu ảnh, shell.jpg, ảnh quá 2 MB bị từ chối và không lưu file. PASS |
| T09 | Giả user_id khi tạo vẫn thuộc người đăng nhập. PASS |
| T10 | User B GET sửa tin A bị 403. PASS |
| T11 | User B POST xóa/đổi trạng thái tin A có token vẫn 403, DB giữ nguyên. PASS |
| T12 | GET xóa trả 405; POST thiếu CSRF trả 403. PASS |
| T13 | Chủ đánh dấu returned thành công, biến mất khỏi danh sách open. PASS |
| T14 | Admin xóa tin người khác thành công, ảnh cũng được xóa. PASS |
| T15 | User mở admin_users bị 403. PASS |
| T16 | Đăng ký gửi role=admin vẫn lưu user. PASS |

Kiểm tra thêm: ngày không tồn tại/byte NUL, bộ lọc mảng, giữ bộ lọc khi phân trang, hash mật khẩu, session rotation, quyền thay đổi ngay sau khi hạ role, thay ảnh xóa ảnh cũ, chống sửa hồ sơ người khác. Kết quả chi tiết được lưu trong TEST-RESULTS.md và test-results.json.

| Minh chứng | Nơi kiểm tra và tình trạng |
|---|---|
| E01 | Cây thư mục và schema/config.example trong source; config.php bị Git ignore; có ảnh phpMyAdmin hai bảng. Chưa có ảnh IDE vì máy khóa màn hình. |
| E02 | lib/db.php: DSN, exception, associative fetch, native prepared statements. |
| E03 | index.php: WHERE tham số hóa, allowlist, COUNT và LIMIT/OFFSET kiểu int. |
| E04 | register.php và kiểm thử hash trong test-results.json; schema UNIQUE. |
| E05 | login.php, lib/auth.php; kiểm tra đổi session ID đạt. Chưa có ảnh DevTools cookie trước/sau. |
| E06 | auth.php + item_by_id; ảnh ownership-403 và kiểm tra 404. |
| E07 | item_create.php: chủ từ session, không lấy POST user_id; test T09. |
| E08 | lib/upload.php và ảnh từ chối file giả. |
| E09 | Ảnh FoundIt 403 với user B và ảnh admin quản lý tin khác chủ. |
| E10 | Ma trận T01-T16 và 101 kết quả chi tiết. |
| E11 | README và các commit local có sẵn; URL GitHub để sinh viên bổ sung. |

![phpMyAdmin hiển thị hai bảng users và items của database FoundIt](evidence/foundit-database.png)

Các minh chứng code ở trên là file nguồn để đối chiếu; không mô tả chúng là ảnh IDE đã chụp. Trước khi nộp, bổ sung ảnh IDE và DevTools nếu thầy yêu cầu đúng hình thức ảnh cho E01/E05, cùng URL repository thực tế cho E11. Việc chụp cửa sổ IDE chưa thực hiện được do màn hình Windows đang khóa; không thao tác vượt màn hình khóa.

[PAGEBREAK]

## 6. Problem Solving - 10 tình huống

### 1. Sửa ID trên URL để truy cập tin người khác

Rủi ro là IDOR: chỉ cần biết ID để sửa dữ liệu. Sửa ở require_manage_item, kiểm tra chủ hoặc admin sau khi tìm bản ghi; áp dụng cả GET và POST. T10/T11 xác nhận user B bị 403, DB không đổi; ID không tồn tại trả 404.

### 2. Giả user_id qua hidden input

Hidden input vẫn do client kiểm soát. item_create phải lấy user_id từ user đã xác thực; không cho chuyển owner trong item_edit. Test gửi ID người khác rồi đọc DB xác nhận tin vẫn thuộc người tạo. T09 đạt.

### 3. Đổi đuôi PHP thành .jpg

Tên file không chứng minh nội dung. Cổng thứ ba dùng finfo/getimagesize loại văn bản giả ảnh; tên ngẫu nhiên và cấu hình uploads giảm nguy cơ thực thi. Fixture shell.jpg bị từ chối, không có file mới sau request. T08 đạt.

### 4. Quyền trong session bị cũ

Nếu chỉ tin $_SESSION['role'], tài khoản vừa bị hạ quyền vẫn có quyền admin. current_user lấy role từ DB mỗi request rồi đồng bộ session. Đổi lại tăng một SELECT/user/request; cache trong cùng request để tránh truy vấn lặp. Test promote/demote không đăng nhập lại đã đạt.

### 5. Tìm “Ví” lại khớp “Thư viện”

Collation utf8mb4_unicode_ci so sánh không phân biệt hoa thường và nhiều dấu; LIKE tìm chuỗi con nên kết quả có thể rộng hơn ý nghĩa từ ngữ. Muốn chính xác dấu/chữ thì chọn collation phù hợp hoặc so sánh BINARY có chủ đích; muốn theo từ thì thiết kế full-text/tokenization. Thử cả “Ví”, “vi”, “Thư viện” và ghi mong đợi theo collation, không sửa bằng nối SQL trực tiếp.

### 6. Ảnh mồ côi khi ghi DB lỗi

Transaction DB không rollback file. Tạo/sửa cần giữ đường dẫn mới và dọn nếu DB thất bại; chỉ xóa ảnh cũ sau khi cập nhật thành công. Khi xóa DB rồi unlink thất bại, ghi log để dọn sau. Các kiểm tra thay ảnh/xóa ảnh đạt; cơ chế đối soát file định kỳ là cải tiến đề xuất.

### 7. Hai người đăng ký cùng username

SELECT kiểm tra trước không loại được race condition. UNIQUE trong DB là lớp đảm bảo cuối cùng; bắt SQLSTATE 23000 và trả thông báo phù hợp thay vì exception kỹ thuật. Có kiểm tra trùng và ràng buộc DB; chưa thực hiện bài tải đồng thời nhiều tiến trình.

### 8. Brute force đăng nhập

Thông báo chung tránh dò username nhưng không chặn thử nhiều mật khẩu. Đề xuất login_attempts lưu thời điểm, khóa tài khoản/IP theo cửa sổ ngắn, tăng thời gian chờ, trả thông báo chung, xóa bộ đếm khi thành công. Cần xem xét IP dùng chung để tránh khóa cả lớp. Chưa triển khai rate limiting; không xem kiểm thử chức năng là chứng minh chống brute force.

### 9. Phân trang với 50.000 tin

COUNT và OFFSET lớn có thể tốn chi phí. Đo EXPLAIN trên dữ liệu đại diện, cân nhắc index ghép theo status/category/found_date/id. LIKE '%từ%' thường không tận dụng range index thông thường. Có thể dùng full-text cho tìm kiếm và keyset theo found_date/id cho trang sâu nếu UX cho phép. Index hiện có chưa phải bằng chứng đã benchmark 50.000 bản ghi.

### 10. Lộ thông tin từ lỗi PDO

Không echo getMessage ra client vì có thể lộ SQL, đường dẫn và cấu hình. Bắt exception tại biên xử lý, ghi error_log và trả thông báo chung; môi trường triển khai tắt display_errors, bật log_errors. Kiểm tra HTTP không thấy warning/fatal trong response; log cần được bảo vệ và không commit dữ liệu nhạy cảm.

## 7. Câu hỏi lý thuyết - 15 câu

### 1. PDO và mysqli khác nhau thế nào?

PDO có interface thống nhất cho nhiều driver DB, hỗ trợ named placeholder và positional placeholder. mysqli chuyên MySQL. Cả hai có prepared statements; an toàn phụ thuộc cách dùng, không phải cứ PDO là tự chống injection.

### 2. DSN và utf8mb4 dùng để làm gì?

DSN chỉ driver, host, port, dbname và charset khi kết nối. utf8mb4 truyền/lưu Unicode đầy đủ, gồm ký tự ngoài BMP. Charset kết nối và charset/collation bảng cần tương thích.

### 3. ERRMODE_EXCEPTION và FETCH_ASSOC có tác dụng gì?

Exception giúp bắt lỗi tập trung, không tiếp tục giả định truy vấn đã thành công. FETCH_ASSOC trả mảng khóa tên cột, tránh bản sao khóa số và làm code dễ đọc. Không đưa nguyên exception cho người dùng.

### 4. Khi nào dùng query, exec, prepare?

query chạy SQL cố định có result set; exec chạy SQL cố định không cần result set và trả số dòng bị tác động. prepare tạo statement có placeholder, execute truyền dữ liệu. SQL có dữ liệu từ người dùng nên dùng prepare/execute.

### 5. Prepared statement chống injection như thế nào?

Cấu trúc SQL được tách khỏi giá trị. Dữ liệu không được diễn giải thành toán tử/cú pháp SQL. Placeholder không đại diện tên bảng, cột hay ASC/DESC; những thành phần đó phải chọn từ allowlist. Không nối request vào SQL rồi mới gọi prepare.

### 6. Các hàm lấy kết quả và số dòng?

fetch lấy một dòng; fetchAll lấy tất cả dòng còn lại; fetchColumn lấy một cột của dòng tiếp theo; lastInsertId lấy ID tự tăng của kết nối sau INSERT. rowCount phù hợp dòng bị tác động bởi UPDATE/DELETE nhưng không đảm bảo đếm SELECT trên mọi driver; dùng SELECT COUNT(*) khi cần tổng kết quả.

### 7. Tại sao password_hash thay plaintext hoặc MD5?

Plaintext lộ ngay khi DB bị đọc; MD5/SHA nhanh nên dễ dò hàng loạt. password_hash dùng thuật toán chuyên cho mật khẩu, có salt và chi phí. PASSWORD_DEFAULT cho phép thay thuật toán theo phiên bản PHP; cột VARCHAR(255) dự phòng độ dài. Dùng password_needs_rehash khi nâng cấu hình.

### 8. Vì sao không hash mật khẩu nhập rồi so chuỗi?

Salt ngẫu nhiên khiến hai lần hash cùng mật khẩu có thể khác nhau. password_verify dùng thông tin thuật toán/salt/cost nằm trong hash đã lưu để xác thực. Không tự giữ một salt cố định cho mọi user.

### 9. Session và cookie lưu gì?

Cookie session mang ID phiên; dữ liệu user_id/role nằm phía server. Không lưu mật khẩu trong cookie hoặc session. HttpOnly giảm việc JavaScript đọc cookie, Secure giới hạn truyền qua HTTPS, SameSite hỗ trợ giảm gửi cookie chéo site.

### 10. Session fixation và cách phòng tránh?

Kẻ tấn công khiến nạn nhân dùng ID phiên đã biết, sau đó lợi dụng phiên khi nạn nhân đăng nhập. session_regenerate_id(true) sau đăng nhập chuyển sang ID mới và hủy ID cũ. Logout phải dọn dữ liệu server và cookie; không chỉ chuyển trang.

### 11. Authentication và authorization?

Authentication xác định người dùng là ai. Authorization xác định được làm gì với tài nguyên cụ thể. Khách chưa đăng nhập được chuyển đến login; người đã đăng nhập nhưng thiếu quyền nhận 403; tài nguyên không tồn tại hoặc ID sai nhận 404. Các mã này khác 405 cho sai phương thức và 422 cho dữ liệu form không hợp lệ.

### 12. RBAC và ownership khác nhau thế nào?

RBAC dựa trên vai trò như admin/user. Ownership xét mối quan hệ user_id với tài nguyên. FoundIt kết hợp: owner quản lý tin mình, admin quản lý mọi tin; user không tự có quyền sửa mọi tin chỉ vì đã đăng nhập.

### 13. Vì sao POST vẫn cần CSRF?

Trình duyệt có thể tự gửi cookie khi một site khác kích hoạt request. POST không chứng minh request do form của ứng dụng tạo. Token ngẫu nhiên lưu session, gắn hidden field và kiểm tra hash_equals phía server bảo vệ thao tác thay đổi dữ liệu. SameSite là lớp bổ sung, không thay kiểm tra quyền hoặc token.

### 14. Các trường $_FILES có đáng tin không?

error cho biết trạng thái upload; tmp_name là đường dẫn tạm do PHP tạo và cần is_uploaded_file. name và type đến từ client nên không dùng làm căn cứ an toàn. Kiểm tra kích thước thực tế, MIME, cấu trúc ảnh; chọn đuôi và tên mới phía server.

### 15. multipart và cấu hình PHP ảnh hưởng upload ra sao?

Form phải dùng method POST và enctype multipart/form-data. upload_max_filesize giới hạn từng file, post_max_size giới hạn toàn body và cần lớn hơn file cộng dữ liệu form; file_uploads phải bật, upload_tmp_dir và folder đích phải ghi được. Vượt post_max_size có thể làm cả POST/FILES trống; giới hạn 2 MB trong ứng dụng vẫn phải giữ dù php.ini cho lớn hơn.

## 8. Sửa 6 đoạn code sai

Các ví dụ dưới là bản sửa minh họa nguyên tắc; hàm ứng dụng đầy đủ nằm trong source. Không sao chép riêng một đoạn rồi bỏ các guard liên quan.

### C1. Ghép ID vào SELECT

```php
$id = positive_id($_GET['id'] ?? null);
if ($id === false) fail(404, 'ID không hợp lệ.');
$stmt = $pdo->prepare('SELECT * FROM items WHERE id = ?');
$stmt->execute([$id]);
$item = $stmt->fetch();
if (!$item) fail(404, 'Tin không tồn tại.');
```

Không ép chuỗi tùy ý thành 0 rồi tiếp tục truy vấn, không nối ID request vào SQL.

### C2. So mật khẩu bằng MD5

```php
if (!$user || !password_verify($password, $user['password_hash'])) {
    $errors['login'] = 'Username hoặc mật khẩu không đúng.';
} else {
    login_user($user); // regenerate ID và chỉ lưu dữ liệu cần thiết
    redirect_to('index.php');
}
```

Khi đăng ký dùng password_hash($password, PASSWORD_DEFAULT). Hash MD5 cũ không tự biến thành password_hash; cần quy trình đổi mật khẩu hoặc di trú có kiểm soát.

### C3. move_uploaded_file theo tên client

```php
// Gọi helper thực hiện đủ năm cổng, không dùng $_FILES['photo']['name'].
$up = save_uploaded_image($_FILES['photo'] ?? null, 'items',
    $config['upload_max_bytes'], true);
if (!$up['ok']) $errors['photo'] = $up['error'];
$photo = $up['name'];
```

Helper phải kiểm tra lỗi upload, dung lượng, MIME/ảnh thật, tạo tên ngẫu nhiên rồi mới move vào folder được phép. Chi tiết chữ ký/helper xem lib/upload.php; không dùng đoạn một dòng này để bỏ qua validate hoặc dọn file khi DB lỗi.

### C4. DELETE đã prepare nhưng chưa phân quyền

```php
allow_methods(['POST']);
$user = require_login($pdo);
verify_csrf();
$item = require_manage_item($pdo, $user, $_POST['id'] ?? null);
$stmt = $pdo->prepare('DELETE FROM items WHERE id = ?');
$stmt->execute([$item['id']]);
if ($stmt->rowCount() === 1) delete_upload('items', $item['photo']);
redirect_to('my_items.php');
```

Prepare chỉ xử lý injection. Cần thêm phương thức, CSRF, tài khoản, ownership và xử lý ảnh. Thứ tự tham số helper phải theo mã thực; đây là pseudocode tương đương luồng endpoint.

### C5. ORDER BY lấy trực tiếp từ request

```php
$orders = ['newest' => 'found_date DESC, id DESC', 'oldest' => 'found_date ASC, id ASC'];
$sort = input_text($_GET, 'sort', 'newest');
$orderSql = $orders[$sort] ?? $orders['newest'];
$stmt = $pdo->prepare('SELECT * FROM items ORDER BY ' . $orderSql . ' LIMIT :lim');
$stmt->bindValue(':lim', 8, PDO::PARAM_INT);
$stmt->execute();
```

Đây là ví dụ sửa cách sắp xếp tổng quát; FoundIt thực tế cố định thứ tự theo đề. Không bind tên cột bằng placeholder, cũng không nối nguyên giá trị sort vào SQL.

### C6. Lộ username tồn tại và không đổi session ID

```php
$stmt = $pdo->prepare('SELECT * FROM users WHERE username = ? LIMIT 1');
$stmt->execute([$username]);
$user = $stmt->fetch();
if (!$user || !password_verify($password, $user['password_hash'])) {
    $errors['login'] = 'Username hoặc mật khẩu không đúng.';
} else {
    login_user($user);
    redirect_to('index.php');
}
```

Hai trường hợp sai dùng cùng thông báo. Cần rate limit để giảm brute force; thông báo chung không tự bảo đảm thời gian đáp ứng hoàn toàn đồng nhất.

## 9. Cài đặt, Git và bàn giao

Copy folder PHPLab03 vào htdocs, bật Apache/MySQL, chạy setup.cmd, mở http://localhost/PHPLab03/. Setup chỉ import schema khi DB chưa có bảng, thêm tài khoản mẫu còn thiếu và seed khi bảng items rỗng. Không reset DB khi chạy lại. Hướng dẫn đổi cấu hình và chạy PHP built-in server có trong README.

Tài khoản chung: admin / Admin@123; student / Student@123. FoundIt có student_b / StudentB@123 để kiểm tra khác chủ. Đây là thông tin demo local. config.php không được commit. Các ảnh upload được sinh lại bởi setup từ sample-images khi khởi tạo.

Git local có commit riêng cho khôi phục MiniShop, triển khai FoundIt và tài liệu/kiểm thử, dùng tên tác giả Thiên Phụng. Chưa cấu hình remote và chưa push. Sinh viên điền URL repository của mình, MSSV/lớp, kiểm tra các ảnh minh chứng còn thiếu hình thức, xuất lại PDF và đổi tên MSSV_HoTenSinhVien_PHP-Lab03.pdf.

Hạn ghi trong đề: 17/12/2026. Email nộp theo đề: tuantran261083course@gmail.com. Bài chưa được gửi email; mẫu nội dung email nằm trong SUBMISSION.md.

## 10. Giới hạn và hướng phát triển

Phạm vi hiện tại phục vụ bài thực hành local: chưa triển khai rate limiting, email xác minh, quên mật khẩu, kiểm duyệt nội dung hoặc đo hiệu năng với 50.000 bản ghi. Ảnh chỉ kiểm tra loại và dung lượng, chưa tái mã hóa bằng thư viện ảnh. Khi triển khai Internet cần cấu hình HTTPS, log/quyền file, tài khoản DB riêng và thay tài khoản mẫu. Những mục này là cải tiến, không được tính là chức năng đã xây dựng.
