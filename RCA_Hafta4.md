# Hafta 4: Log Analizi ve Kök Neden Analizi (RCA) Raporu

## 1. Saldırı Zinciri Özeti (`grep` & `awk`)
Apache2 erişim logları (`/var/log/apache2/access.log`) üzerinde yapılan filtreleme sonucunda saldırının kronolojik akışı ve veri sızıntısı tespit edilmiştir:
- **05:30:35 (Keşif / RCE Doğrulama):** Saldırgan `uploads/avatar.gif` üzerinden `whoami` (`522` byte) ve `id` (`567` byte) komutlarını çalıştırarak sunucu yetkisini (`www-data`) doğrulamıştır.
- **05:36:31 (Zararlı Dosya Yükleme):** `127.0.0.1` IP adresinden `POST /zehirli/upload.php` isteğiyle GIF magic byte (`GIF89a`) maskeli PHP polyglot dosyası `200 OK` yanıtıyla sunucuya yüklenmiştir.
- **05:37:00 (Veri Sızıntısı / Exfiltration):** `GET /zehirli/index.php?page=uploads/avatar.gif&cmd=cat%20kullanici_verileri.csv` isteği `200 OK` ile sonuçlanmış ve normal sayfa yanıt boyutu (`478` byte) **`1167` byte** seviyesine yükselerek kayıtlı kullanıcıların kişisel verilerinin (Ad Soyad, Telefon, E-posta) dışarı sızdırıldığını kanıtlamıştır.

## 2. Log Kesitleriyle İlişkilendirilmiş 5-Why Kök Neden Analizi

### Olay / Semptom
Kullanıcı profil sisteminde kayıtlı kullanıcıların kişisel verileri (`kullanici_verileri.csv` — Ad Soyad, Telefon, E-posta) uzaktan komut çalıştırma (RCE) yoluyla dışarı sızdırıldı.
- **Log Kanıtı:** `127.0.0.1 [16/Dec/2026:05:37:00 "GET /zehirli/index.php?page=uploads/avatar.gif&cmd=cat%20kullanici_verileri.csv 200 1167`

### Neden 1: Hassas kullanıcı verileri dışarıdan nasıl okunabildi?
Saldırgan web sunucusu üzerinde `www-data` kullanıcısı yetkileriyle doğrudan işletim sistemi komutları (`whoami`, `id`, `cat`) çalıştırabildi.
- **Log Kanıtı:** `127.0.0.1 [16/Dec/2026:05:30:35 "GET /zehirli/index.php?page=uploads/avatar.gif&cmd=whoami 200 522`

### Neden 2: İşletim sistemi komutları web üzerinden nasıl çalıştırılabildi?
PHP yorumlayıcısı, görsel olarak yüklenen `avatar.gif` dosyasının içerisindeki gömülü PHP kod bloklarını (`system($_GET["cmd"])`) çalıştırdı.
- **Log Kanıtı:** `127.0.0.1 [16/Dec/2026:11:13:01 "GET /zehirli/index.php?page=uploads/avatar.gif&cmd=cat%20kullanici_verileri.csv 200 1167`

### Neden 3: PHP yorumlayıcısı `.gif` uzantılı bir görsel dosyasını neden kod olarak işledi?
`index.php` içindeki sayfa dahil etme mekanizması (`include($_GET['page'])`), kullanıcıdan gelen `page` parametresini herhangi bir beyaz liste (whitelist) veya yol kontrolü yapmadan doğrudan PHP kodu olarak çalıştırdı (LFI zafiyeti).
- **Log Kanıtı:** `127.0.0.1 [16/Dec/2026:05:37:00 "GET /zehirli/index.php?page=uploads/avatar.gif&cmd=cat%20kullanici_verileri.csv 200 1167`

### Neden 4: İçerisinde zararlı PHP kodu bulunan bir dosya sunucuya nasıl yüklenebildi?
Yükleme uç noktası (`upload.php`), dosyanın yalnızca başlık baytlarına (Magic Bytes - `GIF89a`) güvendi; dosyanın derinlemesine MIME yapısını ve içerik bütünlüğünü denetlemedi (Polyglot dosya atlatması).
- **Log Kanıtı:** `127.0.0.1 [16/Dec/2026:05:36:31 "POST /zehirli/upload.php 200 245`

### Neden 5 (Kök Neden): Sistem neden hem zararlı dosyayı kabul etti hem de hassas verilere erişmesine izin verdi?
**Kök Neden:** Uygulamada **içerik tabanlı derinlemesine MIME doğrulamasının bulunmaması** ve kullanıcı tarafından yüklenen dosyaların uygulama ile hassas verilerin bulunduğu ana web dizininden **izole edilmemiş (sandbox dışı / kod çalıştırmaya kapatılmamış)** bir klasörde (`uploads/`) barındırılmasıdır.
- **Log Kanıtı:** `POST /zehirli/upload.php` -> `GET /zehirli/index.php?page=uploads/avatar.gif`
