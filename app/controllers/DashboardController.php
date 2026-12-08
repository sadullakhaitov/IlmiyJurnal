<?php
declare(strict_types=1);

final class DashboardController
{
    public static function index(): void
    {
        $user = Auth::require();
        $submissions = DB::all(
            'SELECT s.*, j.title_uz AS j_title_uz, j.title_ru AS j_title_ru, j.title_en AS j_title_en
             FROM submissions s JOIN journals j ON j.id = s.journal_id WHERE s.user_id = ? ORDER BY s.id DESC',
            [$user['id']]
        );
        $pendingReviews = Auth::isReviewer()
            ? (int)DB::val("SELECT COUNT(*) FROM reviews WHERE reviewer_id = ? AND status = 'pending'", [$user['id']])
            : 0;
        $awaitingPayments = (int)DB::val(
            "SELECT COUNT(*) FROM payments WHERE user_id = ? AND status IN ('awaiting', 'rejected')",
            [$user['id']]
        );
        $editorQueue = 0;
        if (Auth::isEditor()) {
            [$where, $params] = EditorController::journalScope('s.journal_id');
            $editorQueue = (int)DB::val("SELECT COUNT(*) FROM submissions s WHERE s.status = 'submitted' AND $where", $params);
        }
        $notifications = DB::all(
            'SELECT * FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT 5',
            [$user['id']]
        );
        view('dashboard/index', [
            'title' => t('nav.dashboard'),
            'submissions' => $submissions,
            'pendingReviews' => $pendingReviews,
            'awaitingPayments' => $awaitingPayments,
            'editorQueue' => $editorQueue,
            'notifications' => $notifications,
        ]);
    }

    public static function profile(): void
    {
        $user = Auth::require();
        view('dashboard/profile', ['title' => t('nav.profile'), 'user' => $user, 'errors' => []]);
    }

    public static function saveProfile(): void
    {
        $user = Auth::require();
        $data = [
            'name' => mb_substr((string)input('name'), 0, 191),
            'phone' => mb_substr((string)input('phone'), 0, 50),
            'affiliation' => mb_substr((string)input('affiliation'), 0, 255),
            'degree' => mb_substr((string)input('degree'), 0, 255),
            'orcid' => mb_substr((string)input('orcid'), 0, 50),
        ];
        $errors = [];
        if (mb_strlen($data['name']) < 3) {
            $errors[] = t('validation.name');
        }
        if ($data['orcid'] !== '' && !preg_match('/^\d{4}-\d{4}-\d{4}-\d{3}[\dX]$/', $data['orcid'])) {
            $errors[] = t('validation.orcid');
        }
        $newPassword = (string)($_POST['new_password'] ?? '');
        if ($newPassword !== '') {
            if (!password_verify((string)($_POST['current_password'] ?? ''), $user['password'])) {
                $errors[] = t('validation.current_password');
            } elseif (mb_strlen($newPassword) < 8) {
                $errors[] = t('validation.password');
            } else {
                $data['password'] = password_hash($newPassword, PASSWORD_DEFAULT);
            }
        }
        if ($errors) {
            view('dashboard/profile', ['title' => t('nav.profile'), 'user' => array_merge($user, $data), 'errors' => $errors]);
            return;
        }
        DB::update('users', $data, 'id = ?', [$user['id']]);
        flash('success', t('common.saved'));
        redirect(url('/profile'));
    }

    public static function notifications(): void
    {
        $user = Auth::require();
        $result = paginate(
            'SELECT COUNT(*) FROM notifications WHERE user_id = ?',
            'SELECT * FROM notifications WHERE user_id = ? ORDER BY id DESC',
            [$user['id']],
            30
        );
        view('dashboard/notifications', ['title' => t('nav.notifications'), 'result' => $result]);
    }

    public static function readNotifications(): void
    {
        $user = Auth::require();
        DB::update('notifications', ['is_read' => 1], 'user_id = ?', [$user['id']]);
        back('/notifications');
    }
}
