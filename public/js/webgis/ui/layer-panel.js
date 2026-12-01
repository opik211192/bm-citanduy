// Panel layer kiri: checkbox -> registry.setLayerVisible.
//
// Markup yang dibaca (lihat resources/views/webgis/partials/layer-panel.blade.php):
//   <input type="checkbox" data-layer="aset" data-value="Embung">    -> satu layer
//   <input type="checkbox" data-group-toggle="aset">                  -> pilih semua di grup
//   <section data-group="aset"> ... </section>                         -> pembungkus grup
import { setLayerVisible } from "../core/registry.js";
import { toast } from "../core/utils.js";

export function initLayerPanel() {
    const panel = document.getElementById("layer-panel");
    const layerInputs = () => panel.querySelectorAll("input[data-layer]");

    async function apply(input) {
        const { layer, value } = input.dataset;
        const row = input.closest(".lp-item");
        row?.classList.add("is-busy");
        try {
            await setLayerVisible(layer, value, input.checked);
            // user mematikan checkbox saat data masih dimuat -> sembunyikan lagi
            if (!input.checked) await setLayerVisible(layer, value, false);
        } catch (err) {
            console.error(err);
            input.checked = false;
            toast(`Gagal memuat layer: ${value ?? layer}`, "error");
        } finally {
            row?.classList.remove("is-busy");
            syncAllGroups();
            updateActiveCount();
        }
    }

    // perbarui status centang/strip semua checkbox "pilih semua" (termasuk grup bertingkat)
    function syncAllGroups() {
        panel.querySelectorAll("[data-group-toggle]").forEach((toggle) => {
            const group = panel.querySelector(`[data-group="${toggle.dataset.groupToggle}"]`);
            const items = [...group.querySelectorAll("input[data-layer]")];
            const on = items.filter((i) => i.checked).length;
            toggle.checked = on > 0 && on === items.length;
            toggle.indeterminate = on > 0 && on < items.length;
        });
    }

    function updateActiveCount() {
        const n = [...layerInputs()].filter((i) => i.checked).length;
        document.getElementById("active-layer-count").textContent = n ? `${n} aktif` : "";
        document.getElementById("clear-layers").hidden = n === 0;
    }

    panel.addEventListener("change", (e) => {
        const input = e.target;
        if (input.matches("input[data-layer]")) {
            apply(input);
        } else if (input.matches("[data-group-toggle]")) {
            const group = panel.querySelector(`[data-group="${input.dataset.groupToggle}"]`);
            group.querySelectorAll("input[data-layer]").forEach((i) => {
                if (i.checked !== input.checked) {
                    i.checked = input.checked;
                    apply(i);
                }
            });
            syncAllGroups();
        }
    });

    // buka/tutup grup
    panel.addEventListener("click", (e) => {
        const head = e.target.closest("[data-collapse]");
        if (!head || e.target.closest("input, label")) return;
        head.closest("[data-group], .lp-sub").classList.toggle("is-collapsed");
    });

    document.getElementById("clear-layers").addEventListener("click", () => {
        layerInputs().forEach((i) => {
            if (i.checked) {
                i.checked = false;
                apply(i);
            }
        });
    });

    // tampil/sembunyi panel
    const toggleBtn = document.getElementById("toggle-layer-panel");
    const setOpen = (open) => {
        document.body.classList.toggle("panel-closed", !open);
        toggleBtn.setAttribute("aria-expanded", String(open));
    };
    toggleBtn.addEventListener("click", () => setOpen(document.body.classList.contains("panel-closed")));
    document.getElementById("close-layer-panel").addEventListener("click", () => setOpen(false));
    document.getElementById("panel-backdrop").addEventListener("click", () => setOpen(false));

    // di layar kecil panel tertutup saat awal
    if (window.matchMedia("(max-width: 768px)").matches) setOpen(false);

    updateActiveCount();
}
