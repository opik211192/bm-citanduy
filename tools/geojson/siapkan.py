"""
Siapkan file GeoJSON mentah (export QGIS / Mini GIS) untuk peta SIGI Citanduy.

Yang dilakukan per file:
  - konversi koordinat UTM zona 49S (EPSG:32749) -> WGS84 lat/lng bila perlu
  - (opsional) sederhanakan garis/poligon (Douglas-Peucker) agar file ringan
  - bulatkan koordinat ke 6 desimal (~10 cm) -> ukuran file jauh lebih kecil
  - buang atribut yang tidak dipakai popup, ganti nama atribut bila perlu
  - hapus fitur tanpa geometri

Pemakaian (dari folder proyek):
    python tools/geojson/siapkan.py "C:/path/ke/folder/JSON"

Daftar file & pengaturannya ada di DAFTAR di bawah. Hanya butuh Python 3 standar.
"""
import json
import math
import os
import sys

PROYEK = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
TUJUAN = os.path.join(PROYEK, "public", "geojson")

# sumber -> tujuan (relatif ke public/geojson), atribut yang disimpan, toleransi penyederhanaan (derajat)
DAFTAR = [
    # ---- DAS
    {"sumber": "Batas DAS", "tujuan": "das/batas_das.geojson", "atribut": ["DAS", "Luas_HA"], "toleransi": 0.00003},
    {"sumber": "WS Citanduy", "tujuan": "das/ws_citanduy.geojson", "atribut": ["DAS", "HECTARES"], "toleransi": 0.00003},
    # ---- Administrasi
    {"sumber": "Batas Desa", "tujuan": "administrasi/batas_desa.geojson",
     "atribut": ["WADMKD", "WADMKC", "WADMKK", "WADMPR", "LUASWH", "KDEPUM"], "toleransi": 0.00008},
    # ---- Hidrologi
    {"sumber": "Pos Curah Hujan", "tujuan": "hidrologi/pos_curah_hujan.geojson", "atribut": ["Pos", "Jenis", "z"]},
    {"sumber": "Pos Duga Air", "tujuan": "hidrologi/pos_duga_air.geojson", "atribut": ["Pos", "Jenis", "z"]},
    {"sumber": "Polygon Thiessen", "tujuan": "hidrologi/polygon_thiessen.geojson",
     "atribut": ["Name", "Nomor_Regi", "Vendor_Ala"], "toleransi": 0.00003},
    # ---- Irigasi baru (DI Bantarheulang, Lakbok Utara, Manganti)
    {"sumber": "Area Sawah Bantarheulang", "tujuan": "irigasi/bantarheulang/area.geojson", "atribut": "AREA", "toleransi": 0.00002},
    {"sumber": "Bangunan Bantarheulang", "tujuan": "irigasi/bantarheulang/bangunan.geojson", "atribut": "BANGUNAN"},
    {"sumber": "Jaringan Bantarheulang", "tujuan": "irigasi/bantarheulang/jaringan.geojson", "atribut": "JARINGAN", "toleransi": 0.000005},
    {"sumber": "Area Sawah lakbok Utara", "tujuan": "irigasi/lakbok-utara/area.geojson", "atribut": "AREA", "toleransi": 0.00002},
    {"sumber": "Bangunan Lakut", "tujuan": "irigasi/lakbok-utara/bangunan.geojson", "atribut": "BANGUNAN"},
    {"sumber": "Jaringan Lakbok Utara", "tujuan": "irigasi/lakbok-utara/jaringan.geojson", "atribut": "JARINGAN", "toleransi": 0.000005},
    {"sumber": "Area Sawah Manganti", "tujuan": "irigasi/manganti/area.geojson", "atribut": "AREA", "toleransi": 0.00002},
    {"sumber": "Bangunan Manganti", "tujuan": "irigasi/manganti/bangunan.geojson", "atribut": "BANGUNAN"},
    {"sumber": "Jaringan Manganti", "tujuan": "irigasi/manganti/jaringan.geojson", "atribut": "JARINGAN", "toleransi": 0.000005},
    # ---- Pengendali banjir & sedimen
    {"sumber": "Tanggul", "tujuan": "pengendali-banjir/tanggul.geojson", "atribut": ["Name", "Desa", "Length", "kd_barang", "nup"]},
    {"sumber": "Klep", "tujuan": "pengendali-banjir/klep.geojson",
     "atribut": ["Nama Sunga", "Nomenklatu", "Jenis Bang", "Tipe Bangu", "Desa", "Kecamatan", "Kabupaten", "Material", "Kode_BMN"]},
    {"sumber": "Krib", "tujuan": "pengendali-banjir/krib.geojson",
     "atribut": ["Nomenklatu", "Nama Sunga", "Tipe Bangu", "Desa", "Kecamatan", "Kabupaten", "Panjang Kr"]},
    {"sumber": "Leuwikeris", "tujuan": "pengendali-banjir/leuwikeris.geojson", "atribut": [], "toleransi": 0.00001},
    # ---- Sumber air
    {"sumber": "Situ", "tujuan": "sumber-air/situ.geojson", "atribut": ["Nama Aset", "Volume Tampungan m3"]},
]

# atribut standar layer irigasi (sama dengan yang dipakai popup di layers/irigasi.js)
ATRIBUT_IRIGASI = {
    "AREA": ["Nm_Inf", "Jenis_DI", "L_Baku", "Luas", "Kewenangan", "Provinsi", "Status", "Thn_Dat"],
    "BANGUNAN": ["NAMA", "NOMENKLATU", "K_BANGUNAN", "URUT", "JENIS", "KONDISI", "FUNGSI", "ROTASI", "TAHUN"],
    "JARINGAN": ["NAMA", "NOMENKLATU", "K_SALURAN", "URUT", "Q", "A", "length", "KONDISI", "FUNGSI", "TAHUN"],
}
GANTI_NAMA = {"Length": "length"}  # jaringan: samakan nama atribut panjang saluran


# ---------------------------------------------------------------- UTM 49S -> WGS84
def utm49s_ke_lnglat(x, y):
    """Konversi UTM zona 49 selatan (WGS84) ke [lng, lat]. Rumus Snyder (USGS PP 1395)."""
    a, f, k0 = 6378137.0, 1 / 298.257223563, 0.9996
    e2 = f * (2 - f)
    ep2 = e2 / (1 - e2)
    x -= 500000.0
    y -= 10000000.0  # belahan bumi selatan
    lon0 = math.radians(49 * 6 - 183)

    m = y / k0
    mu = m / (a * (1 - e2 / 4 - 3 * e2 ** 2 / 64 - 5 * e2 ** 3 / 256))
    e1 = (1 - math.sqrt(1 - e2)) / (1 + math.sqrt(1 - e2))
    phi1 = (mu + (3 * e1 / 2 - 27 * e1 ** 3 / 32) * math.sin(2 * mu)
            + (21 * e1 ** 2 / 16 - 55 * e1 ** 4 / 32) * math.sin(4 * mu)
            + (151 * e1 ** 3 / 96) * math.sin(6 * mu)
            + (1097 * e1 ** 4 / 512) * math.sin(8 * mu))

    s, c, t = math.sin(phi1), math.cos(phi1), math.tan(phi1)
    n1 = a / math.sqrt(1 - e2 * s * s)
    t1 = t * t
    c1 = ep2 * c * c
    r1 = a * (1 - e2) / (1 - e2 * s * s) ** 1.5
    d = x / (n1 * k0)

    lat = phi1 - (n1 * t / r1) * (d * d / 2 - (5 + 3 * t1 + 10 * c1 - 4 * c1 * c1 - 9 * ep2) * d ** 4 / 24
                                  + (61 + 90 * t1 + 298 * c1 + 45 * t1 * t1 - 252 * ep2 - 3 * c1 * c1) * d ** 6 / 720)
    lon = lon0 + (d - (1 + 2 * t1 + c1) * d ** 3 / 6
                  + (5 - 2 * c1 + 28 * t1 - 3 * c1 * c1 + 8 * ep2 + 24 * t1 * t1) * d ** 5 / 120) / c
    return [math.degrees(lon), math.degrees(lat)]


# ---------------------------------------------------------------- penyederhanaan
def _jarak_ke_garis(p, a, b):
    if a == b:
        return math.hypot(p[0] - a[0], p[1] - a[1])
    dx, dy = b[0] - a[0], b[1] - a[1]
    t = max(0, min(1, ((p[0] - a[0]) * dx + (p[1] - a[1]) * dy) / (dx * dx + dy * dy)))
    return math.hypot(p[0] - (a[0] + t * dx), p[1] - (a[1] + t * dy))


def sederhanakan(titik, tol, minimal):
    """Douglas-Peucker (iteratif). minimal: jumlah titik minimum (4 untuk ring poligon)."""
    if tol <= 0 or len(titik) <= minimal:
        return titik
    simpan = [False] * len(titik)
    simpan[0] = simpan[-1] = True
    tumpukan = [(0, len(titik) - 1)]
    while tumpukan:
        i, j = tumpukan.pop()
        maks, idx = 0, None
        for k in range(i + 1, j):
            dk = _jarak_ke_garis(titik[k], titik[i], titik[j])
            if dk > maks:
                maks, idx = dk, k
        if idx is not None and maks > tol:
            simpan[idx] = True
            tumpukan += [(i, idx), (idx, j)]
    hasil = [p for p, s in zip(titik, simpan) if s]
    return hasil if len(hasil) >= minimal else titik


# ---------------------------------------------------------------- olah geometri
def olah_geom(g, utm, tol):
    def pt(c):
        c = utm49s_ke_lnglat(c[0], c[1]) if utm else c[:2]
        return [round(c[0], 6), round(c[1], 6)]

    def garis(cs, minimal):
        return sederhanakan([pt(c) for c in cs], tol, minimal)

    t, cs = g["type"], g["coordinates"]
    if t == "Point":
        return {"type": t, "coordinates": pt(cs)}
    if t == "MultiPoint":
        return {"type": t, "coordinates": [pt(c) for c in cs]}
    if t == "LineString":
        return {"type": t, "coordinates": garis(cs, 2)}
    if t == "MultiLineString":
        return {"type": t, "coordinates": [garis(l, 2) for l in cs]}
    if t == "Polygon":
        return {"type": t, "coordinates": [garis(r, 4) for r in cs]}
    if t == "MultiPolygon":
        return {"type": t, "coordinates": [[garis(r, 4) for r in poly] for poly in cs]}
    raise ValueError(f"geometri tidak dikenal: {t}")


def _ada_koordinat(c):
    """True bila struktur koordinat berisi minimal satu titik [x, y]."""
    if not isinstance(c, list) or not c:
        return False
    if isinstance(c[0], (int, float)):
        return True
    return any(_ada_koordinat(x) for x in c)


def bersihkan_nilai(v):
    if isinstance(v, float) and v.is_integer():
        return int(v)
    if isinstance(v, float):
        return round(v, 4)
    if isinstance(v, str):
        v = v.strip()
        return v or None
    return v


def proses(folder, item):
    src = os.path.join(folder, item["sumber"] + ".geojson")
    data = json.load(open(src, encoding="utf-8"))
    crs = ((data.get("crs") or {}).get("properties") or {}).get("name", "")
    utm = "32749" in crs
    atribut = item["atribut"]
    if isinstance(atribut, str):
        atribut = ATRIBUT_IRIGASI[atribut]
    tol = item.get("toleransi", 0)

    fitur = []
    for f in data["features"]:
        if not f.get("geometry"):
            continue
        p = {GANTI_NAMA.get(k, k): v for k, v in (f.get("properties") or {}).items()}
        p = {k: bersihkan_nilai(p.get(k)) for k in atribut if bersihkan_nilai(p.get(k)) is not None}
        geom = olah_geom(f["geometry"], utm, tol)
        if not _ada_koordinat(geom["coordinates"]):
            continue  # geometri kosong (mis. MultiLineString tanpa titik) -> buang
        fitur.append({"type": "Feature", "properties": p, "geometry": geom})

    out = os.path.join(TUJUAN, item["tujuan"])
    os.makedirs(os.path.dirname(out), exist_ok=True)
    with open(out, "w", encoding="utf-8") as fh:
        json.dump({"type": "FeatureCollection", "features": fitur}, fh, ensure_ascii=False, separators=(",", ":"))

    print(f"{item['sumber']:28s} -> {item['tujuan']:44s} {len(fitur):5d} fitur  "
          f"{os.path.getsize(src) / 1024:8.0f} KB -> {os.path.getsize(out) / 1024:7.0f} KB  {'(UTM->lat/lng)' if utm else ''}")


if __name__ == "__main__":
    if len(sys.argv) < 2:
        sys.exit(__doc__)
    folder = sys.argv[1]
    hanya = sys.argv[2:]  # opsional: nama sumber tertentu saja
    for item in DAFTAR:
        if not hanya or item["sumber"] in hanya:
            proses(folder, item)
