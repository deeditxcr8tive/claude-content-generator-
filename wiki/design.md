# UI/UX Design

## Layout

Two-column layout (`.ccg-layout`) inside a `.ccg-wrap` container:

- **Left column** (`.ccg-form-card`) — Article Settings form
- **Right column** (`.ccg-preview-panel`) — Status, SEO Preview, Article Preview, Publish button

On narrow viewports the columns stack vertically.

## Colour System

Follows WordPress admin colour conventions with minimal custom overrides.

| Role | Usage |
|------|-------|
| `#111` / dark | Primary buttons, spinner |
| `#e53e3e` | Error state (spinner, status text) |
| `.ccg-notice.success` | Green — settings saved confirmation |
| `.ccg-notice.warning` | Amber — missing API key warning |

## Component Breakdown

### Form Fields (`.ccg-field`)
Label above input. Required fields marked with `.req` span (`*`). Optional fields marked with `.ccg-opt` span.

### Status Box (`#ccg-status-box`)
Hidden by default. Shows a CSS spinner + status message. Three states:
- **Spinning** — generation in progress
- **Error** (`✗ message`) — spinner turns red, no animation
- **Hidden** — cleared after success

### SEO Preview Card (`#ccg-seo-card`)
SERP-style preview with:
- URL breadcrumb (`prev-slug`)
- Blue clickable title (`prev-title`)
- Grey description snippet (`prev-desc`)
- Meta grid: Focus Keyphrase, Slug, Synonyms (`.ccg-tag` pills), Excerpt

### Article Preview Card (`#ccg-content-card`)
Raw HTML from Claude injected via `.html()` into `#prev-content`. Styled via `.ccg-article-preview` — inherits basic WordPress-like typography.

### Publish Card (`#ccg-publish-card`)
Single button. On success:
- Button text changes to `✓ Published!`
- Post links appear below: `Edit Post · View Post` (or `Saved as draft/pending`)

## Interaction Flow

1. User fills topic + keyword (minimum required)
2. Clicks **Generate Article** → button disables, status box appears with spinner
3. On success: SEO Preview, Article Preview, and Publish card appear
4. User reviews output, then clicks **Publish to WordPress**
5. Post is created; edit/view links appear inline

## Admin Notices

- Missing API key → warning notice at top of generator page with link to Settings
- Settings saved → success notice inline in the settings form
