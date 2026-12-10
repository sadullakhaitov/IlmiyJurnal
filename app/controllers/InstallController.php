<?php
declare(strict_types=1);

/**
 * Veb-o'rnatuvchi: config/config.php yo'q bo'lganda ishga tushadi.
 * Terminal talab qilinmaydi — bepul hostinglar uchun qulay.
 */
final class InstallController
{
    public static function handle(): void
    {
        $lang = $_GET['lang'] ?? $_POST['lang'] ?? 'uz';
        locale(in_array($lang, LOCALES, true) ? $lang : 'uz');
        $checks = self::checks();
        $errors = [];

        if (is_post()) {
            verify_csrf();
            $errors = self::install($checks);
            if (!$errors) {
                $GLOBALS['config'] = require CONFIG_FILE;
                flash('success', t('install.done'));
                header('Location: ' . base_path() . '/' . locale() . '/login');
                return;
            }
        }
        view('public/install', ['title' => t('install.title'), 'checks' => $checks, 'errors' => $errors], null);
    }

    private static function checks(): array
    {
        return [
            'PHP >= 8.1' => version_compare(PHP_VERSION, '8.1.0', '>='),
            'PDO SQLite' => extension_loaded('pdo_sqlite'),
            'PDO MySQL' => extension_loaded('pdo_mysql'),
            'mbstring' => extension_loaded('mbstring'),
            'fileinfo / getimagesize' => function_exists('getimagesize'),
            'config/ writable' => is_writable(ROOT . '/config'),
            'storage/ writable' => is_writable(STORAGE) && is_writable(STORAGE . '/uploads') && is_writable(STORAGE . '/db'),
            'assets/uploads writable' => is_dir(ROOT . '/assets/uploads') ? is_writable(ROOT . '/assets/uploads') : is_writable(ROOT . '/assets'),
        ];
    }

    private static function install(array $checks): array
    {
        $errors = [];
        $driver = input('driver') === 'mysql' ? 'mysql' : 'sqlite';
        $name = trim((string)input('admin_name'));
        $email = mb_strtolower(trim((string)input('admin_email')));
        $password = (string)($_POST['admin_password'] ?? '');

        if (!$checks['PHP >= 8.1'] || !$checks['mbstring'] || !$checks['config/ writable'] || !$checks['storage/ writable']) {
            $errors[] = t('install.requirements');
        }
        if ($driver === 'sqlite' && !$checks['PDO SQLite']) {
            $errors[] = 'PDO SQLite extension is missing';
        }
        if ($driver === 'mysql' && !$checks['PDO MySQL']) {
            $errors[] = 'PDO MySQL extension is missing';
        }
        if (mb_strlen($name) < 3) {
            $errors[] = t('validation.name');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = t('validation.email');
        }
        if (mb_strlen($password) < 8) {
            $errors[] = t('validation.password');
        }
        if ($errors) {
            return $errors;
        }

        $db = ['driver' => $driver];
        if ($driver === 'mysql') {
            $db += [
                'host' => (string)input('db_host', 'localhost'),
                'port' => input_int('db_port', 3306),
                'name' => (string)input('db_name'),
                'user' => (string)input('db_user'),
                'pass' => (string)($_POST['db_pass'] ?? ''),
            ];
        } else {
            $db['path'] = STORAGE . '/db/ilmiyjurnal.sqlite';
        }

        return self::run($db, $name, $email, $password, !empty($_POST['demo']));
    }

    /**
     * Bazani yaratadi, boshlang'ich ma'lumotlarni yozadi va config/config.php ni saqlaydi.
     * Veb-o'rnatuvchi ham, avtomatik o'rnatish skripti (tools/auto_install.php, Docker) ham shuni chaqiradi.
     * @return string[] xatolar (bo'sh bo'lsa — muvaffaqiyatli)
     */
    public static function run(array $db, string $name, string $email, string $password, bool $demo, string $url = ''): array
    {
        $driver = $db['driver'];
        try {
            DB::connect($db);
            schema_install(); // MySQL'da DDL tranzaksiyani yopib qo'yadi, shuning uchun alohida
            DB::transaction(function () use ($name, $email, $password, $demo) {
                if (!DB::val('SELECT COUNT(*) FROM settings')) {
                    schema_seed($demo);
                }
                if (!DB::val('SELECT COUNT(*) FROM users WHERE email = ?', [$email])) {
                    DB::insert('users', [
                        'name' => $name, 'email' => $email, 'password' => password_hash($password, PASSWORD_DEFAULT),
                        'affiliation' => 'Buxoro davlat universiteti',
                        'is_admin' => 1, 'is_editor' => 1, 'is_reviewer' => 1, 'active' => 1, 'created_at' => now(),
                    ]);
                }
            });
            save_setting('schema_version', (string)SCHEMA_VERSION); // seed'dan keyin: seed bo'sh settings jadvalini kutadi
        } catch (Throwable $e) {
            error_log((string)$e);
            return [t('install.db_error') . ' ' . $e->getMessage()];
        }

        if (!is_dir(ROOT . '/assets/uploads')) {
            @mkdir(ROOT . '/assets/uploads', 0775, true);
        }
        $config = [
            'url' => rtrim($url, '/'),
            'debug' => false,
            'upload_max_mb' => 20,
            'db' => $db,
        ];
        if ($driver === 'sqlite') {
            // Yo'lni nisbiy saqlaymiz — sayt boshqa papkaga ko'chirilsa ham ishlaydi.
            $export = str_replace(
                var_export(STORAGE . '/db/ilmiyjurnal.sqlite', true),
                "STORAGE . '/db/ilmiyjurnal.sqlite'",
                var_export($config, true)
            );
        } else {
            $export = var_export($config, true);
        }
        $php = "<?php\n// IlmiyJurnal sozlamalari (o'rnatuvchi tomonidan yaratildi: " . now() . ")\nreturn " . $export . ";\n";
        if (file_put_contents(CONFIG_FILE, $php, LOCK_EX) === false) {
            return [t('install.config_error')];
        }
        @chmod(CONFIG_FILE, 0640);
        return [];
    }
}
