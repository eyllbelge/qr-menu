

const API = "api/urunler.php";
const form = document.querySelector("#urunFormu");
const formBasligi = document.querySelector("#formBasligi");
const kaydetDugmesi = document.querySelector("#kaydetDugmesi");
const vazgecDugmesi = document.querySelector("#vazgecDugmesi");
const filtre = document.querySelector("#kategoriFiltresi");
const liste = document.querySelector("#liste");
const sayac = document.querySelector("#sayac");
const ozet = document.querySelector("#ozet");

let urunler = [];

// ---------- Filtre tercihi ----------
const kayitliFiltre = depoOku("yonetimKategori", "Tümü");
filtre.value = KATEGORILER.includes(kayitliFiltre) ? kayitliFiltre : "Tümü";

filtre.addEventListener("change", () => {
    depoYaz("yonetimKategori", filtre.value);
    listeyiGoster();
});

// ---------- Sıralama tercihi ----------
const siralama = document.querySelector("#siralama");
const SIRALAMALAR = ["ekleme", "ad", "fiyat-artan", "fiyat-azalan"];
const kayitliSiralama = depoOku("yonetimSiralama", "ekleme");
siralama.value = SIRALAMALAR.includes(kayitliSiralama) ? kayitliSiralama : "ekleme"; // geçersiz → varsayılan

siralama.addEventListener("change", () => {
    depoYaz("yonetimSiralama", siralama.value);
    listeyiGoster();
});

function sirala(liste) {
    const kopya = [...liste]; // asıl diziyi bozmamak için kopya
    if (siralama.value === "ad") kopya.sort((a, b) => a.ad.localeCompare(b.ad, "tr"));
    if (siralama.value === "fiyat-artan") kopya.sort((a, b) => a.fiyat - b.fiyat);
    if (siralama.value === "fiyat-azalan") kopya.sort((a, b) => b.fiyat - a.fiyat);
    return kopya;
}

// ---------- READ ----------
async function urunleriYukle() {
    try {
        urunler = await istek(API);
        listeyiGoster();
    } catch (hata) {
        liste.replaceChildren(ogeOlustur("p", "bos", hata.message));
        sayac.textContent = "";
    }
}

function listeyiGoster() {
    const secili = filtre.value;
    const gorunen = sirala(secili === "Tümü" ? urunler : urunler.filter((u) => u.kategori === secili));

    sayac.textContent = `${gorunen.length} / ${urunler.length} ürün gösteriliyor`;
    const satista = urunler.filter((u) => u.satista).length;
    ozet.textContent = `${urunler.length} ürün · ${satista} satışta · değişiklikler menüye anında yansır`;

    if (urunler.length === 0) {
        liste.replaceChildren(ogeOlustur("p", "bos", "Henüz ürün eklenmedi. Soldaki formdan ilk ürünü ekleyin."));
        return;
    }
    if (gorunen.length === 0) {
        liste.replaceChildren(ogeOlustur("p", "bos", "Bu kategoride uygun ürün bulunamadı."));
        return;
    }

    const tablo = document.createElement("table");
    const baslik = document.createElement("thead");
    const baslikSatiri = document.createElement("tr");
    for (const [metin, genislik] of [["Ürün", "30%"], ["Kategori", "16%"], ["Fiyat", "14%"], ["Satışta", "18%"], ["İşlemler", "22%"]]) {
        const th = ogeOlustur("th", "", metin);
        th.scope = "col";
        th.style.width = genislik;
        baslikSatiri.append(th);
    }
    baslik.append(baslikSatiri);

    const govde = document.createElement("tbody");
    for (const urun of gorunen) {
        const satir = document.createElement("tr");

        const ad = ogeOlustur("th", "", urun.ad);
        ad.scope = "row";

        // Satışta / tükendi anahtarı (UPDATE: PATCH satista)
        const durum = document.createElement("td");
        const anahtar = ogeOlustur("button", "anahtar", urun.satista ? "Satışta" : "Tükendi");
        anahtar.type = "button";
        anahtar.setAttribute("role", "switch");
        anahtar.setAttribute("aria-checked", urun.satista ? "true" : "false");
        anahtar.setAttribute("aria-label", urun.ad + " satışta");
        anahtar.addEventListener("click", () => satisDurumunuDegistir(urun, anahtar));
        durum.append(anahtar);

        const islemler = document.createElement("td");
        const kutu = ogeOlustur("div", "islemler");

        const duzenle = ogeOlustur("button", "dugme cerceve kucuk", "Düzenle");
        duzenle.type = "button";
        duzenle.setAttribute("aria-label", urun.ad + " ürününü düzenle");
        duzenle.addEventListener("click", () => duzenlemeyeBasla(urun));

        const sil = ogeOlustur("button", "dugme tehlike kucuk", "Sil");
        sil.type = "button";
        sil.setAttribute("aria-label", urun.ad + " ürününü sil");
        sil.addEventListener("click", () => urunuSil(urun, sil));

        kutu.append(duzenle, sil);
        islemler.append(kutu);

        satir.append(
            ad,
            ogeOlustur("td", "", urun.kategori),
            ogeOlustur("td", "", paraBicimi(urun.fiyat)),
            durum,
            islemler
        );
        govde.append(satir);
    }

    tablo.append(baslik, govde);
    liste.replaceChildren(tablo);
}

// ---------- Form: CREATE ve UPDATE ----------
function formVerisi() {
    const alanlar = new FormData(form);
    return {
        ad: String(alanlar.get("ad") || "").trim(),
        kategori: String(alanlar.get("kategori") || ""),
        fiyat: String(alanlar.get("fiyat") || "").trim(),
        aciklama: String(alanlar.get("aciklama") || "").trim(),
        satista: form.elements.satista.checked,
    };
}

function onKontrol(veri) {
    if (veri.ad === "") return "Ürün adı boş bırakılamaz.";
    if (veri.kategori === "") return "Kategori seçin.";
    if (veri.fiyat === "" || isNaN(Number(veri.fiyat))) return "Fiyat sayı olmalıdır.";
    if (Number(veri.fiyat) < 0) return "Fiyat negatif olamaz.";
    return "";
}

form.addEventListener("submit", async (olay) => {
    olay.preventDefault();
    const veri = formVerisi();
    const hata = onKontrol(veri);
    if (hata) {
        mesajGoster(hata, "hata");
        return;
    }

    const id = form.elements.id.value;
    kaydetDugmesi.disabled = true; // Aynı kaydı iki kez göndermeyi önler.
    try {
        const sonuc = id
            ? await istek(API, "PATCH", { id, ...veri })
            : await istek(API, "POST", veri);
        mesajGoster(sonuc.mesaj, "basari");
        formuSifirla();
        await urunleriYukle();
    } catch (hata) {
        mesajGoster(hata.message, "hata");
    } finally {
        kaydetDugmesi.disabled = false;
    }
});

function duzenlemeyeBasla(urun) {
    form.elements.id.value = urun.id;
    form.elements.ad.value = urun.ad;
    form.elements.kategori.value = urun.kategori;
    form.elements.fiyat.value = urun.fiyat;
    form.elements.aciklama.value = urun.aciklama || "";
    form.elements.satista.checked = urun.satista;
    formBasligi.textContent = "Ürünü düzenle";
    kaydetDugmesi.textContent = "Değişiklikleri kaydet";
    vazgecDugmesi.hidden = false;
    form.scrollIntoView({ behavior: "smooth", block: "start" });
    form.elements.ad.focus({ preventScroll: true });
}

function formuSifirla() {
    form.reset();
    form.elements.id.value = "";
    form.elements.satista.checked = true;
    formBasligi.textContent = "Yeni ürün";
    kaydetDugmesi.textContent = "Ürünü ekle";
    vazgecDugmesi.hidden = true;
}

vazgecDugmesi.addEventListener("click", formuSifirla);

document.querySelector("#yeniUrunDugmesi").addEventListener("click", () => {
    formuSifirla();
    setTimeout(() => form.elements.ad.focus(), 300);
});

// ---------- UPDATE: satış durumu ----------
async function satisDurumunuDegistir(urun, dugme) {
    dugme.disabled = true;
    try {
        await istek(API, "PATCH", { id: urun.id, satista: !urun.satista });
        mesajGoster(`${urun.ad} artık ${urun.satista ? "tükendi olarak görünüyor" : "satışta"}.`, "basari");
        await urunleriYukle();
    } catch (hata) {
        mesajGoster(hata.message, "hata");
        dugme.disabled = false;
    }
}

// ---------- DELETE ----------
async function urunuSil(urun, dugme) {
    if (!confirm(`"${urun.ad}" silinsin mi? Bu işlem geri alınamaz.`)) return;
    dugme.disabled = true;
    try {
        const sonuc = await istek(API, "DELETE", { id: urun.id });
        mesajGoster(sonuc.mesaj, "basari");
        if (form.elements.id.value === urun.id) formuSifirla();
        await urunleriYukle();
    } catch (hata) {
        mesajGoster(hata.message, "hata");
        dugme.disabled = false;
    }
}

urunleriYukle();
