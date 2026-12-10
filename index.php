<?php
declare(strict_types=1);

/*
 * IlmiyJurnal — yagona kirish nuqtasi (front controller).
 * Barcha so'rovlar .htaccess orqali shu faylga yo'naltiriladi.
 */

$uriPath = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');

// PHP o'rnatilgan serveri (php -S) uchun: statik fayllarni to'g'ridan-to'g'ri berish, ichki papkalarni yopish.
if (PHP_SAPI === 'cli-server') {
    if (preg_match('#^/(app|config|storage|docs|tests|tools|docker)(/|$)#', $uriPath) || str_starts_with(basename($uriPath), '.')) {
        http_response_code(403);
        exit('Forbidden');
    }
    if ($uriPath !== '/' && is_file(__DIR__ . $uriPath) && !str_ends_with($uriPath, '.php')) {
        return false;
    }
}

require __DIR__ . '/app/bootstrap.php';

$base = base_path();
$path = '/' . ltrim(substr($uriPath, strlen($base)) ?: '/', '/');
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');
// Content-Security-Policy: skriptlar faqat o'z saytimizdan; inline skript va begona formalar taqiqlanadi.
// Rasmlar uchun https: ruxsat — admin sahifalarga tashqi rasm qo'yishi mumkin.
header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; "
    . "img-src 'self' data: https:; font-src 'self' data:; object-src 'none'; base-uri 'self'; "
    . "form-action 'self'; frame-ancestors 'self'");

try {
    // O'rnatilmagan bo'lsa — o'rnatish ustasiga.
    if (!$GLOBALS['config']) {
        InstallController::handle();
        exit;
    }

    // Tilsiz yo'llar.
    $plain = [
        '/sitemap.xml' => [PublicController::class, 'sitemap'],
        '/robots.txt' => [PublicController::class, 'robots'],
    ];
    if (isset($plain[$path])) {
        $plain[$path]();
        exit;
    }

    // Til prefiksi: /uz/..., /ru/..., /en/...
    $segments = explode('/', trim($path, '/'));
    if (in_array($segments[0] ?? '', LOCALES, true)) {
        locale(array_shift($segments));
        $_SESSION['locale'] = locale();
        $path = '/' . implode('/', $segments);
    } else {
        $preferred = $_SESSION['locale'] ?? null;
        if (!$preferred) {
            $accept = strtolower(substr($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '', 0, 2));
            $preferred = in_array($accept, LOCALES, true) && $accept !== 'en' ? $accept : 'uz';
        }
        if ($method === 'GET') {
            $qs = $_SERVER['QUERY_STRING'] ?? '';
            redirect($base . '/' . $preferred . ($path === '/' ? '/' : $path) . ($qs !== '' ? '?' . $qs : ''));
        }
        locale($preferred);
    }
    $GLOBALS['current_path'] = $path;

    if ($method === 'POST') {
        verify_csrf();
    }

    $router = require APP . '/routes.php';
    $router->dispatch($method, $path);
} catch (HttpException $e) {
    $code = $e->getCode() ?: 500;
    http_response_code($code);
    view('public/error', ['code' => $code, 'message' => $e->getMessage(), 'title' => (string)$code]);
} catch (Throwable $e) {
    error_log((string)$e);
    http_response_code(500);
    if (config('debug')) {
        echo '<pre>' . e((string)$e) . '</pre>';
    } else {
        try {
            view('public/error', ['code' => 500, 'message' => '', 'title' => '500']);
        } catch (Throwable) {
            echo 'Server error';
        }
    }
}
