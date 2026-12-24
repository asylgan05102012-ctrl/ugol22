<?php
// Хранилище, помощники, разметка. PHP 7.4+
mb_internal_encoding('UTF-8');
date_default_timezone_set('Asia/Barnaul');
define('APP', __DIR__);
define('DATA', dirname(__DIR__) . '/data');
define('PUB', dirname(__DIR__) . '/public_html');

function data_dir() {
    if (!is_dir(DATA)) {
        if (!@mkdir(DATA, 0750, true)) { http_response_code(500); exit('Нет прав на создание папки data рядом с public_html.'); }
        file_put_contents(DATA . '/.htaccess', "Require all denied\n");
    }
    return DATA;
}
function load($name) {
    global $CACHE;
    if (isset($CACHE[$name])) return $CACHE[$name];
    $f = DATA . "/$name.json";
    if (is_file($f)) {
        $v = json_decode(file_get_contents($f), true);
        if (!is_array($v)) { http_response_code(500); error_log("Повреждён файл $f"); exit('Ошибка чтения данных сайта.'); }
        if ($name === 'settings') $v += require APP . '/seed/settings.php';
    } else {
        $s = APP . "/seed/$name.php";
        $v = is_file($s) ? require $s : [];
    }
    return $CACHE[$name] = $v;
}
/** Атомарное изменение файла данных под блокировкой */
function update($name, callable $fn) {
    global $CACHE;
    data_dir();
    $lock = fopen(DATA . "/$name.lock", 'c');
    flock($lock, LOCK_EX);
    unset($CACHE[$name]);
    $v = $fn(load($name));
    $tmp = DATA . "/$name.tmp";
    $json = json_encode($v, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    if ($json === false || file_put_contents($tmp, $json) === false || !rename($tmp, DATA . "/$name.json")) {
        flock($lock, LOCK_UN); throw new RuntimeException("Не удалось сохранить $name");
    }
    @chmod(DATA . "/$name.json", 0640);
    $CACHE[$name] = $v;
    flock($lock, LOCK_UN);
    return $v;
}
function s($key) { $x = load('settings'); return isset($x[$key]) ? $x[$key] : ''; }
function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
/** Неразрывный пробел после коротких слов, экранирование */
function t($v) { return str_replace('иг-б', "иг-\u{2060}б", preg_replace('/(?<=^|[\s(«\x{00A0}])(в|во|с|со|и|а|на|к|из|о|об|у|от|до|по|за|не|или|для|это|—)\s+/ui', "$1\u{00A0}", preg_replace('/ — /u', "\u{00A0}— ", e($v)))); }
function base() { return rtrim(s('base_url'), '/'); }
function asset($p) { $f = PUB . "/assets/$p"; return "/assets/$p?v=" . (is_file($f) ? filemtime($f) : 1); }
function tel($n) { $d = preg_replace('/\D/', '', $n); if (strlen($d) === 11 && $d[0] === '8') $d = '7' . substr($d, 1); return '+' . $d; }
function num($n, $d = 0) { return number_format((float)$n, $d, ',', "\u{00A0}"); }
function clip($t, $n) { $t = trim(preg_replace('/\s+/u', ' ', $t)); return mb_strlen($t) <= $n ? $t : rtrim(mb_substr($t, 0, $n - 1), " ,.;:") . '…'; }
function plain($md) { return trim(preg_replace(['/\[([^\]]+)\]\([^)]*\)/u', '/[*#>|]+/u', '/\s+/u'], ['$1', ' ', ' '], $md)); }
function ru_date($d) {
    $m = ['', 'января', 'февраля', 'марта', 'апреля', 'мая', 'июня', 'июля', 'августа', 'сентября', 'октября', 'ноября', 'декабря'];
    $t = strtotime($d); return date('j', $t) . ' ' . $m[(int)date('n', $t)] . ' ' . date('Y', $t);
}
function published($name) {
    $r = array_values(array_filter(load($name), function ($x) { return !empty($x['published']); }));
    usort($r, function ($a, $b) { return ((int)($a['sort'] ?? 0)) <=> ((int)($b['sort'] ?? 0)); });
    return $r;
}
function find_slug($name, $slug, $all = false) {
    foreach (load($name) as $x) if ($x['slug'] === $slug && ($all || !empty($x['published']))) return $x;
    return null;
}
function client_ip() { return $_SERVER['REMOTE_ADDR'] ?? '0'; }
/** true, если лимит попыток не исчерпан; $add — засчитать попытку */
function throttle($bucket, $max, $window, $add = true) {
    $ok = true;
    $key = $bucket . ':' . substr(hash('sha256', client_ip() . __FILE__), 0, 20);
    update('throttle', function ($d) use ($key, $max, $window, $add, &$ok) {
        $now = time();
        foreach ($d as $k => $v) { $d[$k] = array_values(array_filter($v, function ($t) use ($now) { return $t > $now - 3600; })); if (!$d[$k]) unset($d[$k]); }
        $hits = array_filter($d[$key] ?? [], function ($t) use ($now, $window) { return $t > $now - $window; });
        $ok = count($hits) < $max;
        if ($add && $ok) $d[$key][] = $now;
        return $d;
    });
    return $ok;
}

// ---------- простая разметка текста ----------
function md_inline($t) {
    $t = t($t);
    $t = preg_replace('/\*\*(.+?)\*\*/u', '<strong>$1</strong>', $t);
    return preg_replace_callback('/\[([^\]]+)\]\(([^)\s]+)\)/u', function ($m) {
        $u = $m[2];
        if (!preg_match('~^(/(?!/)|#|https?://|tel:|mailto:)~', $u)) return $m[1];
        $ext = preg_match('~^https?://~', $u) ? ' target="_blank" rel="noopener"' : '';
        return "<a href=\"$u\"$ext>{$m[1]}</a>";
    }, $t);
}
function md($text) {
    $out = ''; $blocks = preg_split('/\n\s*\n/', trim(str_replace("\r", '', $text)));
    foreach ($blocks as $b) {
        $b = trim($b); if ($b === '') continue;
        $lines = explode("\n", $b);
        if (preg_match('/^(#{2,3})\s+(.+)$/u', $lines[0], $m)) {
            $h = strlen($m[1]); $out .= "<h$h>" . md_inline($m[2]) . "</h$h>\n";
            array_shift($lines); if (!$lines) continue;
        }
        $f = $lines[0];
        if (preg_match('/^[-•]\s+/u', $f)) {
            $out .= '<ul>'; foreach ($lines as $l) $out .= '<li>' . md_inline(preg_replace('/^[-•]\s+/u', '', $l)) . '</li>'; $out .= "</ul>\n";
        } elseif (preg_match('/^\d+[.)]\s+/', $f)) {
            $out .= '<ol>'; foreach ($lines as $l) $out .= '<li>' . md_inline(preg_replace('/^\d+[.)]\s+/', '', $l)) . '</li>'; $out .= "</ol>\n";
        } elseif ($f[0] === '|') {
            $out .= '<div class="tbl"><table>';
            foreach ($lines as $i => $l) {
                $tag = $i ? 'td' : 'th'; $out .= '<tr>';
                foreach (explode('|', trim(trim($l), '|')) as $c) $out .= "<$tag>" . md_inline(trim($c)) . "</$tag>";
                $out .= '</tr>';
            }
            $out .= "</table></div>\n";
        } elseif ($f[0] === '>') {
            $out .= '<p class="note">' . implode('<br>', array_map(function ($l) { return md_inline(ltrim($l, '> ')); }, $lines)) . "</p>\n";
        } else $out .= '<p>' . implode('<br>', array_map('md_inline', $lines)) . "</p>\n";
    }
    return $out;
}

// ---------- товар ----------
/** Среднее значение теплоты: «5600–5850» → 5725 */
function kcal_avg($p) { preg_match_all('/\d{4}/', str_replace(' ', '', (string)$p['kcal']), $m); return $m[0] ? (int)round(array_sum($m[0]) / count($m[0])) : 0; }
function fraction($p) {
    if (($p['fraction_to'] ?? '') === '') return '';
    return (int)$p['fraction_from'] . '–' . (int)$p['fraction_to'] . ' мм';
}
function price_html($p) {
    if ((float)($p['price'] ?? 0) > 0) return '<b class="price">' . num($p['price']) . ' ₽</b> <span class="unit">за ' . ($p['unit'] === 'т' ? 'тонну' : e($p['unit'])) . '</span>';
    return '<b class="price price-ask">Цену на сегодня</b> <span class="unit">назовём по телефону</span>';
}
// ---------- фото и видео ----------
function media($product = null, $type = null) {
    return array_values(array_filter(published('media'), function ($m) use ($product, $type) {
        return ($product === null || $m['product'] === $product) && ($type === null || $m['type'] === $type) && is_file(PUB . '/uploads/' . $m['file']);
    }));
}
/** Уменьшенная копия фото, если она есть */
function thumb($file) { $t = preg_replace('/\.(webp|jpg)$/', '_640.$1', $file); return is_file(PUB . '/uploads/' . $t) ? $t : $file; }
function srcset($file, $w) { $t = thumb($file); return $t === $file || !$w ? '' : ' srcset="/uploads/' . e($t) . ' 640w, /uploads/' . e($file) . ' ' . (int)$w . 'w"'; }
function media_html($m, $eager = false) {
    $u = '/uploads/' . e($m['file']); $c = $m['caption'];
    if ($m['type'] === 'video') return '<figure class="m m-video"><video controls playsinline ' . (!empty($m['poster']) ? 'preload="none" poster="/uploads/' . e($m['poster']) . '" src="' . $u . '"' : 'preload="metadata" src="' . $u . '#t=0.1"') . ($c ? ' aria-label="' . e($c) . '"' : '') . '></video>' . ($c ? '<figcaption>' . t($c) . '</figcaption>' : '') . '</figure>';
    $w = !empty($m['w']) ? ' width="' . (int)$m['w'] . '" height="' . (int)$m['h'] . '"' : '';
    return '<figure class="m"><a href="' . $u . '" data-zoom><img src="/uploads/' . e(thumb($m['file'])) . '"' . $w . ' alt="' . e($c ?: 'Уголь на складе в Рубцовске') . '"' . ($eager ? '' : ' loading="lazy"') . '></a>' . ($c ? '<figcaption>' . t($c) . '</figcaption>' : '') . '</figure>';
}
function product_pic($p) {
    if ($p['photo'] && is_file(PUB . '/uploads/' . $p['photo'])) return $p['photo'];
    $m = media($p['id'], 'photo'); return $m ? $m[0]['file'] : '';
}
function hero_media() { foreach (media() as $m) if (!empty($m['hero'])) return $m; return null; }
function og_image() { return '/assets/img/og.png'; }

// ---------- микроразметка ----------
function ld($x) { return '<script type="application/ld+json">' . json_encode($x, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) . "</script>\n"; }
function ld_org() {
    $a = s('addresses'); $m = $a[0]; $b = base();
    $o = ['@type' => 'LocalBusiness', '@id' => "$b/#org", 'name' => s('name'), 'url' => "$b/", 'telephone' => tel(s('phones')[0]['number']), 'email' => s('email'),
        'image' => $b . og_image(), 'logo' => $b . '/assets/img/icon-512.png',
        'description' => 'Уголь россыпью, в мешках и биг-бэгах в Рубцовске, доставка своими машинами по городу и району.',
        'address' => ['@type' => 'PostalAddress', 'streetAddress' => $m['street'], 'addressLocality' => 'Рубцовск', 'addressRegion' => 'Алтайский край', 'addressCountry' => 'RU'],
        'openingHoursSpecification' => [['@type' => 'OpeningHoursSpecification', 'dayOfWeek' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'], 'opens' => s('opens'), 'closes' => s('closes')]],
        'areaServed' => [['@type' => 'City', 'name' => 'Рубцовск'], ['@type' => 'AdministrativeArea', 'name' => 'Рубцовский район']],
        'parentOrganization' => ['@type' => 'Organization', 'name' => s('parent_name'), 'url' => s('parent_url')]];
    if (!empty($m['lat'])) $o['geo'] = ['@type' => 'GeoCoordinates', 'latitude' => (float)$m['lat'], 'longitude' => (float)$m['lon']];
    if (s('legal_name')) $o['legalName'] = s('legal_name');
    if (s('inn')) $o['taxID'] = s('inn');
    return $o;
}
function ld_faq($items) {
    return ['@type' => 'FAQPage', 'mainEntity' => array_map(function ($q) {
        return ['@type' => 'Question', 'name' => $q['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => plain($q['a'])]];
    }, $items)];
}
