# Changelog

## [1.0.0] — 2026-06-26

### Added
- Hide product categories from shop loop, category widgets and `get_terms()`
- Frontend-only: admin, REST API, AJAX and direct category URLs unaffected
- Option to include/exclude subcategories of hidden categories
- Public API: `ymk_hidden_cats_get_slugs()` and `ymk_hidden_cats_include_children()`
- Compatibility fallback: reads `ymk_extra_hidden_cats` from ymk-woo-extra when own config is empty
- Settings page with category checkboxes (Settings → YMK Hidden Cats)
- License panel integrated in ymk-licenses hub
- Updater via ymk-github-updater when available, standalone fallback
