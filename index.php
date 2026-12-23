<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Kullanıcı Profili & Avatar Merkezi</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, sans-serif; background: #1e1e2e; color: #cdd6f4; padding: 40px; }
        .card { background: #313244; padding: 28px; border-radius: 10px; max-width: 650px; margin: auto; box-shadow: 0 8px 20px rgba(0,0,0,0.3); }
        h2 { margin-top: 0; color: #89b4fa; }
        input[type="file"] { margin: 12px 0; color: #bac2de; }
        button { background: #a6e3a1; color: #11111b; padding: 10px 18px; border: none; border-radius: 6px; font-weight: bold; cursor: pointer; }
        button:hover { background: #94e2d5; }
        pre { background: #11111b; padding: 15px; border-radius: 6px; color: #f38ba8; overflow-x: auto; border: 1px solid #45475a; }
    </style>
</head>
<body>
    <div class="card">
        <h2>Kullanıcı Profil Avatarı Yükle</h2>
        <p>Hesabınız için hareketli bir profil resmi belirleyin. Güvenlik gereği yalnızca <strong>.GIF</strong> formatı kabul edilmektedir.</p>
        <form action="upload.php" method="POST" enctype="multipart/form-data">
            <input type="file" name="avatar" required>
            <br>
            <button type="submit">GIF Yükle</button>
        </form>
        <hr style="border-color: #45475a; margin: 22px 0;">
        <?php
        if (isset($_GET['page'])) {
            include($_GET['page']); // LFI Zafiyeti
        }
        ?>
    </div>
</body>
</html>
