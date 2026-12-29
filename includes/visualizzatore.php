<?php
defined('ABSPATH') || exit;

// =============================================================================
// PAGINA DEL VISUALIZZATORE — ogni catalogo si apre in una scheda nuova
//
// Indirizzo: /?cr_catalogo=<file.pdf>&pagina=N[&lang=en]
// La pagina mostra solo il visualizzatore PDF del plugin a schermo intero, alla
// pagina indicata (dalla ricerca) o dalla prima (fascia dei cataloghi). Così il
// salto alla pagina giusta funziona anche sui telefoni, dove il PDF aperto
// direttamente viene scaricato o parte dalla prima pagina.
// Si aprono solo i PDF presenti nella cartella dei cataloghi.
// =============================================================================

const CR_QUERY_VISUALIZZATORE = 'cr_catalogo';

/** Indirizzo della pagina del visualizzatore per un PDF della cartella. */
function cr_url_visualizzatore($file, $pagina = 1, $lingua = null) {
    $args = [CR_QUERY_VISUALIZZATORE => rawurlencode((string) $file), 'pagina' => max(1, (int) $pagina)];
    $lingua = $lingua ?? (cr_multilingua() ? cr_lingua_corrente() : '');
    if ($lingua !== '' && $lingua !== cr_lingua_predefinita()) $args['lang'] = $lingua;
    return add_query_arg($args, home_url('/'));
}

add_action('template_redirect', 'cr_pagina_visualizzatore', 0);

function cr_pagina_visualizzatore() {
    // phpcs:disable WordPress.Security.NonceVerification.Recommended -- pagina pubblica di sola lettura
    if (!isset($_GET[CR_QUERY_VISUALIZZATORE])) return;
    $richiesto = rawurldecode(wp_unslash((string) $_GET[CR_QUERY_VISUALIZZATORE]));
    $pagina    = isset($_GET['pagina']) ? max(1, (int) $_GET['pagina']) : 1;
    $lingua    = isset($_GET['lang']) ? sanitize_key(wp_unslash($_GET['lang'])) : '';
    // phpcs:enable

    $catalogo = null;
    foreach (cr_get_cataloghi_da_disco() as $c) {
        if ($c['file'] === $richiesto) { $catalogo = $c; break; }
    }
    if (!$catalogo) return; // file sconosciuto: WordPress prosegue normalmente (home o 404)

    if ($lingua !== '' && ($locale = cr_locale_lingua($lingua)) !== '' && $locale !== determine_locale()) {
        // Testi del visualizzatore nella lingua della pagina da cui si è aperto il catalogo
        switch_to_locale($locale);
        unload_textdomain('cataloghi-ricerca');
        load_textdomain('cataloghi-ricerca', plugin_dir_path(CR_FILE) . 'languages/cataloghi-ricerca-' . $locale . '.mo', $locale);
    }

    $dir    = plugin_dir_path(CR_FILE) . 'assets/';
    $url    = plugin_dir_url(CR_FILE) . 'assets/';
    $ver    = fn($f) => rawurlencode((string) (@filemtime($dir . $f) ?: CR_VERSION));
    $titolo = cr_label_leggibile($catalogo['label']);
    $dati   = [
        'rest_url' => esc_url_raw(rest_url('cataloghi/v1')),
        'pdfjs'    => esc_url_raw($url . 'pdfjs/'),
        'lang'     => $lingua,
        'prefisso' => cr_prefisso(),
        't'        => cr_testi_js(),
    ];
    $apri = ['url' => $catalogo['url'], 'pagina' => $pagina, 'titolo' => $titolo];
    $lang_html = $lingua !== '' && cr_locale_lingua($lingua) !== '' ? str_replace('_', '-', cr_locale_lingua($lingua)) : get_bloginfo('language');

    status_header(200);
    nocache_headers();
    header('Content-Type: text/html; charset=utf-8');
    header('X-Robots-Tag: noindex, follow');
    ?><!DOCTYPE html>
<html lang="<?= esc_attr($lang_html) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, follow">
<title><?= esc_html($titolo . ' – ' . get_bloginfo('name')) ?></title>
<?php if (has_site_icon()): ?><link rel="icon" href="<?= esc_url(get_site_icon_url(64)) ?>"><?php endif; ?>
<link rel="stylesheet" href="<?= esc_url($url . 'style.css?ver=' . $ver('style.css')) ?>">
<?php if (function_exists('wp_get_global_stylesheet')): ?><style><?= wp_get_global_stylesheet() // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></style><?php endif; ?>
<style><?= cr_css_globali() . cr_stile_css() // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS generato dalle impostazioni sanificate ?>
html, body { margin: 0; height: 100%; background: var(--cr-vis-sfondo, #E9EEEB); }
/* Carattere del sito (Elementor) se impostato, altrimenti quello di sistema: mai il Times del browser */
body { font-family: var(--e-global-typography-text-font-family, system-ui), system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; }
</style>
</head>
<body class="cr-pagina-visualizzatore">
<noscript><p style="font:16px/1.5 sans-serif;padding:24px"><a href="<?= esc_url($catalogo['url'] . '#page=' . $pagina) ?>"><?= esc_html($titolo) ?></a></p></noscript>
<script>var CR = <?= wp_json_encode($dati) ?>;</script>
<script src="<?= esc_url($url . 'viewer.js?ver=' . $ver('viewer.js')) ?>"></script>
<script>CRViewer.apri(Object.assign(<?= wp_json_encode($apri) ?>, { intera: true }));</script>
</body>
</html>
<?php
    exit;
}
