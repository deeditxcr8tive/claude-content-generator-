# Prompt Logic

All generation happens server-side in `ccg_ajax_generate()`. No streaming — a single `wp_remote_post` call to `https://api.anthropic.com/v1/messages`.

## Model

`claude-sonnet-4-20250514` with `max_tokens: 4000`.

## Inputs Collected from the Form

| Field | Source | Notes |
|-------|--------|-------|
| `topic` | Text input | Required |
| `keyword` | Text input | Required — used as Yoast focus keyphrase |
| `wordcount` | Select | 600 / 1000 / 1500 / 2000 |
| `language` | Select | English / Bahasa Malaysia / Bahasa Indonesia |
| `tone` | Select | See tone options below |
| `category` | Select | WordPress category ID — resolved to name server-side |
| `notes` | Textarea | Optional, appended to prompt |

## Tone Options

| Value sent | Label shown |
|-----------|-------------|
| `professional and informative` | Professional & Informative |
| `conversational and friendly` | Conversational & Friendly |
| `academic and formal` | Academic & Formal |
| `persuasive and compelling` | Persuasive & Compelling |

## Category-Aware Tone (v1.1.0 / enhanced v1.2.0)

When a category is selected, the category **name** (not ID) is resolved server-side via `get_term()` and injected into the prompt as a `Category:` line.

Claude is instructed to adapt writing style based on the category name:

- `Academic` / `Akademik` → formal and precise
- `Tips` / `Tutorial` → practical and conversational
- `News` / `Berita` → neutral and factual
- `Review` → evaluative and balanced

### v1.2.0 — JS Auto-Tone

Since v1.2.0, the **Tone dropdown auto-updates** in the browser when the user selects a category. Mapping is done client-side by keyword-matching the category name (case-insensitive):

| Category keyword(s) | Auto-set tone |
|---|---|
| `akademik`, `academic`, `thesis`, `tesis`, `research`, `kajian`, `ilmiah`, `scholarly` | Academic & Formal |
| `tips`, `tutorial`, `guide`, `panduan`, `cara`, `how-to`, `howto`, `diy` | Conversational & Friendly |
| `news`, `berita`, `update`, `terkini`, `semasa`, `latest` | Professional & Informative |
| `review`, `ulasan`, `comparison`, `perbandingan`, `vs` | Persuasive & Compelling |

A yellow hint — *"Auto-set from category — you can still change this."* — appears below the Tone dropdown when auto-mapping fires. The user can manually override the tone at any time before generating.

The explicit `tone` field still applies — category provides additional context rather than overriding tone. If both are present, Claude weighs them together.

## Prompt Structure

```
You are an expert SEO content writer. Write a complete, SEO-optimised blog article based on the following details:

Topic: {topic}
Target focus keyphrase: {keyword}
Language: {language}
Approximate word count: {wordcount} words
Writing tone: {tone}
Category: {category_name}        ← only if category selected
Additional notes: {notes}        ← only if notes provided

Requirements:
- Use the focus keyphrase naturally in the title, first paragraph, at least one H2, and throughout the content
- Write well-structured HTML content using <h2>, <h3>, <p>, <ul>, <li> tags only
- Include a compelling introduction and a clear conclusion
- Meta description must be 140-160 characters
- Excerpt must be 2-3 sentences, max 55 words
- Slug must be URL-friendly (lowercase, hyphens only, max 60 chars)
- Provide 3-5 keyphrase synonyms/related terms for Yoast SEO
- Adapt writing style to suit the category name if provided

Return ONLY valid JSON (no markdown, no backticks):
{
  "title": "...",
  "slug": "...",
  "content": "<h2>...</h2><p>...</p>",
  "excerpt": "...",
  "focus_keyphrase": "...",
  "meta_description": "...",
  "synonyms": ["...", "...", "..."]
}
```

## Response Parsing

- Markdown fences (`` ```json `` / `` ``` ``) are stripped via regex before `json_decode`
- If `title` or `content` keys are missing, an error is returned with the first 500 chars of raw response for debugging
