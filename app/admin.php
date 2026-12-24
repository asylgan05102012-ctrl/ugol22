<?php
function admin_schema($t) {
    $seo = [['seo_title', 'Заголовок для поиска', 'text', 'До 60–70 знаков. Пусто — подставим название.'], ['seo_desc', 'Описание для поиска', 'area', 'До 160–180 знаков.']];
    $x = [
        'products' => ['title' => 'Уголь', 'one' => 'товар', 'url' => '/ugol/', 'fields' => array_merge([
            ['name', 'Название', 'text', '', 1], ['slug', 'Адрес страницы', 'slug', 'Латиница, цифры и дефис. Пусто — сделаем из названия.'],
            ['price', 'Цена, ₽', 'num', 'Пусто — на сайте будет «Цену на сегодня назовём по телефону».'], ['unit', 'Цена за', ['т', 'мешок', 'биг-бэг']],
            ['stock', 'Наличие', ['', 'в наличии', 'под заказ']], ['pack', 'Как отпускаем', ['россыпь', 'мешок']],
            ['grade', 'Марка', 'text'], ['origin', 'Откуда', 'text'], ['fraction_from', 'Кусок от, мм', 'num'], ['fraction_to', 'Кусок до, мм', 'num'],
            ['kcal', 'Теплота, ккал/кг', 'str', 'Можно диапазон: 5600–5850'], ['ash', 'Зольность, %', 'str', 'Например: 15, 7–9 или до 6'], ['caking', 'Спекание', ['', 'спекается', 'не спекается']], ['moisture', 'Влажность, %', 'num'], ['sort', 'Порядок', 'num', 'Меньше — выше в списке.'],
            ['photo', 'Фото', 'photo'], ['short', 'Коротко', 'area', 'Одно-два предложения для каталога.'], ['body', 'Описание', 'md'], ['auto', 'Подходит для автоматических котлов', 'bool'], ['published', 'Показывать на сайте', 'bool']], $seo)],
        'pages' => ['title' => 'Страницы', 'one' => 'страницу', 'url' => '/', 'fields' => array_merge([
            ['title', 'Название в меню', 'text', '', 1], ['slug', 'Адрес страницы', 'slug', 'Например: akcii'], ['h1', 'Заголовок на странице', 'text', '', 1], ['lead', 'Вводный текст', 'area'], ['body', 'Текст', 'md'], ['published', 'Показывать на сайте', 'bool']], $seo)],
        'articles' => ['title' => 'Статьи', 'one' => 'статью', 'url' => '/stati/', 'fields' => array_merge([
            ['title', 'Заголовок', 'text', '', 1], ['slug', 'Адрес страницы', 'slug', 'Пусто — сделаем из заголовка.'], ['lead', 'Вводный текст', 'area'], ['photo', 'Фото', 'photo'], ['body', 'Текст', 'md'], ['date', 'Дата', 'date'], ['sort', 'Порядок', 'num'], ['published', 'Показывать на сайте', 'bool']], $seo)],
        'faq' => ['title' => 'Вопросы', 'one' => 'вопрос', 'url' => null, 'fields' => [['q', 'Вопрос', 'text', '', 1], ['a', 'Ответ', 'md'], ['sort', 'Порядок', 'num'], ['published', 'Показывать на сайте', 'bool']]],
    ];
    return $x[$t] ?? null;
}
function translit($s) {
    $m = ['а'=>'a','б'=>'b','в'=>'v','г'=>'g','д'=>'d','е'=>'e','ё'=>'e','ж'=>'zh','з'=>'z','и'=>'i','й'=>'j','к'=>'k','л'=>'l','м'=>'m','н'=>'n','о'=>'o','п'=>'p','р'=>'r','с'=>'s','т'=>'t','у'=>'u','ф'=>'f','х'=>'h','ц'=>'c','ч'=>'ch','ш'=>'sh','щ'=>'sch','ъ'=>'','ы'=>'y','ь'=>'','э'=>'e','ю'=>'yu','я'=>'ya'];
    return trim(preg_replace('/[^a-z0-9]+/', '-', strtr(mb_strtolower($s), $m)), '-');
}
function is_https() { return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https'; }
function go($u, $msg = null, $bad = false) { if ($msg !== null) $_SESSION['flash'] = [$msg, $bad]; header("Location: $u", true, 303); exit; }
function post($k, $n = 60000) { return isset($_POST[$k]) && is_string($_POST[$k]) ? mb_substr(trim(str_replace("\r", '', $_POST[$k])), 0, $n) : ''; }
function csrf_field() { return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">'; }

function admin_run($path) {
    data_dir();
    session_name('ugol_admin');
    session_set_cookie_params(['lifetime' => 0, 'path' => '/admin', 'secure' => is_https(), 'httponly' => true, 'samesite' => 'Strict']);
    session_start();
    header('Cache-Control: no-store'); header('X-Robots-Tag: noindex, nofollow'); header('X-Frame-Options: DENY');
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data: blob:; media-src 'self'; style-src 'self' 'unsafe-inline'; frame-ancestors 'none'; form-action 'self'");
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(20));
    if (substr($path, -1) !== '/') { header("Location: $path/", true, 301); return; }
    $post = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
    if ($post && !hash_equals($_SESSION['csrf'], post('csrf'))) { http_response_code(403); go('/admin/', 'Сеанс устарел или файл слишком большой. Повторите действие.', true); }
    $user = load('admin'); $seg = array_values(array_filter(explode('/', trim(substr($path, 6), '/')), 'strlen'));
    if (!$user) return admin_setup($post);
    if (empty($_SESSION['ok']) || $_SESSION['ok'] !== substr(hash('sha256', $user['hash']), 0, 16)) return admin_login($post, $user);
    $a = $seg[0] ?? ''; $id = $seg[1] ?? '';
    if ($a === 'logout' && $post) { $_SESSION = []; session_destroy(); header('Location: /admin/', true, 303); return; }
    if ($a === '') return admin_home();
    if ($a === 'leads') return admin_leads($post, $id);
    if ($a === 'media') return admin_media($post, $id);
    if ($a === 'settings') return admin_settings($post);
    if ($a === 'password' && $post) return admin_password($user);
    if ($a === 'backup') return admin_backup();
    if ($sc = admin_schema($a)) return $id === '' ? admin_list($a, $sc) : admin_edit($a, $sc, $id, $post);
    http_response_code(404); admin_page('Не найдено', '<p>Такого раздела нет.</p>');
}
function admin_setup($post) {
    $kf = DATA . '/setup-key.txt';
    if (!is_file($kf)) { file_put_contents($kf, bin2hex(random_bytes(8)) . "\n"); chmod($kf, 0640); }
    $err = '';
    if ($post) {
        if (!throttle('setup', 10, 900)) $err = 'Слишком много попыток. Подождите 15 минут.';
        elseif (!hash_equals(trim(file_get_contents($kf)), post('key'))) $err = 'Ключ не подошёл. Скопируйте его из файла data/setup-key.txt.';
        elseif (mb_strlen(post('login')) < 3) $err = 'Логин короче трёх знаков.';
        elseif (mb_strlen(post('pass')) < 10) $err = 'Пароль короче десяти знаков.';
        elseif (post('pass') !== post('pass2')) $err = 'Пароли не совпали.';
        else {
            update('admin', function () { return ['login' => post('login'), 'hash' => password_hash(post('pass'), PASSWORD_DEFAULT)]; });
            unlink($kf); go('/admin/', 'Доступ создан. Войдите с новым паролем.');
        }
    }
    admin_page('Первый вход', ($err ? '<p class="flash bad">' . e($err) . '</p>' : '') . '<p>На хостинге рядом с папкой public_html появился файл <b>data/setup-key.txt</b>. Скопируйте из него ключ: так сайт убедится, что вы его владелец.</p><form method="post">' . csrf_field() . '<label>Ключ из файла<input name="key" required autocomplete="off"></label><label>Придумайте логин<input name="login" required autocomplete="username" value="' . e(post('login')) . '"></label><label>Придумайте пароль<small>Не короче 10 знаков</small><input type="password" name="pass" required minlength="10" autocomplete="new-password"></label><label>Пароль ещё раз<input type="password" name="pass2" required autocomplete="new-password"></label><button class="b">Создать доступ</button></form>', false);
}
function admin_login($post, $user) {
    $err = '';
    if ($post) {
        if (!throttle('login', 7, 900, false)) $err = 'Слишком много попыток. Подождите 15 минут.';
        else {
            $ok = password_verify(post('pass'), $user['hash']);
            if ($ok && hash_equals($user['login'], post('login'))) { session_regenerate_id(true); $_SESSION['ok'] = substr(hash('sha256', $user['hash']), 0, 16); go('/admin/'); }
            throttle('login', 7, 900); $err = 'Логин или пароль не подошли.';
        }
    }
    admin_page('Вход', ($err ? '<p class="flash bad">' . e($err) . '</p>' : '') . '<form method="post">' . csrf_field() . '<label>Логин<input name="login" required autocomplete="username"></label><label>Пароль<input type="password" name="pass" required autocomplete="current-password"></label><button class="b">Войти</button></form>', false);
}
function admin_page($title, $html, $menu = true) {
    $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']);
    $new = $menu ? count(array_filter(load('leads'), function ($l) { return $l['status'] === 'new'; })) : 0;
    $cur = $_SERVER['REQUEST_URI'] ?? '';
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><html lang="ru"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex"><title>' . e($title) . ' | Админка</title><link rel="icon" href="/assets/img/icon-48.png"><link rel="stylesheet" href="' . asset('css/admin.css') . '"></head><body class="' . ($menu ? '' : 'solo') . '">';
    if ($menu) {
        echo '<aside><a class="site" href="/" target="_blank">' . e(s('name')) . '<small>Открыть сайт</small></a><nav>';
        foreach (['/admin/' => 'Обзор', '/admin/leads/' => 'Заявки', '/admin/products/' => 'Уголь', '/admin/media/' => 'Фото и видео', '/admin/pages/' => 'Страницы', '/admin/articles/' => 'Статьи', '/admin/faq/' => 'Вопросы', '/admin/settings/' => 'Настройки'] as $u => $t)
            echo '<a href="' . $u . '"' . (($u === '/admin/' ? $cur === $u : strpos($cur, $u) === 0) ? ' aria-current="page"' : '') . '>' . $t . ($u === '/admin/leads/' && $new ? ' <b>' . $new . '</b>' : '') . '</a>';
        echo '</nav><form method="post" action="/admin/logout/">' . csrf_field() . '<button>Выйти</button></form></aside>';
    }
    echo '<main><h1>' . e($title) . '</h1>' . ($f ? '<p class="flash' . ($f[1] ? ' bad' : '') . '" role="status">' . e($f[0]) . '</p>' : '') . $html . '</main><script src="' . asset('js/admin.js') . '" defer></script></body></html>';
}
function admin_home() {
    $ps = published('products'); $todo = [];
    $nf = count(array_filter($ps, function ($p) { return !product_pic($p); }));
    if ($nf) $todo[] = ["Добавьте фото угля: без фото товаров — $nf.", '/admin/products/'];
    if (!hero_media()) $todo[] = ['Загрузите фото и видео и выберите кадр для главного экрана.', '/admin/media/'];
    if (!s('legal_name')) $todo[] = ['Заполните юридическое название и ИНН. Они нужны в политике обработки данных.', '/admin/settings/'];
    if (!s('indexing')) $todo[] = ['Сайт закрыт от поисковиков. Откройте его, когда всё проверите.', '/admin/settings/'];
    if (!s('yandex_verification')) $todo[] = ['Подключите Яндекс Вебмастер: вставьте код подтверждения.', '/admin/settings/'];
    if (!s('metrika_id')) $todo[] = ['Подключите Яндекс Метрику, чтобы видеть звонки и заявки с сайта.', '/admin/settings/'];
    $h = '<h2>Последние заявки</h2>' . lead_cards(array_slice(load('leads'), 0, 5)) . '<h2>Что ещё сделать</h2>';
    if ($todo) { $h .= '<ul class="todo">'; foreach ($todo as $t) $h .= '<li><a href="' . $t[1] . '">' . e($t[0]) . '</a></li>'; $h .= '</ul>'; } else $h .= '<p>Всё заполнено.</p>';
    admin_page('Обзор', $h . '<h2>Резервная копия</h2><p>Скачайте файл с текстами, ценами и заявками. Фото хранятся отдельно, в папке uploads.</p><p><a class="b line" href="/admin/backup/">Скачать копию</a></p>');
}
function lead_statuses() { return ['new' => 'Новая', 'work' => 'В работе', 'done' => 'Выполнена', 'lost' => 'Отказ']; }
function lead_cards($ls) {
    if (!$ls) return '<p class="empty">Заявок пока нет. Они появятся здесь и придут на почту.</p>';
    $h = '<div class="leads">';
    foreach ($ls as $l) {
        $o = ''; foreach (lead_statuses() as $k => $v) $o .= '<option value="' . $k . '"' . ($k === $l['status'] ? ' selected' : '') . '>' . $v . '</option>';
        $h .= '<article class="lead st-' . e($l['status']) . '"><div><a class="tel" href="tel:' . e($l['phone']) . '">' . e($l['phone']) . '</a> ' . e($l['name']) . '<small>' . e(ru_date($l['date']) . ', ' . substr($l['date'], 11)) . ' со страницы ' . e($l['page']) . '</small></div><div>' . e(implode(', ', array_filter([$l['product'], $l['amount']]))) . ($l['address'] ? '<br>' . e($l['address']) : '') . ($l['message'] ? '<br>' . nl2br(e($l['message'])) : '') . '</div><form method="post" action="/admin/leads/' . e($l['id']) . '/">' . csrf_field() . '<select name="status" aria-label="Статус">' . $o . '</select><input name="note" value="' . e($l['note']) . '" placeholder="Заметка" aria-label="Заметка"><button class="b line">Сохранить</button><button class="del" name="delete" value="1" data-confirm>Удалить</button></form></article>';
    }
    return $h . '</div>';
}
function admin_leads($post, $id) {
    if ($id === 'csv') {
        header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="zayavki.csv"'); echo "\xEF\xBB\xBF";
        $o = fopen('php://output', 'w'); fputcsv($o, ['Дата', 'Статус', 'Имя', 'Телефон', 'Уголь', 'Количество', 'Адрес', 'Сообщение', 'Заметка'], ';', '"', '\\');
        $safe = function ($v) { return !preg_match('/^\+\d+$/', $v) && preg_match('/^[=+\-@\t]/', $v) ? "'" . $v : $v; }; // защита от формул в Excel
        foreach (load('leads') as $l) fputcsv($o, array_map($safe, [$l['date'], lead_statuses()[$l['status']], $l['name'], $l['phone'], $l['product'], $l['amount'], $l['address'], $l['message'], $l['note']]), ';', '"', '\\');
        return;
    }
    if ($post && $id) {
        $del = post('delete') === '1'; $st = post('status');
        update('leads', function ($ls) use ($id, $del, $st) {
            foreach ($ls as $i => $l) if ($l['id'] === $id) { if ($del) unset($ls[$i]); else { if (isset(lead_statuses()[$st])) $ls[$i]['status'] = $st; $ls[$i]['note'] = post('note', 500); } }
            return array_values($ls);
        });
        go('/admin/leads/', $del ? 'Заявка удалена.' : 'Заявка сохранена.');
    }
    admin_page('Заявки', (load('leads') ? '<p><a class="b line" href="/admin/leads/csv/">Скачать для Excel</a></p>' : '') . lead_cards(load('leads')));
}
function admin_list($t, $sc) {
    $rows = load($t); usort($rows, function ($a, $b) { return ((int)($a['sort'] ?? 0)) <=> ((int)($b['sort'] ?? 0)); });
    $h = '<p><a class="b" href="/admin/' . $t . '/new/">Добавить ' . $sc['one'] . '</a></p><div class="scroll"><table>';
    foreach ($rows as $r) {
        $name = $r['name'] ?? $r['title'] ?? $r['q'];
        $h .= '<tr><td><a href="/admin/' . $t . '/' . e($r['id']) . '/">' . e($name) . '</a></td><td>' . ($t === 'products' ? ((float)$r['price'] ? num($r['price']) . ' ₽ за ' . e($r['unit']) : '<i>по телефону</i>') : ($sc['url'] !== null ? e(rtrim($sc['url'], '/') . '/' . $r['slug']) : '')) . '</td><td>' . (!empty($r['published']) ? 'На сайте' : '<i>Скрыто</i>') . '</td></tr>';
    }
    admin_page($sc['title'], $h . '</table></div>');
}
function admin_edit($t, $sc, $id, $post) {
    $r = null; foreach (load($t) as $x) if ($x['id'] === $id) $r = $x;
    if (!$r && $id !== 'new') { http_response_code(404); return admin_page('Не найдено', '<p>Запись удалена или адрес неверный.</p>'); }
    $isNew = !$r; $sys = !empty($r['system']); $err = '';
    if ($isNew) { $r = ['id' => bin2hex(random_bytes(5)), 'published' => 1, 'sort' => 100, 'date' => date('Y-m-d')]; foreach ($sc['fields'] as $f) $r += [$f[0] => is_array($f[2]) ? $f[2][0] : '']; }
    if ($post) {
        if (post('delete') === '1' && !$sys && !$isNew) {
            update($t, function ($d) use ($id) { return array_values(array_filter($d, function ($x) use ($id) { return $x['id'] !== $id; })); });
            go("/admin/$t/", 'Удалено.');
        }
        foreach ($sc['fields'] as $f) {
            list($k, $label, $type) = $f;
            if ($type === 'photo') continue;
            if ($k === 'slug' && $sys) continue;
            if ($k === 'published' && $sys) continue;
            $v = post($k);
            if ($type === 'bool') $v = $v ? 1 : 0;
            elseif ($type === 'num') { $v = str_replace([',', ' ', "\u{00A0}"], ['.', '', ''], $v); if ($v !== '' && (!is_numeric($v) || $v < 0)) { $err = "«{$label}»: нужно число."; } }
            elseif (is_array($type) && !in_array($v, $type, true)) $v = $type[0];
            elseif ($type === 'date' && !preg_match('/^\d{4}-\d\d-\d\d$/', $v)) $v = date('Y-m-d');
            elseif ($type === 'slug') $v = $t === 'pages' ? implode('/', array_filter(array_map('translit', explode('/', $v)))) : translit($v);
            if (!empty($f[4]) && $v === '') $err = "Заполните поле «{$label}».";
            $r[$k] = $v;
        }
        if ($t === 'faq') $r['slug'] = $r['id'];
        elseif (!$sys && $r['slug'] === '') $r['slug'] = translit($r['name'] ?? $r['title']);
        if (!$sys && $r['slug'] === '') $err = $err ?: 'Укажите адрес страницы латиницей.';
        foreach (load($t) as $x) if ($x['slug'] === $r['slug'] && $x['id'] !== $r['id']) $err = 'Такой адрес страницы уже занят, выберите другой.';
        if ($t === 'products' && in_array($r['slug'], ['rossypyu', 'v-meshkah', 'dlya-avtomaticheskih-kotlov'], true)) $err = 'Этот адрес занят разделом каталога.';
        if ($t === 'pages' && !$sys && preg_match('~^(admin|stati|zayavka|spasibo|assets|uploads)(/|$)~', $r['slug'])) $err = 'Этот адрес занят сайтом, выберите другой.';
        if ($t === 'products' && $r['fraction_to'] !== '' && (float)$r['fraction_from'] > (float)$r['fraction_to']) $err = 'Кусок «от» больше, чем «до».';
        if (!$err && !empty($_FILES['photo']['name'])) { $e2 = ''; $n = save_photo($_FILES['photo'], $e2); if ($n) $r['photo'] = $n; else $err = $e2; }
        elseif (!$err && post('photo_del')) $r['photo'] = '';
        if (!$err) {
            $r['updated'] = date('Y-m-d');
            update($t, function ($d) use ($r) { foreach ($d as $i => $x) if ($x['id'] === $r['id']) { $d[$i] = $r; return $d; } $d[] = $r; return $d; });
            go("/admin/$t/{$r['id']}/", 'Сохранено.');
        }
    }
    $h = $err ? '<p class="flash bad" role="alert">' . e($err) . '</p>' : '';
    if (!$isNew && $sc['url'] !== null) $h .= '<p><a href="' . e(rtrim($sc['url'], '/') . '/' . ($r['slug'] ? $r['slug'] . '/' : '')) . '" target="_blank">Посмотреть на сайте</a></p>';
    $h .= '<form method="post" enctype="multipart/form-data" class="edit">' . csrf_field();
    foreach ($sc['fields'] as $f) if (!($sys && in_array($f[0], ['slug', 'published'], true))) $h .= field($f, $r[$f[0]] ?? '');
    $h .= '<div class="save"><button class="b">Сохранить</button>' . (!$sys && !$isNew ? '<button class="del" name="delete" value="1" formnovalidate data-confirm>Удалить</button>' : '') . '</div></form>';
    admin_page($isNew ? 'Добавить ' . $sc['one'] : ($r['name'] ?? $r['title'] ?? $r['q']), $h);
}
function field($f, $v) {
    list($k, $label, $type) = $f; $hint = !empty($f[3]) ? '<small>' . e($f[3]) . '</small>' : ''; $req = !empty($f[4]) ? ' required' : '';
    $n = 'name="' . $k . '"';
    if ($type === 'bool') return '<label class="chk wide"><input type="checkbox" ' . $n . ' value="1"' . ($v ? ' checked' : '') . '> ' . e($label) . '</label>';
    if (is_array($type)) { $o = ''; foreach ($type as $x) $o .= '<option value="' . e($x) . '"' . ($x === $v ? ' selected' : '') . '>' . e($x === '' ? 'не указано' : $x) . '</option>'; return '<label>' . e($label) . $hint . "<select $n>$o</select></label>"; }
    if ($type === 'area') return '<label class="wide">' . e($label) . $hint . "<textarea $n rows=\"3\">" . e($v) . '</textarea></label>';
    if ($type === 'md') return '<div class="wide md"><label for="f-' . $k . '">' . e($label) . '</label><div class="tools"><button type="button" data-md="## ">Подзаголовок</button><button type="button" data-md="**">Жирный</button><button type="button" data-md="- ">Список</button><button type="button" data-md="link">Ссылка</button><button type="button" data-md="> ">Важное</button></div><textarea id="f-' . $k . "\" $n rows=\"16\">" . e($v) . '</textarea><small>Пустая строка начинает новый абзац. Таблица: строки вида | ячейка | ячейка |</small></div>';
    if ($type === 'photo') return '<div class="wide"><label>' . e($label) . '<small>JPG, PNG или WebP до 12 МБ. Уменьшим сами.</small><input type="file" name="photo" accept="image/jpeg,image/png,image/webp"></label>' . ($v ? '<img class="prev" src="/uploads/' . e($v) . '" alt=""><label class="chk"><input type="checkbox" name="photo_del" value="1"> Убрать фото</label>' : '') . '</div>';
    $in = $type === 'num' ? ' inputmode="decimal"' : ''; $ty = $type === 'date' ? 'date' : 'text';
    return '<label' . ($type === 'text' && $req || strpos($k, 'seo') === 0 ? ' class="wide"' : '') . '>' . e($label) . $hint . "<input type=\"$ty\" $n value=\"" . e($v) . "\"$in$req></label>";
}
function save_photo($f, &$err) {
    if ($f['error'] !== UPLOAD_ERR_OK || $f['size'] > 12 * 1048576) { $err = 'Фото не загрузилось. Проверьте размер: до 12 МБ, но на хостинге может быть лимит меньше.'; return null; }
    $i = @getimagesize($f['tmp_name']);
    $fn = [IMAGETYPE_JPEG => 'imagecreatefromjpeg', IMAGETYPE_PNG => 'imagecreatefrompng', IMAGETYPE_WEBP => 'imagecreatefromwebp'][$i[2] ?? 0] ?? null;
    if (!$fn || !function_exists($fn) || $i[0] * $i[1] > 50000000) { $err = 'Нужна картинка JPG, PNG или WebP не больше 50 мегапикселей.'; return null; }
    $im = @$fn($f['tmp_name']); if (!$im) { $err = 'Файл повреждён, выберите другой.'; return null; }
    if ($i[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) { $x = @exif_read_data($f['tmp_name']); $a = [3 => 180, 6 => -90, 8 => 90][$x['Orientation'] ?? 0] ?? 0; if ($a) $im = imagerotate($im, $a, 0); }
    $w = imagesx($im); $h = imagesy($im); $k = min(1, 1600 / max($w, $h)); $W = (int)round($w * $k); $H = (int)round($h * $k);
    $o = imagecreatetruecolor($W, $H); imagefill($o, 0, 0, imagecolorallocate($o, 255, 255, 255)); imagecopyresampled($o, $im, 0, 0, 0, 0, $W, $H, $w, $h);
    $n = bin2hex(random_bytes(8)) . '.jpg';
    if (!@imagejpeg($o, PUB . "/uploads/$n", 84)) { $err = 'Нет прав на запись в папку uploads.'; return null; }
    if ($W > 640) { $th = imagescale($o, 640); if ($th) imagejpeg($th, PUB . '/uploads/' . str_replace('.jpg', '_640.jpg', $n), 80); }
    return $n;
}
/** Добавляет запись о файле в uploads; фото приводит к общему размеру */
function media_add($tmp, $origName, $size, $moved, &$err) {
    $mime = function_exists('finfo_open') ? finfo_file(finfo_open(FILEINFO_MIME_TYPE), $tmp) : mime_content_type($tmp);
    $m = ['id' => bin2hex(random_bytes(5)), 'caption' => '', 'product' => '', 'hero' => 0, 'published' => 1, 'sort' => 5, 'w' => 0, 'h' => 0, 'poster' => '', 'date' => date('Y-m-d')];
    $m['slug'] = $m['id'];
    $ext = ['video/mp4' => 'mp4', 'video/x-m4v' => 'mp4', 'video/webm' => 'webm', 'video/quicktime' => 'mov'][$mime] ?? null;
    if ($ext) {
        $m['type'] = 'video'; $m['file'] = bin2hex(random_bytes(8)) . ".$ext"; $to = PUB . '/uploads/' . $m['file'];
        if (!($moved ? move_uploaded_file($tmp, $to) : rename($tmp, $to))) { $err = "$origName: нет прав на запись в uploads."; return null; }
        @chmod($to, 0644); return $m;
    }
    $n = save_photo(['error' => 0, 'size' => $size, 'tmp_name' => $tmp], $err);
    if (!$n) { $err = "$origName: $err"; return null; }
    $i = getimagesize(PUB . "/uploads/$n"); if (!$moved) @unlink($tmp);
    return ['type' => 'photo', 'file' => $n, 'w' => $i[0], 'h' => $i[1]] + $m;
}
/** Файлы, которые положили в uploads через файловый менеджер */
function media_loose() {
    $used = []; foreach (load('media') as $m) { $used[$m['file']] = 1; if (!empty($m['poster'])) $used[$m['poster']] = 1; } foreach (['products', 'articles'] as $t) foreach (load($t) as $x) if (!empty($x['photo'])) $used[$x['photo']] = 1;
    $r = []; if (!is_dir(PUB . '/uploads')) return $r;
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(PUB . '/uploads', FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) if (!$f->isLink() && $f->isFile() && preg_match('/\\.(jpe?g|png|webp|mp4|m4v|webm|mov)$/i', $f->getFilename()) && !preg_match('/_640\.(webp|jpg)$/', $f->getFilename()) && !isset($used[ltrim(str_replace('\\', '/', substr($f->getPathname(), strlen(PUB . '/uploads'))), '/')])) $r[] = $f->getPathname();
    sort($r); return $r;
}
function admin_media($post, $id) {
    if ($post && $id === 'upload') {
        $add = []; $bad = []; $f = $_FILES['files'] ?? null;
        if ($f && is_array($f['name'])) foreach ($f['name'] as $i => $n) {
            if ($f['error'][$i] === UPLOAD_ERR_NO_FILE) continue;
            if ($f['error'][$i] !== UPLOAD_ERR_OK) { $bad[] = "$n: больше лимита хостинга"; continue; }
            $e2 = ''; $m = media_add($f['tmp_name'][$i], $n, $f['size'][$i], true, $e2); if ($m) $add[] = $m; else $bad[] = $e2;
        }
        return media_finish($add, $bad);
    }
    if ($post && $id === 'import') {
        @set_time_limit(300); $add = []; $bad = []; $list = media_loose();
        foreach (array_slice($list, 0, 40) as $path) { $e2 = ''; $m = media_add($path, basename($path), filesize($path), false, $e2); if ($m) $add[] = $m; else $bad[] = $e2; }
        return media_finish($add, $bad);
    }
    if ($post && $id) {
        $del = post('delete') === '1'; $file = '';
        update('media', function ($d) use ($id, $del, &$file) {
            foreach ($d as $i => $m) {
                if ($m['id'] !== $id) { if (!$del && post('hero')) $d[$i]['hero'] = 0; continue; }
                if ($del) { $file = $m['file']; unset($d[$i]); continue; }
                $d[$i] = ['caption' => post('caption', 200), 'product' => post('product', 40), 'hero' => post('hero') ? 1 : 0, 'published' => post('published') ? 1 : 0, 'sort' => (int)post('sort')] + $m;
            }
            return array_values($d);
        });
        if ($file && strpos($file, '..') === false) foreach (array_unique([$file, thumb($file)]) as $x) @unlink(PUB . '/uploads/' . $x);
        go('/admin/media/', $del ? 'Файл удалён.' : 'Сохранено.');
    }
    $loose = count(media_loose());
    $h = '<form method="post" action="/admin/media/upload/" enctype="multipart/form-data" class="up">' . csrf_field() . '<label>Выберите фото и видео<small>Можно несколько сразу. Фото: JPG, PNG, WebP. Видео: MP4, WebM, MOV. Сервер принимает до ' . e(ini_get('upload_max_filesize')) . 'Б на файл и до ' . e(ini_get('post_max_size')) . 'Б за раз.</small><input type="file" name="files[]" multiple required accept="image/jpeg,image/png,image/webp,video/mp4,video/webm,video/quicktime"></label><button class="b">Загрузить</button></form>';
    $h .= $loose ? '<form method="post" action="/admin/media/import/" class="up">' . csrf_field() . '<p>В папке uploads лежат новые файлы: ' . $loose . '.</p><button class="b">Добавить их на сайт</button></form>' : '<p class="empty">Большие видео положите в папку public_html/uploads через файловый менеджер хостинга, затем обновите эту страницу: появится кнопка «Добавить их на сайт».</p>';
    $rows = load('media'); usort($rows, function ($a, $b) { return $a['sort'] <=> $b['sort']; });
    $h .= '<div class="mgrid">';
    foreach ($rows as $m) {
        $o = '<option value="">Общая галерея</option>'; foreach (load('products') as $p) $o .= '<option value="' . e($p['id']) . '"' . ($p['id'] === $m['product'] ? ' selected' : '') . '>' . e($p['name']) . '</option>';
        $u = '/uploads/' . e($m['file']);
        $h .= '<form method="post" action="/admin/media/' . e($m['id']) . '/">' . csrf_field() . ($m['type'] === 'video' ? '<video controls preload="none"' . (!empty($m['poster']) ? ' poster="/uploads/' . e($m['poster']) . '"' : '') . " src=\"$u\"></video>" : "<img src=\"/uploads/" . e(thumb($m['file'])) . "\" alt=\"\" loading=\"lazy\">") . '<label>Подпись<input name="caption" value="' . e($m['caption']) . '"></label><label>К какому углю<select name="product">' . $o . '</select></label><label>Порядок<input name="sort" inputmode="numeric" value="' . (int)$m['sort'] . '"></label><label class="chk"><input type="checkbox" name="hero" value="1"' . ($m['hero'] ? ' checked' : '') . '> На главный экран</label><label class="chk"><input type="checkbox" name="published" value="1"' . ($m['published'] ? ' checked' : '') . '> Показывать на сайте</label><div><button class="b line">Сохранить</button> <button class="del" name="delete" value="1" data-confirm>Удалить</button></div></form>';
    }
    admin_page('Фото и видео', $h . '</div>');
}
function media_finish($add, $bad) {
    if ($add) update('media', function ($d) use ($add) {
        $has = false; foreach ($d as $m) if (!empty($m['hero'])) $has = true;
        if (!$has) foreach ($add as $i => $m) if ($m['type'] === 'photo' && $m['w'] > $m['h']) { $add[$i]['hero'] = 1; break; }
        return array_merge($d, $add);
    });
    go('/admin/media/', 'Добавлено файлов: ' . count($add) . '.' . ($bad ? ' Не удалось: ' . implode('; ', $bad) : ''), (bool)$bad);
}
function admin_settings($post) {
    $txt = ['name' => 'Название сайта', 'base_url' => 'Адрес сайта', 'email' => 'Почта на сайте', 'notify_email' => 'Куда слать заявки', 'hours' => 'Часы работы', 'opens' => 'Открытие (08:00)', 'closes' => 'Закрытие (18:00)', 'telegram' => 'Ссылка Telegram', 'whatsapp' => 'Ссылка WhatsApp', 'max' => 'Ссылка MAX', 'parent_name' => 'Основная компания', 'parent_url' => 'Её сайт'];
    $leg = ['legal_name' => 'Юридическое название', 'inn' => 'ИНН', 'ogrn' => 'ОГРН или ОГРНИП', 'legal_address' => 'Юридический адрес'];
    $seo = ['yandex_verification' => 'Код Яндекс Вебмастера', 'google_verification' => 'Код Google Search Console', 'metrika_id' => 'Номер счётчика Метрики'];
    if ($post) {
        $s = load('settings'); $err = '';
        foreach ($txt + $leg + $seo as $k => $_) $s[$k] = post($k, 300);
        foreach (['telegram', 'whatsapp', 'max', 'parent_url', 'base_url'] as $k) if ($s[$k] !== '' && !preg_match('~^https?://[^\s"<>]+$~', $s[$k])) $err = "«{$txt[$k]}»: адрес начинается с https://";
        foreach (['email', 'notify_email'] as $k) if (!filter_var($s[$k], FILTER_VALIDATE_EMAIL)) $err = "«{$txt[$k]}»: проверьте адрес почты.";
        foreach (['opens', 'closes'] as $k) if (!preg_match('/^\d\d:\d\d$/', $s[$k])) $err = "«{$txt[$k]}»: время в виде 08:00.";
        if ($s['base_url'] === '' || $s['name'] === '') $err = 'Название и адрес сайта обязательны.';
        foreach (['yandex_verification', 'google_verification'] as $k) if (preg_match('/content=["\']([^"\']+)/', $s[$k], $m)) $s[$k] = $m[1];
        $s['metrika_id'] = preg_replace('/\D/', '', $s['metrika_id']); $s['indexing'] = post('indexing') ? 1 : 0;
        $s['phones'] = []; for ($i = 0; $i < 5; $i++) if (post("pn$i") !== '') $s['phones'][] = ['label' => post("pl$i", 60), 'number' => post("pn$i", 40)];
        if (!$s['phones']) $err = 'Нужен хотя бы один телефон.';
        for ($i = 0; $i < 2; $i++) $s['addresses'][$i] = ['label' => post("al$i", 60), 'street' => post("as$i", 120), 'lat' => preg_replace('/[^\d.]/', '', post("alat$i")), 'lon' => preg_replace('/[^\d.]/', '', post("alon$i"))];
        if ($err) go('/admin/settings/', $err, true);
        update('settings', function () use ($s) { return $s; }); go('/admin/settings/', 'Настройки сохранены.');
    }
    $in = function ($a) { $h = ''; foreach ($a as $k => $l) $h .= '<label>' . e($l) . '<input name="' . $k . '" value="' . e(s($k)) . '"></label>'; return $h; };
    $h = '<form method="post" class="edit">' . csrf_field() . '<h2 class="wide">Телефоны</h2><p class="wide">Первый телефон главный: он в шапке, на кнопках и в разметке для поиска. Чтобы убрать телефон, очистите номер.</p>';
    for ($i = 0; $i < 5; $i++) { $p = s('phones')[$i] ?? ['label' => '', 'number' => '']; $h .= '<label>Подпись<input name="pl' . $i . '" value="' . e($p['label']) . '"></label><label>Номер<input name="pn' . $i . '" value="' . e($p['number']) . '"></label>'; }
    $h .= '<h2 class="wide">Адреса</h2>';
    foreach (s('addresses') as $i => $a) $h .= '<label>Что это<input name="al' . $i . '" value="' . e($a['label']) . '"></label><label>Улица и дом<input name="as' . $i . '" value="' . e($a['street']) . '"></label><label>Широта<input name="alat' . $i . '" value="' . e($a['lat']) . '"></label><label>Долгота<input name="alon' . $i . '" value="' . e($a['lon']) . '"></label>';
    $h .= '<h2 class="wide">Сайт и связь</h2>' . $in($txt) . '<h2 class="wide">Реквизиты</h2>' . $in($leg) . '<h2 class="wide">Поиск и статистика</h2>' . $in($seo) . '<label class="chk wide"><input type="checkbox" name="indexing" value="1"' . (s('indexing') ? ' checked' : '') . '> Показывать сайт в поисковиках</label><div class="save"><button class="b">Сохранить</button></div></form>';
    $h .= '<h2>Сменить пароль</h2><form method="post" action="/admin/password/" class="edit">' . csrf_field() . '<label class="wide">Текущий пароль<input type="password" name="old" required autocomplete="current-password"></label><label>Новый пароль<input type="password" name="pass" required minlength="10" autocomplete="new-password"></label><label>Ещё раз<input type="password" name="pass2" required autocomplete="new-password"></label><div class="save"><button class="b line">Сменить пароль</button></div></form>';
    admin_page('Настройки', $h);
}
function admin_password($user) {
    if (!throttle('login', 7, 900, false)) go('/admin/settings/', 'Слишком много попыток. Подождите 15 минут.', true);
    if (!password_verify(post('old'), $user['hash'])) { throttle('login', 7, 900); go('/admin/settings/', 'Текущий пароль не подошёл.', true); }
    if (mb_strlen(post('pass')) < 10 || post('pass') !== post('pass2')) go('/admin/settings/', 'Новый пароль короче 10 знаков или не совпал.', true);
    $h = password_hash(post('pass'), PASSWORD_DEFAULT);
    update('admin', function ($a) use ($h) { $a['hash'] = $h; return $a; });
    $_SESSION['ok'] = substr(hash('sha256', $h), 0, 16); go('/admin/settings/', 'Пароль изменён. На других устройствах нужно войти заново.');
}
function admin_backup() {
    $o = []; foreach (['settings', 'products', 'pages', 'articles', 'faq', 'media', 'leads'] as $k) $o[$k] = load($k);
    header('Content-Type: application/json; charset=utf-8'); header('Content-Disposition: attachment; filename="ugolsnab22-' . date('Y-m-d') . '.json"');
    echo json_encode($o, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
}
