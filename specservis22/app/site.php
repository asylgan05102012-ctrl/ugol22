<?php
function site_run($path) {
    $m = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if ($path === '/robots.txt') return robots();
    if ($path === '/sitemap.xml') return sitemap();
    if ($path === '/site.webmanifest') {
        header('Content-Type: application/manifest+json');
        echo json_encode(['name' => s('name'), 'short_name' => s('name'), 'start_url' => '/', 'display' => 'browser', 'lang' => 'ru', 'background_color' => '#0c1014', 'theme_color' => '#17191b',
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
    if (!$p && preg_match('~^uslugi/([a-z0-9-]+)$~', $slug, $x) && ($g = find_slug('services', $x[1]))) return page_service($g);
    if (!$p && preg_match('~^raboty/([a-z0-9-]+)$~', $slug, $x) && ($g = find_slug('works', $x[1]))) return page_work($g);
    if (!$p) return page_404();
    $map = ['home' => 'page_home', 'services' => 'page_services', 'works' => 'page_works', 'oval' => 'page_oval', 'faq' => 'page_faq', 'articles' => 'page_articles', 'contacts' => 'page_contacts'];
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
    foreach (published('pages') as $p) $u[] = [$p['slug'] === '' ? '/' : "/{$p['slug']}/", $p['updated']];
    foreach (published('services') as $p) $u[] = ["/uslugi/{$p['slug']}/", $p['updated'], array_filter([item_pic($p)])];
    foreach (published('works') as $p) $u[] = ["/raboty/{$p['slug']}/", $p['updated'], array_filter([item_pic($p)])];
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
    $rows = ['Телефон' => $l['phone'], 'Имя' => $l['name'], 'Что нужно' => $l['product'], 'Размеры' => $l['amount'], 'Техника, узел' => $l['address'], 'Сообщение' => $l['message'], 'Страница' => $l['page'], 'Время' => $l['date']];
    $b = ''; foreach ($rows as $k => $v) if ($v !== '') $b .= "$k: $v\n";
    $b .= "\nВсе заявки: " . base() . "/admin/leads/\n";
    $h = parse_url(base(), PHP_URL_HOST);
    $ok = @mail($to, '=?UTF-8?B?' . base64_encode('Заявка на ремонт, ' . $l['phone']) . '?=', chunk_split(base64_encode($b)),
        "From: =?UTF-8?B?" . base64_encode(s('name')) . "?= <no-reply@$h>\r\nMIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64");
    if (!$ok) error_log('Не отправлено письмо о заявке ' . $l['id']);
}


// ---------- каркас ----------
function nav() { return ['/uslugi/' => 'Услуги', '/raboty/' => 'Наши работы', '/proverka-ovalnosti/' => 'Проверка овальности', '/stati/' => 'Статьи', '/o-kompanii/' => 'О компании', '/kontakty/' => 'Контакты']; }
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
    // тёмная шапка страницы: путь, заголовок и вводный текст
    $crumbHtml = str_replace('crumbs wrap', 'crumbs', $crumbHtml);
    if (strpos($html, '{{crumbs}}') !== false) $html = str_replace('{{crumbs}}', $crumbHtml, $html);
    else $html = preg_replace_callback('~^<div class="wrap page">(<h1>.*?</h1>(?:<p class="lead">.*?</p>)?)~s', function ($m) use ($crumbHtml) { return '<section class="ph"><div class="wrap">' . $crumbHtml . $m[1] . '</div></section><div class="wrap page">'; }, $html);
    $ph = s('phones')[0]['number']; $cur = strtok($_SERVER['REQUEST_URI'] ?? '/', '?');
    header('Content-Type: text/html; charset=utf-8');
    if ($noindex) header('X-Robots-Tag: noindex, nofollow');
?><!DOCTYPE html>
<html lang="ru">
<head>
<script>document.documentElement.className="js"</script>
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
<meta name="theme-color" content="#0c1014">
<link rel="icon" href="/assets/img/znak-ico.svg" type="image/svg+xml">
<link rel="icon" href="/assets/img/icon-192.png" sizes="192x192">
<link rel="apple-touch-icon" href="/assets/img/icon-192.png">
<link rel="manifest" href="/site.webmanifest">
<link rel="preload" href="/assets/fonts/rc.woff2" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="/assets/fonts/r.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= asset('css/site.css') ?>">
<?php if ($ld) echo ld(['@context' => 'https://schema.org', '@graph' => $ld]); ?>
</head>
<body>
<a class="skip" href="#main">К содержанию</a>
<header class="top"><div class="wrap top-in">
  <a class="logo" href="/" aria-label="<?= e(s('name')) ?>, на главную"><img src="<?= asset('img/logo-w.svg') ?>" width="1230" height="204" alt="<?= e(s('name')) ?>"></a>
  <button class="burger" aria-expanded="false" aria-controls="nav">Меню</button>
  <nav id="nav" class="nav" aria-label="Разделы"><?php foreach (nav() as $u => $t) echo '<a href="' . $u . '"' . (strpos($cur, $u) === 0 ? ' aria-current="' . ($cur === $u ? 'page' : 'true') . '"' : '') . '>' . $t . '</a>'; ?></nav>
  <a class="top-tel" href="tel:<?= tel($ph) ?>"><?= e($ph) ?></a>
</div></header>
<main id="main"><?= $html ?></main>
<footer class="foot"><div class="wrap foot-in">
  <div><img class="foot-logo" src="<?= asset('img/logo-stack-w.svg') ?>" width="1230" height="520" alt="<?= e(s('name')) ?>" loading="lazy"><p>Ремонтное направление компании <a href="<?= e(s('parent_url')) ?>" target="_blank" rel="noopener"><?= e(s('parent_name')) ?></a></p>
  <?php if (s('legal_name')): ?><p class="legal"><?= e(s('legal_name')) ?><?= s('inn') ? '<br>ИНН ' . e(s('inn')) : '' ?><?= s('ogrn') ? '<br>ОГРН ' . e(s('ogrn')) : '' ?></p><?php endif; ?></div>
  <nav aria-label="Услуги"><?php foreach (published('services') as $x) echo '<a href="/uslugi/' . e($x['slug']) . '/">' . e($x['name']) . '</a>'; ?></nav>
  <nav aria-label="О компании"><a href="/raboty/">Наши работы</a><a href="/proverka-ovalnosti/">Проверка овальности</a><a href="/o-kompanii/">О компании</a><a href="/voprosy/">Вопросы и ответы</a><a href="/stati/">Статьи</a></nav>
  <address><a class="foot-tel" href="tel:<?= tel($ph) ?>"><?= e($ph) ?></a><a href="mailto:<?= e(s('email')) ?>"><?= e(s('email')) ?></a><?php foreach (s('addresses') as $a) echo '<span>' . e($a['label'] . ': Рубцовск, ' . $a['street']) . '</span>'; ?><span><?= e(s('hours')) ?></span></address>
  <p class="foot-end">© <?= date('Y') ?> <?= e(s('name')) ?>. Сведения на сайте не являются публичной офертой. <a href="/politika/">Политика обработки персональных данных</a></p>
</div></footer>
<div class="bar"><a href="tel:<?= tel($ph) ?>">Позвонить</a><a class="bar-main" href="<?= strpos($html, 'id="zayavka"') ? '' : '/kontakty/' ?>#zayavka">Оставить заявку</a></div>
<?php if (preg_match('/^\d+$/', (string)s('metrika_id'))): ?><div class="cookie" hidden data-metrika="<?= e(s('metrika_id')) ?>"><p>Разрешите считать посещения через Яндекс Метрику? Это помогает улучшать сайт. <a href="/politika/">Подробнее</a></p><button data-yes>Разрешить</button><button data-no>Не нужно</button></div><?php endif; ?>
<?php if (strpos($html, 'data-bore') !== false): ?><script src="<?= asset('js/scene.js') ?>" defer></script>
<?php endif; ?><script src="<?= asset('js/site.js') ?>" defer></script>
</body></html><?php
}
function meta($p, $path) { return ['title' => $p['seo_title'] ?: ($p['h1'] ?? $p['title']), 'desc' => $p['seo_desc'] ?? '', 'path' => $path]; }
function legal_fill($t) {
    $l = s('legal_name') ? s('legal_name') . (s('inn') ? ', ИНН ' . s('inn') : '') . (s('legal_address') ? ', ' . s('legal_address') : '') : s('name') . ', Рубцовск, ' . s('addresses')[1]['street'];
    return str_replace(['{{legal}}', '{{email}}'], [$l, '[' . s('email') . '](mailto:' . s('email') . ')'], $t);
}


// ---------- блоки ----------
function msgs_html() { $h = ''; foreach (['max' => 'MAX', 'whatsapp' => 'WhatsApp', 'telegram' => 'Telegram'] as $k => $t) if (s($k)) $h .= '<a href="' . e(s($k)) . '" target="_blank" rel="noopener nofollow">' . $t . '</a>'; return $h; }
function form_html($product = '', $title = 'Рассчитать ремонт') {
    ob_start(); ?>
<form class="form" id="zayavka" action="/zayavka/" method="post">
  <h2><?= t($title) ?></h2>
  <p>Перезвоним в рабочее время. Есть фото узла? Пришлите сразу: <span class="form-msgs"><?= msgs_html() ?></span></p>
  <label>Телефон<input name="phone" type="tel" inputmode="tel" autocomplete="tel" required placeholder="8 923 000-00-00"></label>
  <label>Имя<input name="name" autocomplete="name" maxlength="80"></label>
  <label>Что нужно<select name="product"><option value="">Помогите определить</option><?php foreach (published('services') as $p) echo '<option' . ($p['name'] === $product ? ' selected' : '') . '>' . e($p['name']) . '</option>'; ?></select></label>
  <label>Размеры, мм<input name="amount" maxlength="60" placeholder="Диаметр и глубина"></label>
  <label class="wide">Техника или узел<input name="address" maxlength="200" placeholder="Например, ковш экскаватора"></label>
  <label class="wide">Что случилось<textarea name="message" rows="3" maxlength="1500"></textarea></label>
  <label class="hp" aria-hidden="true">Сайт<input name="website" tabindex="-1" autocomplete="off"></label>
  <label class="check wide"><input type="checkbox" name="consent" value="1" required><span>Согласен на обработку персональных данных по <a href="/politika/" target="_blank">условиям политики</a></span></label>
  <button class="btn wide">Отправить заявку</button>
  <p class="form-msg wide" role="status"></p>
</form><?php return ob_get_clean();
}
function tiles_html($items, $h = 'h3') {
    $o = '<div class="tiles">';
    foreach ($items as $p) { $pic = item_pic($p); $vid = $p['slug'] === 'naplavka-otverstij' ? media('w1', 'video') : [];
        $v = null; foreach ($vid as $m) if (strpos($m['file'], 'naplavka') !== false) $v = $m;
        $o .= '<article class="tile">' . ($v ? '<video data-auto muted loop playsinline preload="none" poster="/uploads/' . e($v['poster']) . '" src="/uploads/' . e($v['file']) . '" aria-hidden="true"></video>' : ($pic ? '<img src="/uploads/' . e(thumb($pic)) . '" alt="' . e($p['name']) . '" loading="lazy">' : ''))
            . "<div><$h><a href=\"/uslugi/" . e($p['slug']) . '/">' . t($p['name']) . "</a></$h><p>" . t($p['short']) . '</p>' . ($p['price'] !== '' ? '<p class="tile-price">' . e($p['price']) . '</p>' : '') . '</div></article>'; }
    return $o . '</div>';
}
function stage_html($m, $n = 0) {
    $c = $m['caption'];
    if ($m['type'] === 'video') $x = '<video data-auto muted loop playsinline ' . (!empty($m['poster']) ? 'preload="none" poster="/uploads/' . e($m['poster']) . '"' : 'preload="metadata"') . ' src="/uploads/' . e($m['file']) . '" aria-label="' . e($c) . '"></video>';
    else $x = '<a href="/uploads/' . e($m['file']) . '" data-zoom><img src="/uploads/' . e(thumb($m['file'])) . '" alt="' . e($c) . '" loading="lazy"></a>';
    return '<li><figure>' . $x . '<figcaption>' . t($c) . '</figcaption></figure></li>';
}
function film_html($w) {
    $ms = media($w['id']); if (!$ms) return '';
    return '<div class="film"><ol class="film-in" tabindex="0" aria-label="Этапы работы">' . implode('', array_map('stage_html', $ms)) . '</ol><div class="film-nav"><div class="film-bar"><i></i></div><button type="button" data-dir="-1" aria-label="Назад"></button><button type="button" data-dir="1" aria-label="Вперёд"></button></div></div>';
}
function oval_html() {
    return '<form class="oval" data-oval><div class="oval-in"><label>Диаметр в одну сторону, мм<input name="a" inputmode="decimal" value="82,4" autocomplete="off"></label><label>Диаметр поперёк, мм<input name="b" inputmode="decimal" value="80,1" autocomplete="off"></label><p class="oval-res" aria-live="polite">Овальность <b><output data-d>2,3</output> мм</b></p><p data-say>Введите свои замеры, числа выше взяты для примера.</p><a class="btn" href="#zayavka" data-oval-go>Отправить размеры мастеру</a></div>'
        . '<div class="oval-pic"><svg viewBox="-160 -160 320 320" aria-hidden="true"><circle class="o-ref" r="100"/><ellipse class="o-now" rx="124" ry="100"/><g class="o-dim"><path d="M-124 0H124" data-x/><path d="M0-100V100" data-y/></g></svg><p>Пунктир — круг по меньшему диаметру. Овальность на рисунке усилена.</p></div></form>';
}

// ---------- страницы ----------
function page_home($p) {
    $ph = s('phones')[0]['number']; $works = published('works'); $w1 = $works[0] ?? null; $do = $po = null;
    foreach (media() as $m) { if (strpos($m['file'], 'proushina-do.') !== false) $do = $m; if (strpos($m['file'], 'proushina-posle.') !== false) $po = $m; }
    ob_start(); ?>
<section class="bore" data-bore><div class="bore-pin">
<img class="bore-alt" src="<?= asset('img/scena.webp') ?>" alt="" width="1600" height="1000" fetchpriority="high"><canvas class="bore-gl" aria-hidden="true"></canvas><canvas class="bore-fx" aria-hidden="true"></canvas>
<svg class="bore-dim" aria-hidden="true"><g><path/><text>Ø</text></g></svg>
<div class="wrap bore-txt"><div class="bs bs0"><h1><?= t($p['h1']) ?></h1><p class="lead"><?= t($p['lead']) ?></p><p class="cta"><a class="btn" href="#zayavka">Рассчитать ремонт</a><a class="btn btn-line" href="tel:<?= tel($ph) ?>"><?= e($ph) ?></a></p></div>
<div class="bs"><h2>Отверстие разбило в&nbsp;эллипс</h2><p>Палец болтается, втулка не держится, каждый удар делает хуже. Ставим станок на деталь и&nbsp;ловим прежний центр.</p></div>
<div class="bs"><h2>Наплавляем новый металл</h2><p>Горелка идёт по&nbsp;кругу и&nbsp;кладёт валик за&nbsp;валиком. Цвета побежалости показывают, как остывает сталь.</p></div>
<div class="bs"><h2>Растачиваем начисто</h2><p>Резец снимает лишнее за&nbsp;несколько проходов. Стенка снова ровная по&nbsp;всей длине.</p></div>
<div class="bs"><h2>Заводской размер</h2><p>Круглое отверстие, плотная посадка. Можно ставить втулку или подшипник.</p><p class="cta"><a class="btn" href="#zayavka">Отправить свою деталь на&nbsp;расчёт</a></p></div></div>
<div class="bore-rail" aria-hidden="true"><i></i></div></div></section>
<section class="wrap sec"><div class="head"><h2>Что восстанавливаем</h2><p>Сварка, наплавка и&nbsp;расточка в&nbsp;одних руках. <a href="/uslugi/">Все услуги</a></p></div><?= tiles_html(published('services')) ?></section>
<?php if ($w1 && ($f = film_html($w1))): ?><section class="dark sec"><div class="wrap head"><h2><?= t($w1['title']) ?></h2><p><?= t($w1['lead']) ?> <a href="/raboty/<?= e($w1['slug']) ?>/">Подробнее о&nbsp;работе</a></p></div><?= $f ?></section><?php endif; ?>
<?php if ($do && $po): ?><section class="wrap sec duo"><h2>Было и&nbsp;стало</h2><figure><a href="/uploads/<?= e($do['file']) ?>" data-zoom><img src="/uploads/<?= e(thumb($do['file'])) ?>" alt="<?= e($do['caption']) ?>" loading="lazy"></a><figcaption>Рваный край, втулка здесь не&nbsp;удержится</figcaption></figure><figure><a href="/uploads/<?= e($po['file']) ?>" data-zoom><img src="/uploads/<?= e(thumb($po['file'])) ?>" alt="<?= e($po['caption']) ?>" loading="lazy"></a><figcaption>Ровная стенка после расточки</figcaption></figure></section><?php endif; ?>
<section class="steel sec"><div class="wrap"><div class="head"><h2>Насколько разбито ваше отверстие</h2><p>Замерьте диаметр крест-накрест. <a href="/stati/kak-izmerit-ovalnost/">Как мерить правильно</a></p></div><?= oval_html() ?></div></section>
<section class="wrap sec split"><div class="prose"><?= md($p['body']) ?></div><?= form_html() ?></section>
<section class="wrap sec split"><div><h2>Частые вопросы</h2><p class="under"><a href="/voprosy/">Все вопросы и&nbsp;ответы</a></p></div><?= faq_html(array_slice(published('faq'), 0, 5)) ?></section>
<section class="dark sec"><div class="wrap"><h2>Где нас найти</h2><?= contacts_html() ?></div></section><?php
    layout(meta($p, '/'), ob_get_clean());
}
function page_services($p) {
    $all = published('services');
    $list = ['@type' => 'ItemList', 'name' => $p['h1'], 'itemListElement' => array_map(function ($x, $i) { return ['@type' => 'ListItem', 'position' => $i + 1, 'url' => base() . "/uslugi/{$x['slug']}/", 'name' => $x['name']]; }, $all, array_keys($all))];
    layout(meta($p, '/uslugi/') + ['crumbs' => ['/uslugi/' => 'Услуги'], 'ld' => [$list]], '<div class="wrap page"><h1>' . t($p['h1']) . '</h1><p class="lead">' . t($p['lead']) . '</p>' . tiles_html($all, 'h2') . '<div class="split sec"><div class="prose">' . md($p['body']) . '</div>' . form_html() . '</div></div>');
}
function page_service($p) {
    $path = "/uslugi/{$p['slug']}/"; $pic = item_pic($p); $ph = s('phones')[0]['number'];
    $map = ['posadochnye-mesta-pod-podshipniki' => 'w1', 'naplavka-otverstij' => 'w1', 'rastochka-otverstij' => 'w3', 'remont-kovshej' => 'w2', 'svarochnye-raboty' => 'w2', 'proushiny-spectehniki' => 'w3']; $w = null;
    foreach (published('works') as $x) if ($x['id'] === ($map[$p['slug']] ?? '')) $w = $x;
    $own = media($p['id']); $film = $own ? film_html($p) : ($w ? film_html($w) : '');
    $other = array_slice(array_values(array_filter(published('services'), function ($x) use ($p) { return $x['id'] !== $p['id']; })), 0, 3);
    $html = '<section class="ph ph-pic">' . ($pic ? '<img class="ph-img" src="/uploads/' . e($pic) . '" alt="' . e($p['name']) . '" fetchpriority="high">' : '') . '<div class="wrap">{{crumbs}}<h1>' . t($p['name']) . '</h1><p class="lead">' . t($p['short']) . '</p>' . ($p['price'] !== '' ? '<p class="ph-price">' . e($p['price']) . '</p>' : '') . '<p class="cta"><a class="btn" href="#zayavka">Рассчитать ремонт</a><a class="btn btn-line" href="tel:' . tel($ph) . '">' . e($ph) . '</a></p></div></section>'
        . '<div class="wrap page"><div class="split"><div class="prose">' . md($p['body']) . '</div>' . form_html($p['name']) . '</div></div>'
        . ($film ? '<section class="dark sec"><div class="wrap head"><h2>' . ($own || !$w ? 'Как это выглядит' : t($w['title'])) . '</h2>' . ($own || !$w ? '' : '<p>' . t($w['lead']) . ' <a href="/raboty/' . e($w['slug']) . '/">Подробнее о работе</a></p>') . '</div>' . $film . '</section>' : '')
        . '<section class="wrap sec"><h2>Другие услуги</h2>' . tiles_html($other) . '</section>';
    $o = ['@type' => 'Service', 'name' => $p['name'], 'serviceType' => $p['name'], 'description' => $p['short'], 'provider' => ['@id' => base() . '/#org'], 'areaServed' => ['@type' => 'City', 'name' => 'Рубцовск'], 'url' => base() . $path];
    if ($pic) $o['image'] = base() . '/uploads/' . $pic;
    $p['seo_title'] = $p['seo_title'] ?: $p['name'] . ' в Рубцовске | ' . s('name');
    $p['seo_desc'] = $p['seo_desc'] ?: clip($p['name'] . ' в Рубцовске. ' . $p['short'] . ' Расчёт по фото и размерам. Тел. ' . $ph, 180);
    layout(meta($p, $path) + ['crumbs' => ['/uslugi/' => 'Услуги', $path => $p['name']], 'ld' => [$o]] + ($pic ? ['image' => '/uploads/' . $pic] : []), $html);
}
function page_works($p) {
    $h = ''; foreach (published('works') as $w) { $n = count(media($w['id'])); $h .= '<article class="job"><a class="job-pic" href="/raboty/' . e($w['slug']) . '/" tabindex="-1" aria-hidden="true">' . (item_pic($w) ? '<img src="/uploads/' . e(thumb(item_pic($w))) . '" alt="" loading="lazy">' : '') . '</a><div><h2><a href="/raboty/' . e($w['slug']) . '/">' . t($w['title']) . '</a></h2><p>' . t($w['lead']) . '</p>' . ($n ? '<p class="job-n">Фото и видео: ' . $n . '</p>' : '') . '</div></article>'; }
    layout(meta($p, '/raboty/') + ['crumbs' => ['/raboty/' => 'Наши работы']], '<div class="wrap page"><h1>' . t($p['h1']) . '</h1><p class="lead">' . t($p['lead']) . '</p><div class="jobs">' . $h . '</div><div class="split sec"><div class="prose">' . (md($p['body']) ?: '<h2>Похожая поломка?</h2><p>Пришлите фото и размеры. Скажем, что понадобится и сколько это стоит.</p>') . '</div>' . form_html() . '</div></div>');
}
function page_work($w) {
    $path = "/raboty/{$w['slug']}/"; $pic = item_pic($w); $ld = [];
    foreach (media($w['id'], 'video') as $m) if (!empty($m['poster'])) $ld[] = ['@type' => 'VideoObject', 'name' => $m['caption'], 'description' => $m['caption'] . '. ' . $w['title'] . ', ' . s('name') . '.', 'thumbnailUrl' => base() . '/uploads/' . $m['poster'], 'contentUrl' => base() . '/uploads/' . $m['file'], 'uploadDate' => ($m['date'] ?: '2026-12-24') . 'T12:00:00+07:00'];
    $ld[] = ['@type' => 'Article', 'headline' => $w['title'], 'description' => $w['lead'], 'datePublished' => '2026-12-24', 'dateModified' => $w['updated'], 'image' => base() . ($pic ? '/uploads/' . $pic : og_image()), 'author' => ['@id' => base() . '/#org'], 'publisher' => ['@id' => base() . '/#org'], 'mainEntityOfPage' => base() . $path];
    $w['seo_title'] = $w['seo_title'] ?: $w['title'] . ' | ' . s('name'); $w['seo_desc'] = $w['seo_desc'] ?: clip($w['lead'] . ' Фото и видео каждого этапа. ' . s('name') . ', Рубцовск.', 180);
    layout(meta($w, $path) + ['type' => 'article', 'crumbs' => ['/raboty/' => 'Наши работы', $path => $w['title']], 'ld' => $ld] + ($pic ? ['image' => '/uploads/' . $pic] : []),
        '<section class="ph"><div class="wrap">{{crumbs}}<h1>' . t($w['title']) . '</h1><p class="lead">' . t($w['lead']) . '</p></div></section><section class="dark film-top">' . film_html($w) . '</section><div class="wrap page"><div class="split"><div class="prose">' . ($w['customer'] ? '<p class="who">Заказчик: ' . e($w['customer']) . '</p>' : '') . md($w['body']) . '</div>' . form_html() . '</div></div>');
}
function page_oval($p) {
    layout(meta($p, "/{$p['slug']}/") + ['crumbs' => ["/{$p['slug']}/" => $p['title']]], '<div class="wrap page"><h1>' . t($p['h1']) . '</h1><p class="lead">' . t($p['lead']) . '</p>' . oval_html() . '<div class="split sec"><div class="prose">' . md($p['body']) . '</div>' . form_html() . '</div></div>');
}
function faq_html($items) { $h = '<div class="faq">'; foreach ($items as $q) $h .= '<details><summary>' . e($q['q']) . '</summary><div>' . md($q['a']) . '</div></details>'; return $h . '</div>'; }
function contacts_html() {
    ob_start(); $a = s('addresses'); ?>
<div class="cont"><div class="cont-list">
<?php foreach (s('phones') as $i => $p) echo '<p class="' . ($i ? 'c-tel' : 'c-tel c-main') . '"><span>' . e($p['label']) . '</span><a href="tel:' . tel($p['number']) . '">' . e($p['number']) . '</a></p>'; ?>
<p class="c-tel"><span>Почта</span><a href="mailto:<?= e(s('email')) ?>"><?= e(s('email')) ?></a></p>
<p class="msgs"><?php foreach (['telegram' => 'Telegram', 'whatsapp' => 'WhatsApp', 'max' => 'MAX'] as $k => $t) if (s($k)) echo '<a href="' . e(s($k)) . '" target="_blank" rel="noopener nofollow">' . $t . '</a>'; ?></p>
<?php foreach ($a as $x) echo '<p class="c-adr"><b>' . e($x['label']) . '</b><br>Рубцовск, ' . e($x['street']) . '<br>' . e(s('hours')) . '<br><a href="https://yandex.ru/maps/?' . ($x['lat'] ? 'rtext=~' . e($x['lat'] . ',' . $x['lon']) . '&amp;rtt=auto' : 'text=' . rawurlencode('Рубцовск, ' . $x['street'])) . '" target="_blank" rel="noopener">Построить маршрут</a></p>'; ?>
</div><?php $pts = array_values(array_filter($a, function ($x) { return $x['lat'] && $x['lon']; })); if ($pts):
    $pt = implode('~', array_map(function ($x, $i) { return $x['lon'] . ',' . $x['lat'] . ',pm2rdm' . ($i + 1); }, $pts, array_keys($pts)));
    $src = function ($lon, $lat, $z) use ($pt) { return 'https://yandex.ru/map-widget/v1/?ll=' . rawurlencode("$lon,$lat") . "&z=$z&pt=" . rawurlencode($pt); };
    $all = $src(array_sum(array_column($pts, 'lon')) / count($pts), array_sum(array_column($pts, 'lat')) / count($pts), count($pts) > 1 ? 16 : 17); ?>
<div class="map-box"><div class="map-tabs" role="group" aria-label="Точки на карте"><?php if (count($pts) > 1): ?><button aria-pressed="true" data-src="<?= e($all) ?>">Оба адреса</button><?php endif; foreach ($pts as $i => $x) echo '<button aria-pressed="false" data-src="' . e($src($x['lon'], $x['lat'], 17)) . '"><b>' . ($i + 1) . '</b> ' . e($x['label'] . ', ' . preg_replace('/^.*,\s*/u', '', $x['street'])) . '</button>'; ?></div>
<div class="map" data-map="<?= e($all) ?>"><noscript><a href="https://yandex.ru/maps/?pt=<?= e($pt) ?>&amp;z=16">Открыть карту</a></noscript></div></div><?php endif; ?></div>
<?php return ob_get_clean();
}
function page_faq($p) {
    $f = published('faq');
    layout(meta($p, "/{$p['slug']}/") + ['crumbs' => ["/{$p['slug']}/" => $p['title']], 'ld' => $f ? [ld_faq($f)] : []], '<div class="wrap page"><h1>' . t($p['h1']) . '</h1><div class="split">' . faq_html($f) . form_html('', 'Не нашли ответ? Спросите мастера') . '</div></div>');
}
function page_articles($p) {
    $h = ''; foreach (published('articles') as $a) $h .= '<li>' . ($a['photo'] ? '<img src="/uploads/' . e(thumb($a['photo'])) . '" alt="" loading="lazy">' : '') . '<div><h2><a href="/stati/' . e($a['slug']) . '/">' . t($a['title']) . '</a></h2><p>' . t($a['lead']) . '</p></div></li>';
    layout(meta($p, '/stati/') + ['crumbs' => ['/stati/' => 'Статьи']], '<div class="wrap page"><h1>' . t($p['h1']) . '</h1><p class="lead">' . t($p['lead']) . '</p><ul class="arts">' . $h . '</ul></div>');
}
function page_article($a) {
    $path = "/stati/{$a['slug']}/"; $img = $a['photo'] ? '/uploads/' . $a['photo'] : '';
    $more = ''; foreach (published('articles') as $x) if ($x['id'] !== $a['id']) $more .= '<li><a href="/stati/' . e($x['slug']) . '/">' . e($x['title']) . '</a></li>';
    $ld = ['@type' => 'Article', 'headline' => $a['title'], 'description' => $a['seo_desc'], 'datePublished' => $a['date'], 'dateModified' => $a['updated'], 'image' => base() . ($img ?: og_image()), 'author' => ['@id' => base() . '/#org'], 'publisher' => ['@id' => base() . '/#org'], 'mainEntityOfPage' => base() . $path];
    $a['seo_title'] = $a['seo_title'] ?: $a['title'] . ' | ' . s('name');
    layout(meta($a, $path) + ['type' => 'article', 'crumbs' => ['/stati/' => 'Статьи', $path => $a['title']], 'ld' => [$ld]] + ($img ? ['image' => $img] : []),
        '<div class="wrap page"><h1>' . t($a['title']) . '</h1><p class="lead">' . t($a['lead']) . '</p><article class="prose art">' . ($img ? '<img class="photo" src="' . e($img) . '" alt="' . e($a['title']) . '">' : '') . md($a['body']) . '<p class="date">Обновлено ' . ru_date($a['updated']) . '</p></article><div class="split sec"><div><h2>Ещё по теме</h2><ul class="more">' . $more . '</ul></div>' . form_html() . '</div></div>');
}
function page_contacts($p) {
    layout(meta($p, '/kontakty/') + ['crumbs' => ['/kontakty/' => 'Контакты']], '<div class="wrap page"><h1>' . t($p['h1']) . '</h1><p class="lead">' . t($p['lead']) . '</p>' . contacts_html() . '<div class="split sec"><div class="prose">' . md($p['body']) . (s('legal_name') ? '<h2>Реквизиты</h2><p>' . e(s('legal_name')) . (s('inn') ? '<br>ИНН ' . e(s('inn')) : '') . (s('ogrn') ? '<br>ОГРН ' . e(s('ogrn')) : '') . (s('legal_address') ? '<br>' . e(s('legal_address')) : '') . '</p>' : '<h2>Что прислать</h2><p>Общее фото узла, крупно отверстие, диаметр в двух направлениях и модель техники. По ним мастер поймёт, что нужно сделать.</p>') . '</div>' . form_html() . '</div></div>');
}
function page_text($p) {
    $path = "/{$p['slug']}/"; $body = $p['id'] === 'policy' ? legal_fill($p['body']) : $p['body'];
    layout(meta($p, $path) + ['crumbs' => [$path => $p['title']]], '<div class="wrap page"><h1>' . t($p['h1']) . '</h1>' . ($p['lead'] ? '<p class="lead">' . t($p['lead']) . '</p>' : '') . ($p['id'] === 'policy' ? '<div class="prose">' . md($body) . '</div>' : '<div class="split"><div class="prose">' . md($body) . '</div>' . form_html() . '</div>') . '</div>');
}
function page_thanks() { layout(['title' => 'Заявка отправлена', 'noindex' => 1], '<div class="wrap page"><h1>Заявка отправлена</h1><p class="lead">Перезвоним в рабочее время: ' . e(s('hours')) . '. Если срочно, звоните: <a href="tel:' . tel(s('phones')[0]['number']) . '">' . e(s('phones')[0]['number']) . '</a>.</p><p><a class="btn btn-line" href="/">На главную</a></p></div>'); }
function page_404() { http_response_code(404); layout(['title' => 'Страница не найдена', 'noindex' => 1], '<div class="wrap page"><h1>Такой страницы нет</h1><p class="lead">Возможно, адрес изменился. Посмотрите услуги или позвоните: <a href="tel:' . tel(s('phones')[0]['number']) . '">' . e(s('phones')[0]['number']) . '</a>.</p><p><a class="btn" href="/uslugi/">Услуги</a></p></div>'); }

