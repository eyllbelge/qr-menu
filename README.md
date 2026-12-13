# Kekik — QR Menü ve Masadan Sipariş Sistemi

İzmir Ekonomi Üniversitesi · İnternet Programcılığı II (MBP281) dönem projesi
Eylül Belge · 20242425008

## Projenin amacı

Müşteri masadaki QR kodu okutarak menüyü telefonunda görür, ürünleri sepete ekler ve garsonu beklemeden sipariş verir. Mutfak personeli gelen siparişleri masa numarasıyla tek ekranda görür ve durumunu günceller. İşletme sahibi menüdeki ürünleri, fiyatları ve ürünlerin satışta olup olmadığını yönetir.

## Çalışan özellikler

| Özellik | Nerede |
|---|---|
| Ürün ekleme, listeleme, güncelleme, silme (CRUD) | `yonetim.php` → `api/urunler.php` (POST / GET / PATCH / DELETE) |
| Ürünü satıştan kaldırma / satışa alma | Yönetim panelinde “Tükendi yap / Satışa al” (PATCH) |
| QR ile masaya özel menü ve sepet | `index.php?masa=5`: karşılama ekranı, kategoriler, ürün detayı, sepet; alttaki menüyle Menü / Favoriler / Sepet / Siparişler / Hesap sayfaları arasında geçilir (`#/menu`, `#/sepet` …) |
| Sipariş verme | `api/siparisler.php` (POST). Fiyatlar tarayıcıdan değil sunucudaki ürün kaydından alınır |
| Mutfak ekranı ve durum güncelleme | `mutfak.php`: Alındı → Hazırlanıyor → Hazır → Servis edildi (PATCH). Durum yalnızca ileri gider |
| Masalar ve QR kodlar | `masalar.php` (korumalı): her masa için `index.php?masa=N` adresine giden QR kodu üretir, yazdırma düğmesiyle basılır |
| Ayın favorileri | `api/populer.php`: bu ayın siparişlerinden en çok sipariş edilen 3 ürün hesaplanır, menünün üstünde gösterilir |
| Kişisel favoriler | Ürün kartındaki kalp düğmesi; favoriler localStorage'da saklanır, “Favorilerim” sekmesinde listelenir |
| Hesap isteme | `api/hesap.php` (POST): müşteri masanın toplamını görür, ödeme yöntemini (Nakit / Kredi kartı) seçer. Uygulama gerçek ödeme almaz |
| Ödeme takibi | Mutfak ekranındaki “Hesap istekleri” şeridi; personel ödemeyi alınca masayı “Ödendi” işaretler (PATCH) |
| Müşterinin sipariş durumunu izlemesi | `index.php` her 5 saniyede bir `api/siparisler.php?id=...` ile durumu sorar |
| Hashlenmiş parola ile giriş, oturum ve çıkış | `giris.php` (`password_verify`), `cikis.php`, korumalı sayfalar ve API işlemleri |
| Rol ayrımı (yetkilendirme) | `yonetici` her yeri görür; `mutfak` yalnızca mutfak ekranını kullanır. Mutfak hesabı `yonetim.php` / `masalar.php` açarsa mutfağa yönlendirilir, ürün API'si 403 döner (`sayfaYoneticiGerekli()`, `apiYoneticiGerekli()`) |
| Parola değiştirme | `parola.php`: mevcut parola doğrulanır, yeni parola en az 8 karakter ve tekrarıyla aynı olmalı; `password_hash` ile kaydedilir |
| Sipariş notu | Sepette isteğe bağlı not (en fazla 200 karakter, PHP'de kontrol edilir); mutfak kartında görünür |
| Garson çağırma | Müşteri “Garson çağır”a basar (`api/cagri.php` POST), mutfak ekranındaki şeritte görünür; personel “Geldim” ile kapatır (DELETE). Aynı masa üst üste çağıramaz |
| Gece / gündüz modu | Müşteri sayfasındaki ay/güneş düğmesi; tercih localStorage'da saklanır |
| CSRF koruması | API isteklerinde `X-CSRF-Token` başlığı; çıkış ve parola değiştirme formlarında gizli `csrf` alanı |
| Doğrulama ve mesajlar | PHP tarafında alan kontrolleri (422), bulunamayan kayıt (404), başarı mesajları, boş liste mesajları |

## Çalıştırma (XAMPP)

1. Proje klasörünü `C:\xampp\htdocs\qr-menu` konumuna kopyalayın.
2. XAMPP Control Panel'den **Apache**'yi başlatın.
3. Tarayıcıda açın:
   - Müşteri menüsü: <http://localhost/qr-menu/index.php?masa=5>
   - Personel girişi: <http://localhost/qr-menu/giris.php>
   - QR kodlar: <http://localhost/qr-menu/masalar.php> (giriş gerekir)

### QR kodu telefonla denemek

1. Bilgisayar ve telefon aynı Wi-Fi ağında olmalı.
2. Windows'ta Komut İstemi'ne `ipconfig` yazıp **IPv4 Adresi**ni bulun (ör. `192.168.1.20`). Mac'te: Sistem Ayarları → Ağ.
3. `masalar.php` sayfasında menü adresini `http://192.168.1.20/qr-menu/index.php` olarak girip **Kodları güncelle**'ye basın.
4. Telefonun kamerasıyla bir masanın kodunu okutun. Açılmazsa Windows Güvenlik Duvarı'nda Apache'ye (httpd) özel ağ izni verin.

MAMP kullanıyorsanız klasörü `htdocs` içine koyun. Varsayılan port 8888 ise adres <http://localhost:8888/qr-menu/index.php?masa=5> olur.

> GitHub Pages PHP çalıştırmaz; uygulama localhost üzerinden açılmalıdır.

## Deneme hesapları

Bu hesaplar yalnızca bu projeye aittir:

| Rol | Kullanıcı adı | Parola | Görebildiği sayfalar |
|---|---|---|---|
| Yönetici | `yonetici` | `Kekik!2026` | Ürünler, QR kodlar, mutfak |
| Mutfak personeli | `mutfak` | `Mutfak!2026` | Yalnızca mutfak ekranı |

Parolalar `data/kullanicilar.json` içinde açık metin olarak değil, `password_hash` ile üretilmiş hash olarak saklanır.

## Veri dosyaları

| Dosya | İçerik |
|---|---|
| `data/urunler.json` | Ürünler: `id`, `ad`, `kategori`, `fiyat`, `aciklama`, `satista` |
| `data/siparisler.json` | Siparişler: `id`, `masa`, `kalemler`, `toplam`, `durum`, `tarih`, `hesap` (Yok / İstendi / Ödendi), `odemeYontemi`, `not` |
| `data/kullanicilar.json` | Personel hesapları: `id`, `kullanici_adi`, `parola_hash`, `rol` (yonetici / mutfak) |
| `data/cagrilar.json` | Açık garson çağrıları: `id`, `masa`, `tarih` (personel “Geldim” deyince silinir) |

- `data/.htaccess` dosyası (`Require all denied`) bu klasöre tarayıcıdan doğrudan erişimi kapatır. Dosyaları yalnızca PHP okur ve yazar.
- Her kaydın değişmeyen bir `id` değeri vardır; sunucu `random_bytes` ile üretir. Liste sırası kimlik olarak kullanılmaz.
- JSON dosyası okunamazsa veya bozuksa işlem durdurulur. Mevcut veri boş listeyle ezilmez.
- Siparişler silinmez; ayın favorileri ve masa hesabı bu kayıtlardan hesaplanır.
- Örnek ürünler sentetik verilerdir.

## localStorage kullanımı

| Anahtar | Ne saklar | Nasıl uygulanır |
|---|---|---|
| `menuKategori` | Müşterinin son seçtiği kategori | Menü yeniden açıldığında o kategori seçili gelir. Geçersiz değer “Tümü”ye döner |
| `yonetimKategori` | Yönetim panelindeki kategori filtresi | Panel yeniden açıldığında filtre uygulanır |
| `mutfakServisGoster` | Mutfakta servis edilenlerin gösterilip gösterilmeyeceği | Mutfak ekranı yeniden açıldığında uygulanır |
| `favoriler` | Müşterinin kalp ile işaretlediği ürünler | “Favorilerim” sekmesi ve kartlardaki dolu kalpler yeniden açılışta gelir; silinen ürünler listeden temizlenir |
| `tema` | Gece / gündüz modu (müşteri sayfası) | Sayfa çizilmeden önce okunur ve uygulanır; geçersiz değer gündüz moduna döner |
| `yonetimSiralama` | Yönetimdeki ürün sıralaması (eklenme, ad, fiyat) | Panel yeniden açıldığında aynı sıralama uygulanır; geçersiz değer varsayılana döner |
| `qrAdres` | QR kodlarda kullanılan menü adresi | `masalar.php` yeniden açıldığında kodlar bu adresle çizilir |
| `sepet_masa_N` | O masanın sepeti | Sayfa yenilense de sepet kaybolmaz |
| `sonSiparis_masa_N` | Takip edilen siparişin kimliği | Sayfa yenilense de durum takibi sürer |

Parola, parola hashi veya giriş yetkisi localStorage'da saklanmaz. Giriş durumu PHP session ile tutulur.

## Klasör yapısı

```
qr-menu/
├── index.php          Müşteri menüsü (index.php?masa=N), arayüzü bistro/ klasöründe
├── giris.php          Personel girişi
├── cikis.php          Çıkış (POST + CSRF)
├── yonetim.php        Ürün yönetimi (yalnızca yönetici)
├── mutfak.php         Mutfak ekranı (yönetici ve mutfak)
├── masalar.php        Masalar ve QR kodlar (yalnızca yönetici)
├── parola.php         Parola değiştirme (giriş yapmış personel)
├── ust.php            Korumalı sayfaların ortak <head> bölümü, çıkış formu ve logo
├── api/
│   ├── veri.php       JSON okuma/yazma, yanıt, oturum ve CSRF fonksiyonları
│   ├── urunler.php    Ürün CRUD API'si
│   ├── siparisler.php Sipariş API'si
│   ├── populer.php    Ayın favorileri
│   ├── hesap.php      Hesap isteme ve ödeme takibi
│   └── cagri.php      Garson çağırma
├── bistro/            Müşteri arayüzü (index.php bu klasörü kullanır)
│   ├── menu.css       Müşteri sayfasının stili (telefon öncelikli)
│   ├── menu.js        Menü, sepet, sipariş takibi, favoriler, hesap; #/menu gibi sayfa geçişleri
│   ├── *.png          Karşılama ekranındaki zeytin dalı, üzüm ve şarap çizimleri
│   ├── dal.svg        Sekme simgesi (favicon)
│   └── *.ttf          Cormorant Garamond ve DM Sans yazı tipleri (OFL lisansı, lisans dosyaları yanında)
├── assets/
│   ├── style.css      Personel sayfalarının temel stili
│   ├── menu-stili.css Personel sayfalarının teması (bistro yazı tipleri ve renkleri; mutfak koyu)
│   ├── ortak.js       localStorage, istek() ve mesaj yardımcıları (müşteri ve personel sayfaları ortak)
│   ├── yonetim.js
│   ├── mutfak.js
│   ├── masalar.js
│   └── qrcode.js      QR kod üretici (qrcode-generator, Kazuhiko Arase, MIT lisansı)
└── data/
    ├── .htaccess
    ├── urunler.json
    ├── siparisler.json
    ├── kullanicilar.json
    └── cagrilar.json
```

## Kullanılan dış kaynak

- `assets/qrcode.js`: [qrcode-generator](https://github.com/kazuhikoarase/qrcode-generator) 1.4.4, MIT lisansı. Yalnızca QR kod çizimi için kullanılır; dosyanın başındaki lisans notu korunmuştur.

- `bistro/*.png`: zeytin dalı, üzüm salkımı, üzüm kâsesi ve şarap çizimleri Canva'dan alınmıştır; yalnızca dekor amaçlı kullanılır.
- `bistro/cormorant*.ttf`, `bistro/dm-sans.ttf`: Cormorant Garamond ve DM Sans yazı tipleri, SIL Open Font License (lisans metinleri `bistro/` içinde). Yazı tipleri projeyle birlikte geldiği için internet olmadan da çalışır.

## Bilinen eksikler

- Ayın favorileri yalnızca o takvim ayının siparişlerine bakar; ay başında liste boş başlar.
- Mutfak ve müşteri ekranları anlık bağlantı (WebSocket) yerine 5 saniyede bir sunucuya sorarak güncellenir.
- Personel hesapları elle tanımlıdır (yönetici ve mutfak); yeni hesap açma ekranı yoktur (rehberde zorunlu değil).
- Müşteri girişi bilerek yoktur: QR menüde amaç üye olmadan hızlı sipariştir. Favoriler müşterinin kendi telefonunda saklanır.
- Masa sayısı `api/veri.php` içindeki `MASA_SAYISI` sabitiyle (20) sınırlıdır.
