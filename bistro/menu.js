// Müşteri menüsü: ürünleri listeler, sepeti yönetir, siparişi gönderir ve durumunu izler.
// localStorage'da saklananlar:
//   "menuKategori"       → son seçilen kategori (tercih; yeniden açılışta uygulanır)
//   "sepet_masa_N"       → o masanın sepeti (sayfa yenilense de kaybolmaz)
//   "sonSiparis_masa_N"  → takip edilen siparişin kimliği
//   "favoriler"          → müşterinin kalp ile işaretlediği ürünlerin kimlikleri
//   "tema"               → gece / gündüz modu tercihi

const MASA = Number(document.body.dataset.masa) || 0;
const SEPET_ANAHTARI = `sepet_masa_${MASA}`;
const SIPARIS_ANAHTARI = `sonSiparis_masa_${MASA}`;

const sekmeler = document.querySelector("#sekmeler");
const urunListesi = document.querySelector("#urunListesi");
const sepetIcerik = document.querySelector("#sepetIcerik");
const sepetToplam = document.querySelector("#sepetToplam");
const siparisDugmesi = document.querySelector("#siparisDugmesi");
const durumMetni = document.querySelector("#durumMetni");

let urunler = [];
let seciliKategori = depoOku("menuKategori", "Başlangıç");
let sepet = sepetiOku();
let favoriler = favorileriOku();
let durumZamanlayici = null;
let gonderiliyor = false;

// ---------- Sepet (localStorage) ----------
function sepetiOku() {
    try {
        const kayit = JSON.parse(depoOku(SEPET_ANAHTARI, "{}"));
        return kayit && typeof kayit === "object" && !Array.isArray(kayit) ? kayit : {};
    } catch {
        return {}; // Bozuk kayıt varsa boş sepetle başla.
    }
}

function sepetiKaydet() {
    depoYaz(SEPET_ANAHTARI, JSON.stringify(sepet));
}

// ---------- Kişisel favoriler (localStorage) ----------
function favorileriOku() {
    try {
        const kayit = JSON.parse(depoOku("favoriler", "[]"));
        return Array.isArray(kayit) ? kayit.filter((id) => typeof id === "string") : [];
    } catch {
        return [];
    }
}

function favoriDegistir(urun, kalp) {
    if (favoriler.includes(urun.id)) {
        favoriler = favoriler.filter((id) => id !== urun.id);
        mesajGoster(`${urun.ad} favorilerden çıkarıldı.`, "basari");
    } else {
        favoriler.push(urun.id);
        mesajGoster(`${urun.ad} favorilere eklendi.`, "basari");
    }
    depoYaz("favoriler", JSON.stringify(favoriler));

    if (sayfa === "favoriler") favoriListesi();
    else {
        kalp.setAttribute("aria-pressed", favoriler.includes(urun.id));
        vurgu(kalp);
    }
}

function vurgu(oge) {
    if (matchMedia("(prefers-reduced-motion: reduce)").matches) return;
    oge.animate([{scale:"1"}, {scale:"1.19"}, {scale:"1"}], {duration:330, easing:"ease-out"});
}

function sepeteEkle(urunId, adet = 1) {
    if (gonderiliyor) return;
    if ((sepet[urunId] || 0) + adet > 20) return mesajGoster("Bir üründen en fazla 20 adet ekleyebilirsiniz.");
    sepet[urunId] = (sepet[urunId] || 0) + adet;
    sepetiKaydet();
    sepetiGoster();
    return true;
}

function adetDegistir(urunId, fark) {
    const yeni = (sepet[urunId] || 0) + fark;
    if (yeni <= 0) {
        delete sepet[urunId];
    } else {
        sepet[urunId] = Math.min(20, yeni);
    }
    sepetiKaydet();
    sepetiGoster();
}

// ---------- Menü ----------
async function menuyuYukle() {
    try {
        urunler = await istek("api/urunler.php");
    } catch (hata) {
        mesajGoster(hata.message, "hata");
        urunListesi.replaceChildren(ogeOlustur("p", "bos", hata.message));
        return;
    }

    // Menüden kaldırılmış veya tükenmiş ürünleri sepetten temizle.
    let temizlendi = false;
    for (const id of Object.keys(sepet)) {
        const urun = urunler.find((u) => u.id === id);
        if (!urun || !urun.satista || !Number.isInteger(sepet[id])) {
            delete sepet[id];
            temizlendi = true;
        }
    }
    if (temizlendi) {
        sepetiKaydet();
        mesajGoster("Sepetinizdeki bazı ürünler artık satışta olmadığı için çıkarıldı.", "hata");
    }

    // Menüden silinmiş ürünler favorilerden de çıkarılır.
    const kalanFavoriler = favoriler.filter((id) => urunler.some((u) => u.id === id));
    if (kalanFavoriler.length !== favoriler.length) {
        favoriler = kalanFavoriler;
        depoYaz("favoriler", JSON.stringify(favoriler));
    }

    sekmeleriGoster();
    urunleriGoster();
    sepetiGoster();
    ayinFavorileriniYukle();
}

function kategoriler() {
    const liste = [];
    for (const urun of urunler) {
        if (!liste.includes(urun.kategori)) liste.push(urun.kategori);
    }
    return ["Tümü", "Favorilerim", ...liste];
}

const adlar = new Map([["Başlangıç","Başlangıçlar"], ["Ana yemek","Ana yemekler"], ["Tatlı","Tatlılar"], ["İçecek","İçecekler"]]);
function fiyat(tutar) {
    return tutar.toLocaleString("tr-TR", {maximumFractionDigits:2}) + " ₺";
}

function kategoridekiUrunler(kategori) {
    if (kategori === "Tümü") return urunler;
    if (kategori === "Favorilerim") return urunler.filter((u) => favoriler.includes(u.id));
    return urunler.filter((u) => u.kategori === kategori);
}

function kategoriSec(kategori) {
    seciliKategori = kategori;
    depoYaz("menuKategori", kategori);
    sekmeleriGoster();
    urunleriGoster();
    if (sekmeler.getBoundingClientRect().top <= 0) sekmeler.scrollIntoView();
}

function sekmeleriGoster() {
    const liste = kategoriler();
    if (!liste.includes(seciliKategori) || seciliKategori === "Favorilerim") seciliKategori = liste[2] || "Tümü";
    const dugmeler = [...liste.slice(2), "Tümü"].map(kategori => {
        const dugme = ogeOlustur("button", "", adlar.get(kategori) || kategori);
        dugme.setAttribute("aria-pressed", kategori === seciliKategori);
        dugme.onclick = () => kategoriSec(kategori);
        return dugme;
    });
    sekmeler.replaceChildren(...dugmeler);
    const aktif = sekmeler.querySelector('[aria-pressed="true"]');
    if (aktif) sekmeler.scrollLeft = aktif.offsetLeft - (sekmeler.clientWidth - aktif.offsetWidth)/2;
}

// Ürünler, kategori başlıkları altında gruplanarak gösterilir (basılı menü gibi).
function urunleriGoster() {
    if (urunler.length === 0) {
        urunListesi.replaceChildren(ogeOlustur("p", "bos", "Menüde henüz ürün yok."));
        return;
    }

    const gorunen = kategoridekiUrunler(seciliKategori);
    if (gorunen.length === 0) {
        const metin = seciliKategori === "Favorilerim"
            ? "Henüz favori ürün eklemediniz. Ürünlerdeki kalp simgesine dokunun."
            : "Bu kategoride ürün bulunamadı.";
        urunListesi.replaceChildren(ogeOlustur("p", "bos", metin));
        return;
    }

    // "Tümü" seçiliyse her kategori kendi başlığıyla; değilse tek grup
    const gruplar = new Map();
    for (const urun of gorunen) {
        const baslik = seciliKategori === "Tümü" ? urun.kategori : seciliKategori;
        if (!gruplar.has(baslik)) gruplar.set(baslik, []);
        gruplar.get(baslik).push(urun);
    }

    const bolumler = [];
    for (const [baslik, liste] of gruplar) {
        const grup = ogeOlustur("section", "menu-grup" + (gruplar.size === 1 ? " tek" : ""));
        grup.append(ogeOlustur("h3", "grup-baslik", adlar.get(baslik) || baslik));
        const kalemler = ogeOlustur("div", "grup-kalemler");
        kalemler.append(...liste.map(urunKalemi));
        grup.append(kalemler);
        bolumler.push(grup);
    }
    urunListesi.replaceChildren(...bolumler);
    urunListesi.querySelectorAll(".urun").forEach((satir, i) => {
        satir.style.setProperty("--sira", Math.min(i, 5));
    });
}

function ekleTus(urun) {
    const tus = ogeOlustur("button", "ekle", "+");
    tus.setAttribute("aria-label", urun.ad + " sepete ekle");
    tus.onclick = () => {
        sepeteEkle(urun.id);
        vurgu(tus);
        vurgu(document.querySelector("#mobilSepetSayi"));
    };
    return tus;
}

function urunKalemi(urun) {
    const kalem = ogeOlustur("article", "urun");
    const bilgi = ogeOlustur("div", "bilgi");
    bilgi.append(ogeOlustur("h4","",urun.ad), ogeOlustur("p","",urun.aciklama || ""), ogeOlustur("strong","",fiyat(urun.fiyat)));
    const kalp = ogeOlustur("button", "kalp");
    kalp.innerHTML = '<svg aria-hidden="true"><use href="#heart"/></svg>';
    kalp.setAttribute("aria-pressed", favoriler.includes(urun.id));
    kalp.setAttribute("aria-label", urun.ad + " favori");
    kalp.onclick = () => favoriDegistir(urun, kalp);
    bilgi.querySelector("h4").replaceChildren(detayLink(urun));
    kalem.append(bilgi, kalp, urun.satista ? ekleTus(urun) : ogeOlustur("small","yok","Tükendi"));
    return kalem;
}

const sepetSayfasi = document.querySelector("#sepet");
const sepetHata = document.querySelector("#sepetHata");


function sepetiGoster() {
    const satirlar = [];
    let toplam = 0;

    for (const [id, adet] of Object.entries(sepet)) {
        const urun = urunler.find((u) => u.id === id);
        if (!urun) continue;
        toplam += urun.fiyat * adet;

        const satir = document.createElement("li");
        const bilgi = document.createElement("div");
        bilgi.append(ogeOlustur("div", "", urun.ad), ogeOlustur("div", "etiket", fiyat(urun.fiyat * adet)));

        const kontrol = ogeOlustur("div", "adet");
        const eksi = ogeOlustur("button", "", "−");
        eksi.type = "button";
        eksi.setAttribute("aria-label", urun.ad + " adedini azalt");
        eksi.addEventListener("click", () => adetDegistir(id, -1));
        const arti = ogeOlustur("button", "", "+");
        arti.type = "button";
        arti.disabled = adet >= 20;
        arti.setAttribute("aria-label", urun.ad + " adedini artır");
        arti.addEventListener("click", () => adetDegistir(id, 1));
        kontrol.append(eksi, ogeOlustur("span", "", String(adet)), arti);

        satir.append(bilgi, kontrol);
        satirlar.push(satir);
    }

    if (satirlar.length === 0) {
        sepetIcerik.replaceChildren(ogeOlustur("p", "etiket", "Sepetiniz boş. Menüden ürün ekleyin."));
    } else {
        const liste = document.createElement("ul");
        liste.append(...satirlar);
        sepetIcerik.replaceChildren(liste);
    }
    sepetToplam.textContent = fiyat(toplam);
    siparisDugmesi.disabled = satirlar.length === 0;
    siparisDugmesi.hidden = !satirlar.length;
    document.querySelector(".toplam").hidden = !satirlar.length;
    document.querySelector("#notAlani").hidden = !satirlar.length;

    // Telefondaki alt sepet çubuğu: sepette ürün varsa görünür
    const adetToplam = Object.values(sepet).reduce((a, b) => a + b, 0);
    const rozet = document.querySelector("#mobilSepetSayi");
    rozet.hidden = !adetToplam;
    rozet.textContent = adetToplam;
    sepetHata.textContent = "";
}

// ---------- Sipariş gönderme ----------
async function siparisiGonder() {
    const kalemler = Object.entries(sepet).map(([urunId, adet]) => ({ urunId, adet }));
    if (kalemler.length === 0) {
        mesajGoster("Sepetiniz boş. Sipariş için en az bir ürün ekleyin.", "hata");
        return;
    }

    if (gonderiliyor) return;
    gonderiliyor = true;
    sepetSayfasi.inert = true;
    siparisDugmesi.disabled = true;
    try {
        const not = siparisNotu.value.trim();
        const sonuc = await istek("api/siparisler.php", "POST", { masa: MASA, kalemler, not });

        sepet = {};
        sepetiKaydet();
        siparisNotu.value = "";
        notSayaciniGuncelle();
        depoYaz(SIPARIS_ANAHTARI, sonuc.siparis.id);
        mesajGoster(sonuc.mesaj, "basari");
        sepetiGoster();
        urunleriGoster();
        durumuGoster(sonuc.siparis);
        durumuIzle();
        hesabiYukle();
        ayinFavorileriniYukle();
        location.hash = "/siparisler";
    } catch (hata) {
        sepetHata.textContent = hata.message;
        siparisDugmesi.disabled = false;
        await menuyuYukle();
    } finally {
        gonderiliyor = false;
        sepetSayfasi.inert = false;
    }
}

// ---------- Sipariş durumu ----------
const IPUCLARI = ["Sipariş mutfağa ulaştı", "Şef tabağını hazırlıyor", "Masana geliyor", "Afiyet olsun!"];

// siparis null ise henüz sipariş yok: dört adım boş görünür.
function durumuGoster(siparis) {
    document.querySelector("#adimlar").hidden = !siparis;
    document.querySelector("#durum .geri").href = siparis ? "#/hesap" : "#/menu";
    document.querySelector("#durum .geri").textContent = siparis ? "Hesabı görüntüle →" : "Menüye git →";
    const sira = siparis ? DURUMLAR.indexOf(siparis.durum) : -1;

    durumMetni.textContent = siparis
        ? `Son güncelleme: ${siparis.durum} · Toplam ${fiyat(siparis.toplam)}`
        : "Henüz sipariş yok. Menüden ürün ekleyip gönderdiğinde durum burada görünür.";

    const kartlar = DURUMLAR.map((durum, i) => {
        const li = ogeOlustur("li", "durum-karti" + (i <= sira ? " tamam" : "") + (i === sira ? " simdi" : ""));
        const nokta = ogeOlustur("div", "durum-nokta");
        nokta.innerHTML =
            '<svg class="don-hizli" aria-hidden="true" viewBox="0 0 64 64" fill="none">' +
            '<circle cx="32" cy="32" r="30" stroke="#D4A857" stroke-width="3" stroke-dasharray="10 8" stroke-linecap="round"/></svg>';
        nokta.append(ogeOlustur("span", "", String(i + 1)));
        li.append(nokta, ogeOlustur("span", "serif", durum), ogeOlustur("small", "", IPUCLARI[i]));
        if (i === sira) li.setAttribute("aria-current", "step");
        return li;
    });
    document.querySelector("#adimlar").replaceChildren(...kartlar);

    const kalemler = siparis ? siparis.kalemler.map((k) => ogeOlustur("li", "", `${k.adet} × ${k.ad}`)) : [];
    document.querySelector("#durumKalemler").replaceChildren(...kalemler);

    // Servis edildiyse takibi durdur.
    if (sira === DURUMLAR.length - 1) {
        clearInterval(durumZamanlayici);
        durumZamanlayici = null;
    }
}

async function durumuYenile() {
    const id = depoOku(SIPARIS_ANAHTARI, "");
    if (!id) return;
    try {
        const siparis = await istek("api/siparisler.php?id=" + encodeURIComponent(id));
        durumuGoster(siparis);
    } catch (hata) {
        // Bağlantı hatasında sonraki denemeyi bekle; sipariş silindiyse takibi bırak.
        if (hata.message !== "Sipariş bulunamadı.") return;
        depoSil(SIPARIS_ANAHTARI);
        durumuGoster(null);
        clearInterval(durumZamanlayici);
        durumZamanlayici = null;
    }
}

function durumuIzle() {
    clearInterval(durumZamanlayici);
    durumZamanlayici = setInterval(durumuYenile, 5000);
}

// ---------- Ayın favorileri (api/populer.php) ----------
async function ayinFavorileriniYukle() {
    const kutu = document.querySelector("#ayinFavorileri");
    const populer = await istek("api/populer.php").catch(() => []);
    const satista = urunler.filter(u => u.satista);
    const liste = populer.map(p => satista.find(u => u.id === p.urunId)).filter(Boolean);
    const baslik = liste.length ? "AYIN FAVORİSİ" : "ŞEFİN SEÇİMİ";
    if (!liste.length && satista.length) liste.push(satista.find(u => u.id === "a1b2c3d4e5f60004") || satista[0]);
    kutu.replaceChildren(...liste.map((urun,i) => {
        const kart = ogeOlustur("article","vitrin");
        const isim = ogeOlustur("h2");
        const ayrac = urun.ad.lastIndexOf(" ");
        if (ayrac > 0) isim.append(urun.ad.slice(0,ayrac+1));
        isim.append(ogeOlustur("em","",urun.ad.slice(ayrac+1)));
        const link = detayLink(urun);
        link.replaceChildren(...isim.childNodes);
        isim.append(link);
        kart.append(ogeOlustur("small","",baslik),
            isim, ogeOlustur("span","",fiyat(urun.fiyat)), ekleTus(urun));
        if (liste.length > 1) {
            const ileri = ogeOlustur("button","ileri", (i+1) + " / " + liste.length + "  →");
            ileri.setAttribute("aria-label","Sonraki favori");
            ileri.onclick = () => kutu.scrollTo({left: kutu.clientWidth * ((i+1)%liste.length), behavior:"auto"});
            kart.append(ileri);
        }
        return kart;
    }));
}

// ---------- Hesap isteme (api/hesap.php) ----------
const hesapFormu = document.querySelector("#hesapFormu");
let oncekiHesapDurumu = null;

async function hesabiYukle() {
    try {
        const hesap = await istek("api/hesap.php?masa=" + MASA);
        hesabiGoster(hesap);
    } catch (hata) {
        document.querySelector("#hesapMetni").textContent = hata.message;
    }
}

function hesabiGoster(hesap) {
    const metin = document.querySelector("#hesapMetni");
    const dugme = document.querySelector("#hesapDugmesi");

    document.querySelector("#hesapToplam").textContent = fiyat(hesap.toplam);
    const kalemler = hesap.kalemler.map((k) => ogeOlustur("li", "", `${k.adet} × ${k.ad}`));
    document.querySelector("#hesapKalemler").replaceChildren(...kalemler);

    // Personel "Ödendi" işaretleyince istek listeden düşer, masa hesabı boşalır.
    if (oncekiHesapDurumu === "İstendi" && hesap.kalemler.length === 0) {
        mesajGoster("Ödemeniz alındı. Teşekkür ederiz, yine bekleriz!", "basari");
    }
    oncekiHesapDurumu = hesap.durum;

    if (hesap.kalemler.length === 0) {
        metin.textContent = "Bu masada ödenmemiş sipariş yok.";
        hesapFormu.hidden = true;
    } else if (hesap.durum === "İstendi") {
        metin.textContent = `Hesabınız istendi · ${hesap.odemeYontemi}. Personel masanıza geliyor.`;
        hesapFormu.hidden = true;
    } else {
        metin.textContent = "Ödemeyi nasıl yapmak istersiniz?";
        hesapFormu.hidden = false;
        dugme.disabled = false;
    }
}

async function hesabiIste(olay) {
    olay.preventDefault();
    const secili = hesapFormu.querySelector('input[name="yontem"]:checked');
    if (!secili) {
        mesajGoster("Lütfen bir ödeme yöntemi seçin.", "hata");
        return;
    }
    const dugme = document.querySelector("#hesapDugmesi");
    dugme.disabled = true;
    try {
        const sonuc = await istek("api/hesap.php", "POST", { masa: MASA, yontem: secili.value });
        mesajGoster(sonuc.mesaj, "basari");
        hesabiGoster(sonuc.hesap);
    } catch (hata) {
        mesajGoster(hata.message, "hata");
        dugme.disabled = false;
    }
}

// Sayfalar, QR adresindeki masa bilgisini değiştirmeden açılır.
let sayfa = "";
let hazir = false;
const sayfalar = new Map(Array.from(document.querySelectorAll("[data-sayfa]"), el => [el.dataset.sayfa,el]));
const basliklar = {hosgeldin:"Hoş geldiniz", menu:"Menü", favoriler:"Favorilerim", urun:"Ürün", sepet:"Sepetim", siparisler:"Siparişler", hesap:"Hesap"};
const gecisler = document.querySelectorAll(".alt-menu a");
const detay = document.querySelector("#detay");
history.scrollRestoration = "manual";

function detayLink(urun) {
    const link = ogeOlustur("a","urun-link",urun.ad);
    link.href = "#/urun/" + encodeURIComponent(urun.id) + (sayfa === "favoriler" ? "/favoriler" : "");
    return link;
}

function favoriListesi() {
    const liste = document.querySelector("#favoriListe");
    const secilenler = kategoridekiUrunler("Favorilerim");
    liste.replaceChildren(...secilenler.map(urunKalemi));
    if (!secilenler.length) liste.append(ogeOlustur("p","bos","Beğendiğiniz yemeklerin yanındaki kalbe dokunun. Favorileriniz burada görünecek."));
}

function detayGoster() {
    const parcalar = location.hash.split("/");
    const urun = urunler.find(u => encodeURIComponent(u.id) === parcalar[2]);
    const geri = ogeOlustur("a","geri",parcalar[3] === "favoriler" ? "← Favorilerim" : "← Menüye dön");
    geri.href = parcalar[3] === "favoriler" ? "#/favoriler" : "#/menu";
    detay.replaceChildren(geri);
    if (!urun) {
        detay.append(ogeOlustur("p","bos","Bu ürün artık menüde yok."));
        return;
    }
    const bilgi = ogeOlustur("div","detay-bilgi");
    bilgi.append(ogeOlustur("small","ust-etiket",urun.kategori.toLocaleUpperCase("tr")),
        ogeOlustur("h2","",urun.ad),ogeOlustur("p","",urun.aciklama || ""),ogeOlustur("strong","",fiyat(urun.fiyat)));
    detay.append(bilgi);
    if (!urun.satista) {
        bilgi.append(ogeOlustur("p","","Tükendi"));
        return;
    }
    const adet = ogeOlustur("div","adet");
    const azalt = ogeOlustur("button","","−");
    const artir = ogeOlustur("button","","+");
    const sayi = ogeOlustur("output");
    const ekle = ogeOlustur("button","dugme");
    let miktar = 1;
    function ayarla() {
        const kalan = 20 - (sepet[urun.id] || 0);
        azalt.disabled = miktar <= 1;
        artir.disabled = miktar >= kalan;
        sayi.value = miktar;
        ekle.disabled = miktar > kalan;
        ekle.textContent = ekle.disabled ? "Sepette 20 adet var" : "Sepete ekle · " + fiyat(urun.fiyat * miktar);
    }
    azalt.setAttribute("aria-label","Adedi azalt");
    artir.setAttribute("aria-label","Adedi artır");
    azalt.onclick = () => { miktar--; ayarla(); };
    artir.onclick = () => { miktar++; ayarla(); };
    ekle.onclick = () => { if (sepeteEkle(urun.id,miktar)) location.hash = "/sepet"; };
    ayarla();
    adet.append(azalt,sayi,artir);
    bilgi.append(adet,ekle);
}

function icerikGuncelle() {
    if (!hazir) return;
    if (sayfa === "favoriler") favoriListesi();
    if (sayfa === "urun") detayGoster();
    if (sayfa === "menu") {
        sekmeleriGoster();
        urunleriGoster();
    }
}

function sayfaAc() {
    if (sayfa && sayfa !== "sepet") document.querySelector("#mesaj").textContent = "";
    const hedef = location.hash.replace(/^#\/?/,"").split("/")[0];
    sayfa = sayfalar.has(hedef) ? hedef : hedef === "durum" ? "siparisler" : "hosgeldin";
    document.body.classList.toggle("giris",sayfa === "hosgeldin");
    document.title = basliklar[sayfa] + " · Masa " + MASA + " — Kekik";
    for (const [ad, bolum] of sayfalar) bolum.hidden = ad !== sayfa;
    for (const link of gecisler) {
        if (link.hash === "#/" + sayfa) link.setAttribute("aria-current","page");
        else link.removeAttribute("aria-current");
    }
    icerikGuncelle();
    window.scrollTo({top:0,behavior:"instant"});
    if (sayfa !== "hosgeldin") document.querySelector("main").focus({preventScroll:true});
}

window.addEventListener("hashchange",sayfaAc);

// ---------- Sipariş notu ----------
const siparisNotu = document.querySelector("#siparisNotu");
const notSayac = document.querySelector("#notSayac");
function notSayaciniGuncelle() {
    notSayac.textContent = siparisNotu.value.length + " / 200";
}
siparisNotu.addEventListener("input", notSayaciniGuncelle);

// ---------- Garson çağır (api/cagri.php) ----------
const garsonDugmeleri = document.querySelectorAll(".garson-dugme");

function garsonDugmeleriniAyarla(acik) {
    garsonDugmeleri.forEach((dugme) => {
        dugme.disabled = acik;
        dugme.querySelector("span").textContent = acik ? "Garson geliyor…" : "Garson çağır";
    });
}

async function cagriDurumunuYukle() {
    try {
        const durum = await istek("api/cagri.php?masa=" + MASA);
        garsonDugmeleriniAyarla(durum.acik);
    } catch {
        // Bağlantı hatasında düğme olduğu gibi kalır.
    }
}

garsonDugmeleri.forEach((dugme) => dugme.addEventListener("click", async () => {
    garsonDugmeleriniAyarla(true);
    try {
        const sonuc = await istek("api/cagri.php", "POST", { masa: MASA });
        mesajGoster(sonuc.mesaj, "basari");
        vurgu(dugme);
    } catch (hata) {
        mesajGoster(hata.message, "hata");
        garsonDugmeleriniAyarla(false);
    }
}));

// ---------- Gece / gündüz modu (localStorage: "tema") ----------
const temaDugmeleri = document.querySelectorAll(".tema-dugme");

function temaDugmeleriniGuncelle() {
    const koyu = document.documentElement.dataset.tema === "koyu";
    temaDugmeleri.forEach((dugme) => {
        dugme.setAttribute("aria-label", koyu ? "Gündüz moduna geç" : "Gece moduna geç");
        dugme.setAttribute("aria-pressed", koyu ? "true" : "false");
    });
}

temaDugmeleri.forEach((dugme) => dugme.addEventListener("click", () => {
    const yeni = document.documentElement.dataset.tema === "koyu" ? "acik" : "koyu";
    document.documentElement.dataset.tema = yeni;
    depoYaz("tema", yeni);
    temaDugmeleriniGuncelle();
    vurgu(dugme);
}));
temaDugmeleriniGuncelle();

// ---------- Başlangıç ----------
durumuGoster(null);

if (MASA > 0) {
    siparisDugmesi.addEventListener("click", siparisiGonder);
    hesapFormu.addEventListener("submit", hesabiIste);
    sayfaAc();
    menuyuYukle().then(() => { hazir = true; icerikGuncelle(); });
    hesabiYukle();
    cagriDurumunuYukle();
    setInterval(() => {
        hesabiYukle();        // Personel "Ödendi" işaretleyince ekran güncellenir.
        cagriDurumunuYukle(); // Garson "Geldim" deyince düğme yeniden açılır.
    }, 5000);
    if (depoOku(SIPARIS_ANAHTARI, "")) {
        durumuYenile();
        durumuIzle();
    }
}
