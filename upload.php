<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['avatar'])) {
    $file = $_FILES['avatar'];
    
    // Sadece GIF magic byte kontrolü (ilk 6 byte)
    $file_header = file_get_contents($file['tmp_name'], false, null, 0, 6);
    
    if ($file_header === "GIF89a") {
        $target = "uploads/" . basename($file['name']);
        move_uploaded_file($file['tmp_name'], $target);
        echo "Başarıyla yüklendi: " . htmlspecialchars($target);
    } else {
        http_response_code(400);
        echo "Sadece geçerli GIF dosyaları yüklenebilir!";
    }
}
?>
