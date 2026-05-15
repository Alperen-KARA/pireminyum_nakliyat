(function () {
    const THEME_KEY = "preminyum-theme";
    const LANG_KEY = "preminyum-lang";

    const FIXES = [
        ["PREM\u00c4\u00b0NYUM", "PREM\u0130NYUM"],
        ["NAKL\u00c4\u00b0YAT", "NAKL\u0130YAT"],
        ["\u00c4\u00b0", "\u0130"],
        ["\u00c5\u009e", "\u015e"],
        ["\u00c5\u009f", "\u015f"],
        ["\u00c4\u00b1", "\u0131"],
        ["\u00c4\u009f", "\u011f"],
        ["\u00c3\u009c", "\u00dc"],
        ["\u00c3\u00bc", "\u00fc"],
        ["\u00c3\u0096", "\u00d6"],
        ["\u00c3\u00b6", "\u00f6"],
        ["\u00c3\u0087", "\u00c7"],
        ["\u00c3\u00a7", "\u00e7"],
        ["\u00c2\u00b7", "\u00b7"],
        ["\u00e2\u2020\u2019", "\u2192"],
        ["\u00e2\u0153\u2030", "\u2709"],
        ["\u00e2\u008f\u00b0", "\u23f0"],
        ["\u011f\u0178\u201c\u008d", "\ud83d\udccd"],
        ["\u011f\u0178\u201c\u009e", "\ud83d\udcde"]
    ];

    const EXACT_TR_EN = new Map([
        ["Anasayfa", "Home"],
        ["Kurumsal", "Corporate"],
        ["Hizmetlerimiz", "Services"],
        ["Galeri", "Gallery"],
        ["Blog", "Blog"],
        ["\u0130leti\u015fim", "Contact"],
        ["Teklif Al", "Get Quote"],
        ["Hemen Teklif Al", "Get a Quote Now"],
        ["Personel", "Staff"],
        ["Stok", "Inventory"],
        ["Rezervasyon", "Reservations"],
        ["Raporlar", "Reports"],
        ["Maliye", "Finance"],
        ["Ara\u00e7lar\u0131m", "Vehicles"],
        ["G\u00f6r\u00fcnt\u00fcle", "View"],
        ["D\u00fczenle", "Edit"],
        ["Sil", "Delete"],
        ["Kapat", "Close"],
        ["\u00c7\u0131k\u0131\u015f Yap", "Log Out"],
        ["Y\u00f6netim Paneli", "Management Panel"],
        ["Y\u00f6netim Giri\u015fi", "Admin Login"],
        ["Giri\u015f Yap", "Sign In"],
        ["Ara\u00e7lar\u0131 Y\u00f6net", "Manage Vehicles"],
        ["Ara\u00e7lar\u0131m\u0131 A\u00e7", "Open Vehicles"],
        ["Beklemede", "Pending"],
        ["Tamamland\u0131", "Completed"],
        ["Aktif", "Active"],
        ["Serviste", "In Service"],
        ["Bak\u0131mda", "Under Maintenance"],
        ["Pasif", "Inactive"],
        ["\u0130\u015flemler", "Actions"],
        ["Ad Soyad", "Full Name"],
        ["E-posta", "Email"],
        ["Telefon", "Phone"],
        ["Adres", "Address"],
        ["Konu", "Subject"],
        ["Mesaj", "Message"],
        ["Misyonumuz", "Our Mission"],
        ["Vizyonumuz", "Our Vision"],
        ["Hakk\u0131m\u0131zda", "About Us"],
        ["Biz Kimiz?", "Who Are We?"]
    ]);

    const PARTIAL_TR_EN = [
        ["PREM\u0130NYUM NAKL\u0130YAT", "PREMINYUM MOVING"],
        ["PREMINYUM NAKL\u0130YAT", "PREMINYUM MOVING"],
        ["G\u00fcvenilir Ta\u015f\u0131mac\u0131l\u0131k", "Reliable Moving"],
        ["E\u015fyalar\u0131n\u0131z G\u00fcvende!", "Your Belongings Are Safe!"],
        ["\u015eehir i\u00e7i ve \u015fehirler aras\u0131 profesyonel ta\u015f\u0131mac\u0131l\u0131k i\u00e7in hemen teklif al\u0131n.", "Get a quote now for professional local and intercity moving."],
        ["Y\u0131llar\u0131n tecr\u00fcbesiyle, g\u00fcveninizi ta\u015f\u0131maya devam ediyoruz.", "With years of experience, we keep carrying your trust forward."],
        ["Her t\u00fcrl\u00fc soru, g\u00f6r\u00fc\u015f ve nakliye talepleriniz i\u00e7in yan\u0131n\u0131zday\u0131z.", "We are here for all your questions, feedback, and moving requests."],
        ["Bilgileri doldurun, size en uygun fiyat \u00e7al\u0131\u015fmas\u0131n\u0131 yap\u0131p hemen d\u00f6n\u00fc\u015f yapal\u0131m.", "Fill in the details and let us quickly prepare the best price estimate for you."],
        ["Bize Ula\u015f\u0131n", "Contact Us"],
        ["Mesaj G\u00f6nderin", "Send a Message"],
        ["Mesaj\u0131n\u0131z\u0131 G\u00f6nder", "Send Your Message"],
        ["\u0130leti\u015fim Bilgilerimiz", "Our Contact Information"],
        ["\u00c7al\u0131\u015fma Saatleri", "Working Hours"],
        ["Pazartesi - Pazar: 08:30 - 20:00", "Monday - Sunday: 08:30 - 20:00"],
        ["\u00dcretsiz Teklif Al\u0131n", "Get a Free Quote"],
        ["Fiyat Teklifi Al\u0131n", "Get a Price Quote"],
        ["Nakliyat Rehberi & Haberler", "Moving Guide & News"],
        ["H\u0131zl\u0131 \u0130leti\u015fim", "Quick Contact"],
        ["T\u0131kla Ara", "Tap to Call"],
        ["Ev Ta\u015f\u0131mac\u0131l\u0131\u011f\u0131", "Home Moving"],
        ["Ofis Ta\u015f\u0131mac\u0131l\u0131\u011f\u0131", "Office Moving"],
        ["Asans\u00f6rl\u00fc Ta\u015f\u0131ma", "Lift-Assisted Moving"],
        ["Asans\u00f6rl\u00fc Nakliyat", "Lift-Assisted Moving"],
        ["Ad\u0131n\u0131z Soyad\u0131n\u0131z", "Full Name"],
        ["Telefon Numaran\u0131z", "Your Phone Number"],
        ["Nereden (\u015eehir/\u0130l\u00e7e)", "From (City/District)"],
        ["Nereye (\u015eehir/\u0130l\u00e7e)", "To (City/District)"],
        ["\u00c7\u0131k\u0131\u015f Adresi", "Pickup Address"],
        ["Var\u0131\u015f Adresi", "Destination Address"],
        ["Bulundu\u011funuz Kat", "Current Floor"],
        ["Gidilecek Kat", "Destination Floor"],
        ["E\u015fya Miktar\u0131 / Daire Tipi", "Item Volume / Apartment Type"],
        ["Ta\u015f\u0131nma Tarihi", "Moving Date"],
        ["Ekstra Hizmetler", "Extra Services"],
        ["Mermer Masa Ta\u015f\u0131ma", "Marble Table Moving"],
        ["Piyano Ta\u015f\u0131mas\u0131", "Piano Moving"],
        ["Kolileme Hizmeti", "Boxing Service"],
        ["Temizlik Hizmeti", "Cleaning Service"],
        ["Ortalama Fiyat ve G\u00fczerg\u00e2h \u00d6nizlemesi", "Estimated Price and Route Preview"],
        ["Ortalama Fiyat\u0131 ve G\u00fczerg\u00e2h\u0131 G\u00f6ster", "Show Estimated Price and Route"],
        ["Mevcut Personeller", "Current Staff"],
        ["Mevcut Stok", "Current Inventory"],
        ["Mevcut Rezervasyonlar", "Current Reservations"],
        ["Detay", "Detail"],
        ["E\u015fya Tipi", "Item Type"],
        ["Rota haz\u0131rlan\u0131yor...", "Route is being prepared..."],
        ["Y\u00fcklenen Foto\u011fraflar", "Uploaded Photos"],
        ["Rezervasyon Detay\u0131", "Reservation Details"],
        ["Toplam kay\u0131t", "Total records"],
        ["Bekleyen i\u015fler", "Pending jobs"],
        ["Tamamlanan i\u015fler", "Completed jobs"],
        ["Toplam tahmini ciro", "Estimated total revenue"],
        ["Tamamlanan i\u015f geliri", "Completed job revenue"],
        ["Bekleyen i\u015f potansiyeli", "Pending revenue potential"],
        ["Ortalama i\u015f de\u011feri", "Average job value"],
        ["Operasyon \u00d6zeti", "Operations Summary"],
        ["Stok Maliyet Etkisi", "Inventory Cost Impact"],
        ["Gider Da\u011f\u0131l\u0131m\u0131", "Expense Breakdown"],
        ["Ayl\u0131k Performans", "Monthly Performance"],
        ["\u0130leti\u015fim Raporlar\u0131", "Contact Reports"],
        ["\u0130leti\u015fim Mesajlar\u0131", "Contact Messages"],
        ["\u0130\u015f Bazl\u0131 Tahmini Gelir Listesi", "Job-Based Estimated Revenue"],
        ["Ara\u00e7 resimleri, kilometre, durum ve bak\u0131m takibini tek panelden y\u00f6netin.", "Manage vehicle photos, mileage, status, and maintenance tracking from one panel."],
        ["Ara\u00e7 g\u00f6rselleri, kilometre, durum ve ya\u011f bak\u0131m takvimini tek panelden takip edin.", "Track vehicle images, mileage, status, and oil maintenance schedule from one panel."],
        ["Sat\u0131n Al\u0131m Tarihi", "Purchase Date"],
        ["En Son Kullanan", "Last User"],
        ["Ruhsat Bilgileri", "License Information"],
        ["Son Ya\u011f Bak\u0131m\u0131", "Last Oil Service"],
        ["Sonraki Ya\u011f Bak\u0131m\u0131", "Next Oil Service"],
        ["Bak\u0131m Durumu", "Maintenance Status"],
        ["Bak\u0131m planl\u0131", "Maintenance scheduled"],
        ["Bak\u0131m yakla\u015f\u0131yor", "Maintenance approaching"],
        ["Bak\u0131m gecikmi\u015f", "Maintenance overdue"],
        ["Tarih girilmedi", "No date entered"],
        ["Tel:", "Phone:"],
        ["T\u00fcm Haklar\u0131 Sakl\u0131d\u0131r.", "All Rights Reserved."],
        ["Ocak", "January"],
        ["\u015eubat", "February"],
        ["Mart", "March"],
        ["Nisan", "April"],
        ["May\u0131s", "May"],
        ["Haziran", "June"],
        ["Temmuz", "July"],
        ["A\u011fustos", "August"],
        ["Eyl\u00fcl", "September"],
        ["Ekim", "October"],
        ["Kas\u0131m", "November"],
        ["Aral\u0131k", "December"]
    ];

    const textStore = new WeakMap();
    const attrStore = new WeakMap();

    function cleanText(value) {
        let output = String(value);
        FIXES.forEach(function (entry) {
            output = output.split(entry[0]).join(entry[1]);
        });
        return output;
    }

    function translateText(value) {
        const cleaned = cleanText(value).trim();
        if (!cleaned) {
            return cleaned;
        }
        if (EXACT_TR_EN.has(cleaned)) {
            return EXACT_TR_EN.get(cleaned);
        }
        let output = cleaned;
        PARTIAL_TR_EN.forEach(function (entry) {
            output = output.split(entry[0]).join(entry[1]);
        });
        return output;
    }

    function captureAndClean() {
        const walker = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT);
        const nodes = [];

        while (walker.nextNode()) {
            nodes.push(walker.currentNode);
        }

        nodes.forEach(function (node) {
            const cleaned = cleanText(node.nodeValue);
            node.nodeValue = cleaned;
            textStore.set(node, cleaned);
        });

        document.querySelectorAll("*").forEach(function (el) {
            ["placeholder", "title", "alt", "aria-label"].forEach(function (attr) {
                if (!el.hasAttribute(attr)) {
                    return;
                }
                const cleaned = cleanText(el.getAttribute(attr));
                el.setAttribute(attr, cleaned);
                if (!attrStore.has(el)) {
                    attrStore.set(el, {});
                }
                attrStore.get(el)[attr] = cleaned;
            });
        });

        document.title = cleanText(document.title);
        document.documentElement.lang = "tr";
    }

    function applyLanguage(lang) {
        document.documentElement.lang = lang === "en" ? "en" : "tr";
        const walker = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT);

        while (walker.nextNode()) {
            const node = walker.currentNode;
            const original = textStore.get(node);
            if (typeof original === "undefined") {
                continue;
            }
            node.nodeValue = lang === "en" ? translateText(original) : original;
        }

        document.querySelectorAll("*").forEach(function (el) {
            const attrs = attrStore.get(el);
            if (!attrs) {
                return;
            }
            Object.keys(attrs).forEach(function (attr) {
                el.setAttribute(attr, lang === "en" ? translateText(attrs[attr]) : attrs[attr]);
            });
        });

        if (lang === "en") {
            document.title = translateText(document.title);
        } else {
            const titleEl = document.querySelector("title");
            if (titleEl) {
                document.title = cleanText(titleEl.textContent);
            }
        }

        localStorage.setItem(LANG_KEY, lang);
        updateControlLabels(lang);
    }

    function applyTheme(theme) {
        document.documentElement.dataset.theme = theme;
        localStorage.setItem(THEME_KEY, theme);
        updateControlLabels(localStorage.getItem(LANG_KEY) || "tr");
    }

    function updateControlLabels(lang) {
        const themeButton = document.querySelector(".theme-toggle");
        if (!themeButton) {
            return;
        }
        const isDark = document.documentElement.dataset.theme === "dark";
        themeButton.textContent = lang === "en" ? (isDark ? "Light" : "Dark") : (isDark ? "Acik" : "Koyu");
        themeButton.setAttribute("aria-label", themeButton.textContent);
    }

    function createControls() {
        const nav = document.querySelector("nav");
        const wrap = document.createElement("div");
        wrap.className = "preference-controls" + (nav ? "" : " floating");

        const select = document.createElement("select");
        select.className = "preference-select";
        select.innerHTML = '<option value="tr">TR</option><option value="en">EN</option>';

        const button = document.createElement("button");
        button.type = "button";
        button.className = "theme-toggle";

        const savedTheme = localStorage.getItem(THEME_KEY) || "light";
        const savedLang = localStorage.getItem(LANG_KEY) || "tr";
        select.value = savedLang;

        button.addEventListener("click", function () {
            applyTheme(document.documentElement.dataset.theme === "dark" ? "light" : "dark");
        });

        select.addEventListener("change", function () {
            applyLanguage(select.value);
        });

        wrap.appendChild(select);
        wrap.appendChild(button);

        if (nav) {
            nav.appendChild(wrap);
        } else {
            document.body.appendChild(wrap);
        }

        applyTheme(savedTheme);
        applyLanguage(savedLang);
    }

    document.addEventListener("DOMContentLoaded", function () {
        captureAndClean();
        createControls();
    });
})();
