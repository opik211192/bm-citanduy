// Titik masuk WebGIS (halaman Home).
//
// Struktur folder:
//   core/    -> peta, basemap, simbol titik, template popup, registry, utilitas
//   layers/  -> satu file per jenis data (aset, airbaku, das, sungai, irigasi, bencana,
//               tambahan = layer GeoJSON umum dari config/webgis.php -> layer_tambahan)
//   ui/      -> komponen antarmuka (panel layer, pencarian, toolbar, status bar, detail)
//
// Konfigurasi (URL API, path GeoJSON, warna) dikirim dari Blade lewat window.WEBGIS,
// sumbernya config/webgis.php.
import { createMap } from "./core/map.js";
import { initAirBakuLayer } from "./layers/airbaku.js";
import { initAsetLayer } from "./layers/aset.js";
import { initBencanaLayer } from "./layers/bencana.js";
import { initDasLayer } from "./layers/das.js";
import { initIrigasiLayer } from "./layers/irigasi.js";
import { initSungaiLayer } from "./layers/sungai.js";
import { initTambahanLayer } from "./layers/tambahan.js";
import { initDetailPanel } from "./ui/detail-panel.js";
import { initLayerPanel } from "./ui/layer-panel.js";
import { initSearch } from "./ui/search.js";
import { initStatusbar } from "./ui/statusbar.js";
import { initToolbar } from "./ui/toolbar.js";

const config = window.WEBGIS;

createMap(config);

initDasLayer(config);
initSungaiLayer(config);
initAsetLayer(config);
initAirBakuLayer(config);
initIrigasiLayer(config);
initBencanaLayer(config);
initTambahanLayer(config);

initLayerPanel();
initSearch();
initToolbar(config);
initStatusbar();
initDetailPanel(config);
