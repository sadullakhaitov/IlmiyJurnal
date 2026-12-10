<?php
declare(strict_types=1);

final class AuthController
{
    public static function loginForm(): void
    {
        if (Auth::check()) {
            redirect(url('/dashboard'));
        }
        view('auth/login', ['title' => t('auth.login'), 'errors' => []]);
    }

    public static function login(): void
    {
        $email = mb_strtolower((string)input('email'));
        $password = (string)($_POST['password'] ?? '');

        // Parol terib ko'rishdan himoya: 10 daqiqada bitta email uchun 10 ta, bitta IP uchun 30 ta xato urinish.
        // Hisob bazada yuritiladi (sessiya emas), shuning uchun cookie'ni o'chirish yordam bermaydi.
        $ip = mb_substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
        $since = date('Y-m-d H:i:s', time() - 600);
        $byEmail = (int)DB::val('SELECT COUNT(*) FROM login_attempts WHERE email = ? AND created_at > ?', [$email, $since]);
        $byIp = (int)DB::val('SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND created_at > ?', [$ip, $since]);
        if ($byEmail >= 10 || $byIp >= 30) {
            view('auth/login', ['title' => t('auth.login'), 'errors' => [t('auth.too_many')]]);
            return;
        }

        $user = DB::one('SELECT * FROM users WHERE email = ?', [$email]);
        if (!$user || !password_verify($password, $user['password'])) {
            DB::delete('login_attempts', 'created_at < ?', [date('Y-m-d H:i:s', time() - 86400)]);
            DB::insert('login_attempts', ['ip' => $ip, 'email' => mb_substr($email, 0, 191), 'created_at' => now()]);
            view('auth/login', ['title' => t('auth.login'), 'errors' => [t('auth.invalid')]]);
            return;
        }
        if (!(int)$user['active']) {
            view('auth/login', ['title' => t('auth.login'), 'errors' => [t('auth.blocked')]]);
            return;
        }
        if (password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
            DB::update('users', ['password' => password_hash($password, PASSWORD_DEFAULT)], 'id = ?', [$user['id']]);
        }
        DB::delete('login_attempts', 'email = ?', [$email]);
        Auth::login($user);
        $to = $_SESSION['intended'] ?? '';
        unset($_SESSION['intended']);
        redirect(is_string($to) && str_starts_with($to, '/') && !str_starts_with($to, '//') ? $to : url('/dashboard'));
    }

    public static function registerForm(): void
    {
        if (Auth::check()) {
            redirect(url('/dashboard'));
        }
        view('auth/register', ['title' => t('auth.register'), 'errors' => []]);
    }

    public static function register(): void
    {
        $data = [
            'name' => mb_substr((string)input('name'), 0, 191),
            'email' => mb_strtolower(mb_substr((string)input('email'), 0, 191)),
            'phone' => mb_substr((string)input('phone'), 0, 50),
            'affiliation' => mb_substr((string)input('affiliation'), 0, 255),
            'degree' => mb_substr((string)input('degree'), 0, 255),
            'orcid' => mb_substr((string)input('orcid'), 0, 50),
        ];
        $password = (string)($_POST['password'] ?? '');
        $errors = [];
        if (mb_strlen($data['name']) < 3) {
            $errors[] = t('validation.name');
        }
        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = t('validation.email');
        } elseif (DB::val('SELECT COUNT(*) FROM users WHERE email = ?', [$data['email']])) {
            $errors[] = t('validation.email_taken');
        }
        if (mb_strlen($password) < 8) {
            $errors[] = t('validation.password');
        }
        if ($password !== (string)($_POST['password_confirm'] ?? '')) {
            $errors[] = t('validation.password_confirm');
        }
        if ($data['orcid'] !== '' && !preg_match('/^\d{4}-\d{4}-\d{4}-\d{3}[\dX]$/', $data['orcid'])) {
            $errors[] = t('validation.orcid');
        }
        if (empty($_POST['agree'])) {
            $errors[] = t('validation.agree');
        }
        if ($errors) {
            view('auth/register', ['title' => t('auth.register'), 'errors' => $errors]);
            return;
        }
        $id = DB::insert('users', $data + [
            'password' => password_hash($password, PASSWORD_DEFAULT),
            'is_admin' => 0, 'is_editor' => 0, 'is_reviewer' => 0, 'active' => 1,
            'created_at' => now(),
        ]);
        Auth::login(DB::one('SELECT * FROM users WHERE id = ?', [$id]));
        flash('success', t('auth.registered'));
        redirect(url('/dashboard'));
    }

    public static function logout(): void
    {
        Auth::logout();
        redirect(url('/'));
    }
}
