
const API = "api/siparisler.php";
const sutunlar = document.querySelector("#sutunlar");
const sayilar = document.querySelector("#sayilar");
const servisGoster = document.querySelector("#servisGoster");
const sonGuncelleme = document.querySelector("#sonGuncelleme");

let siparisler = [];

servisGoster.checked = depoOku("mutfakServisGoster", "hayir") === "evet";
servisGoster.addEventListener("change", () => {
    depoYaz("mutfakServisGoster", servisGoster.checked ? "evet" : "hayir");
    ekraniCiz();
});

async function siparisleriYukle() {
    try {
        siparisler = await istek(API);
        sonGuncelleme.textContent = "Son güncelleme: " + new Date().toLocaleTimeString("tr-TR") + " · 5 saniyede bir yenilenir";
        ekraniCiz();
    } catch (hata) {
        mesajGoster(hata.message, "hata");
    }
}

function ekraniCiz() {
    // Üstteki sayaç rozetleri (her durum kendi renginde)
    const rozetler = DURUMLAR.map((durum, i) =>
        ogeOlustur("span", "r" + i, `${durum} · ${siparisler.filter((s) => s.durum === durum).length}`)
    );
    sayilar.replaceChildren(...rozetler);

    if (siparisler.length === 0) {
        sutunlar.replaceChildren(ogeOlustur("p", "mutfak-bos", "Henüz sipariş yok. Yeni siparişler burada görünecek."));
        return;
    }

    const gosterilecek = servisGoster.checked ? DURUMLAR.length : DURUMLAR.length - 1;
    const parcalar = [];
    for (let i = 0; i < gosterilecek; i++) {
        const durum = DURUMLAR[i];
        const sutun = ogeOlustur("section", "sutun s" + i);
        const kayitlar = siparisler
            .filter((s) => s.durum === durum)
            .sort((a, b) => a.tarih.localeCompare(b.tarih)); // Önce gelen önce görünür.

        sutun.append(ogeOlustur("h2", "", `${durum} · ${kayitlar.length}`));
        if (kayitlar.length === 0) {
            sutun.append(ogeOlustur("p", "sutun-bos", "Bu durumda sipariş yok."));
        }
        for (const siparis of kayitlar) {
            sutun.append(siparisKarti(siparis, i));
        }
        parcalar.push(sutun);
    }
    sutunlar.replaceChildren(...parcalar);
}

function siparisKarti(siparis, sira) {
    const kart = ogeOlustur("article", "siparis");

    const ust = ogeOlustur("div", "siparis-ust");
    const saat = new Date(siparis.tarih).toLocaleTimeString("tr-TR", { hour: "2-digit", minute: "2-digit" });
    ust.append(ogeOlustur("span", "serif", "Masa " + siparis.masa), ogeOlustur("small", "", saat));

    const kalemler = document.createElement("ul");
    for (const kalem of siparis.kalemler) {
        kalemler.append(ogeOlustur("li", "", `${kalem.adet} × ${kalem.ad}`));
    }

    kart.append(ust, kalemler);
    // Müşterinin sipariş notu
    if (siparis.not) {
        kart.append(ogeOlustur("p", "siparis-not", "Not: " + siparis.not));
    }
    kart.append(ogeOlustur("small", "", "Toplam: " + paraBicimi(siparis.toplam)));

    if (sira < DURUMLAR.length - 1) {
        const sonraki = DURUMLAR[sira + 1];
        const dugme = ogeOlustur("button", "dugme kucuk d" + sira, sonraki + " olarak işaretle");
        dugme.type = "button";
        dugme.addEventListener("click", () => durumuGuncelle(siparis, sonraki, dugme));
        kart.append(dugme);
    }

    //(Yok / İstendi / Ödendi)
    const hesap = siparis.hesap || "Yok";
    if (hesap !== "Yok") {
        kart.append(ogeOlustur("span", "hesap-etiket", "Hesap: " + hesap + (siparis.odemeYontemi ? " · " + siparis.odemeYontemi : "")));
    }
    return kart;
}

async function durumuGuncelle(siparis, durum, dugme) {
    dugme.disabled = true;
    try {
        const sonuc = await istek(API, "PATCH", { id: siparis.id, durum });
        mesajGoster(sonuc.mesaj, "basari");
        await siparisleriYukle();
    } catch (hata) {
        mesajGoster(hata.message, "hata");
        dugme.disabled = false;
    }
}

// ---------- Hesap istekleri ----------
const hesapIstekleri = document.querySelector("#hesapIstekleri");

async function hesapIstekleriniYukle() {
    let istekler;
    try {
        istekler = await istek("api/hesap.php");
    } catch (hata) {
        mesajGoster(hata.message, "hata");
        return;
    }

    const baslik = ogeOlustur("h2", "", "Hesap istekleri · " + istekler.length);
    if (istekler.length === 0) {
        hesapIstekleri.replaceChildren(baslik, ogeOlustur("span", "sutun-bos", "Bekleyen hesap isteği yok."));
        return;
    }

    const parcalar = istekler.map((hesap) => {
        const kutu = ogeOlustur("div", "hesap-istegi");
        const odendi = ogeOlustur("button", "dugme kucuk", "Ödendi");
        odendi.type = "button";
        odendi.setAttribute("aria-label", `Masa ${hesap.masa} ödendi olarak işaretle`);
        odendi.addEventListener("click", () => odendiIsaretle(hesap.masa, odendi));
        kutu.append(
            ogeOlustur("span", "serif", "Masa " + hesap.masa),
            ogeOlustur("small", "", `${hesap.odemeYontemi} · ${paraBicimi(hesap.toplam)}`),
            odendi
        );
        return kutu;
    });
    hesapIstekleri.replaceChildren(baslik, ...parcalar);
}

async function odendiIsaretle(masa, dugme) {
    dugme.disabled = true;
    try {
        const sonuc = await istek("api/hesap.php", "PATCH", { masa });
        mesajGoster(sonuc.mesaj, "basari");
        await hesapIstekleriniYukle();
        await siparisleriYukle();
    } catch (hata) {
        mesajGoster(hata.message, "hata");
        dugme.disabled = false;
    }
}

// ---------- Garson çağrıları ----------
const cagrilar = document.querySelector("#cagrilar");

async function cagrilariYukle() {
    let liste;
    try {
        liste = await istek("api/cagri.php");
    } catch (hata) {
        mesajGoster(hata.message, "hata");
        return;
    }
    const baslik = ogeOlustur("h2", "", "Garson çağrıları · " + liste.length);
    if (liste.length === 0) {
        cagrilar.replaceChildren(baslik, ogeOlustur("span", "sutun-bos", "Bekleyen çağrı yok."));
        return;
    }
    const parcalar = liste.map((cagri) => {
        const kutu = ogeOlustur("div", "hesap-istegi");
        const saat = new Date(cagri.tarih).toLocaleTimeString("tr-TR", { hour: "2-digit", minute: "2-digit" });
        const geldim = ogeOlustur("button", "dugme kucuk", "Geldim");
        geldim.type = "button";
        geldim.setAttribute("aria-label", `Masa ${cagri.masa} çağrısını kapat`);
        geldim.addEventListener("click", async () => {
            geldim.disabled = true;
            try {
                const sonuc = await istek("api/cagri.php", "DELETE", { id: cagri.id });
                mesajGoster(sonuc.mesaj, "basari");
                await cagrilariYukle();
            } catch (hata) {
                mesajGoster(hata.message, "hata");
                geldim.disabled = false;
            }
        });
        kutu.append(ogeOlustur("span", "serif", "Masa " + cagri.masa), ogeOlustur("small", "", saat), geldim);
        return kutu;
    });
    cagrilar.replaceChildren(baslik, ...parcalar);
}

siparisleriYukle();
hesapIstekleriniYukle();
cagrilariYukle();
// Yeni siparişler ve hesap istekleri için ekranı 5 saniyede bir yeniliyoruz.
setInterval(() => {
    siparisleriYukle();
    hesapIstekleriniYukle();
    cagrilariYukle();
}, 5000);
