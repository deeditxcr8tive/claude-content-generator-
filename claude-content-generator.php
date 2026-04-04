<?php
/**
 * Plugin Name: Claude Content Generator
 * Plugin URI:  https://offgrid.design
 * Description: Generate SEO-optimised articles using Claude AI and publish directly to WordPress with Yoast SEO fields.
 * Version:     1.4.0
 * Author:      OFFGRID
 * License:     GPL2
 */

if ( ! defined( 'ABSPATH' ) ) exit;

define( 'CCG_VERSION', '1.4.0' );
define( 'CCG_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'CCG_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

// ─── Activation ──────────────────────────────────────────────────────────────
register_activation_hook( __FILE__, 'ccg_activate' );
function ccg_activate() {
    add_option( 'ccg_provider', 'claude-sonnet' );
    add_option( 'ccg_api_key', '' );
    add_option( 'ccg_openai_key', '' );
    add_option( 'ccg_gemini_key', '' );
    add_option( 'ccg_default_status', 'draft' );
    add_option( 'ccg_default_language', 'English' );
}

// ─── Provider config ─────────────────────────────────────────────────────────
function ccg_providers() {
    return [
        'claude-sonnet' => [ 'label' => 'Claude Sonnet 4.6',  'group' => 'Claude (Anthropic)' ],
        'claude-haiku'  => [ 'label' => 'Claude Haiku 4.5',   'group' => 'Claude (Anthropic)' ],
        'gpt-4o-mini'   => [ 'label' => 'GPT-4o mini',        'group' => 'OpenAI' ],
        'gpt-4o'        => [ 'label' => 'GPT-4o',             'group' => 'OpenAI' ],
        'gemini-flash'  => [ 'label' => 'Gemini 2.0 Flash',   'group' => 'Google (Free tier available)' ],
    ];
}

// ─── AI API router ────────────────────────────────────────────────────────────
function ccg_call_provider( $prompt, $provider ) {
    switch ( $provider ) {

        case 'claude-sonnet':
        case 'claude-haiku': {
            $api_key = get_option( 'ccg_api_key', '' );
            if ( ! $api_key ) return [ 'error' => 'Claude API key not configured.' ];

            $model = ( $provider === 'claude-haiku' )
                ? 'claude-haiku-4-5-20251001'
                : 'claude-sonnet-4-6';

            $response = wp_remote_post( 'https://api.anthropic.com/v1/messages', [
                'timeout' => 120,
                'headers' => [
                    'x-api-key'         => $api_key,
                    'anthropic-version' => '2023-06-01',
                    'content-type'      => 'application/json',
                ],
                'body' => wp_json_encode([
                    'model'      => $model,
                    'max_tokens' => 4000,
                    'messages'   => [ [ 'role' => 'user', 'content' => $prompt ] ],
                ]),
            ]);

            if ( is_wp_error( $response ) ) return [ 'error' => 'Request failed: ' . $response->get_error_message() ];
            $body = json_decode( wp_remote_retrieve_body( $response ), true );
            if ( isset( $body['error'] ) ) return [ 'error' => 'Claude error: ' . $body['error']['message'] ];
            return [ 'text' => $body['content'][0]['text'] ?? '' ];
        }

        case 'gpt-4o-mini':
        case 'gpt-4o': {
            $api_key = get_option( 'ccg_openai_key', '' );
            if ( ! $api_key ) return [ 'error' => 'OpenAI API key not configured.' ];

            $model = ( $provider === 'gpt-4o' ) ? 'gpt-4o' : 'gpt-4o-mini';

            $response = wp_remote_post( 'https://api.openai.com/v1/chat/completions', [
                'timeout' => 120,
                'headers' => [
                    'Authorization' => 'Bearer ' . $api_key,
                    'content-type'  => 'application/json',
                ],
                'body' => wp_json_encode([
                    'model'      => $model,
                    'max_tokens' => 4000,
                    'messages'   => [ [ 'role' => 'user', 'content' => $prompt ] ],
                ]),
            ]);

            if ( is_wp_error( $response ) ) return [ 'error' => 'Request failed: ' . $response->get_error_message() ];
            $body = json_decode( wp_remote_retrieve_body( $response ), true );
            if ( isset( $body['error'] ) ) return [ 'error' => 'OpenAI error: ' . $body['error']['message'] ];
            return [ 'text' => $body['choices'][0]['message']['content'] ?? '' ];
        }

        case 'gemini-flash': {
            $api_key = get_option( 'ccg_gemini_key', '' );
            if ( ! $api_key ) return [ 'error' => 'Gemini API key not configured.' ];

            $url = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-1.5-flash-latest:generateContent?key=' . $api_key;

            $response = wp_remote_post( $url, [
                'timeout' => 120,
                'headers' => [ 'content-type' => 'application/json' ],
                'body'    => wp_json_encode([
                    'contents'       => [ [ 'parts' => [ [ 'text' => $prompt ] ] ] ],
                    'generationConfig' => [ 'maxOutputTokens' => 4000 ],
                ]),
            ]);

            if ( is_wp_error( $response ) ) return [ 'error' => 'Request failed: ' . $response->get_error_message() ];
            $body = json_decode( wp_remote_retrieve_body( $response ), true );
            if ( isset( $body['error'] ) ) return [ 'error' => 'Gemini error: ' . $body['error']['message'] ];
            return [ 'text' => $body['candidates'][0]['content']['parts'][0]['text'] ?? '' ];
        }

        default:
            return [ 'error' => 'Unknown provider.' ];
    }
}

// ─── Register Yoast meta fields in REST ──────────────────────────────────────
add_action( 'init', 'ccg_register_yoast_meta' );
function ccg_register_yoast_meta() {
    $fields = [
        '_yoast_wpseo_focuskw'       => 'string',
        '_yoast_wpseo_metadesc'      => 'string',
        '_yoast_wpseo_focuskeywords' => 'string',
    ];
    foreach ( $fields as $key => $type ) {
        register_post_meta( 'post', $key, [
            'show_in_rest' => true,
            'single'       => true,
            'type'         => $type,
            'auth_callback' => function() { return current_user_can( 'edit_posts' ); },
        ]);
    }
}

// ─── Admin menu ──────────────────────────────────────────────────────────────
add_action( 'admin_menu', 'ccg_admin_menu' );
function ccg_admin_menu() {
    add_menu_page(
        'Claude Generator',
        'Claude Generator',
        'edit_posts',
        'claude-generator',
        'ccg_generator_page',
        'dashicons-edit-large',
        30
    );
    add_submenu_page(
        'claude-generator',
        'Generate Article',
        'Generate Article',
        'edit_posts',
        'claude-generator',
        'ccg_generator_page'
    );
    add_submenu_page(
        'claude-generator',
        'Settings',
        'Settings',
        'manage_options',
        'claude-generator-settings',
        'ccg_settings_page'
    );
}

// ─── Enqueue scripts ─────────────────────────────────────────────────────────
add_action( 'admin_enqueue_scripts', 'ccg_enqueue_scripts' );
function ccg_enqueue_scripts( $hook ) {
    if ( strpos( $hook, 'claude-generator' ) === false ) return;
    wp_enqueue_style( 'ccg-styles', CCG_PLUGIN_URL . 'assets/style.css', [], CCG_VERSION );
    wp_enqueue_script( 'ccg-script', CCG_PLUGIN_URL . 'assets/script.js', ['jquery'], CCG_VERSION, true );
    wp_localize_script( 'ccg-script', 'CCG', [
        'ajax_url' => admin_url( 'admin-ajax.php' ),
        'nonce'    => wp_create_nonce( 'ccg_nonce' ),
    ]);
}

// ─── Settings page ───────────────────────────────────────────────────────────
function ccg_settings_page() {
    if ( isset( $_POST['ccg_save_settings'] ) && check_admin_referer( 'ccg_settings' ) ) {
        update_option( 'ccg_provider',      sanitize_text_field( $_POST['ccg_provider'] ) );
        update_option( 'ccg_api_key',       sanitize_text_field( $_POST['ccg_api_key'] ) );
        update_option( 'ccg_openai_key',    sanitize_text_field( $_POST['ccg_openai_key'] ) );
        update_option( 'ccg_gemini_key',    sanitize_text_field( $_POST['ccg_gemini_key'] ) );
        update_option( 'ccg_default_status',   sanitize_text_field( $_POST['ccg_default_status'] ) );
        update_option( 'ccg_default_language', sanitize_text_field( $_POST['ccg_default_language'] ) );
        echo '<div class="ccg-notice success">✓ Settings saved.</div>';
    }
    $provider    = get_option( 'ccg_provider', 'claude-sonnet' );
    $api_key     = get_option( 'ccg_api_key', '' );
    $openai_key  = get_option( 'ccg_openai_key', '' );
    $gemini_key  = get_option( 'ccg_gemini_key', '' );
    $status      = get_option( 'ccg_default_status', 'draft' );
    $language    = get_option( 'ccg_default_language', 'English' );
    $providers   = ccg_providers();
    ?>
    <div class="ccg-wrap">
        <div class="ccg-header">
            <div class="ccg-logo">⬡</div>
            <div>
                <h1>Claude Generator</h1>
                <p class="ccg-subtitle">Settings</p>
            </div>
        </div>

        <form method="POST" class="ccg-card">
            <?php wp_nonce_field( 'ccg_settings' ); ?>

            <h3 class="ccg-section-title">AI Provider</h3>
            <div class="ccg-field">
                <label>Active Provider</label>
                <select name="ccg_provider" class="ccg-input">
                    <?php
                    $groups = [];
                    foreach ( $providers as $key => $p ) {
                        $groups[ $p['group'] ][ $key ] = $p['label'];
                    }
                    foreach ( $groups as $group => $options ) :
                    ?>
                    <optgroup label="<?php echo esc_attr( $group ); ?>">
                        <?php foreach ( $options as $key => $label ) : ?>
                        <option value="<?php echo esc_attr( $key ); ?>" <?php selected( $provider, $key ); ?>>
                            <?php echo esc_html( $label ); ?>
                        </option>
                        <?php endforeach; ?>
                    </optgroup>
                    <?php endforeach; ?>
                </select>
            </div>

            <h3 class="ccg-section-title">API Keys</h3>
            <div class="ccg-field">
                <label>Claude API Key <span class="ccg-opt">(Anthropic)</span></label>
                <input type="password" name="ccg_api_key"
                    placeholder="sk-ant-api03-..."
                    value="<?php echo esc_attr( $api_key ); ?>"
                    class="ccg-input" autocomplete="off" />
                <span class="ccg-hint">console.anthropic.com → API Keys</span>
            </div>
            <div class="ccg-field">
                <label>OpenAI API Key <span class="ccg-opt">(GPT-4o / GPT-4o mini)</span></label>
                <input type="password" name="ccg_openai_key"
                    placeholder="sk-..."
                    value="<?php echo esc_attr( $openai_key ); ?>"
                    class="ccg-input" autocomplete="off" />
                <span class="ccg-hint">platform.openai.com → API Keys</span>
            </div>
            <div class="ccg-field">
                <label>Gemini API Key <span class="ccg-opt">(Free tier available)</span></label>
                <input type="password" name="ccg_gemini_key"
                    placeholder="AIza..."
                    value="<?php echo esc_attr( $gemini_key ); ?>"
                    class="ccg-input" autocomplete="off" />
                <span class="ccg-hint">aistudio.google.com → Get API Key — free tier: 15 req/min</span>
            </div>

            <h3 class="ccg-section-title">Defaults</h3>
            <div class="ccg-row">
                <div class="ccg-field">
                    <label>Default Post Status</label>
                    <select name="ccg_default_status" class="ccg-input">
                        <option value="draft" <?php selected( $status, 'draft' ); ?>>Draft</option>
                        <option value="publish" <?php selected( $status, 'publish' ); ?>>Publish</option>
                        <option value="pending" <?php selected( $status, 'pending' ); ?>>Pending Review</option>
                    </select>
                </div>
                <div class="ccg-field">
                    <label>Default Language</label>
                    <select name="ccg_default_language" class="ccg-input">
                        <option value="English" <?php selected( $language, 'English' ); ?>>English</option>
                        <option value="Bahasa Malaysia" <?php selected( $language, 'Bahasa Malaysia' ); ?>>Bahasa Malaysia</option>
                        <option value="Bahasa Indonesia" <?php selected( $language, 'Bahasa Indonesia' ); ?>>Bahasa Indonesia</option>
                    </select>
                </div>
            </div>
            <button type="submit" name="ccg_save_settings" class="ccg-btn">Save Settings</button>
        </form>

        <div class="ccg-card ccg-info">
            <h3>Yoast SEO Fields</h3>
            <p>Plugin ini auto-populate fields berikut:</p>
            <ul>
                <li><code>_yoast_wpseo_focuskw</code> → Focus Keyphrase</li>
                <li><code>_yoast_wpseo_metadesc</code> → Meta Description</li>
                <li><code>_yoast_wpseo_focuskeywords</code> → Keyphrase Synonyms</li>
            </ul>
            <p class="ccg-hint">Pastikan Yoast SEO plugin aktif untuk fields ini berfungsi.</p>
        </div>
    </div>
    <?php
}

// ─── Generator page ───────────────────────────────────────────────────────────
function ccg_generator_page() {
    $provider    = get_option( 'ccg_provider', 'claude-sonnet' );
    $api_key     = get_option( 'ccg_api_key', '' );
    $openai_key  = get_option( 'ccg_openai_key', '' );
    $gemini_key  = get_option( 'ccg_gemini_key', '' );
    $status      = get_option( 'ccg_default_status', 'draft' );
    $lang        = get_option( 'ccg_default_language', 'English' );
    $providers   = ccg_providers();

    $active_key = match ( $provider ) {
        'claude-sonnet', 'claude-haiku' => $api_key,
        'gpt-4o', 'gpt-4o-mini'        => $openai_key,
        'gemini-flash'                  => $gemini_key,
        default                         => '',
    };
    $provider_label = $providers[ $provider ]['label'] ?? $provider;

    $categories = get_categories( ['hide_empty' => false] );
    ?>
    <div class="ccg-wrap">
        <div class="ccg-header">
            <div class="ccg-logo">⬡</div>
            <div>
                <h1>Claude Generator</h1>
                <p class="ccg-subtitle">AI-powered article generation with SEO &nbsp;·&nbsp; <span class="ccg-provider-badge"><?php echo esc_html( $provider_label ); ?></span></p>
            </div>
        </div>

        <?php if ( ! $active_key ) : ?>
        <div class="ccg-notice warning">
            ⚠ API key untuk <strong><?php echo esc_html( $provider_label ); ?></strong> belum dikonfigurasi. <a href="<?php echo admin_url('admin.php?page=claude-generator-settings'); ?>">Pergi ke Settings →</a>
        </div>
        <?php endif; ?>

        <div class="ccg-layout">
            <!-- LEFT: Form -->
            <div class="ccg-card ccg-form-card">
                <h2 class="ccg-section-title">Article Settings</h2>

                <div class="ccg-field">
                    <label>Topic / Tajuk Umum <span class="ccg-opt">(optional if category selected)</span></label>
                    <input type="text" id="ccg-topic" class="ccg-input"
                        placeholder="e.g. Benefits of proofreading for postgraduate students" />
                </div>

                <div class="ccg-field">
                    <label>Target Keyword / Keyphrase <span class="ccg-opt">(optional if category selected)</span></label>
                    <input type="text" id="ccg-keyword" class="ccg-input"
                        placeholder="e.g. academic proofreading Malaysia" />
                </div>

                <div class="ccg-row">
                    <div class="ccg-field">
                        <label>Language</label>
                        <select id="ccg-language" class="ccg-input">
                            <option value="English" <?php selected( $lang, 'English' ); ?>>English</option>
                            <option value="Bahasa Malaysia" <?php selected( $lang, 'Bahasa Malaysia' ); ?>>Bahasa Malaysia</option>
                            <option value="Bahasa Indonesia" <?php selected( $lang, 'Bahasa Indonesia' ); ?>>Bahasa Indonesia</option>
                        </select>
                    </div>
                    <div class="ccg-field">
                        <label>Word Count</label>
                        <select id="ccg-wordcount" class="ccg-input">
                            <option value="600">~600 words (Short)</option>
                            <option value="1000" selected>~1000 words (Medium)</option>
                            <option value="1500">~1500 words (Long)</option>
                            <option value="2000">~2000 words (Pillar)</option>
                        </select>
                    </div>
                </div>

                <div class="ccg-row">
                    <div class="ccg-field">
                        <label>Category</label>
                        <select id="ccg-category" class="ccg-input">
                            <option value="">— Uncategorized —</option>
                            <?php foreach ( $categories as $cat ) : ?>
                            <option value="<?php echo esc_attr( $cat->term_id ); ?>">
                                <?php echo esc_html( $cat->name ); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="ccg-field">
                        <label>Post Status</label>
                        <select id="ccg-status" class="ccg-input">
                            <option value="draft" <?php selected( $status, 'draft' ); ?>>Draft</option>
                            <option value="publish" <?php selected( $status, 'publish' ); ?>>Publish</option>
                            <option value="pending" <?php selected( $status, 'pending' ); ?>>Pending Review</option>
                        </select>
                    </div>
                </div>

                <div class="ccg-field">
                    <label>Tone / Style</label>
                    <select id="ccg-tone" class="ccg-input">
                        <option value="professional and informative">Professional & Informative</option>
                        <option value="conversational and friendly">Conversational & Friendly</option>
                        <option value="academic and formal">Academic & Formal</option>
                        <option value="persuasive and compelling">Persuasive & Compelling</option>
                    </select>
                    <span id="ccg-tone-auto-hint" class="ccg-hint ccg-hint-auto"></span>
                </div>

                <div class="ccg-field">
                    <label>Additional Notes <span class="ccg-opt">(optional)</span></label>
                    <textarea id="ccg-notes" class="ccg-input ccg-textarea"
                        placeholder="e.g. Include statistics, target postgraduate students, mention APA formatting..."></textarea>
                </div>

                <button id="ccg-generate-btn" class="ccg-btn ccg-btn-full" <?php echo $active_key ? '' : 'disabled'; ?>>
                    <span class="ccg-btn-icon">⬡</span>
                    <span class="ccg-btn-text">Generate Article</span>
                </button>
            </div>

            <!-- RIGHT: Preview -->
            <div class="ccg-preview-panel">
                <!-- Status -->
                <div id="ccg-status-box" class="ccg-card ccg-hidden">
                    <div class="ccg-status-inner">
                        <div class="ccg-spinner" id="ccg-spinner"></div>
                        <p id="ccg-status-msg">Generating…</p>
                    </div>
                </div>

                <!-- SEO Preview -->
                <div id="ccg-seo-card" class="ccg-card ccg-hidden">
                    <h2 class="ccg-section-title">SEO Preview</h2>
                    <div class="ccg-serp">
                        <div class="ccg-serp-url" id="prev-slug"></div>
                        <div class="ccg-serp-title" id="prev-title"></div>
                        <div class="ccg-serp-desc" id="prev-desc"></div>
                    </div>
                    <div class="ccg-meta-grid">
                        <div class="ccg-meta-item">
                            <span class="ccg-meta-label">Focus Keyphrase</span>
                            <span class="ccg-meta-value" id="prev-keyphrase"></span>
                        </div>
                        <div class="ccg-meta-item">
                            <span class="ccg-meta-label">Slug</span>
                            <code class="ccg-meta-value" id="prev-slug-code"></code>
                        </div>
                        <div class="ccg-meta-item ccg-meta-full">
                            <span class="ccg-meta-label">Synonyms</span>
                            <div id="prev-synonyms" class="ccg-tags"></div>
                        </div>
                        <div class="ccg-meta-item ccg-meta-full">
                            <span class="ccg-meta-label">Excerpt</span>
                            <span class="ccg-meta-value" id="prev-excerpt"></span>
                        </div>
                    </div>
                </div>

                <!-- Content Preview -->
                <div id="ccg-content-card" class="ccg-card ccg-hidden">
                    <h2 class="ccg-section-title">Article Preview</h2>
                    <div id="prev-content" class="ccg-article-preview"></div>
                </div>

                <!-- Publish -->
                <div id="ccg-publish-card" class="ccg-card ccg-hidden">
                    <button id="ccg-publish-btn" class="ccg-btn ccg-btn-full ccg-btn-publish">
                        <span>Publish to WordPress</span>
                        <span id="ccg-publish-status-label"></span>
                    </button>
                    <p id="ccg-post-link" class="ccg-post-link ccg-hidden"></p>
                </div>
            </div>
        </div>
    </div>
    <?php
}

// ─── AJAX: Generate Article ───────────────────────────────────────────────────
add_action( 'wp_ajax_ccg_generate', 'ccg_ajax_generate' );
function ccg_ajax_generate() {
    check_ajax_referer( 'ccg_nonce', 'nonce' );
    if ( ! current_user_can( 'edit_posts' ) ) wp_send_json_error( 'Unauthorized' );

    $topic       = sanitize_text_field( $_POST['topic'] ?? '' );
    $keyword     = sanitize_text_field( $_POST['keyword'] ?? '' );
    $wordcount   = intval( $_POST['wordcount'] ?? 1000 );
    $language    = sanitize_text_field( $_POST['language'] ?? 'English' );
    $tone        = sanitize_text_field( $_POST['tone'] ?? 'professional and informative' );
    $notes       = sanitize_textarea_field( $_POST['notes'] ?? '' );
    $category_id = intval( $_POST['category'] ?? 0 );

    // Require either topic+keyword OR a category
    if ( ! $category_id && ( ! $topic || ! $keyword ) ) {
        wp_send_json_error( 'Sila pilih category, atau isi Topic dan Target Keyword.' );
    }

    // Resolve category name for prompt context
    $category_name = '';
    if ( $category_id ) {
        $cat = get_term( $category_id, 'category' );
        if ( $cat && ! is_wp_error( $cat ) ) {
            $category_name = $cat->name;
        }
    }

    $notes_section = $notes ? "\nAdditional notes: {$notes}" : '';

    // Build prompt — category-only mode vs explicit topic+keyword mode
    if ( $category_name && ! $topic && ! $keyword ) {
        $prompt = <<<PROMPT
You are an expert SEO content writer. Choose a suitable, high-value blog topic and target SEO keyphrase for the category "{$category_name}", then write a complete, SEO-optimised article.

Language: {$language}
Approximate word count: {$wordcount} words
Writing tone: {$tone}{$notes_section}

Category behaviour:
- "Academic" / "Akademik" → formal and precise
- "Tips" / "Tutorial" → practical and conversational
- "News" / "Berita" → neutral and factual
- "Review" / "Ulasan" → evaluative and balanced
- Apply the appropriate style for "{$category_name}"

Requirements:
- Pick a specific, search-worthy topic relevant to the category
- Choose a focus keyphrase with clear search intent
- Use the focus keyphrase naturally in the title, first paragraph, at least one H2, and throughout the content
- Write well-structured HTML using <h2>, <h3>, <p>, <ul>, <li> tags only (no <html>, <head>, <body>)
- Include a compelling introduction and a clear conclusion
- Meta description must be 140-160 characters
- Excerpt must be 2-3 sentences, max 55 words
- Slug must be URL-friendly (lowercase, hyphens only, max 60 chars)
- Provide 3-5 keyphrase synonyms/related terms for Yoast SEO

Return ONLY valid JSON with NO markdown, NO backticks, NO extra text. Exactly this structure:
{
  "title": "Full article title",
  "slug": "url-friendly-slug",
  "content": "<h2>First Section</h2><p>Content...</p>",
  "excerpt": "Short excerpt 2-3 sentences.",
  "focus_keyphrase": "exact keyphrase",
  "meta_description": "140-160 char meta description with keyphrase.",
  "synonyms": ["synonym 1", "synonym 2", "synonym 3"]
}
PROMPT;
    } else {
        $topic_line    = $topic ? "\nTopic: {$topic}" : '';
        $keyword_line  = $keyword ? "\nTarget focus keyphrase: {$keyword}" : "\nChoose a suitable target focus keyphrase based on the topic and category.";
        $category_section = $category_name ? "\nCategory: {$category_name}" : '';

        $prompt = <<<PROMPT
You are an expert SEO content writer. Write a complete, SEO-optimised blog article based on the following details:
{$topic_line}{$keyword_line}
Language: {$language}
Approximate word count: {$wordcount} words
Writing tone: {$tone}{$category_section}{$notes_section}

Requirements:
- Use the focus keyphrase naturally in the title, first paragraph, at least one H2, and throughout the content
- Write well-structured HTML content using <h2>, <h3>, <p>, <ul>, <li> tags only (no <html>, <head>, <body>)
- Include a compelling introduction and a clear conclusion
- Meta description must be 140-160 characters
- Excerpt must be 2-3 sentences, max 55 words
- Slug must be URL-friendly (lowercase, hyphens only, max 60 chars), relevant to the keyphrase
- Provide 3-5 keyphrase synonyms/related terms for Yoast SEO
- If a category is specified, adapt your writing style to suit that category — for example: "Academic" or "Akademik" → formal and precise; "Tips" or "Tutorial" → practical and conversational; "News" or "Berita" → neutral and factual; "Review" → evaluative and balanced

Return ONLY valid JSON with NO markdown, NO backticks, NO extra text. Exactly this structure:
{
  "title": "Full article title",
  "slug": "url-friendly-slug",
  "content": "<h2>First Section</h2><p>Content...</p>",
  "excerpt": "Short excerpt 2-3 sentences.",
  "focus_keyphrase": "exact keyphrase",
  "meta_description": "140-160 char meta description with keyphrase.",
  "synonyms": ["synonym 1", "synonym 2", "synonym 3"]
}
PROMPT;
    }

    $provider = get_option( 'ccg_provider', 'claude-sonnet' );
    $result   = ccg_call_provider( $prompt, $provider );

    if ( isset( $result['error'] ) ) {
        wp_send_json_error( $result['error'] );
    }

    $raw_text = $result['text'];

    // Strip any accidental markdown fences
    $raw_text = preg_replace( '/^```(?:json)?\s*/i', '', trim( $raw_text ) );
    $raw_text = preg_replace( '/\s*```$/', '', $raw_text );

    $article = json_decode( $raw_text, true );

    if ( ! $article || ! isset( $article['title'], $article['content'] ) ) {
        wp_send_json_error( 'Failed to parse Claude response. Raw: ' . substr( $raw_text, 0, 500 ) );
    }

    wp_send_json_success( $article );
}

// ─── AJAX: Publish Post ───────────────────────────────────────────────────────
add_action( 'wp_ajax_ccg_publish', 'ccg_ajax_publish' );
function ccg_ajax_publish() {
    check_ajax_referer( 'ccg_nonce', 'nonce' );
    if ( ! current_user_can( 'edit_posts' ) ) wp_send_json_error( 'Unauthorized' );

    $title       = sanitize_text_field( $_POST['title'] ?? '' );
    $content     = wp_kses_post( $_POST['content'] ?? '' );
    $excerpt     = sanitize_textarea_field( $_POST['excerpt'] ?? '' );
    $slug        = sanitize_title( $_POST['slug'] ?? '' );
    $status      = sanitize_text_field( $_POST['status'] ?? 'draft' );
    $category    = intval( $_POST['category'] ?? 0 );
    $keyphrase   = sanitize_text_field( $_POST['focus_keyphrase'] ?? '' );
    $metadesc    = sanitize_text_field( $_POST['meta_description'] ?? '' );
    $synonyms    = array_map( 'sanitize_text_field', json_decode( stripslashes( $_POST['synonyms'] ?? '[]' ), true ) );

    if ( ! $title || ! $content ) {
        wp_send_json_error( 'Missing required fields.' );
    }

    $post_data = [
        'post_title'   => $title,
        'post_content' => $content,
        'post_excerpt' => $excerpt,
        'post_name'    => $slug,
        'post_status'  => in_array( $status, ['draft','publish','pending'] ) ? $status : 'draft',
        'post_author'  => get_current_user_id(),
        'post_type'    => 'post',
    ];

    if ( $category ) {
        $post_data['post_category'] = [ $category ];
    }

    $post_id = wp_insert_post( $post_data, true );

    if ( is_wp_error( $post_id ) ) {
        wp_send_json_error( 'Failed to create post: ' . $post_id->get_error_message() );
    }

    // Yoast SEO fields
    if ( $keyphrase ) {
        update_post_meta( $post_id, '_yoast_wpseo_focuskw', $keyphrase );
    }
    if ( $metadesc ) {
        update_post_meta( $post_id, '_yoast_wpseo_metadesc', $metadesc );
    }
    if ( ! empty( $synonyms ) ) {
        $synonyms_json = wp_json_encode( array_map( fn($s) => ['keyword' => $s, 'score' => 0], $synonyms ) );
        update_post_meta( $post_id, '_yoast_wpseo_focuskeywords', $synonyms_json );
    }

    $edit_link = get_edit_post_link( $post_id, 'raw' );
    $view_link = get_permalink( $post_id );

    wp_send_json_success([
        'post_id'   => $post_id,
        'edit_link' => $edit_link,
        'view_link' => $view_link,
        'status'    => $status,
    ]);
}
