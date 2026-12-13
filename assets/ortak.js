
function depoOku(anahtar, varsayilan) {
    try {
        const deger = localStorage.getItem(anahtar);
        return deger === null ? varsayilan : deger;
    } catch {
        return varsayilan;
    }
}

function depoYaz(anahtar, deger) {
    try {
        localStorage.setItem(anahtar, deger);
    } catch {
        
    }
}

function depoSil(anahtar) {
    try {
        localStorage.removeItem(anahtar);
    } catch {}
}

async function istek(adres, method = "GET", veri = null) {
    const basliklar = { "Accept": "application/json" };
    const csrf = document.querySelector('meta[name="csrf"]');
    if (csrf) basliklar["X-CSRF-Token"] = csrf.content;

    const ayarlar = { method, headers: basliklar };
    if (veri !== null) {
        basliklar["Content-Type"] = "application/json";
        ayarlar.body = JSON.stringify(veri);
    }

    const cevap = await fetch(adres, ayarlar);
    let sonuc;
    try {
        sonuc = await cevap.json();
    } catch {
        throw new Error("Sunucudan beklenmeyen bir cevap geldi.");
    }

    if (cevap.status === 401 && document.body.dataset.korumali === "evet") {
        window.location.href = "giris.php";
    }
    if (!cevap.ok) {
        throw new Error(sonuc.mesaj || "İşlem tamamlanamadı.");
    }
    return sonuc;
}

// ---------- Mesajlar ----------
let mesajZamanlayici = null;

function mesajGoster(metin, tur = "basari") {
    const kutu = document.querySelector("#mesaj");
    if (!kutu) return;
    kutu.textContent = metin;
    kutu.className = "mesaj " + tur;
    clearTimeout(mesajZamanlayici);
    if (tur === "basari") {
        mesajZamanlayici = setTimeout(() => {
            kutu.textContent = "";
        }, 4000);
    }
}

function paraBicimi(sayi) {
    return Number(sayi).toLocaleString("tr-TR", { style: "currency", currency: "TRY" });
}

// Basit öğe oluşturucu: metinler her zaman textContent ile yazılır (XSS'e karşı).
function ogeOlustur(etiket, sinif = "", metin = "") {
    const oge = document.createElement(etiket);
    if (sinif) oge.className = sinif;
    if (metin !== "") oge.textContent = metin;
    return oge;
}
