// Her masa için QR kodu çizer. Menü adresi localStorage'da "qrAdres" anahtarıyla saklanır.
// QR kodun içeriği: <menü adresi>?masa=N  (örnek: http://192.168.1.20/qr-menu/index.php?masa=5)

const adresKutusu = document.querySelector("#adres");
const izgara = document.querySelector("#qrIzgara");

// Kayıtlı adres geçerliyse onu, değilse PHP'nin önerdiği adresi kullan.
function gecerliAdresMi(metin) {
    try {
        const url = new URL(metin);
        return url.protocol === "http:" || url.protocol === "https:";
    } catch {
        return false;
    }
}

const kayitliAdres = depoOku("qrAdres", "");
if (gecerliAdresMi(kayitliAdres)) {
    adresKutusu.value = kayitliAdres;
}

function masaAdresi(masa) {
    const url = new URL(adresKutusu.value);
    url.searchParams.set("masa", String(masa));
    return url.toString();
}

function kodlariCiz() {
    const kartlar = [];
    for (let masa = 1; masa <= MASA_SAYISI; masa++) {
        const adres = masaAdresi(masa);

        // qrcode(0, "M"): boyut otomatik, orta düzey hata düzeltme
        const qr = qrcode(0, "M");
        qr.addData(adres);
        qr.make();

        const kart = ogeOlustur("article", "qr-karti");
        const baslik = ogeOlustur("div", "qr-baslik");
        baslik.append(ogeOlustur("span", "serif", "Masa " + masa), ogeOlustur("small", "", "Kekik · QR menü"));

        const kod = ogeOlustur("div", "qr-kod");
        // SVG'yi kütüphane üretir; içine yalnızca bizim oluşturduğumuz adres girer.
        kod.innerHTML = qr.createSvgTag({ cellSize: 4, margin: 2, scalable: true, alt: "Masa " + masa + " QR kodu" });

        const ac = ogeOlustur("a", "qr-adres", adres.replace(/^https?:\/\//, ""));
        ac.href = adres;
        ac.target = "_blank";
        ac.rel = "noopener";

        kart.append(baslik, kod, ogeOlustur("p", "qr-not", "Okut, seç, sipariş ver"), ac);
        kartlar.push(kart);
    }
    izgara.replaceChildren(...kartlar);
}

document.querySelector("#adresFormu").addEventListener("submit", (olay) => {
    olay.preventDefault();
    const adres = adresKutusu.value.trim();
    if (!gecerliAdresMi(adres)) {
        mesajGoster("Adres http:// veya https:// ile başlayan geçerli bir adres olmalıdır.", "hata");
        return;
    }
    if (/\/\/(localhost|127\.0\.0\.1)/.test(adres)) {
        mesajGoster("Uyarı: localhost adresi telefondan açılmaz. Bilgisayarın ağ IP adresini kullanın.", "hata");
    } else {
        mesajGoster("QR kodlar güncellendi.", "basari");
    }
    adresKutusu.value = adres;
    depoYaz("qrAdres", adres);
    kodlariCiz();
});

document.querySelector("#varsayilanDugmesi").addEventListener("click", () => {
    adresKutusu.value = adresKutusu.dataset.onerilen;
    depoSil("qrAdres");
    kodlariCiz();
    mesajGoster("Önerilen adres kullanılıyor.", "basari");
});

document.querySelector("#yazdirDugmesi").addEventListener("click", () => window.print());

kodlariCiz();
