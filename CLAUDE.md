# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Wiki

Whenever changes are made to this project — including prompt logic, category behaviour, UI, settings, or plugin features — update the relevant file in `wiki/` or create a new one there. Keep `wiki/` as the source of truth for anything beyond what is derivable from reading the code directly.

## Build

To package the plugin for WordPress installation:

```bash
./zip-plugin.sh
```

This produces `claude-content-generator.zip` in the project root. Upload this via WordPress Admin > Plugins > Add New > Upload Plugin.

There is no npm/build step — all assets are plain CSS and JS, edited directly.

## Plugin Architecture

This is a single-file WordPress plugin (`claude-content-generator.php`) structured around top-level functions (no class wrapper):

- `ccg_activate` — registers default options on activation
- `ccg_register_yoast_meta` — exposes Yoast meta fields to the REST API
- `ccg_admin_menu` — registers the main menu + Settings submenu
- `ccg_enqueue_scripts` — loads `assets/style.css` and `assets/script.js` on admin pages
- `ccg_generator_page` — renders the Generate Article UI
- `ccg_settings_page` — renders the Settings UI
- `ccg_ajax_generate` — AJAX handler: builds prompt, calls Claude API, returns JSON
- `ccg_ajax_publish` — AJAX handler: creates WordPress post, sets Yoast meta

All generation is done server-side via `wp_remote_post` to the Anthropic API. The JS (`assets/script.js`) handles UI state and AJAX calls using jQuery.

## Prompt Logic

See [`wiki/prompt-logic.md`](wiki/prompt-logic.md) for full details on how the Claude prompt is constructed, category-aware tone behaviour, and the expected JSON response shape.

## UI/UX Design

See [`wiki/design.md`](wiki/design.md) for the design reference — layout, colour usage, and component behaviour.

## Settings

Three options stored via WordPress options API:
- `ccg_api_key` — Anthropic API key
- `ccg_default_status` — default post status (draft / publish / pending)
- `ccg_default_language` — default language for generation
