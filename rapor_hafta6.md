# ZEHİRLİ AVATAR: LFI -> RCE SİBER GÜVENLİK LABORATUVARI
## HAFTA 6: FİNAL RAPORU VE KÖK NEDEN ANALİZİ (RCA)

----------------------------------------------------------------
HAZIRLAYAN : Bugra0506
PLATFORM   : Kali Linux (Apache2, PHP 8.x)
REPO       : github.com/Bugra0506/zehirli-avatar_LFI_RCE
TARİH      : 30/12/2026
----------------------------------------------------------------

### 1. PROJE KAPANİŞ ÖZETİ

Bu laboratuvar serisi, PHP tabanlı web uygulamalarında Local File Inclusion (LFI)
zafiyetinin Remote Code Execution (RCE) seviyesine nasıl evrilebileceğinin tam
döngüsünü (Analiz -> Exploit -> Otomasyon -> RCA) kapsamaktadır.

Projenin son haftasında, hafta5_otomasyonu.py betiği sınıf ortamında canlı olarak
çalıştırılmıştır. Öğrenci, sadece kodu çalıştırmakla kalmayıp; LFI'ın neden RCE'ye
dönüştüğünü, polyglot payload yapısını ve include() fonksiyonunun zafiyetli
kullanımını teknik detaylarıyla başarıyla açıklamıştır. Bu sunum, "MIME/Sandbox
eksikliği" kök nedeninin netleştirilmesiyle birlikte projeyi tamamlamıştır.

----------------------------------------------------------------

### 2. TEKNİK MEKANİZMA: LFI NEDEN RCE'YE DÖNÜŞÜR?

Canlı sunumda açıklanan teknik detaylar şu başlıklar altında özetlenebilir:

2.1. Polyglot Payload Mimarisi
    *   Yüklenen avatar.gif dosyası, standart bir GIF dosyası gibi görünmekle
        birlikte, GIF89a magic byte'ından sonra PHP kodu (<?php system($_GET["cmd"]); ?>)
        içerir.
    *   Bu yapı, upload.php'deki basit magic byte kontrolünü atlatırken, PHP
        parser'ının dosyayı bir betik dosyası olarak yorumlamasını sağlar.

2.2. LFI Tetikleme (include() Zafiyeti)
    *   index.php dosyası, ?page= GET parametresini herhangi bir filtreleme veya
        whitelist (beyaz liste) kontrolü yapmadan doğrudan include() fonksiyonuna
        aktarır.
    *   index.php?page=uploads/avatar.gif isteği, sunucunun GIF dosyasını PHP kodu
        olarak okumasına ve çalıştırmasına neden olur.

2.3. RCE Enjeksiyonu (system() Fonksiyonu)
    *   Dosya çalıştırıldığında, içindeki system($_GET["cmd"]) fonksiyonu devreye
        girer.
    *   ?cmd=whoami parametresi, PHP motoru tarafından shell komutu olarak işlenir
        ve çıktı doğrudan HTTP yanıtına basılır.

----------------------------------------------------------------

### 3. 5-WHY KÖK NEDEN ANALİZİ (RCA)

Veri sızıntısı ve komut çalıştırma olayının kök nedenini belirlemek için 5-Why
teknigi uygulanmistir.

ADIM      SORU                                            CEVAP (TEKNİK ANALİZ)
--------  ----------------------------------------------  ----------------------------------------------
1. Neden   Neden whoami çıktısı HTTP yanıtında görüldü?   avatar.gif dosyası, include() fonksiyonu tarafından
                                                          PHP kodu olarak çalıştırıldı.

2. Neden   Neden dosya PHP kodu olarak çalıştırıldı?      Dosya içeriği GIF89a<?php ... ?> formatındaydı ve PHP
                                                          parser'ı bu içeriği yorumladı.

3. Neden   Neden PHP kodu dosyaya gömülebildi?            upload.php, sadece ilk 6 byte'ın GIF89a olup olmadığını
                                                          kontrol etti; derinlemesine MIME veya içerik
                                                          doğrulaması (deep inspection) yapmadı.

4. Neden   Neden sandbox (izolasyon) yoktu?               Yüklenen dosyalar, uygulama kök dizininde (/uploads/)
                                                          tutuldu ve include() fonksiyonu bu dizinden dosya
                                                          okumaya izin verildi. Dosyalar, PHP kodu
                                                          çalıştırılamayacak bir "statik" dizinde izole edilmedi.

KÖK NEDEN MIME/Sandbox Eksikliği                          Uygulama, dosya güvenliği için uzantı ve magic byte'a
                                                          güvenerek zafiyetli bir tasarım izledi. Derinlemesine
                                                          içerik doğrulaması ve dizin izolasyonu (sandboxing)
                                                          eksikliği, LFI'ın RCE'ye dönüşmesine zemin hazırladı.

----------------------------------------------------------------

### 4. OTOMASYON BETİĞİ PERFORMANSI

hafta5_otomasyonu.py betiği, exploit sürecini şu adımlarla otomatikleştirmiştir:

4.1. Yerel Dosya Yükleme
    Betik, ~/Desktop/avatar.gif (veya ~/avatar.gif) yolundaki polyglot dosyayı
    okuyup multipart/form-data formatında upload.php'ye gönderir.

4.2. Dinamik Yol Tespiti
    Upload yanıtındaki uploads/... yolunu regex ile yakalayarak hedef dosyanın
    tam konumunu belirler.

4.3. RCE Tetikleme ve Çıktı Temizleme
    index.php'ye ?page= ve ?cmd= parametrelerini gönderir. Yanıt HTML'indeki
    <style>, <script> ve <title> bloklarını regex ile temizleyerek sadece
    komut çıktısını (www-data, CSV içeriği vb.) döndürür.

CANLI DEMO SONUCU:
[*] Zehirli Avatar LFI/RCE Otomasyonu Başlatılıyor...
[1] Hedef: http://127.0.0.1/zehirli
[1] Komut: whoami
[1] Yerel Payload: /root/avatar.gif
[2] Yerel payload okunup yükleniyor...
[+] Upload HTTP: 200
[+] Yüklenen Dosya: uploads/avatar.gif
[3] LFI/RCE tetikleniyor...
[+] LFI HTTP: 200
[+] Komut Çıktısı:
----------------------------------------
www-data
----------------------------------------
[*] İşlem Başarılı.

----------------------------------------------------------------

### 5. GÜVENLİK ÖNLEMLERİ VE MÜHENDİSLİK İYİLEŞTİRMELERİ

Bu zafiyetin tekrarlanmaması ve uygulamanın "Sıfır Güven" (Zero Trust)
mimarisine uygun hale getirilmesi için aşağıdaki katmanlı savunma (defense-in-
depth) önlemleri önerilmektedir:

5.1. Whitelist Tabanlı include() Kullanımı
    *   Kullanıcı girdisi doğrudan include()'a verilmemelidir.
    *   Öneri: $allowed_pages = ['home.php', 'profile.php']; if
        (in_array($_GET['page'], $allowed_pages)) { include($_GET['page']); }
    *   Bu yaklaşım, saldırganın dinamik olarak dosya yolu enjekte etmesini
        engeller.

5.2. Derinlemesine Dosya Doğrulaması (Deep MIME Inspection)
    *   Sadece magic byte kontrolü yetmez. fileinfo kütüphanesi (finfo_open,
        finfo_file) kullanılarak dosyanın gerçek MIME tipi ve içerik yapısı
        doğrulanmalıdır.
    *   Yüklenen dosyanın boyutu, türü (örn: image/gif) ve biner yapısı
        doğrulanmalıdır. PHP kodu barındıran dosyalar reddedilmelidir.

5.3. Sandbox İzolasyonu ve Dizin Güvenliği
    *   Yüklenen dosyalar, PHP kodu çalıştırılamayacak bir dizinde (örn:
        /var/www/html/storage/) tutulmalıdır.
    *   Bu dizin için .htaccess dosyası eklenerek PHP modülünün devre dışı
        bırakılması sağlanabilir:
        # /storage/.htaccess
        php_flag engine off
    *   Bu sayede, include() fonksiyonu bu dizinden dosya okusa bile, içerik
        PHP kodu olarak çalıştırılmaz.

5.4. Input Filtreleme ve Sanitization
    *   ?cmd= parametresi gibi kullanıcı girdileri, system() fonksiyonuna
        aktarılmeden önce filtrelenmelidir.
    *   Komut enjeksiyonunu önlemek için, girdideki özel karakterler (;, |, &,
        $, `) sanitize edilmeli veya whitelist tabanlı bir komut seti
        uygulanmalıdır.

5.5. Loglama ve İzleme (SIEM Entegrasyonu)
    *   Apache access.log ve error.log dosyaları, anormal istekleri (örn:
        ?page=uploads/...) tespit etmek için gerçek zamanlı izlenmelidir.
    *   Bu loglar, SIEM (Security Information and Event Management) sistemlerine
        entegre edilerek, olası bir LFI/RCE saldırısı anında uyarı üretilebilir.

----------------------------------------------------------------

### 6. SONUÇ

Bu proje, web güvenlik açığının otomasyonla nasıl tespit edilebileceğini ve kök
neden analizinin (RCA) nasıl yapılabileceğini kanıtlamıştır. Canlı sunumda,
exploit'in teknik mekanizması başarıyla açıklanmış ve "MIME/Sandbox eksikliği"
kök nedeni netleştirilmiştir. Proje, siber güvenlik mühendisliğinde "Sıfır
Güven" (Zero Trust) yaklaşımının ve derinlemesine doğrulamanın önemini
vurgulamaktadır.

----------------------------------------------------------------
SONUÇ: PROJE TAMAMLANDI
----------------------------------------------------------------
