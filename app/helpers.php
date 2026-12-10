<?php
declare(strict_types=1);

final class HttpException extends RuntimeException
{
}

/* ---------- Muhit ---------- */

function config(string $key, mixed $default = null): mixed
{
    $value = $GLOBALS['config'] ?? [];
    foreach (explode('.', $key) as $part) {
        if (!is_array($value) || !array_key_exists($part, $value)) {
            return $default;
        }
        $value = $value[$part];
    }
    return $value;
}

function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
        || (($_SERVER['SERVER_PORT'] ?? '') === '443');
}

function base_path(): string
{
    static $base = null;
    if ($base === null) {
        $base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    }
    return $base;
}

function site_origin(): string
{
    $configured = rtrim((string)config('url', ''), '/');
    if ($configured !== '') {
        return $configured;
    }
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return (is_https() ? 'https' : 'http') . '://' . $host . base_path();
}

function now(): string
{
    return date('Y-m-d H:i:s');
}

/* ---------- Til (i18n) ---------- */

function locale(?string $set = null): string
{
    static $current = 'uz';
    if ($set !== null && in_array($set, LOCALES, true)) {
        $current = $set;
    }
    return $current;
}

function t(string $key, array $vars = []): string
{
    static $cache = [];
    $loc = locale();
    if (!isset($cache[$loc])) {
        $cache[$loc] = require APP . "/lang/$loc.php";
    }
    if (!isset($cache['uz'])) {
        $cache['uz'] = require APP . '/lang/uz.php';
    }
    $text = $cache[$loc][$key] ?? $cache['uz'][$key] ?? $key;
    foreach ($vars as $k => $v) {
        $text = str_replace('{' . $k . '}', (string)$v, $text);
    }
    return $text;
}

/** Ko'p tilli ustundan joriy tildagi qiymatni oladi: tr($row, 'title') -> title_ru, bo'lmasa boshqa til. */
function tr(?array $row, string $field): string
{
    if (!$row) {
        return '';
    }
    $order = array_unique([locale(), 'uz', 'en', 'ru']);
    foreach ($order as $loc) {
        $v = trim((string)($row[$field . '_' . $loc] ?? ''));
        if ($v !== '') {
            return $v;
        }
    }
    return '';
}

/* ---------- URL va javoblar ---------- */

function url(string $path = '/', array $query = [], ?string $loc = null): string
{
    $path = '/' . ltrim($path, '/');
    $u = base_path() . '/' . ($loc ?? locale()) . ($path === '/' ? '/' : $path);
    if ($query) {
        $u .= '?' . http_build_query($query);
    }
    return $u;
}

function abs_url(string $path = '/', array $query = [], ?string $loc = null): string
{
    $origin = preg_replace('#^(https?://[^/]+).*$#', '$1', site_origin());
    return $origin . url($path, $query, $loc);
}

function asset(string $path): string
{
    $file = ROOT . '/assets/' . ltrim($path, '/');
    $v = is_file($file) ? '?v=' . filemtime($file) : '';
    return base_path() . '/assets/' . ltrim($path, '/') . $v;
}

/** Joriy sahifaning boshqa tildagi manzili. */
function lang_url(string $loc): string
{
    $path = $GLOBALS['current_path'] ?? '/';
    $qs = $_SERVER['QUERY_STRING'] ?? '';
    return url($path, [], $loc) . ($qs !== '' ? '?' . $qs : '');
}

function redirect(string $to): never
{
    header('Location: ' . $to, true, 302);
    exit;
}

function back(string $fallback = '/'): never
{
    $ref = $_SERVER['HTTP_REFERER'] ?? '';
    $host = $_SERVER['HTTP_HOST'] ?? '';
    if ($ref !== '' && parse_url($ref, PHP_URL_HOST) === $host) {
        redirect($ref);
    }
    redirect(url($fallback));
}

function abort(int $code, string $message = ''): never
{
    throw new HttpException($message, $code);
}

function e(mixed $v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function view(string $template, array $data = [], ?string $layout = 'layout'): void
{
    extract($data, EXTR_SKIP);
    ob_start();
    require APP . "/views/$template.php";
    $content = ob_get_clean();
    if ($layout === null) {
        echo $content;
        return;
    }
    require APP . "/views/$layout.php";
}

function partial(string $template, array $data = []): void
{
    extract($data, EXTR_SKIP);
    require APP . "/views/partials/$template.php";
}

/* ---------- So'rov ma'lumotlari ---------- */

function input(string $key, mixed $default = ''): mixed
{
    $v = $_POST[$key] ?? $_GET[$key] ?? $default;
    return is_string($v) ? trim($v) : $v;
}

function input_int(string $key, int $default = 0): int
{
    $v = input($key, '');
    return is_numeric($v) ? (int)$v : $default;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/* ---------- Sessiya: flash, csrf, old ---------- */

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = [$type, $message];
}

function take_flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $sent = (string)($_POST['_csrf'] ?? '');
    if ($sent === '' || !hash_equals(csrf_token(), $sent)) {
        // 419 emas, 403: Apache nostandart holat kodini "500 Internal Server Error" ga aylantirib yuboradi.
        abort(403, t('error.csrf'));
    }
}

function old(string $key, mixed $default = ''): string
{
    return (string)($_POST[$key] ?? $default);
}

/* ---------- Sozlamalar ---------- */

function setting(string $name, string $default = ''): string
{
    static $all = null;
    if ($all === null) {
        $all = [];
        try {
            foreach (DB::all('SELECT name, value FROM settings') as $r) {
                $all[$r['name']] = (string)$r['value'];
            }
        } catch (Throwable) {
        }
    }
    return $all[$name] ?? $default;
}

/** Joriy tildagi sozlama: setting_tr('site_name') -> site_name_ru ... */
function setting_tr(string $name, string $default = ''): string
{
    foreach (array_unique([locale(), 'uz', 'en', 'ru']) as $loc) {
        $v = setting($name . '_' . $loc);
        if ($v !== '') {
            return $v;
        }
    }
    return setting($name, $default);
}

function save_setting(string $name, string $value): void
{
    if (DB::val('SELECT COUNT(*) FROM settings WHERE name = ?', [$name])) {
        DB::update('settings', ['value' => $value], 'name = ?', [$name]);
    } else {
        DB::insert('settings', ['name' => $name, 'value' => $value]);
    }
}

/* ---------- Formatlash ---------- */

function money(float|int|string|null $amount): string
{
    return number_format((float)$amount, 0, '.', ' ') . ' ' . t('currency');
}

function fmt_date(?string $dt, bool $time = false): string
{
    if (!$dt) {
        return '—';
    }
    $ts = strtotime($dt);
    return $ts ? date($time ? 'd.m.Y H:i' : 'd.m.Y', $ts) : '—';
}

function excerpt(?string $text, int $len = 220): string
{
    $text = trim(preg_replace('/\s+/u', ' ', strip_tags((string)$text)));
    return mb_strlen($text) > $len ? mb_substr($text, 0, $len) . '…' : $text;
}

function slugify(string $s): string
{
    $map = ['ў' => 'o', 'қ' => 'q', 'ғ' => 'g', 'ҳ' => 'h', 'ш' => 'sh', 'ч' => 'ch', 'ё' => 'yo', 'ю' => 'yu', 'я' => 'ya', 'ж' => 'j',
        'а' => 'a', 'б' => 'b', 'в' => 'v', 'г' => 'g', 'д' => 'd', 'е' => 'e', 'з' => 'z', 'и' => 'i', 'й' => 'y', 'к' => 'k',
        'л' => 'l', 'м' => 'm', 'н' => 'n', 'о' => 'o', 'п' => 'p', 'р' => 'r', 'с' => 's', 'т' => 't', 'у' => 'u', 'ф' => 'f',
        'х' => 'x', 'ц' => 'ts', 'щ' => 'sh', 'ъ' => '', 'ы' => 'i', 'ь' => '', 'э' => 'e', "'" => '', 'ʻ' => '', 'ʼ' => '', '‘' => '', '’' => ''];
    $s = strtr(mb_strtolower($s), $map);
    $s = preg_replace('/[^a-z0-9]+/', '-', $s);
    return trim((string)$s, '-') ?: 'item';
}

/**
 * Admin kiritgan HTML'ni oq ro'yxat (allowlist) asosida tozalaydi: faqat ruxsat etilgan teglar va atributlar qoladi,
 * havolalarda faqat xavfsiz sxemalar (http, https, mailto, tel, nisbiy manzil). Qolgan hamma narsa olib tashlanadi.
 * DOM kengaytmasi bo'lmasa, barcha atributlar o'chirilib, faqat ruxsat etilgan teglar qoldiriladi.
 */
function safe_html(?string $html): string
{
    $html = trim((string)$html);
    if ($html === '') {
        return '';
    }
    $allowed = [
        'p' => [], 'br' => [], 'hr' => [], 'strong' => [], 'b' => [], 'em' => [], 'i' => [], 'u' => [], 's' => [],
        'sub' => [], 'sup' => [], 'small' => [], 'mark' => [], 'blockquote' => [], 'code' => [], 'pre' => [],
        'h2' => [], 'h3' => [], 'h4' => [], 'h5' => [], 'h6' => [], 'ul' => [], 'ol' => ['start', 'type'], 'li' => [],
        'dl' => [], 'dt' => [], 'dd' => [], 'div' => [], 'span' => [], 'figure' => [], 'figcaption' => [],
        'table' => [], 'thead' => [], 'tbody' => [], 'tfoot' => [], 'tr' => [], 'caption' => [],
        'th' => ['colspan', 'rowspan', 'scope'], 'td' => ['colspan', 'rowspan'],
        'a' => ['href', 'title', 'target', 'rel'], 'img' => ['src', 'alt', 'title', 'width', 'height'],
    ];
    $global = ['class', 'id', 'lang', 'dir'];
    // Mazmuni bilan birga o'chiriladigan teglar.
    $drop = ['script', 'style', 'iframe', 'object', 'embed', 'svg', 'math', 'form', 'input', 'button', 'select',
        'textarea', 'template', 'noscript', 'meta', 'link', 'base', 'frame', 'frameset', 'applet', 'head', 'title'];

    if (!class_exists(DOMDocument::class)) {
        $html = preg_replace('#<(' . implode('|', $drop) . ')\b[^>]*>.*?</\1\s*>#is', '', $html);
        $html = strip_tags((string)$html, array_keys($allowed));
        return (string)preg_replace('#<(\w+)\b[^>]*?(/?)>#', '<$1$2>', $html);
    }

    $doc = new DOMDocument('1.0', 'UTF-8');
    $prev = libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="UTF-8"><div id="__safe_root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);
    libxml_clear_errors();
    libxml_use_internal_errors($prev);
    $root = $doc->getElementById('__safe_root') ?? $doc->getElementsByTagName('div')->item(0);
    if (!$root) {
        return '';
    }

    $safeUrl = function (string $url, bool $image): bool {
        // Brauzerlar sxema ichidagi bo'shliq va boshqaruv belgilarini e'tiborsiz qoldiradi, shuning uchun avval olib tashlaymiz.
        $url = (string)preg_replace('/[\x00-\x20\x7f]+/', '', html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if ($url === '') {
            return false;
        }
        if (!preg_match('#^([a-z][a-z0-9+.-]*):#i', $url, $m)) {
            return true; // nisbiy manzil, #langar yoki //domen
        }
        return in_array(strtolower($m[1]), $image ? ['http', 'https'] : ['http', 'https', 'mailto', 'tel'], true);
    };

    $clean = function (DOMNode $node) use (&$clean, $allowed, $global, $drop, $safeUrl): void {
        for ($child = $node->firstChild; $child !== null; $child = $next) {
            $next = $child->nextSibling;
            if ($child instanceof DOMText) {
                continue;
            }
            if (!$child instanceof DOMElement) {
                $node->removeChild($child); // izohlar, CDATA, PI
                continue;
            }
            $tag = strtolower($child->nodeName);
            if (in_array($tag, $drop, true)) {
                $node->removeChild($child);
                continue;
            }
            $clean($child);
            if (!isset($allowed[$tag])) {
                // Noma'lum teg: o'zini olib tashlab, ichidagi matnni saqlaymiz.
                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);
                continue;
            }
            $keep = array_merge($global, $allowed[$tag]);
            foreach (iterator_to_array($child->attributes) as $attr) {
                $name = strtolower($attr->nodeName);
                $ok = in_array($name, $keep, true);
                if ($ok && ($name === 'href' || $name === 'src')) {
                    $ok = $safeUrl($attr->nodeValue, $name === 'src');
                }
                if ($ok && $name === 'target') {
                    $ok = in_array($attr->nodeValue, ['_blank', '_self'], true);
                }
                if (!$ok) {
                    $child->removeAttribute($attr->nodeName);
                }
            }
            if ($tag === 'a' && $child->getAttribute('target') === '_blank') {
                $child->setAttribute('rel', 'noopener noreferrer');
            }
        }
    };
    $clean($root);

    $out = '';
    foreach ($root->childNodes as $n) {
        $out .= $doc->saveHTML($n);
    }
    return $out;
}

/** Oddiy matnni paragraflarga ajratib xavfsiz HTML qiladi. */
function nl2p(?string $text): string
{
    $parts = preg_split('/\n\s*\n/u', trim((string)$text));
    return implode('', array_map(fn($p) => '<p>' . nl2br(e(trim($p))) . '</p>', array_filter($parts, fn($p) => trim($p) !== '')));
}

/* ---------- Fayl yuklash ---------- */

const UPLOAD_DOC_EXT = ['pdf', 'doc', 'docx', 'odt', 'rtf'];
const UPLOAD_PDF_EXT = ['pdf'];
const UPLOAD_IMG_EXT = ['jpg', 'jpeg', 'png', 'webp'];
const UPLOAD_RECEIPT_EXT = ['pdf', 'jpg', 'jpeg', 'png', 'webp'];

/**
 * Yuklangan faylni storage/uploads ichiga tasodifiy nom bilan saqlaydi.
 * @return array{stored:string, original:string, size:int}|null fayl yuborilmagan bo'lsa null
 */
function store_upload(string $field, array $allowedExt, ?int $maxBytes = null, bool $public = false): ?array
{
    $f = $_FILES[$field] ?? null;
    if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
        throw new InvalidArgumentException(t('upload.failed'));
    }
    $maxBytes ??= (int)config('upload_max_mb', 20) * 1024 * 1024;
    if ($f['size'] > $maxBytes) {
        throw new InvalidArgumentException(t('upload.too_big', ['mb' => round($maxBytes / 1048576)]));
    }
    $ext = strtolower(pathinfo((string)$f['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExt, true)) {
        throw new InvalidArgumentException(t('upload.bad_type', ['types' => implode(', ', $allowedExt)]));
    }
    if (in_array($ext, UPLOAD_IMG_EXT, true) && @getimagesize($f['tmp_name']) === false) {
        throw new InvalidArgumentException(t('upload.bad_type', ['types' => implode(', ', $allowedExt)]));
    }
    if ($ext === 'pdf' && file_get_contents($f['tmp_name'], false, null, 0, 5) !== '%PDF-') {
        throw new InvalidArgumentException(t('upload.bad_type', ['types' => 'pdf']));
    }
    $sub = ($public ? 'public/' : '') . date('Y/m');
    $dir = ($public ? ROOT . '/assets/uploads/' . date('Y/m') : STORAGE . '/uploads/' . $sub);
    if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
        throw new RuntimeException('Cannot create upload dir');
    }
    $name = bin2hex(random_bytes(16)) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $name)) {
        throw new RuntimeException('Cannot move upload');
    }
    return [
        'stored' => ($public ? 'uploads/' . date('Y/m') : date('Y/m')) . '/' . $name,
        'original' => mb_substr(basename((string)$f['name']), 0, 200),
        'size' => (int)$f['size'],
    ];
}

function upload_path(string $stored): string
{
    $path = realpath(STORAGE . '/uploads/' . $stored);
    $root = realpath(STORAGE . '/uploads');
    if (!$path || !$root || !str_starts_with($path, $root . DIRECTORY_SEPARATOR)) {
        abort(404);
    }
    return $path;
}

function send_file(string $path, string $downloadName, bool $inline = false): never
{
    $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
    $types = ['pdf' => 'application/pdf', 'doc' => 'application/msword', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg',
        'png' => 'image/png', 'webp' => 'image/webp', 'rtf' => 'application/rtf', 'odt' => 'application/vnd.oasis.opendocument.text',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
    $fallback = preg_replace('/[^A-Za-z0-9._-]+/', '_', $downloadName) ?: 'file.' . $ext;
    header_remove('Content-Security-Policy'); // brauzerning o'rnatilgan PDF ko'ruvchisiga xalaqit bermasligi uchun
    header('Content-Type: ' . ($types[$ext] ?? 'application/octet-stream'));
    header('Content-Length: ' . filesize($path));
    header('X-Content-Type-Options: nosniff');
    header(sprintf(
        'Content-Disposition: %s; filename="%s"; filename*=UTF-8\'\'%s',
        $inline ? 'inline' : 'attachment',
        $fallback,
        rawurlencode($downloadName)
    ));
    readfile($path);
    exit;
}

/* ---------- Bildirishnomalar ---------- */

function notify(int $userId, string $message, string $link = ''): void
{
    DB::insert('notifications', [
        'user_id' => $userId,
        'message' => $message,
        'link' => $link,
        'is_read' => 0,
        'created_at' => now(),
    ]);
    if (setting('mail_enabled') === '1') {
        $email = DB::val('SELECT email FROM users WHERE id = ?', [$userId]);
        if ($email) {
            $from = setting('mail_from', 'noreply@' . ($_SERVER['HTTP_HOST'] ?? 'localhost'));
            $body = $message . ($link !== '' ? "\n\n" . preg_replace('#^(https?://[^/]+).*$#', '$1', site_origin()) . $link : '');
            @mail(
                (string)$email,
                '=?UTF-8?B?' . base64_encode(setting_tr('site_name', 'IlmiyJurnal')) . '?=',
                $body,
                "From: $from\r\nContent-Type: text/plain; charset=UTF-8"
            );
        }
    }
}

/* ---------- Sahifalash ---------- */

/** @return array{items:array,page:int,pages:int,total:int} */
function paginate(string $countSql, string $sql, array $params, int $perPage = 20): array
{
    $total = (int)DB::val($countSql, $params);
    $pages = max(1, (int)ceil($total / $perPage));
    $page = min(max(1, input_int('page', 1)), $pages);
    $items = DB::all($sql . ' LIMIT ' . $perPage . ' OFFSET ' . (($page - 1) * $perPage), $params);
    return compact('items', 'page', 'pages', 'total');
}

/* ---------- Ikonkalar (inline SVG, tashqi kutubxonasiz) ---------- */

function icon(string $name, int $size = 20): string
{
    $paths = [
        'book' => '<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>',
        'file' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/>',
        'search' => '<circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>',
        'user' => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'users' => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'upload' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/>',
        'download' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>',
        'check' => '<polyline points="20 6 9 17 4 12"/>',
        'shield' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>',
        'pen' => '<path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/>',
        'globe' => '<circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/>',
        'layout' => '<rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><line x1="3" y1="9" x2="21" y2="9"/><line x1="9" y1="21" x2="9" y2="9"/>',
        'doi' => '<path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/>',
        'star' => '<polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>',
        'bell' => '<path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/>',
        'card' => '<rect x="1" y="4" width="22" height="16" rx="2" ry="2"/><line x1="1" y1="10" x2="23" y2="10"/>',
        'settings' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/>',
        'home' => '<path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>',
        'list' => '<line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/>',
        'eye' => '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>',
        'menu' => '<line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/>',
        'logout' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>',
        'plus' => '<line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>',
        'mail' => '<path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/>',
        'phone' => '<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.91.34 1.85.57 2.81.7A2 2 0 0 1 22 16.92z"/>',
        'pin' => '<path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/>',
        'lock' => '<rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
        'calendar' => '<rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>',
        'arrow' => '<line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/>',
    ];
    $p = $paths[$name] ?? $paths['file'];
    return '<svg class="icon" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $p . '</svg>';
}
