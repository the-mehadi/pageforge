# Changelog

## [Unreleased]

### Added

- Theme builder: header/footer/single/archive/not_found templates with conditions, priority, active flag, theme editor mode, Theme panel, `PageContent` block, public archive route, custom 404 rendering, and cache invalidation.
- Dynamic data registry (`PageBuilder::dynamicData()`) and Loop block with built-in `pages` source.
- Popup builder: popup editor mode, Popups panel, triggers (page load, delay, scroll, exit intent, click), display conditions, public popup markup/CSS/JS with conditional script loading, and cache invalidation.
- End-to-end workflow test and legacy v1 rendering test.
- `doc/remaining-work.md` roadmap and README sections for theme builder, popups, and dynamic data.

## [1.0.0] - 2026-12-24

### Added

- Visual Puck-based drag-and-drop editor with draft, publish, unpublish, schedule, preview, autosave, conflict protection, and revision restore.
- Public rendering at `/pages/{slug}` with published/draft separation, caching, recursive nested containers/columns, and sanitized HTML rich text.
- Shared style system for all blocks: spacing, size, typography, colors, background, border, responsive tablet/mobile overrides, and advanced element ID, CSS class, z-index, and per-device visibility.
- Built-in blocks: Container, Columns, Heading, Text, Image, Button, Video, Divider, Icon, IconBox, Gallery, Accordion, Tabs, Testimonial, Pricing Table, Slider, Form, Spacer.
- Media library: validated uploads, search, alt text editing, delete, and a media picker for image fields.
- Form block with server-side validation, honeypot spam protection, rate limiting, submission storage (`pb_form_submissions`), optional email notifications, and uncached form pages for CSRF/error/old-input support.
- Design system settings (global colors and base font) exposed as CSS variables.
- Templates: page save/apply/delete, JSON export/import, and starter templates.
- SEO settings per page: SEO title, meta description, social image with Open Graph and Twitter card tags.
- Developer extension API: PHP `Widget` classes, Blade rendering, server-side preview, `PageBuilder::widget()`, and `PageSaved` / `PagePublished` / `PageUnpublished` events.
- Documentation for custom widgets, expanded README, and GitHub Actions CI matrix for PHP 8.2–8.4.
