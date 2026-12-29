# Modular Builder

A professional visual page builder for WordPress — an open-source alternative
focused on a design-system-first workflow: reusable classes, design tokens
(variables), and clean, lightweight frontend output with per-page generated CSS.

> Status: early alpha (0.1.0), actively developed. Expect breaking changes.

## Why

Most page builders lock styling inside each widget. Modular Builder takes the
opposite approach:

- **Design-system first** — global colors, typography and spacing tokens emitted
  as CSS custom properties; reusable classes referencing those tokens.
- **True WYSIWYG** — the editor renders the actual frontend output in an iframe,
  so what you edit is what visitors get.
- **Clean output** — per-page generated CSS, no jQuery dependency on the frontend.
- **Reliability** — autosave, revisions and failed-save recovery as core features.
- **Manifest-driven widgets** — widget definitions shared between PHP and the editor.

## Requirements

- WordPress 6.6+
- PHP 8.0+

## Installation

1. Download this repository as a ZIP (or clone it into `wp-content/plugins/`).
2. In WordPress admin, go to **Plugins → Add New → Upload Plugin** and upload the ZIP.
3. Activate **Modular Builder**.

## Roadmap

- MVP: editor + core widgets (container, heading, text, image, button, icon,
  icon list, divider, spacer, video, HTML, menu), responsive controls,
  tokens/classes, save/publish, revisions, template import/export.
- 1.0: more widgets (forms, tabs, accordion, gallery, slider), dynamic tags,
  components, template library, accessibility pass.

## Contributing

Issues and pull requests are welcome. Please open an issue before large changes
so we can discuss the approach.

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).
