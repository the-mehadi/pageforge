# PageForge — Remaining Work / Roadmap

Last updated: 2026-12-24

## Status overview

Most of the full guideline is now implemented. Remaining items are marked below.

### 1. Public rendering — Done
- [x] Blade view for every block + recursive renderer for Container/Columns/Loop
- [x] Server-side validation/sanitization for URLs, colors, video IDs, rich text
- [x] Published content separated from drafts (`published_data`)
- [x] HTML/CSS caching, invalidated on publish/unpublish/design/theme/popup changes

### 2. Style system — Done
- [x] Shared spacing, size, typography, color, background, border groups on every block
- [x] Advanced: element ID, CSS class, z-index, hide per device
- [x] Content / style / advanced kept separate in data
- [x] Desktop + tablet/mobile responsive fallback
- [x] Values stored with units; stable element IDs; parity between editor and public CSS
- [x] Old pages without style data still render

### 3. Editor experience — Done
- [x] Puck editor with Content/Style/Advanced fields, undo/redo, outline, viewport preview
- [x] Inline rich text editing (Puck richtext) with server sanitization
- [x] Autosave, unsaved warning, preview link
- [x] Draft, publish, unpublish, schedule
- [x] Revisions list + restore
- [x] Conflict protection (`expected_updated_at` → 409)

### 4. Design system — Done
- [x] Global colors and base font (`--pb-color-*`, `--pb-font-base`)
- [x] Page templates save/apply/delete, export/import JSON, starter templates
- [x] Columns 2/3/4 preset block
- [x] Save container/whole page as template

### 5. Media & widgets — Done
- [x] Media library: upload validation (type/size), search, alt text, delete, media picker in Image/Gallery/Slider/Testimonial/SEO
- [x] Blocks: Divider, Icon, IconBox, Gallery, Accordion, Tabs, Testimonial, Pricing Table, Slider, Columns, Form
- [x] Form: validation, honeypot, rate limit, submissions storage, email notifications

### 6. Developer extension — Done
- [x] PHP `Widget` class + Blade view custom widgets
- [x] Server-generated preview endpoint for editor canvas
- [x] `PageSaved`, `PagePublished`, `PageUnpublished` events
- [x] Custom widget documentation (`doc/custom-widgets.md`)
- [x] Dynamic data registry (`PageBuilder::dynamicData()`) + Loop block
- [x] Home: `doc/custom-widgets.md`, this roadmap in `doc/remaining-work.md`

### 7. Theme builder — Done
- [x] Header and footer templates
- [x] Single, archive, 404 templates
- [x] Display conditions (all/any; rule types: all, exact page slug, prefix) + priority resolution
- [x] Single templates include `PageContent`; archive uses `Loop`
- [x] Public archive route `GET /pages` and custom 404 rendering
- [x] Theme editor mode (`?theme=ID`) + Theme builder panel
- [x] Dynamic data registry + Loop widget

### 8. Popup builder — Done
- [x] Popup editor mode (`?popup=ID`) + Popups panel
- [x] Triggers: page load, delay, scroll %, exit intent, click selector
- [x] Display conditions + priority + active flag
- [x] Public popup markup, CSS, and conditional `pagebuilder-popups.js` (only loaded when popups exist)
- [x] Cache invalidation on popup save/delete

### 9. Performance, security, accessibility — Mostly done
- [x] Used assets only (public CSS; popups JS only with popups; editor route separate)
- [x] Lazy image/video loading
- [x] Separate edit/publish permissions
- [x] Form CSRF, honeypot, rate limiting
- [x] Focus-visible styles, `.pb-sr-only`, labeled form fields, accessible details/radio tabs
- [x] SEO: title, meta description, social image + OG/Twitter tags done
- [ ] Manual accessibility audit (screen reader / contrast pass) on real content — recommended before release
- [ ] Custom HTML/CSS widget role restriction (only relevant if a raw HTML widget is added later)

### 10. Release — Mostly done
- [x] CI matrix for PHP 8.2/8.3/8.4 (`.github/workflows/tests.yml`)
- [x] End-to-end API flow test (create → save → publish → render → unpublish)
- [x] Legacy v1 page data rendering test (upgrade compatibility)
- [x] Install guide, custom widget guide, changelog, README
- [x] License review noted (MIT package; verify dependency licenses at release time)
- [ ] Publish to Packagist (`pageforge/laravel-page-builder`) — needs your Packagist account
- [ ] Real-browser QA sign-off before tagging (headless verification done; manual pass recommended)

### Not in v1 scope (deferred)
- [ ] E-commerce blocks: Product List/Card, Price, Add to Cart, Product Details, cart hooks — intended for v2+
- [ ] Additional future widgets / advanced popup analytics if needed
