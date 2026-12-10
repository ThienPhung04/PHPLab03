<?php
declare(strict_types=1);
// Nhận ảnh từ người dùng qua "năm cửa":
// 1) không lỗi upload  2) không quá dung lượng  3) kiểu thật nằm trong whitelist (finfo)
// 4) đặt tên mới bằng random_bytes  5) move_uploaded_file vào thư mục uploads/
 
const ALLOWED_IMAGE_TYPES = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
];
 
/**
 * @return array{ok: bool, name: ?string, error: ?string}
 *   ok=true, name=null  : người dùng không chọn file (cho phép)
 *   ok=true, name='...' : đã lưu, name là tên file mới
 *   ok=false            : bị từ chối, error là lý do
 */
function save_uploaded_image(?array $file, string $folder, int $maxBytes): array
{
    if ($file === null || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true, 'name' => null, 'error' => null];
    }
    // Cửa 1: lỗi upload (kể cả vượt upload_max_filesize trong php.ini)
    if (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
        return ['ok' => false, 'name' => null, 'error' => 'Ảnh vượt quá giới hạn dung lượng của server.'];
    }
    if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        return ['ok' => false, 'name' => null, 'error' => 'Upload thất bại (mã lỗi ' . (int)$file['error'] . ').'];
    }
    // Cửa 2: dung lượng do server đo
    if ($file['size'] > $maxBytes) {
        return ['ok' => false, 'name' => null, 'error' => 'Ảnh vượt quá ' . ($maxBytes / 1024 / 1024) . ' MB.'];
    }
    // Cửa 3: kiểu THẬT của file, đọc từ nội dung (không tin $file['type'] hay đuôi file)
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset(ALLOWED_IMAGE_TYPES[$mime])) {
        return ['ok' => false, 'name' => null, 'error' => 'Chỉ chấp nhận ảnh JPG, PNG hoặc WEBP.'];
    }
    // Cửa 4: tên mới ngẫu nhiên + đuôi lấy từ whitelist
    $name = bin2hex(random_bytes(16)) . '.' . ALLOWED_IMAGE_TYPES[$mime];
    // Cửa 5: chuyển vào thư mục đích
    $dir = __DIR__ . '/../uploads/' . $folder;
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
        return ['ok' => false, 'name' => null, 'error' => 'Không tạo được thư mục lưu ảnh.'];
    }
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
        return ['ok' => false, 'name' => null, 'error' => 'Không lưu được ảnh.'];
    }
    return ['ok' => true, 'name' => $name, 'error' => null];
}
 
/** Xoá ảnh cũ. basename() để không bao giờ xoá ra ngoài thư mục uploads/. */
function delete_upload(string $folder, ?string $name): void
{
    if ($name === null || $name === '') {
        return;
    }
    $path = __DIR__ . '/../uploads/' . $folder . '/' . basename($name);
    if (is_file($path)) {
        unlink($path);
    }
}
 
function upload_url(string $folder, ?string $name): ?string
{
    return $name ? 'uploads/' . $folder . '/' . rawurlencode(basename($name)) : null;
}
