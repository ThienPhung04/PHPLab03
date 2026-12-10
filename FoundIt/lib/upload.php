<?php
declare(strict_types=1);
const ALLOWED_IMAGE_TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
function save_uploaded_image(?array $file, string $folder, int $maxBytes, bool $required = false): array {
    $bad = static fn(string $message): array => ['ok' => false, 'name' => null, 'error' => $message];
    if (!in_array($folder, ['items', 'avatars'], true)) return $bad('Thư mục không hợp lệ.');
    if ($file === null || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return $required ? $bad('Vui lòng chọn ảnh cho tin đăng.') : ['ok' => true, 'name' => null, 'error' => null];
    }
    // 1. Kiểm tra lỗi và nguồn upload HTTP; không tin metadata dạng array.
    if (!is_int($file['error'] ?? null) || !is_string($file['tmp_name'] ?? null)) return $bad('Dữ liệu upload không hợp lệ.');
    if (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) return $bad('Ảnh vượt giới hạn dung lượng của server.');
    if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) return $bad('Upload thất bại. Vui lòng chọn lại ảnh.');
    // 2. Đo dung lượng tại server.
    $size = filesize($file['tmp_name']);
    if ($size === false || $size === 0 || $size > $maxBytes) return $bad('Ảnh phải có dung lượng lớn hơn 0 và không quá 2 MB.');
    // 3. MIME thật từ nội dung, không dùng tên gốc hoặc $_FILES[type].
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset(ALLOWED_IMAGE_TYPES[$mime]) || @getimagesize($file['tmp_name']) === false) return $bad('Chỉ chấp nhận ảnh JPG, PNG hoặc WEBP hợp lệ.');
    // 4. Tên mới ngẫu nhiên và phần mở rộng do server quyết định.
    $name = bin2hex(random_bytes(16)) . '.' . ALLOWED_IMAGE_TYPES[$mime];
    // 5. Chuyển file vào thư mục đã kiểm soát, không thực thi script.
    $dir = __DIR__ . '/../uploads/' . $folder;
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) return $bad('Không tạo được thư mục ảnh.');
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) return $bad('Không lưu được ảnh. Vui lòng thử lại.');
    return ['ok' => true, 'name' => $name, 'error' => null];
}
function delete_upload(string $folder, ?string $name): void {
    if (!$name || !in_array($folder, ['items', 'avatars'], true)) return;
    $path = __DIR__ . '/../uploads/' . $folder . '/' . basename($name);
    if (is_file($path) && !unlink($path)) error_log('Không xóa được ảnh cũ: ' . $path);
}
function upload_url(string $folder, ?string $name): string {
    return 'uploads/' . rawurlencode($folder) . '/' . rawurlencode(basename($name ?? ''));
}
