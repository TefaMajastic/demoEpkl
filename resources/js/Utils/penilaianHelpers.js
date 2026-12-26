/**
 * Helper murni perhitungan rata-rata rubrik 9 indikator Laporan & Presentasi
 * serta total nilai terbobot PKL (50% Sikap, 20% Teknis, 10% Ket. Baru, 20% Laporan).
 */
export function computeRubricAverage(rubric = {}) {
    const laporanKeys = ["bab1", "bab2", "bab3", "bab4", "format"];
    const presentasiKeys = ["penyajian", "bahasa", "tanyaJawab"];

    const avgFor = (keys) => {
        const vals = keys
            .map((k) => rubric[k])
            .filter((v) => v !== null && v !== undefined && v !== "");
        if (vals.length === 0) return null;
        return Math.round(
            vals.reduce((acc, v) => acc + Number(v), 0) / vals.length,
        );
    };

    const hasAnalisisField = Object.prototype.hasOwnProperty.call(
        rubric,
        "analisisUsaha",
    );
    const requiredKeys = hasAnalisisField
        ? ["analisisUsaha", ...laporanKeys, ...presentasiKeys]
        : [...laporanKeys, ...presentasiKeys];

    const allFilled = requiredKeys.every(
        (k) =>
            rubric[k] !== null &&
            rubric[k] !== undefined &&
            rubric[k] !== "",
    );

    const laporanAvg = avgFor(laporanKeys);
    const presentasiAvg = avgFor(presentasiKeys);
    let overallAverage = null;
    if (allFilled && laporanAvg !== null && presentasiAvg !== null) {
        overallAverage = hasAnalisisField
            ? Math.round(
                  (Number(rubric.analisisUsaha) + laporanAvg + presentasiAvg) /
                      3,
              )
            : Math.round((laporanAvg + presentasiAvg) / 2);
    }

    return {
        laporanAvg,
        presentasiAvg,
        overallAverage,
    };
}

export function computeWeightedTotal(item) {
    const components = [
        { val: item?.sikapDudi, w: 0.5 },
        { val: item?.teknisDudi, w: 0.2 },
        { val: item?.keterampilanBaruDudi, w: 0.1 },
        { val: item?.laporanPresentasi, w: 0.2 },
    ];
    if (
        components.some(
            (c) => c.val === null || c.val === undefined || c.val === "",
        )
    ) {
        return null;
    }
    const total = components.reduce((acc, c) => acc + Number(c.val) * c.w, 0);
    return Math.round(total);
}
