<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['avatar'])) {
    $file = $_FILES['avatar'];
    $info = @getimagesize($file['tmp_name']);
    
    // Sadece GIF magic byte kontrolü yapıyor, içeriğe bakmıyor
    if ($info !== false && $info[2] === IMAGETYPE_GIF) {
        $target = "uploads/" . basename($file['name']);
        move_uploaded_file($file['tmp_name'], $target);
        echo "Başarıyla yüklendi: " . htmlspecialchars($target);
    } else {
        http_response_code(400);
        echo "Sadece geçerli GIF dosyaları yüklenebilir!";
    }
}
?>
