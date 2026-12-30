# Vendored Frontend Assets - Repire

This directory is a clean, offline vendored install of the AdminLTE 4 UI stack (vendor-only).
Do not edit files here; Repire-owned assets live at `public/assets/css/theme.css`, `public/assets/css/repire.css`, and `public/assets/js/repire.js`.

| Package | Pinned version | Source | Files |
| :--- | :--- | :--- | :--- |
| AdminLTE | `4.10.5` | npm `admin-lte@4.10.5` | `css/adminlte.min.css` (+ `.map`), `js/adminlte.min.js` (+ `.map`) |
| Bootstrap | `5.3.9` | npm `bootstrap@5.3.9` | `js/bootstrap.bundle.min.js` (+ `.map`) |
| Bootstrap Icons | `1.13.2` | npm `bootstrap-icons@1.13.2` | `icons/bootstrap-icons.min.css`, `icons/fonts/bootstrap-icons.woff{,2}` |
| Tabulator | `6.3.1` | jsDelivr/npm `tabulator-tables@6.3.1` | `plugins/tabulator/tabulator.min.js`, `plugins/tabulator/tabulator.min.css`, `plugins/tabulator/tabulator_bootstrap5.min.css` |

Notes:
- `adminlte.min.css` already bundles Bootstrap CSS; do not add a separate `bootstrap.min.css`.
- Bootstrap JavaScript is not bundled by AdminLTE JS, so `js/bootstrap.bundle.min.js` is loaded separately.
- Tabulator is used for project list/index DataTables (progressive enhancement over server-rendered tables).
- License texts are preserved under `licenses/`.
- Repire-owned CSS/JS are intentionally NOT stored here; see `public/assets/css/` and `public/assets/js/`.
