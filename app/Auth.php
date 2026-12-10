<?php
declare(strict_types=1);

final class Auth
{
    private static ?array $user = null;
    private static bool $loaded = false;

    public static function user(): ?array
    {
        if (!self::$loaded) {
            self::$loaded = true;
            $id = (int)($_SESSION['uid'] ?? 0);
            if ($id > 0) {
                self::$user = DB::one('SELECT * FROM users WHERE id = ? AND active = 1', [$id]);
                if (!self::$user) {
                    unset($_SESSION['uid']);
                }
            }
        }
        return self::$user;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function id(): int
    {
        return (int)(self::user()['id'] ?? 0);
    }

    public static function login(array $user): void
    {
        session_regenerate_id(true);
        $_SESSION['uid'] = (int)$user['id'];
        self::$user = $user;
        self::$loaded = true;
    }

    public static function logout(): void
    {
        unset($_SESSION['uid']);
        session_regenerate_id(true);
        self::$user = null;
    }

    public static function isAdmin(): bool
    {
        return (bool)(self::user()['is_admin'] ?? false);
    }

    public static function isEditor(): bool
    {
        return self::isAdmin() || (bool)(self::user()['is_editor'] ?? false);
    }

    public static function isReviewer(): bool
    {
        return (bool)(self::user()['is_reviewer'] ?? false);
    }

    /** Kirish talab qilinadi; aks holda login sahifasiga yuboradi. */
    public static function require(): array
    {
        $u = self::user();
        if (!$u) {
            $_SESSION['intended'] = $_SERVER['REQUEST_URI'] ?? '';
            flash('info', t('auth.login_required'));
            redirect(url('/login'));
        }
        return $u;
    }

    public static function requireAdmin(): array
    {
        $u = self::require();
        if (!self::isAdmin()) {
            abort(403);
        }
        return $u;
    }

    public static function requireEditor(): array
    {
        $u = self::require();
        if (!self::isEditor()) {
            abort(403);
        }
        return $u;
    }

    /** Foydalanuvchi muharrir sifatida boshqaradigan jurnallar ID ro'yxati (admin uchun null = hammasi). */
    public static function editorJournalIds(): ?array
    {
        if (self::isAdmin()) {
            return null;
        }
        if (!self::isEditor()) {
            return [];
        }
        return array_map('intval', array_column(
            DB::all('SELECT journal_id FROM journal_editors WHERE user_id = ?', [self::id()]),
            'journal_id'
        ));
    }

    public static function canEditJournal(int $journalId): bool
    {
        $ids = self::editorJournalIds();
        return $ids === null || in_array($journalId, $ids, true);
    }

    /**
     * Maqolani muharrir sifatida boshqarish huquqi. Muharrir o'z maqolasini boshqara olmaydi
     * (manfaatlar to'qnashuvi); admin bundan mustasno, aks holda yolg'iz admin o'z maqolasida qolib ketadi.
     */
    public static function canManageSubmission(array $submission): bool
    {
        if (!self::isEditor() || !self::canEditJournal((int)$submission['journal_id'])) {
            return false;
        }
        return self::isAdmin() || (int)$submission['user_id'] !== self::id();
    }
}
