<?php
declare(strict_types=1);

/*
 * Terminal orqali avtomatik o'rnatish (Docker / Render kabi platformalar uchun).
 * config/config.php mavjud bo'lsa hech narsa qilmaydi.
 *
 * Muhit o'zgaruvchilari:
 *   ADMIN_EMAIL, ADMIN_PASSWORD (kamida 8 belgi) — majburiy
 *   ADMIN_NAME   — standart: "Administrator"
 *   DEMO_DATA    — "1" (standart) namuna jurnallar bilan, "0" — bo'sh
 *   SITE_URL     — saytning to'liq manzili; bo'lmasa RENDER_EXTERNAL_URL ishlatiladi
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/app/bootstrap.php';

if ($GLOBALS['config']) {
    echo "IlmiyJurnal allaqachon o'rnatilgan.\n";
    exit(0);
}

$email = mb_strtolower(trim((string)getenv('ADMIN_EMAIL')));
$password = (string)getenv('ADMIN_PASSWORD');
$name = trim((string)getenv('ADMIN_NAME')) ?: 'Administrator';
$demo = getenv('DEMO_DATA') !== '0';
$url = (string)(getenv('SITE_URL') ?: getenv('RENDER_EXTERNAL_URL') ?: '');

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($password) < 8) {
    fwrite(STDERR, "ADMIN_EMAIL (to'g'ri email) va ADMIN_PASSWORD (kamida 8 belgi) muhit o'zgaruvchilarini kiriting.\n");
    exit(1);
}

$errors = InstallController::run(
    ['driver' => 'sqlite', 'path' => STORAGE . '/db/ilmiyjurnal.sqlite'],
    $name, $email, $password, $demo, $url
);
if ($errors) {
    fwrite(STDERR, implode("\n", $errors) . "\n");
    exit(1);
}
echo "IlmiyJurnal o'rnatildi. Admin: $email\n";
