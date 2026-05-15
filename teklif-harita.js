document.addEventListener("DOMContentLoaded", () => {
    if (typeof L === "undefined") {
        return;
    }

    const basePrices = {
        "1+1 daire": 4500,
        "2+1 daire": 6500,
        "3+1 daire": 9000,
        "4+1 ve uzeri": 12500,
        "parca esya": 3000
    };

    const extraServicePrices = {
        asansor: 1800,
        koli: 1200,
        temizlik: 1500,
        mermer: 1200,
        piyano: 2500,
        casa: 2200
    };

    const pricingConstants = {
        dieselPricePerLiter: 44,
        fuelConsumptionPer100Km: 16,
        driverDailyCost: 1850,
        helperDailyCost: 1350,
        helperCount: 2,
        vehicleWearPerKm: 3.2,
        highwayRatePerKm: 1.1,
        minimumOperationalReserve: 850,
        officeBasePrice: 3500,
        officePricePerSquareMeter: 145,
        packagingRateByHomeType: {
            "1+1 daire": 600,
            "2+1 daire": 850,
            "3+1 daire": 1150,
            "4+1 ve uzeri": 1500,
            "ofis / buro": 1400,
            "parca esya": 350
        }
    };

    const formatCurrency = (value) =>
        new Intl.NumberFormat("tr-TR", {
            style: "currency",
            currency: "TRY",
            maximumFractionDigits: 0
        }).format(value);

    const formatDistance = (meters) => `${Math.round(meters / 1000)} km`;

    const formatDuration = (seconds) => {
        const totalMinutes = Math.round(seconds / 60);
        const hours = Math.floor(totalMinutes / 60);
        const minutes = totalMinutes % 60;

        if (hours <= 0) {
            return `${minutes} dk`;
        }

        return `${hours} sa ${minutes} dk`;
    };

    const normalizeTypeKey = (value = "") =>
        value
            .toLowerCase()
            .replace(/\u00c3\u0153/g, "u")
            .replace(/\u00c3\u00bc/g, "u")
            .replace(/\u00c3\u00b6/g, "o")
            .replace(/\u00c3\u2013/g, "o")
            .replace(/\u00c3\u00a7/g, "c")
            .replace(/\u00c3\u2021/g, "c")
            .replace(/\u00c5\u0178/g, "s")
            .replace(/\u00c5\u017e/g, "s")
            .replace(/\u00c5\u009f/g, "s")
            .replace(/\u00c4\u00b1/g, "i")
            .replace(/\u00c4\u00b0/g, "i")
            .replace(/\u00c4\u0178/g, "g")
            .replace(/\u00c4\u009e/g, "g")
            .replace(/\u00fc/g, "u")
            .replace(/\u00f6/g, "o")
            .replace(/\u00e7/g, "c")
            .replace(/\u015f/g, "s")
            .replace(/\u0131/g, "i")
            .replace(/\u011f/g, "g")
            .replace(/\u00e2/g, "a")
            .trim();

    const getHomeTypePrice = (table, homeType, fallback) =>
        table[normalizeTypeKey(homeType)] || fallback;

    const expandAddressAbbreviations = (value) =>
        value
            .replace(/\bmah\.?\b/gi, "Mahallesi")
            .replace(/\bmh\.?\b/gi, "Mahallesi")
            .replace(/\bsk\.?\b/gi, "Sokak")
            .replace(/\bcd\.?\b/gi, "Caddesi")
            .replace(/\bblv\.?\b/gi, "Bulvar\u0131")
            .replace(/\bbulv\.?\b/gi, "Bulvar\u0131")
            .replace(/\bapt\.?\b/gi, "Apartman\u0131");

    const normalizeAddressText = (value) =>
        expandAddressAbbreviations(value)
            .replace(/\s+/g, " ")
            .replace(/,\s*,/g, ",")
            .replace(/\bno\s*[:.]?\s*(\d+[a-zA-Z]?)/gi, "$1")
            .replace(/\bdaire\s*[:.]?\s*\d+\b/gi, "")
            .replace(/\bkat\s*[:.]?\s*\d+\b/gi, "")
            .trim();

    const stripTurkishChars = (value) => normalizeTypeKey(value);

    const parseStructuredAddress = (address) => {
        const cleaned = normalizeAddressText(address);
        const segments = cleaned.split(",").map((item) => item.trim()).filter(Boolean);
        const lastSegment = segments[segments.length - 1] || "";
        const slashParts = lastSegment.split("/").map((item) => item.trim()).filter(Boolean);

        let city = "";
        let county = "";
        let country = "";

        if (slashParts.length >= 3) {
            county = slashParts[0];
            city = slashParts[1];
            country = slashParts[2];
        } else if (slashParts.length === 2) {
            county = slashParts[0];
            city = slashParts[1];
        } else if (segments.length >= 3) {
            county = segments[segments.length - 2] || "";
            city = segments[segments.length - 1] || "";
        }

        const firstPart = (segments[0] || "").replace(/\b\d{5}\b/g, "").trim();
        const roadMatch = firstPart.match(/^(.*?)(\d+[a-zA-Z]?)$/);
        const road = roadMatch ? roadMatch[1].trim().replace(/,\s*$/g, "") : firstPart;
        const houseNumber = roadMatch ? roadMatch[2].trim() : "";
        const neighbourhood = (segments.length > 1 ? segments[1] : "").replace(/\b\d{5}\b/g, "").trim();
        const postcodeMatch = cleaned.match(/\b\d{5}\b/);

        return {
            street: road || cleaned,
            houseNumber,
            neighbourhood,
            county,
            city,
            postcode: postcodeMatch ? postcodeMatch[0] : "",
            country: country || ""
        };
    };

    const fetchGeocode = async (params) => {
        const query = new URLSearchParams({
            format: "jsonv2",
            addressdetails: "1",
            limit: "5",
            "accept-language": "tr"
        });

        Object.entries(params).forEach(([key, value]) => {
            if (value) {
                query.set(key, value);
            }
        });

        const response = await fetch(`map-api.php?action=geocode&${query.toString()}`);
        if (!response.ok) {
            throw new Error("Adres servisine ba\u011flan\u0131lamad\u0131.");
        }

        const payload = await response.json();
        if (payload.error) {
            throw new Error(payload.error);
        }

        return Array.isArray(payload.data) ? payload.data : [];
    };

    const geocodeAddress = async (address) => {
        const normalized = normalizeAddressText(address);
        const asciiNormalized = stripTurkishChars(normalized);
        const structured = parseStructuredAddress(normalized);
        const roadWithHouse = [structured.street, structured.houseNumber].filter(Boolean).join(" ").trim();
        const roadWithoutHouse = structured.street.replace(/\b\d+[a-zA-Z]?\b/g, "").trim();

        const qVariants = [
            normalized,
            [normalized, structured.country].filter(Boolean).join(", "),
            [roadWithHouse, structured.neighbourhood, structured.county, structured.city, structured.country].filter(Boolean).join(", "),
            [roadWithoutHouse, structured.neighbourhood, structured.county, structured.city, structured.country].filter(Boolean).join(", "),
            [roadWithoutHouse, structured.county, structured.city, structured.country].filter(Boolean).join(", "),
            [structured.neighbourhood, structured.county, structured.city, structured.country].filter(Boolean).join(", "),
            asciiNormalized,
            [asciiNormalized, structured.country].filter(Boolean).join(", ")
        ].filter(Boolean);

        const queries = [
            () => fetchGeocode({ q: normalized }),
            () => fetchGeocode({
                street: roadWithHouse,
                county: structured.county,
                city: structured.city,
                postalcode: structured.postcode,
                country: structured.country
            }),
            () => fetchGeocode({
                street: roadWithoutHouse || structured.street,
                county: structured.county,
                city: structured.city,
                postalcode: structured.postcode,
                country: structured.country
            }),
            () => fetchGeocode({
                street: roadWithoutHouse || structured.street,
                county: structured.county,
                city: structured.city,
                country: structured.country
            }),
            ...qVariants.map((queryText) => () => fetchGeocode({ q: queryText }))
        ];

        for (const runQuery of queries) {
            const results = await runQuery();
            if (Array.isArray(results) && results.length > 0) {
                const best = results.find((item) => {
                    const label = stripTurkishChars((item.display_name || "").toLowerCase());
                    const roadToken = stripTurkishChars((roadWithoutHouse || structured.street).toLowerCase());
                    const countyToken = stripTurkishChars((structured.county || "").toLowerCase());
                    const cityToken = stripTurkishChars((structured.city || "").toLowerCase());

                    return (!roadToken || label.includes(roadToken)) &&
                        (!countyToken || label.includes(countyToken)) &&
                        (!cityToken || label.includes(cityToken));
                }) || results[0];

                return {
                    lat: Number.parseFloat(best.lat),
                    lon: Number.parseFloat(best.lon),
                    label: best.display_name
                };
            }
        }

        throw new Error(`"${address}" i\u00e7in konum bulunamad\u0131.`);
    };

    const getRoute = async (origin, destination) => {
        const routeQuery = new URLSearchParams({
            action: "route",
            origin_lat: String(origin.lat),
            origin_lon: String(origin.lon),
            destination_lat: String(destination.lat),
            destination_lon: String(destination.lon)
        });

        const response = await fetch(`map-api.php?${routeQuery.toString()}`);

        if (!response.ok) {
            throw new Error("Rota servisine ba\u011flan\u0131lamad\u0131.");
        }

        const payload = await response.json();
        if (payload.error) {
            throw new Error(payload.error);
        }

        const data = payload.data || {};
        const route = data.routes && data.routes[0];

        if (!route) {
            throw new Error("Bu iki nokta i\u00e7in rota olu\u015fturulamad\u0131.");
        }

        return route;
    };

    const createMapController = (element, popupStart = "Y\u00fckleme noktas\u0131", popupEnd = "Var\u0131\u015f noktas\u0131") => {
        const map = L.map(element, { scrollWheelZoom: false }).setView([39.0, 35.0], 4);

        L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
            maxZoom: 19,
            attribution: "&copy; OpenStreetMap katk\u0131c\u0131lar\u0131"
        }).addTo(map);

        let routeLine;
        let markers = [];

        return {
            map,
            clear() {
                if (routeLine) {
                    map.removeLayer(routeLine);
                    routeLine = null;
                }

                markers.forEach((marker) => map.removeLayer(marker));
                markers = [];
            },
            draw(origin, destination, route) {
                this.clear();
                markers = [
                    L.marker([origin.lat, origin.lon]).addTo(map).bindPopup(popupStart).openPopup(),
                    L.marker([destination.lat, destination.lon]).addTo(map).bindPopup(popupEnd)
                ];

                routeLine = L.geoJSON(route.geometry, {
                    style: { color: "#ff4d4d", weight: 5, opacity: 0.85 }
                }).addTo(map);

                map.fitBounds(L.latLngBounds([
                    [origin.lat, origin.lon],
                    [destination.lat, destination.lon]
                ]).pad(0.35));

                setTimeout(() => map.invalidateSize(), 50);
            }
        };
    };

    const initQuoteForms = () => {
        const forms = document.querySelectorAll(".js-route-quote-form");

        forms.forEach((form, index) => {
            const originInput = form.querySelector('input[name="nereden"]');
            const destinationInput = form.querySelector('input[name="nereye"]');
            const homeTypeSelect = form.querySelector('select[name="esya_tipi"]');
            const officeAreaField = form.querySelector(".office-area-field");
            const officeAreaInput = form.querySelector('input[name="ofis_metrekare"]');
            const currentFloorInput = form.querySelector('input[name="bulundugunuz_kat"]');
            const targetFloorInput = form.querySelector('input[name="gidilecek_kat"]');
            const previewButton = form.querySelector(".route-preview-trigger");
            const previewCard = form.querySelector(".route-preview-card");
            const priceOutput = form.querySelector(".route-estimated-price");
            const distanceOutput = form.querySelector(".route-distance");
            const durationOutput = form.querySelector(".route-duration");
            const mapElement = form.querySelector(".route-map");
            const hiddenPrice = form.querySelector(".route-hidden-price");
            const hiddenDistance = form.querySelector(".route-hidden-distance");
            const hiddenSummary = form.querySelector(".route-hidden-summary");

            if (!originInput || !destinationInput || !previewButton || !mapElement) {
                return;
            }

            mapElement.id = `route-map-${index}`;
            const mapController = createMapController(mapElement);

            const isOfficeType = () => normalizeTypeKey(homeTypeSelect ? homeTypeSelect.value : "") === "ofis / buro";

            const updateOfficeAreaVisibility = () => {
                if (!officeAreaField || !officeAreaInput) {
                    return;
                }

                const officeSelected = isOfficeType();
                officeAreaField.hidden = !officeSelected;
                officeAreaInput.required = officeSelected;

                if (!officeSelected) {
                    officeAreaInput.value = "";
                }
            };

            updateOfficeAreaVisibility();
            homeTypeSelect?.addEventListener("change", updateOfficeAreaVisibility);

            const getSelectedExtrasTotal = () => {
                const selectedExtras = form.querySelectorAll('input[type="checkbox"]:checked');
                let total = 0;

                selectedExtras.forEach((input) => {
                    total += extraServicePrices[input.value] || 0;
                });

                return total;
            };

            const calculateAveragePrice = (distanceKm, durationSeconds) => {
                const homeType = homeTypeSelect ? homeTypeSelect.value : "";
                const normalizedHomeType = normalizeTypeKey(homeType);
                const officeArea = Number.parseInt(officeAreaInput?.value || "0", 10) || 0;
                const currentFloor = Number.parseInt(currentFloorInput?.value || "0", 10) || 0;
                const targetFloor = Number.parseInt(targetFloorInput?.value || "0", 10) || 0;
                const travelDistanceKm = Math.max(distanceKm * 2, distanceKm + 20);
                const basePrice = normalizedHomeType === "ofis / buro"
                    ? pricingConstants.officeBasePrice + (officeArea * pricingConstants.officePricePerSquareMeter)
                    : getHomeTypePrice(basePrices, homeType, 6500);
                const floorCost = (currentFloor + targetFloor) * 110;
                const extraServicesCost = getSelectedExtrasTotal();
                const fuelLiters = (travelDistanceKm / 100) * pricingConstants.fuelConsumptionPer100Km;
                const fuelCost = fuelLiters * pricingConstants.dieselPricePerLiter;
                const vehicleWearCost = travelDistanceKm * pricingConstants.vehicleWearPerKm;
                const highwayCost = Math.min(distanceKm * pricingConstants.highwayRatePerKm, 2200);
                const tripHours = Math.max(durationSeconds / 3600, 2.5);
                const laborMultiplier = tripHours > 8 ? 1.35 : 1;
                const laborCost = (
                    pricingConstants.driverDailyCost +
                    (pricingConstants.helperDailyCost * pricingConstants.helperCount)
                ) * laborMultiplier;
                const packagingCost = getHomeTypePrice(pricingConstants.packagingRateByHomeType, homeType, 700);
                const operationalReserve = Math.max(
                    (fuelCost + vehicleWearCost + laborCost) * 0.12,
                    pricingConstants.minimumOperationalReserve
                );

                const breakdown = [
                    { label: "Ara\u00e7 \u00e7\u0131k\u0131\u015f ve organizasyon", value: basePrice },
                    { label: "Yak\u0131t maliyeti", value: fuelCost },
                    { label: "\u015eof\u00f6r ve ekip maliyeti", value: laborCost },
                    { label: "Ara\u00e7 amortisman\u0131 ve bak\u0131m", value: vehicleWearCost },
                    { label: "Otoyol ve yol giderleri", value: highwayCost },
                    { label: "Paketleme ve koruma", value: packagingCost },
                    { label: "Kat ve ta\u015f\u0131ma zorlu\u011fu", value: floorCost },
                    { label: "Ek hizmetler", value: extraServicesCost },
                    { label: "Operasyon pay\u0131", value: operationalReserve }
                ];

                return {
                    total: Math.round(breakdown.reduce((sum, item) => sum + item.value, 0)),
                    fuelLiters,
                    breakdown
                };
            };

            previewButton.addEventListener("click", async () => {
                const originText = originInput.value.trim();
                const destinationText = destinationInput.value.trim();

                if (!originText || !destinationText) {
                    alert("L\u00fctfen \u00f6nce y\u00fckleme ve var\u0131\u015f adreslerini girin.");
                    return;
                }

                if (isOfficeType() && ((Number.parseInt(officeAreaInput?.value || "0", 10) || 0) <= 0)) {
                    alert("Ofis / Buro secildiginde metrekare bilgisini girin.");
                    officeAreaInput?.focus();
                    return;
                }

                previewButton.disabled = true;
                previewButton.textContent = "Hesaplan\u0131yor...";
                previewCard.hidden = false;
                priceOutput.textContent = "-";
                distanceOutput.textContent = "-";
                durationOutput.textContent = "-";

                try {
                    const [origin, destination] = await Promise.all([
                        geocodeAddress(originText),
                        geocodeAddress(destinationText)
                    ]);

                    const route = await getRoute(origin, destination);
                    mapController.draw(origin, destination, route);

                    const distanceKm = route.distance / 1000;
                    const pricing = calculateAveragePrice(distanceKm, route.duration);
                    const distanceText = formatDistance(route.distance);
                    const durationText = formatDuration(route.duration);
                    const officeAreaText = isOfficeType()
                        ? ` Ofis alani ${officeAreaInput?.value || "0"} m2 olarak hesaplamaya dahil edilmistir.`
                        : "";
                    const summaryText = `Ara\u00e7 ${originText} noktas\u0131ndan \u00e7\u0131k\u0131p ${destinationText} noktas\u0131na yakla\u015f\u0131k ${distanceText} boyunca ${durationText} i\u00e7inde ula\u015f\u0131r. Hesaplamaya yak\u0131t, ekip, yol giderleri ve ara\u00e7 maliyetleri dahil edilmi\u015ftir.${officeAreaText} Tahmini yak\u0131t t\u00fcketimi yakla\u015f\u0131k ${pricing.fuelLiters.toFixed(1)} litre olarak \u00f6ng\u00f6r\u00fclm\u00fc\u015ft\u00fcr.`;

                    priceOutput.textContent = formatCurrency(pricing.total);
                    distanceOutput.textContent = distanceText;
                    durationOutput.textContent = durationText;

                    hiddenPrice.value = pricing.total.toString();
                    hiddenDistance.value = `${distanceKm.toFixed(1)} km`;
                    hiddenSummary.value = summaryText;
                } catch (error) {
                    mapController.clear();
                    hiddenPrice.value = "";
                    hiddenDistance.value = "";
                    hiddenSummary.value = error.message || "";
                } finally {
                    previewButton.disabled = false;
                    previewButton.textContent = "Ortalama Fiyat\u0131 ve G\u00fczerg\u00e2h\u0131 G\u00f6ster";
                }
            });
        });
    };

    const initAdminRouteDetails = () => {
        const adminMaps = document.querySelectorAll(".js-admin-route-map");

        adminMaps.forEach(async (mapElement, index) => {
            const originText = mapElement.dataset.origin || "";
            const destinationText = mapElement.dataset.destination || "";
            const summaryElement = mapElement.closest(".detail-item")?.querySelector(".admin-route-summary");

            if (!originText || !destinationText) {
                return;
            }

            mapElement.id = `admin-route-map-${index}`;
            const mapController = createMapController(mapElement, "Y\u00fckleme noktas\u0131", "Var\u0131\u015f noktas\u0131");

            if (summaryElement) {
                summaryElement.textContent = "Rota hesaplan\u0131yor...";
            }

            try {
                const [origin, destination] = await Promise.all([
                    geocodeAddress(originText),
                    geocodeAddress(destinationText)
                ]);

                const route = await getRoute(origin, destination);
                mapController.draw(origin, destination, route);

                if (summaryElement) {
                    summaryElement.textContent = `${originText} \u2192 ${destinationText} rotas\u0131 yakla\u015f\u0131k ${formatDistance(route.distance)} ve ${formatDuration(route.duration)} s\u00fcrmektedir.`;
                }
            } catch (error) {
                if (summaryElement) {
                    summaryElement.textContent = error.message || "Rota g\u00f6sterilemedi.";
                }
            }
        });
    };

    initQuoteForms();
    initAdminRouteDetails();
});
