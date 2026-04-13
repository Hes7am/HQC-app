<?php
require_once __DIR__ . '/../includes/config.php';
// Simple secure file download proxy
// Usage: downloads/download.php?type=master_table&file=stored_filename.xlsx

$type = $_GET['type'] ?? '';

// Allow authenticated users without triggering the special client redirect in requireLogin()
if (!isset($_SESSION['user_id'])) {
    header('Location: ' . $B . '/login.php');
    exit;
}
$file = $_GET['file'] ?? '';

// whitelist acceptable types and map to upload folders
$map = [
    'master_table' => __DIR__ . '/../uploads/master_tables/',
    'product_certificate' => __DIR__ . '/../uploads/product_certificates/',
    'forms' => __DIR__ . '/../uploads/forms/',
];

if (!isset($map[$type]) || empty($file)) {
    http_response_code(400);
    echo 'Invalid download request.';
    exit;
}

$baseDir = $map[$type];

// sanitize filename
$fileName = basename($file);
$filePath = $baseDir . $fileName;

// Special-case: if the portal requests the default Master Table template via the 'forms' link,
// generate a minimal CSV template on the fly so the download link works even without a stored file.
if ($type === 'forms' && $fileName === 'F0438MasterTable.xlsx') {
    $csv = "Product Name,Product Code,Brand,Net Weight,Ingredients,Allergens\n";
    $csv .= "Example Product 1,EX1,Brand A,500g,Water;Salt,None\n";
    $csv .= "Example Product 2,EX2,Brand B,250g,Flour;Sugar,Gluten\n";

    header('Content-Description: File Transfer');
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $fileName . '"');
    header('Content-Length: ' . strlen($csv));
    header('Cache-Control: private, max-age=0, must-revalidate');
    header('Pragma: public');
    echo $csv;
    exit;
}

if (!file_exists($filePath) || !is_file($filePath)) {
    http_response_code(404);
    echo 'File not found.';
    exit;
}

// Optional: authorization check (admins/auditors can download any; clients only their own)
if (isClient()) {
    // Ensure the file belongs to this client by checking file_uploads table
    try {
        $db = getDB();
        $stmt = $db->prepare('SELECT client_id FROM file_uploads WHERE stored_name = ? LIMIT 1');
        $stmt->execute([$fileName]);
        $row = $stmt->fetch();
        if (!$row || intval($row['client_id']) !== intval($_SESSION['client_id'] ?? 0)) {
            http_response_code(403);
            echo 'Not authorized to download this file.';
            exit;
        }
    } catch (Exception $e) {
        http_response_code(500);
        echo 'Server error.';
        exit;
    }
}

$fsize = filesize($filePath);
$ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));

// Basic mime map
$mimes = [
    'pdf' => 'application/pdf',
    'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    'xls' => 'application/vnd.ms-excel',
    'csv' => 'text/csv',
    'jpg' => 'image/jpeg',
    'png' => 'image/png',
];

$mime = $mimes[$ext] ?? 'application/octet-stream';

header('Content-Description: File Transfer');
header('Content-Type: ' . $mime);
header('Content-Disposition: attachment; filename="' . basename($filePath) . '"');
header('Content-Length: ' . $fsize);
header('Cache-Control: private, max-age=0, must-revalidate');
header('Pragma: public');

// stream file
readfile($filePath);
exit;

?>
