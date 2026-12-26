/**
 * Utilitas sanitasi & validasi input frontend bersama untuk mencegah typo antar-modul.
 */

/**
 * Memecah string copy-paste koordinat Google Maps (mis. "-6.836412, 108.227845")
 * menjadi { lat, lng } apabila formatnya sesuai.
 */
export function parseLatLngPaste(rawValue) {
    const text = String(rawValue ?? "").trim();
    if (!text) return null;

    const match = text.match(
        /^\s*(-?\d+(?:\.\d+)?)\s*[,;\s]\s*(-?\d+(?:\.\d+)?)\s*$/,
    );
    if (!match) return null;

    const lat = Number(match[1]);
    const lng = Number(match[2]);
    if (
        Number.isNaN(lat) ||
        Number.isNaN(lng) ||
        lat < -90 ||
        lat > 90 ||
        lng < -180 ||
        lng > 180
    ) {
        return null;
    }

    return {
        lat: String(Number(lat.toFixed(6))),
        lng: String(Number(lng.toFixed(6))),
    };
}

/**
 * Memfilter hanya digit angka (berguna untuk PIN 6 digit atau NIS angka).
 */
export function digitsOnly(value, maxLength = 20) {
    return String(value ?? "")
        .replace(/\D+/g, "")
        .slice(0, maxLength);
}

/**
 * Normalisasi kunci perbandingan nama perusahaan/guru agar cocok dengan backend InputSanitizer::normalizeMasterKey.
 */
export function normalizeMasterKey(name) {
    return String(name ?? "")
        .replace(/[\u00A0\u200B-\u200D\uFEFF]+/g, " ")
        .trim()
        .toLowerCase()
        .replace(/[.,]/g, " ")
        .replace(/\s+/g, " ")
        .trim();
}

/**
 * Menormalkan string kelas dari ketikan/Excel (Xll -> XII, 12 -> XII, spasi rapi).
 */
export function normalizeKelasText(rawKelas) {
    let text = String(rawKelas ?? "")
        .replace(/[\u00A0\u200B-\u200D\uFEFF\s]+/g, " ")
        .trim();
    if (!text) return "";

    text = text.replace(/^xll(?=\s|$)/i, "XII").replace(/^xl(?=\s+[a-z])/i, "XI");

    const parts = text.split(/\s+/);
    const gradeMap = { 10: "X", 11: "XI", 12: "XII", 13: "XIII" };
    if (gradeMap[parts[0]]) {
        parts[0] = gradeMap[parts[0]];
    } else if (/^(x|xi|xii|xiii)$/i.test(parts[0])) {
        parts[0] = parts[0].toUpperCase();
    }

    return parts
        .map((p, idx) => (idx > 0 && /^[a-z]{2,5}$/i.test(p) ? p.toUpperCase() : p))
        .join(" ");
}

/**
 * Mendeteksi objek jurusan yang cocok dari string nama kelas.
 */
export function detectJurusanFromKelas(kelasText, jurusans = []) {
    const clean = normalizeKelasText(kelasText);
    if (!clean || !Array.isArray(jurusans) || jurusans.length === 0) {
        return null;
    }

    const sorted = [...jurusans].sort(
        (a, b) =>
            String(b.kode_jurusan || "").length - String(a.kode_jurusan || "").length,
    );

    for (const j of sorted) {
        const kode = String(j.kode_jurusan || "").trim();
        if (!kode) continue;
        const escaped = kode.replace(/[.*+?^${}()|[\]\\]/g, "\\$&");
        const re = new RegExp(`(?:^|[^a-z0-9])${escaped}(?:$|[^a-z0-9])`, "i");
        if (re.test(clean)) {
            return j;
        }
    }

    const lower = clean.toLowerCase();
    for (const j of sorted) {
        const nama = String(j.nama_jurusan || "").trim().toLowerCase();
        if (nama && lower.includes(nama)) {
            return j;
        }
    }

    return null;
}

/**
 * Merangkai format kelas baku "[Tingkat] [KodeJurusan] [Rombel opsional]".
 */
export function formatKelasParts(tingkat, kodeJurusan, rombel = "") {
    const t = String(tingkat || "").trim().toUpperCase();
    const k = String(kodeJurusan || "").trim().toUpperCase();
    const r = String(rombel ?? "").trim();

    return [t, k, r].filter(Boolean).join(" ");
}

/**
 * Memecah string kelas ("XII RPL 1") ke bagian tingkat, jurusan, dan rombel.
 */
export function parseKelasParts(kelasText, jurusans = []) {
    const clean = normalizeKelasText(kelasText);
    const matchedJurusan = detectJurusanFromKelas(clean, jurusans);

    const tokens = clean.split(/\s+/).filter(Boolean);
    const gradeToken = ["X", "XI", "XII", "XIII"].includes(tokens[0]?.toUpperCase())
        ? tokens[0].toUpperCase()
        : "XII";

    let rombel = "";
    if (tokens.length >= 2) {
        const last = tokens[tokens.length - 1];
        if (/^\d+$/.test(last) || (matchedJurusan && last.length <= 2 && last.toUpperCase() !== String(matchedJurusan.kode_jurusan).toUpperCase())) {
            rombel = last;
        }
    }

    return {
        tingkat: gradeToken,
        jurusan: matchedJurusan,
        rombel,
    };
}

/**
 * Memvalidasi jam pulang > jam masuk bila keduanya diisi.
 */
export function isWorkHoursOrderValid(jamMasuk, jamPulang) {
    if (!jamMasuk || !jamPulang) return true;
    return String(jamPulang) > String(jamMasuk);
}
