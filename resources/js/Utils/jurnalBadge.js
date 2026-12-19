export function getBadgeProps(row = {}) {
    const rawStatus = String(row.status ?? row.status_jurnal ?? "")
        .trim()
        .toLowerCase();

    const normalized = rawStatus
        .normalize("NFD")
        .replace(/[\u0300-\u036f]/g, "")
        .replace(/[_-]+/g, " ");

    if (["rejected", "ditolak", "perlu revisi"].includes(normalized)) {
        return { status: "rejected", label: "Perlu Revisi" };
    }

    if (["approved", "disetujui", "verified", "terverifikasi", "diverifikasi"].includes(normalized)) {
        return { status: "approved", label: "Terverifikasi" };
    }

    return { status: "pending", label: "Menunggu Paraf DUDI" };
}
