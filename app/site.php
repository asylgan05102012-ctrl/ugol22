<?php
function site_run($path) {
    $m = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if ($path === '/robots.txt') return robots();
    if ($path === '/sitemap.xml') return sitemap();
    if ($path === '/site.webmanifest') {
        header('Content-Type: application/manifest+json');
        echo json_encode(['name' => s('name'), 'short_name' => s('name'), 'start_url' => '/', 'display' => 'browser', 'lang' => 'ru', 'background_color' => '#eef3f6', 'theme_color' => '#17191b',
            'icons' => [['src' => '/assets/img/icon-192.png', 'sizes' => '192x192', 'type' => 'image/png'], ['src' => '/assets/img/icon-512.png', 'sizes' => '512x512', 'type' => 'image/png']]], JSON_UNESCAPED_UNICODE);
        return;
    }
    if ($path === '/zayavka/' && $m === 'POST') return lead_submit();
    if ($path !== '/' && substr($path, -1) !== '/') {
        $q = $_SERVER['QUERY_STRING'] ?? '';
        header('Location: /' . ltrim($path, '/') . '/' . ($q !== '' ? "?$q" : ''), true, 301); return;
    }
    $slug = trim($path, '/');
    if ($slug === 'spasibo') return page_thanks();
    if (preg_match('~^stati/([a-z0-9-]+)$~', $slug, $x) && ($a = find_slug('articles', $x[1]))) return page_article($a);
    $p = find_slug('pages', $slug);
    if (!$p && preg_match('~^ugol/([a-z0-9-]+)$~', $slug, $x) && ($g = find_slug('products', $x[1]))) return page_product($g);
    if (!$p) return page_404();
    $map = ['home' => 'page_home', 'catalog' => 'page_catalog', 'bulk' => 'page_catalog', 'bags' => 'page_catalog', 'auto' => 'page_catalog', 'calc' => 'page_calc', 'faq' => 'page_faq', 'articles' => 'page_articles', 'contacts' => 'page_contacts', 'media' => 'page_media'];
    $fn = $map[$p['id']] ?? 'page_text';
    $fn($p);
}
function robots() {
    header('Content-Type: text/plain; charset=utf-8');
    if (!s('indexing')) { echo "User-agent: *\nDisallow: /\n"; return; }
    echo "User-agent: *\nDisallow: /admin/\nDisallow: /spasibo/\nDisallow: /zayavka/\n\nUser-agent: Yandex\nDisallow: /admin/\nDisallow: /spasibo/\nDisallow: /zayavka/\nClean-param: utm_source&utm_medium&utm_campaign&utm_content&utm_term&yclid&gclid&ysclid /\n\nSitemap: " . base() . "/sitemap.xml\n";
}
function sitemap() {
    header('Content-Type: application/xml; charset=utf-8');
    $u = [];
    foreach (published('pages') as $p) if ($p['id'] !== 'media' || media()) $u[] = [$p['slug'] === '' ? '/' : "/{$p['slug']}/", $p['updated']];
    foreach (published('products') as $p) $u[] = ["/ugol/{$p['slug']}/", $p['updated'], array_filter([product_pic($p)])];
    foreach (published('articles') as $p) $u[] = ["/stati/{$p['slug']}/", $p['updated']];
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\" xmlns:image=\"http://www.google.com/schemas/sitemap-image/1.1\">\n";
    foreach ($u as $x) echo '<url><loc>' . e(base() . $x[0]) . '</loc><lastmod>' . e($x[1]) . '</lastmod>' . implode('', array_map(function ($f) { return '<image:image><image:loc>' . e(base() . '/uploads/' . $f) . '</image:loc></image:image>'; }, $x[2] ?? [])) . "</url>\n";
    echo '</urlset>';
}

// ---------- заявки ----------
function lead_submit() {
    $json = strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false;
    $f = function ($k, $n) { return isset($_POST[$k]) && is_string($_POST[$k]) ? mb_substr(trim($_POST[$k]), 0, $n) : ''; };
    $fail = function ($msg, $code = 422) use ($json) {
        http_response_code($code);
        if ($json) { header('Content-Type: application/json'); echo json_encode(['ok' => false, 'error' => $msg], JSON_UNESCAPED_UNICODE); return; }
        layout(['title' => 'Заявка не отправлена', 'noindex' => 1], '<div class="wrap page"><h1>Заявка не отправлена</h1><p class="lead">' . t($msg) . '</p><p><a class="btn" href="/kontakty/#zayavka">Вернуться к форме</a></p></div>');
    };
    $done = function () use ($json) {
        if ($json) { header('Content-Type: application/json'); echo '{"ok":true}'; } else header('Location: /spasibo/', true, 303);
    };
    if ($f('website', 99) !== '') return $done(); // ловушка для ботов
    $d = preg_replace('/\D/', '', $f('phone', 40));
    if (strlen($d) === 10) $d = '7' . $d;
    if (strlen($d) !== 11 || !in_array($d[0], ['7', '8'], true)) return $fail('Проверьте телефон: нужно 11 цифр, например 8 923 000-00-00.');
    if ($f('consent', 3) === '') return $fail('Отметьте согласие на обработку данных, иначе мы не сможем принять заявку.');
    if (!throttle('lead', 5, 600)) return $fail('Слишком много заявок подряд. Позвоните нам: ' . s('phones')[0]['number'], 429);
    $ref = parse_url($_SERVER['HTTP_REFERER'] ?? '', PHP_URL_PATH);
    $lead = ['id' => bin2hex(random_bytes(6)), 'date' => date('Y-m-d H:i'), 'status' => 'new', 'name' => $f('name', 80), 'phone' => '+7' . substr($d, 1),
        'product' => $f('product', 120), 'amount' => $f('amount', 60), 'address' => $f('address', 200), 'message' => $f('message', 1500), 'page' => mb_substr((string)$ref, 0, 200), 'note' => ''];
    update('leads', function ($l) use ($lead) { array_unshift($l, $lead); return $l; });
    lead_mail($lead);
    $done();
}
function lead_mail($l) {
    $to = s('notify_email'); if (!filter_var($to, FILTER_VALIDATE_EMAIL)) return;
    $rows = ['Телефон' => $l['phone'], 'Имя' => $l['name'], 'Уголь' => $l['product'], 'Количество' => $l['amount'], 'Адрес' => $l['address'], 'Сообщение' => $l['message'], 'Страница' => $l['page'], 'Время' => $l['date']];
    $b = ''; foreach ($rows as $k => $v) if ($v !== '') $b .= "$k: $v\n";
    $b .= "\nВсе заявки: " . base() . "/admin/leads/\n";
    $h = parse_url(base(), PHP_URL_HOST);
    $ok = @mail($to, '=?UTF-8?B?' . base64_encode('Заявка на уголь, ' . $l['phone']) . '?=', chunk_split(base64_encode($b)),
        "From: =?UTF-8?B?" . base64_encode(s('name')) . "?= <no-reply@$h>\r\nMIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64");
    if (!$ok) error_log('Не отправлено письмо о заявке ' . $l['id']);
}

// ---------- каркас ----------
function nav() { return ['/ugol/' => 'Уголь и цены', '/dostavka/' => 'Доставка', '/kalkulyator/' => 'Калькулятор', '/organizaciyam/' => 'Организациям', '/foto-i-video/' => 'Фото и видео', '/stati/' => 'Статьи', '/kontakty/' => 'Контакты']; }
function layout($o, $html) {
    $o += ['title' => s('name'), 'desc' => '', 'path' => null, 'ld' => [], 'noindex' => 0, 'image' => og_image(), 'type' => 'website', 'crumbs' => []];
    $noindex = $o['noindex'] || !s('indexing');
    $ld = $o['ld']; $crumbHtml = '';
    if ($o['crumbs']) {
        $items = [['@type' => 'ListItem', 'position' => 1, 'name' => 'Главная', 'item' => base() . '/']]; $crumbHtml = '<nav class="crumbs wrap" aria-label="Путь"><a href="/">Главная</a>';
        $n = 2; $last = count($o['crumbs']) + 1;
        foreach ($o['crumbs'] as $u => $t) {
            $items[] = ['@type' => 'ListItem', 'position' => $n, 'name' => $t, 'item' => base() . $u];
            $crumbHtml .= $n === $last ? '<span aria-current="page">' . e($t) . '</span>' : '<a href="' . e($u) . '">' . e($t) . '</a>'; $n++;
        }
        $crumbHtml .= '</nav>'; $ld[] = ['@type' => 'BreadcrumbList', 'itemListElement' => $items];
    }
    if (!$noindex) array_unshift($ld, ld_org(), ['@type' => 'WebSite', '@id' => base() . '/#site', 'url' => base() . '/', 'name' => s('name'), 'inLanguage' => 'ru', 'publisher' => ['@id' => base() . '/#org']]);
    $ph = s('phones')[0]['number']; $cur = strtok($_SERVER['REQUEST_URI'] ?? '/', '?');
    header('Content-Type: text/html; charset=utf-8');
    if ($noindex) header('X-Robots-Tag: noindex, nofollow');
?><!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($o['title']) ?></title>
<?php if ($o['desc']): ?><meta name="description" content="<?= e($o['desc']) ?>">
<?php endif; if ($noindex): ?><meta name="robots" content="noindex, nofollow">
<?php else: ?><meta name="robots" content="index, follow, max-image-preview:large">
<?php endif; if ($o['path'] !== null): ?><link rel="canonical" href="<?= e(base() . $o['path']) ?>">
<meta property="og:url" content="<?= e(base() . $o['path']) ?>">
<?php endif; ?>
<meta property="og:type" content="<?= e($o['type']) ?>">
<meta property="og:locale" content="ru_RU">
<meta property="og:site_name" content="<?= e(s('name')) ?>">
<meta property="og:title" content="<?= e($o['title']) ?>">
<?php if ($o['desc']): ?><meta property="og:description" content="<?= e($o['desc']) ?>">
<?php endif; ?>
<meta property="og:image" content="<?= e(base() . $o['image']) ?>">
<?php if ($o['image'] === '/assets/img/og.png'): ?><meta property="og:image:width" content="1200"><meta property="og:image:height" content="630">
<?php endif; ?>
<meta name="twitter:card" content="summary_large_image">
<?php if (s('yandex_verification')): ?><meta name="yandex-verification" content="<?= e(s('yandex_verification')) ?>">
<?php endif; if (s('google_verification')): ?><meta name="google-site-verification" content="<?= e(s('google_verification')) ?>">
<?php endif; ?>
<meta name="theme-color" content="#17191b">
<link rel="icon" href="/assets/img/icon-48.png" sizes="48x48">
<link rel="icon" href="/assets/img/icon-192.png" sizes="192x192">
<link rel="apple-touch-icon" href="/assets/img/icon-192.png">
<link rel="manifest" href="/site.webmanifest">
<link rel="preload" href="/assets/fonts/montserrat.woff2" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="/assets/fonts/fira-Regular.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= asset('css/site.css') ?>">
<?php if ($ld) echo ld(['@context' => 'https://schema.org', '@graph' => $ld]); ?>
</head>
<body>
<a class="skip" href="#main">К содержанию</a>
<header class="top"><div class="wrap top-in">
  <a class="logo" href="/" aria-label="<?= e(s('name')) ?>, на главную"><img src="<?= asset('img/logo-znak.webp') ?>" width="230" height="197" alt=""><img class="word" src="<?= asset('img/logo-slovo.webp') ?>" width="520" height="51" alt="<?= e(s('name')) ?>"></a>
  <button class="burger" aria-expanded="false" aria-controls="nav">Меню</button>
  <nav id="nav" class="nav" aria-label="Разделы"><?php foreach (nav() as $u => $t) if ($u !== '/foto-i-video/' || media()) echo '<a href="' . $u . '"' . (strpos($cur, $u) === 0 ? ' aria-current="' . ($cur === $u ? 'page' : 'true') . '"' : '') . '>' . $t . '</a>'; ?></nav>
  <a class="top-tel" href="tel:<?= tel($ph) ?>"><b><?= e($ph) ?></b><small><?= e(s('hours')) ?></small></a>
</div></header>
<?= $crumbHtml ?>
<main id="main"><?= $html ?></main>
<footer class="foot"><div class="wrap foot-in">
  <div><img class="foot-logo" src="<?= asset('img/logo-svetlyj.webp') ?>" width="420" height="418" alt="<?= e(s('name')) ?>, угольная компания" loading="lazy"><p>Угольное направление компании <a href="<?= e(s('parent_url')) ?>" target="_blank" rel="noopener"><?= e(s('parent_name')) ?></a></p>
  <?php if (s('legal_name')): ?><p class="legal"><?= e(s('legal_name')) ?><?= s('inn') ? '<br>ИНН ' . e(s('inn')) : '' ?><?= s('ogrn') ? '<br>ОГРН ' . e(s('ogrn')) : '' ?></p><?php endif; ?></div>
  <nav aria-label="Уголь"><a href="/ugol/">Весь уголь</a><a href="/ugol/rossypyu/">Уголь россыпью</a><a href="/ugol/v-meshkah/">Мешки и биг-бэги</a><a href="/ugol/dlya-avtomaticheskih-kotlov/">Для автоматических котлов</a><a href="/kalkulyator/">Расход на зиму</a></nav>
  <nav aria-label="О компании"><a href="/dostavka/">Доставка и оплата</a><a href="/o-kompanii/">О компании</a><a href="/voprosy/">Вопросы и ответы</a><a href="/foto-i-video/">Фото и видео</a><a href="/stati/">Статьи</a></nav>
  <address><a class="foot-tel" href="tel:<?= tel($ph) ?>"><?= e($ph) ?></a><a href="mailto:<?= e(s('email')) ?>"><?= e(s('email')) ?></a><?php foreach (s('addresses') as $a) echo '<span>' . e($a['label'] . ': Рубцовск, ' . $a['street']) . '</span>'; ?><span><?= e(s('hours')) ?></span></address>
  <p class="foot-end">© <?= date('Y') ?> <?= e(s('name')) ?>. Цены на сайте не являются публичной офертой. <a href="/politika/">Политика обработки персональных данных</a></p>
</div></footer>
<div class="bar"><a href="tel:<?= tel($ph) ?>">Позвонить</a><a class="bar-main" href="<?= strpos($html, 'id="zayavka"') ? '' : '/kontakty/' ?>#zayavka">Оставить заявку</a></div>
<?php if (preg_match('/^\d+$/', (string)s('metrika_id'))): ?><div class="cookie" hidden data-metrika="<?= e(s('metrika_id')) ?>"><p>Разрешите считать посещения через Яндекс Метрику? Это помогает улучшать сайт. <a href="/politika/">Подробнее</a></p><button data-yes>Разрешить</button><button data-no>Не нужно</button></div><?php endif; ?>
<script src="<?= asset('js/site.js') ?>" defer></script>
</body></html><?php
}
function meta($p, $path) { return ['title' => $p['seo_title'] ?: ($p['h1'] ?? $p['title']), 'desc' => $p['seo_desc'] ?? '', 'path' => $path]; }
function legal_fill($t) {
    $l = s('legal_name') ? s('legal_name') . (s('inn') ? ', ИНН ' . s('inn') : '') . (s('legal_address') ? ', ' . s('legal_address') : '') : s('name') . ', Рубцовск, ' . s('addresses')[1]['street'];
    return str_replace(['{{legal}}', '{{email}}'], [$l, '[' . s('email') . '](mailto:' . s('email') . ')'], $t);
}

// ---------- блоки ----------
function form_html($product = '', $title = 'Рассчитать стоимость с доставкой') {
    ob_start(); ?>
<form class="form" id="zayavka" action="/zayavka/" method="post">
  <h2><?= t($title) ?></h2>
  <p>Перезвоним в рабочее время, уточним наличие и назовём сумму.</p>
  <label>Телефон<input name="phone" type="tel" inputmode="tel" autocomplete="tel" required placeholder="8 923 000-00-00"></label>
  <label>Имя<input name="name" autocomplete="name" maxlength="80"></label>
  <label>Какой уголь<select name="product"><option value="">Помогите выбрать</option><?php foreach (published('products') as $p) echo '<option' . ($p['name'] === $product ? ' selected' : '') . '>' . e($p['name']) . '</option>'; ?></select></label>
  <label>Сколько нужно<input name="amount" maxlength="60" placeholder="Например, 3 тонны"></label>
  <label class="wide">Адрес доставки<input name="address" autocomplete="street-address" maxlength="200" placeholder="Или напишите «самовывоз»"></label>
  <label class="hp" aria-hidden="true">Сайт<input name="website" tabindex="-1" autocomplete="off"></label>
  <label class="check wide"><input type="checkbox" name="consent" value="1" required><span>Согласен на обработку персональных данных по <a href="/politika/" target="_blank">условиям политики</a></span></label>
  <button class="btn wide">Отправить заявку</button>
  <p class="form-msg wide" role="status"></p>
</form><?php return ob_get_clean();
}
function rows_html($items, $h = 'h3') {
    $any = false; foreach ($items as $p) if (product_pic($p)) $any = true;
    ob_start(); echo '<div class="rows' . ($any ? '' : ' rows-text') . '">';
    foreach ($items as $p) { $u = '/ugol/' . $p['slug'] . '/'; $pic = product_pic($p); ?>
<article class="row">
  <?php if ($any): ?><a class="row-pic" href="<?= e($u) ?>" tabindex="-1" aria-hidden="true"><?= $pic ? '<img src="/uploads/' . e(thumb($pic)) . '" alt="" loading="lazy">' : '' ?></a><?php endif; ?>
  <div class="row-text"><<?= $h ?>><a href="<?= e($u) ?>"><?= e($p['name']) ?></a></<?= $h ?>><p><?= t($p['short']) ?></p></div>
  <dl class="row-spec"><?php foreach (spec($p, true) as $k => $v) echo '<div><dt>' . e($k) . '</dt><dd>' . e($v) . '</dd></div>'; ?></dl>
  <div class="row-buy"><p><?= price_html($p) ?></p><?= $p['stock'] ? '<p class="stock">' . e($p['stock']) . '</p>' : '' ?><a class="btn btn-line" href="<?= e($u) ?>#zayavka">Заказать</a></div>
</article><?php }
    echo '</div>'; return ob_get_clean();
}
function spec($p, $short = false) {
    $r = [];
    if (fraction($p)) $r['Кусок'] = fraction($p);
    if ($p['kcal']) $r['Теплота'] = $p['kcal'] . ' ккал/кг';
    if ($p['ash'] !== '') $r['Зольность'] = $p['ash'] . ' %';
    if (!empty($p['caking'])) $r['Спекание'] = $p['caking'];
    if ($short) return $r;
    if ($p['moisture'] !== '') $r['Влажность'] = $p['moisture'] . ' %';
    if ($p['grade']) $r['Марка'] = $p['grade'];
    if ($p['origin']) $r['Откуда'] = $p['origin'];
    $r['Как отпускаем'] = $p['pack'] === 'мешок' ? ($p['unit'] === 'биг-бэг' ? 'в биг-бэгах' : 'в мешках') : 'россыпью';
    if (!empty($p['auto'])) $r['Автоматический котёл'] = 'подходит';
    if ($p['stock']) $r['Наличие'] = $p['stock'];
    return $r;
}
function calc_html($h = 'h2') {
    $ps = array_values(array_filter(published('products'), function ($p) { return kcal_avg($p) > 0 && $p['pack'] !== 'мешок'; }));
    if (!$ps) return '';
    $opt = ''; foreach ($ps as $p) $opt .= '<option value="' . kcal_avg($p) . '" data-price="' . ($p['unit'] === 'т' ? (float)$p['price'] : 0) . '">' . e($p['name']) . '</option>';
    return '<form class="calc" data-calc><div class="calc-in">
<label>Площадь дома, м²<span class="range"><input type="range" name="area_r" min="30" max="300" step="5" value="100" aria-label="Площадь дома ползунком"><input type="number" name="area" min="10" max="2000" value="100"></span></label>
<fieldset><legend>Какой дом</legend><div class="seg"><label><input type="radio" name="q" value="120"><span>Тёплый</span></label><label><input type="radio" name="q" value="180" checked><span>Средний</span></label><label><input type="radio" name="q" value="260"><span>Холодный</span></label></div></fieldset>
<fieldset><legend>Чем топите</legend><div class="seg"><label><input type="radio" name="k" value="0.6"><span>Печь</span></label><label><input type="radio" name="k" value="0.7" checked><span>Котёл, закладка вручную</span></label></div></fieldset>
<label>Уголь<select name="kcal">' . $opt . '</select></label></div>
<div class="calc-out" aria-live="polite"><p>На зиму понадобится примерно</p><p class="calc-num"><output data-t>4,1</output> т</p><p data-more>Займёт около 5 м³. Запас на морозы: ещё 10–15 %.</p><a class="btn" href="#zayavka" data-calc-go>Узнать цену с доставкой</a><noscript><p>Для расчёта включите JavaScript или позвоните нам.</p></noscript></div></form>';
}
function faq_html($items) { $h = '<div class="faq">'; foreach ($items as $q) $h .= '<details><summary>' . e($q['q']) . '</summary><div>' . md($q['a']) . '</div></details>'; return $h . '</div>'; }
function contacts_html() {
    ob_start(); $a = s('addresses'); ?>
<div class="cont"><div class="cont-list">
<?php foreach (s('phones') as $i => $p) echo '<p class="' . ($i ? 'c-tel' : 'c-tel c-main') . '"><span>' . e($p['label']) . '</span><a href="tel:' . tel($p['number']) . '">' . e($p['number']) . '</a></p>'; ?>
<p class="c-tel"><span>Почта</span><a href="mailto:<?= e(s('email')) ?>"><?= e(s('email')) ?></a></p>
<p class="msgs"><?php foreach (['telegram' => 'Telegram', 'whatsapp' => 'WhatsApp', 'max' => 'MAX'] as $k => $t) if (s($k)) echo '<a href="' . e(s($k)) . '" target="_blank" rel="noopener nofollow">' . $t . '</a>'; ?></p>
<?php foreach ($a as $x) echo '<p class="c-adr"><b>' . e($x['label']) . '</b><br>Рубцовск, ' . e($x['street']) . '<br>' . e(s('hours')) . '<br><a href="https://yandex.ru/maps/?' . ($x['lat'] ? 'rtext=~' . e($x['lat'] . ',' . $x['lon']) . '&amp;rtt=auto' : 'text=' . rawurlencode('Рубцовск, ' . $x['street'])) . '" target="_blank" rel="noopener">Построить маршрут</a></p>'; ?>
</div><?php if ($a[0]['lat']): ?><div class="map" data-map="https://yandex.ru/map-widget/v1/?ll=<?= e($a[0]['lon'] . '%2C' . $a[0]['lat']) ?>&amp;z=15&amp;pt=<?= e($a[0]['lon'] . '%2C' . $a[0]['lat']) ?>%2Cpm2rdm"><svg viewBox="0 0 600 400" preserveAspectRatio="xMidYMid slice" aria-hidden="true"><path d="M-20 330 210 210 380 150 640 40" class="rd rd1"/><path d="M120-10 210 210 260 420M380 150 450 420M420-10 380 150" class="rd"/><circle cx="300" cy="178" r="11"/></svg><button class="btn">Показать карту</button></div><?php endif; ?></div>
<?php return ob_get_clean();
}
function steps_html() { return '<ol class="steps"><li><h3>Звоните или оставляете заявку</h3><p>Скажите, чем топите, сколько угля нужно и куда везти.</p></li><li><h3>Называем сумму</h3><p>Проверяем наличие, подбираем фракцию и считаем уголь вместе с доставкой.</p></li><li><h3>Привозим или отпускаем со склада</h3><p>Договариваемся о дне. На склад можно приехать самому, адрес: Веселоярский тракт, 13А.</p></li></ol>'; }

// ---------- страницы ----------
function page_home($p) {
    $faq = array_slice(published('faq'), 0, 5); $ph = s('phones')[0]['number']; $hero = hero_media(); $vid = array_slice(media(null, 'video'), 0, 4); $gal = array_slice(array_values(array_filter(media('', 'photo'), function ($m) { return empty($m['hero']); })), 0, 6);
    ob_start(); ?>
<section class="hero<?= $hero ? ' hero-pic' : '' ?>"><div class="wrap hero-in"><h1><?= t($p['h1']) ?></h1><p class="lead"><?= t($p['lead']) ?></p>
<p class="cta"><a class="btn" href="#zayavka">Рассчитать с доставкой</a><a class="btn btn-line" href="tel:<?= tel($ph) ?>"><?= e($ph) ?></a></p></div>
<?php if ($hero && $hero['type'] === 'video'): ?><video class="hero-bg" src="/uploads/<?= e($hero['file']) ?>"<?= !empty($hero['poster']) ? ' poster="/uploads/' . e($hero['poster']) . '"' : '' ?> autoplay muted loop playsinline aria-hidden="true"></video><?php elseif ($hero): ?><img class="hero-bg" src="/uploads/<?= e($hero['file']) ?>"<?= srcset($hero['file'], $hero['w']) ?> sizes="(max-width:800px) 100vw, 55vw" alt="<?= e($hero['caption'] ?: 'Уголь в Рубцовске') ?>" fetchpriority="high"><?php endif; ?></section>
<section class="wrap sec"><div class="sec-head"><h2>Какой уголь выбрать</h2><p>Смотрите на размер куска: он должен проходить в топочную дверцу. Чем выше теплота и ниже зольность, тем меньше угля и золы.</p></div><?= rows_html(array_slice(published('products'), 0, 6)) ?><p class="all"><a class="btn btn-line" href="/ugol/">Весь уголь: ещё <?= max(0, count(published('products')) - 6) ?></a></p></section>
<?php if ($vid): ?><section class="dark"><div class="wrap sec"><div class="sec-head"><h2>Дробим, просеиваем, фасуем и проверяем в огне</h2><p>Видео с нашей базы. Нажмите, чтобы посмотреть.</p></div><div class="gal gal-v"><?php foreach ($vid as $m) echo media_html($m); ?></div></div></section><?php endif; ?>
<?php if ($gal): ?><section class="wrap sec"><div class="sec-head"><h2>Наша техника и склад</h2><p><a href="/foto-i-video/">Все фото и видео</a></p></div><div class="gal"><?php foreach ($gal as $m) echo media_html($m); ?></div></section><?php endif; ?>
<section class="band"><div class="wrap sec"><div class="sec-head"><h2>Сколько угля нужно на зиму</h2><p>Ориентир для дома в Рубцовске. Точный расход зависит от печи и утепления.</p></div><?= calc_html() ?></div></section>
<section class="wrap sec"><h2>Как заказать</h2><?= steps_html() ?></section>
<section class="wrap sec split"><div class="prose"><?= md($p['body']) ?></div><?= form_html() ?></section>
<section class="wrap sec split"><div><h2>Частые вопросы</h2><p><a href="/voprosy/">Все вопросы и ответы</a></p></div><?= faq_html($faq) ?></section>
<section class="wrap sec"><h2>Где нас найти</h2><?= contacts_html() ?></section><?php
    layout(meta($p, '/'), ob_get_clean());
}
function page_catalog($p) {
    $all = published('products'); $pack = ['bulk' => 'россыпь', 'bags' => 'мешок'][$p['id']] ?? null; $auto = $p['id'] === 'auto';
    $items = $pack ? array_values(array_filter($all, function ($x) use ($pack) { return $x['pack'] === $pack; })) : ($auto ? array_values(array_filter($all, function ($x) { return !empty($x['auto']); })) : $all);
    $path = "/{$p['slug']}/";
    $tabs = ''; foreach (['/ugol/' => 'Весь уголь', '/ugol/rossypyu/' => 'Россыпью', '/ugol/v-meshkah/' => 'Мешки и биг-бэги', '/ugol/dlya-avtomaticheskih-kotlov/' => 'Для автоматических котлов'] as $u => $t) $tabs .= '<a href="' . $u . '"' . ($u === $path ? ' aria-current="page"' : '') . '>' . $t . '</a>';
    $html = '<div class="wrap page"><h1>' . t($p['h1']) . '</h1><p class="lead">' . t($p['lead']) . '</p><nav class="tabs" aria-label="Вид отпуска">' . $tabs . '</nav>'
        . ($items ? rows_html($items, 'h2') : '<p>Сейчас здесь пусто. Позвоните, подскажем, что есть на складе.</p>') . '<div class="split sec"><div class="prose">' . md($p['body']) . '</div>' . form_html() . '</div></div>';
    $list = ['@type' => 'ItemList', 'name' => $p['h1'], 'itemListElement' => array_map(function ($x, $i) { return ['@type' => 'ListItem', 'position' => $i + 1, 'url' => base() . "/ugol/{$x['slug']}/", 'name' => $x['name']]; }, $items, array_keys($items))];
    $cr = ['/ugol/' => 'Уголь и цены']; if ($pack || $auto) $cr[$path] = $p['title'];
    layout(meta($p, $path) + ['crumbs' => $cr, 'ld' => [$list]], $html);
}
function page_product($p) {
    $path = "/ugol/{$p['slug']}/"; $pf = product_pic($p); $img = $pf ? '/uploads/' . $pf : '';
    $dl = ''; foreach (spec($p) as $k => $v) $dl .= '<div><dt>' . e($k) . '</dt><dd>' . e($v) . '</dd></div>';
    $ph = s('phones')[0]['number'];
    $other = array_slice(array_values(array_filter(published('products'), function ($x) use ($p) { return $x['id'] !== $p['id']; })), 0, 3);
    $pic = $img ? '<figure class="m prod-pic"><a href="' . e($img) . '" data-zoom><img src="' . e($img) . '" alt="' . e($p['name']) . '" fetchpriority="high"></a></figure>' : '';
    $more = ''; foreach (media($p['id']) as $m) if ($m['file'] !== $pf) $more .= media_html($m);
    if ($more) $pic .= '<div class="gal gal-s">' . $more . '</div>';
    $html = '<div class="wrap page"><div class="prod"><div><h1>' . t($p['name']) . '</h1><p class="lead">' . t($p['short']) . '</p>' . $pic . '</div><aside class="buy"><p>' . price_html($p) . '</p><dl>' . $dl . '</dl><a class="btn" href="#zayavka">Заказать</a><a class="btn btn-line" href="tel:' . tel($ph) . '">' . e($ph) . '</a></aside></div>'
        . '<div class="split sec"><div class="prose">' . md($p['body']) . '</div>' . form_html($p['name'], 'Заказать этот уголь') . '</div>'
        . ($other ? '<section class="sec"><h2>Сравните с другим углём</h2>' . rows_html($other) . '</section>' : '') . '</div>';
    $ld = [];
    if ((float)$p['price'] > 0) { // без цены разметка Product считается ошибкой
        $props = []; foreach (spec($p) as $k => $v) $props[] = ['@type' => 'PropertyValue', 'name' => $k, 'value' => $v];
        $offer = ['@type' => 'Offer', 'price' => (string)(float)$p['price'], 'priceCurrency' => 'RUB', 'url' => base() . $path, 'seller' => ['@id' => base() . '/#org'],
            'priceSpecification' => ['@type' => 'UnitPriceSpecification', 'price' => (string)(float)$p['price'], 'priceCurrency' => 'RUB', 'unitText' => $p['unit']]];
        if ($p['stock'] === 'в наличии') $offer['availability'] = 'https://schema.org/InStock'; elseif ($p['stock'] === 'под заказ') $offer['availability'] = 'https://schema.org/PreOrder';
        $ld[] = ['@type' => 'Product', 'name' => $p['name'], 'description' => $p['short'], 'category' => 'Уголь', 'image' => base() . ($img ?: og_image()), 'additionalProperty' => $props, 'offers' => $offer];
    }
    $p['seo_title'] = $p['seo_title'] ?: (mb_stripos($p['name'], 'уголь') === 0 ? '' : 'Уголь ') . $p['name'] . ' в Рубцовске | ' . s('name');
    $p['seo_desc'] = $p['seo_desc'] ?: clip(str_replace(' ()', '', $p['name'] . ' (' . implode(', ', array_filter([$p['kcal'] ? $p['kcal'] . ' ккал/кг' : '', $p['ash'] !== '' ? 'зола ' . $p['ash'] . ' %' : '', fraction($p)])) . '). ' . $p['short'] . ' Рубцовск, доставка по городу и району. Тел. ' . $ph), 185);
    layout(meta($p, $path) + ['crumbs' => ['/ugol/' => 'Уголь и цены', $path => $p['name']], 'ld' => $ld] + ($img ? ['image' => $img] : []), $html);
}
function page_media($p) {
    $all = media(); $h = ''; $ld = [];
    foreach ($all as $m) if ($m['type'] === 'video' && !empty($m['poster']) && $m['caption']) $ld[] = ['@type' => 'VideoObject', 'name' => $m['caption'], 'description' => $m['caption'] . '. Видео с базы ' . s('name') . ' в Рубцовске.', 'thumbnailUrl' => base() . '/uploads/' . $m['poster'], 'contentUrl' => base() . '/uploads/' . $m['file'], 'uploadDate' => $m['date'] . 'T12:00:00+07:00']; $n = 0; $v = ''; foreach ($all as $m) if ($m['type'] === 'video') $v .= media_html($m); else $h .= media_html($m, $n++ < 3);
    layout(meta($p, '/foto-i-video/') + ['noindex' => $all ? 0 : 1, 'ld' => $ld, 'crumbs' => ['/foto-i-video/' => $p['title']]], '<div class="wrap page"><h1>' . t($p['h1']) . '</h1><p class="lead">' . t($p['lead']) . '</p>' . ($all ? ($v ? '<h2 class="gh">Видео</h2><div class="gal gal-v">' . $v . '</div>' : '') . ($h ? '<h2 class="gh">Фото</h2><div class="gal">' . $h . '</div>' : '') : '<p>Фото ещё не добавлены. Позвоните, пришлём в мессенджер.</p>') . '<div class="split sec"><div class="prose">' . md($p['body']) . '</div>' . form_html() . '</div></div>');
}
function page_calc($p) {
    layout(meta($p, "/{$p['slug']}/") + ['crumbs' => ["/{$p['slug']}/" => $p['title']]], '<div class="wrap page"><h1>' . t($p['h1']) . '</h1><p class="lead">' . t($p['lead']) . '</p>' . calc_html() . '<div class="split sec"><div class="prose">' . md($p['body']) . '</div>' . form_html() . '</div></div>');
}
function page_faq($p) {
    $f = published('faq');
    layout(meta($p, "/{$p['slug']}/") + ['crumbs' => ["/{$p['slug']}/" => $p['title']], 'ld' => $f ? [ld_faq($f)] : []], '<div class="wrap page"><h1>' . t($p['h1']) . '</h1><div class="split">' . faq_html($f) . form_html('', 'Не нашли ответ? Перезвоним') . '</div></div>');
}
function page_articles($p) {
    $h = ''; foreach (published('articles') as $a) $h .= '<li><h2><a href="/stati/' . e($a['slug']) . '/">' . e($a['title']) . '</a></h2><p>' . e($a['lead']) . '</p></li>';
    layout(meta($p, '/stati/') + ['crumbs' => ['/stati/' => 'Статьи']], '<div class="wrap page"><h1>' . t($p['h1']) . '</h1><p class="lead">' . t($p['lead']) . '</p><ul class="arts">' . $h . '</ul></div>');
}
function page_article($a) {
    $path = "/stati/{$a['slug']}/"; $img = $a['photo'] ? '/uploads/' . $a['photo'] : '';
    $more = ''; foreach (published('articles') as $x) if ($x['id'] !== $a['id']) $more .= '<li><a href="/stati/' . e($x['slug']) . '/">' . e($x['title']) . '</a></li>';
    $ld = ['@type' => 'Article', 'headline' => $a['title'], 'description' => $a['seo_desc'], 'datePublished' => $a['date'], 'dateModified' => $a['updated'], 'image' => base() . ($img ?: og_image()), 'author' => ['@id' => base() . '/#org'], 'publisher' => ['@id' => base() . '/#org'], 'mainEntityOfPage' => base() . $path];
    $a['seo_title'] = $a['seo_title'] ?: $a['title'] . ' | ' . s('name');
    layout(meta($a, $path) + ['type' => 'article', 'crumbs' => ['/stati/' => 'Статьи', $path => $a['title']], 'ld' => [$ld]] + ($img ? ['image' => $img] : []),
        '<div class="wrap page"><article class="prose art"><h1>' . t($a['title']) . '</h1><p class="lead">' . t($a['lead']) . '</p>' . ($img ? '<img class="photo" src="' . e($img) . '" alt="' . e($a['title']) . '">' : '') . md($a['body']) . '<p class="date">Обновлено ' . ru_date($a['updated']) . '</p></article><div class="split sec"><div><h2>Ещё по теме</h2><ul class="more">' . $more . '</ul></div>' . form_html() . '</div></div>');
}
function page_contacts($p) {
    layout(meta($p, '/kontakty/') + ['crumbs' => ['/kontakty/' => 'Контакты']], '<div class="wrap page"><h1>' . t($p['h1']) . '</h1><p class="lead">' . t($p['lead']) . '</p>' . contacts_html() . '<div class="split sec"><div class="prose">' . md($p['body']) . (s('legal_name') ? '<h2>Реквизиты</h2><p>' . e(s('legal_name')) . (s('inn') ? '<br>ИНН ' . e(s('inn')) : '') . (s('ogrn') ? '<br>ОГРН ' . e(s('ogrn')) : '') . (s('legal_address') ? '<br>' . e(s('legal_address')) : '') . '</p>' : '<h2>Можно не звонить</h2><p>Оставьте телефон и пару слов о том, что нужно. Перезвоним в рабочее время.</p>') . '</div>' . form_html() . '</div></div>');
}
function page_text($p) {
    $path = "/{$p['slug']}/"; $body = $p['id'] === 'policy' ? legal_fill($p['body']) : $p['body'];
    layout(meta($p, $path) + ['crumbs' => [$path => $p['title']]], '<div class="wrap page"><h1>' . t($p['h1']) . '</h1>' . ($p['lead'] ? '<p class="lead">' . t($p['lead']) . '</p>' : '') . ($p['id'] === 'policy' ? '<div class="prose">' . md($body) . '</div>' : '<div class="split"><div class="prose">' . md($body) . '</div>' . form_html() . '</div>') . '</div>');
}
function page_thanks() { layout(['title' => 'Заявка отправлена', 'noindex' => 1], '<div class="wrap page"><h1>Заявка отправлена</h1><p class="lead">Перезвоним в рабочее время: ' . e(s('hours')) . '. Если срочно, звоните: <a href="tel:' . tel(s('phones')[0]['number']) . '">' . e(s('phones')[0]['number']) . '</a>.</p><p><a class="btn btn-line" href="/">На главную</a></p></div>'); }
function page_404() { http_response_code(404); layout(['title' => 'Страница не найдена', 'noindex' => 1], '<div class="wrap page"><h1>Такой страницы нет</h1><p class="lead">Возможно, адрес изменился. Посмотрите каталог угля или позвоните: <a href="tel:' . tel(s('phones')[0]['number']) . '">' . e(s('phones')[0]['number']) . '</a>.</p><p><a class="btn" href="/ugol/">Уголь и цены</a></p></div>'); }
