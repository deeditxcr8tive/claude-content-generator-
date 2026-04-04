# Claude Content Generator — WordPress Plugin

Generate SEO-optimised articles using Claude AI directly from your WordPress dashboard.

## Features
- Generate full articles from a topic + target keyphrase
- Auto-fills Yoast SEO fields: Focus Keyphrase, Meta Description, Synonyms
- Sets custom slug and excerpt
- SERP preview before publishing
- Supports English, Bahasa Malaysia, Bahasa Indonesia
- Choose word count, tone, category, and post status

## Installation
1. Upload the `claude-content-generator` folder to `/wp-content/plugins/`
2. Activate the plugin in WordPress → Plugins
3. Go to **Claude Generator → Settings**
4. Enter your Claude API key (get it at console.anthropic.com)
5. Go to **Claude Generator → Generate Article** and start generating!

## Requirements
- WordPress 5.8+
- Yoast SEO plugin (optional, but required for SEO field population)
- Claude API key (Anthropic)

## Notes
- Posts are created as Draft by default (configurable in Settings)
- Yoast SEO fields will only appear if Yoast is installed and active
- For Yoast REST API meta to work, fields are registered via `register_post_meta()`
