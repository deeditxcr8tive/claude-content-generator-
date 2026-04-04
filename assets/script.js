(function ($) {
    'use strict';

    // ── State ─────────────────────────────────────────────────────────────────
    let generatedData = null;

    // ── Helpers ───────────────────────────────────────────────────────────────
    function setStatus(msg, spinning = true) {
        $('#ccg-status-box').removeClass('ccg-hidden');
        $('#ccg-status-msg').text(msg);
        spinning
            ? $('#ccg-spinner').addClass('spinning')
            : $('#ccg-spinner').removeClass('spinning');
    }

    function hideStatus() {
        $('#ccg-status-box').addClass('ccg-hidden');
    }

    function showError(msg) {
        setStatus('✗ ' + msg, false);
        $('#ccg-spinner').css('border-top-color', '#e53e3e');
    }

    function resetSpinner() {
        $('#ccg-spinner').css('border-top-color', '#111');
    }

    // ── Category → Tone auto-mapping ─────────────────────────────────────────
    const CCG_CATEGORY_TONE = [
        { keywords: ['akademik', 'academic', 'thesis', 'tesis', 'research', 'kajian', 'ilmiah', 'scholarly'], tone: 'academic and formal' },
        { keywords: ['tips', 'tutorial', 'guide', 'panduan', 'cara', 'how-to', 'howto', 'diy'], tone: 'conversational and friendly' },
        { keywords: ['news', 'berita', 'update', 'terkini', 'semasa', 'latest'], tone: 'professional and informative' },
        { keywords: ['review', 'ulasan', 'comparison', 'perbandingan', ' vs '], tone: 'persuasive and compelling' },
    ];

    $('#ccg-category').on('change', function () {
        const catText = $(this).find('option:selected').text().toLowerCase().trim();
        const $tone   = $('#ccg-tone');
        const $hint   = $('#ccg-tone-auto-hint');

        if (!catText || catText === '— uncategorized —') {
            $hint.text('');
            return;
        }

        for (const rule of CCG_CATEGORY_TONE) {
            if (rule.keywords.some(function (kw) { return catText.indexOf(kw) !== -1; })) {
                $tone.val(rule.tone);
                $hint.text('Auto-set from category — you can still change this.');
                return;
            }
        }
        $hint.text('');
    });

    // ── Generate ──────────────────────────────────────────────────────────────
    $('#ccg-generate-btn').on('click', function () {
        const topic    = $('#ccg-topic').val().trim();
        const keyword  = $('#ccg-keyword').val().trim();

        const category = $('#ccg-category').val();
        if (!category && (!topic || !keyword)) {
            alert('Sila pilih Category, atau isi Topic dan Target Keyword.');
            return;
        }

        // Reset UI
        generatedData = null;
        resetSpinner();
        $('#ccg-seo-card, #ccg-content-card, #ccg-publish-card, #ccg-post-link').addClass('ccg-hidden');
        setStatus('Generating article with Claude…');

        $('#ccg-generate-btn').prop('disabled', true).find('.ccg-btn-text').text('Generating…');

        $.post(CCG.ajax_url, {
            action:    'ccg_generate',
            nonce:     CCG.nonce,
            topic:     topic,
            keyword:   keyword,
            wordcount: $('#ccg-wordcount').val(),
            language:  $('#ccg-language').val(),
            tone:      $('#ccg-tone').val(),
            notes:     $('#ccg-notes').val(),
            category:  $('#ccg-category').val(),
        })
        .done(function (res) {
            if (!res.success) {
                showError(res.data || 'Generation failed.');
                return;
            }

            generatedData = res.data;
            renderPreview(generatedData);
            hideStatus();
            $('#ccg-seo-card, #ccg-content-card, #ccg-publish-card').removeClass('ccg-hidden');
            $('#ccg-publish-status-label').text('as ' + $('#ccg-status').val());
        })
        .fail(function (xhr) {
            showError('Request failed. Check your API key and connection.');
            console.error(xhr.responseText);
        })
        .always(function () {
            $('#ccg-generate-btn').prop('disabled', false).find('.ccg-btn-text').text('Generate Article');
        });
    });

    // ── Render Preview ────────────────────────────────────────────────────────
    function renderPreview(data) {
        const domain = window.location.hostname;

        $('#prev-slug').text(domain + '/' + data.slug + '/');
        $('#prev-title').text(data.title);
        $('#prev-desc').text(data.meta_description);
        $('#prev-keyphrase').text(data.focus_keyphrase);
        $('#prev-slug-code').text(data.slug);
        $('#prev-excerpt').text(data.excerpt);

        // Tags
        const $tags = $('#prev-synonyms').empty();
        (data.synonyms || []).forEach(function (s) {
            $tags.append('<span class="ccg-tag">' + escHtml(s) + '</span>');
        });

        // Content
        $('#prev-content').html(data.content);
    }

    function escHtml(str) {
        return str.replace(/[&<>"']/g, function (m) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m];
        });
    }

    // ── Publish ───────────────────────────────────────────────────────────────
    $('#ccg-publish-btn').on('click', function () {
        if (!generatedData) return;

        const $btn = $(this);
        $btn.prop('disabled', true).find('span:first').text('Publishing…');
        setStatus('Creating WordPress post…');

        $.post(CCG.ajax_url, {
            action:           'ccg_publish',
            nonce:            CCG.nonce,
            title:            generatedData.title,
            content:          generatedData.content,
            excerpt:          generatedData.excerpt,
            slug:             generatedData.slug,
            focus_keyphrase:  generatedData.focus_keyphrase,
            meta_description: generatedData.meta_description,
            synonyms:         JSON.stringify(generatedData.synonyms || []),
            status:           $('#ccg-status').val(),
            category:         $('#ccg-category').val(),
        })
        .done(function (res) {
            hideStatus();
            if (!res.success) {
                showError(res.data || 'Publish failed.');
                $btn.prop('disabled', false).find('span:first').text('Publish to WordPress');
                return;
            }

            const d = res.data;
            $btn.find('span:first').text('✓ Published!');

            const links = '<a href="' + d.edit_link + '" target="_blank">Edit Post</a> · '
                        + (d.status === 'publish' ? '<a href="' + d.view_link + '" target="_blank">View Post</a>' : '<em>Saved as ' + d.status + '</em>');

            $('#ccg-post-link').html('Post #' + d.post_id + ' — ' + links).removeClass('ccg-hidden');
        })
        .fail(function () {
            showError('Publish request failed.');
            $btn.prop('disabled', false).find('span:first').text('Publish to WordPress');
            hideStatus();
        });
    });

})(jQuery);
