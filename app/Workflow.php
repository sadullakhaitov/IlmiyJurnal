<?php
declare(strict_types=1);

/**
 * Maqola (submission) hayotiy sikli:
 *
 *  submitted ──▶ under_review ──▶ accepted ──▶ (to'lov) ──▶ published
 *      │  ▲            │   │
 *      │  └─ revision ◀┘   └──▶ rejected
 *      └──────────────────────▶ rejected
 */
final class Workflow
{
    public const STATUSES = ['submitted', 'under_review', 'revision', 'accepted', 'published', 'rejected', 'withdrawn'];

    /** Muharrir qaror qabul qilganda mumkin bo'lgan o'tishlar. */
    public const DECISIONS = [
        'submitted' => ['under_review', 'revision', 'accepted', 'rejected'],
        'under_review' => ['revision', 'accepted', 'rejected'],
        'revision' => ['under_review', 'rejected'],
        'accepted' => ['revision'],
        'rejected' => ['under_review'],
        'published' => [],
        'withdrawn' => [],
    ];

    /** Taqriz yuborish mumkin bo'lgan maqola holatlari. */
    public const REVIEWABLE = ['submitted', 'under_review', 'revision'];

    public const PAYMENT_STATUSES = ['awaiting', 'pending', 'paid', 'rejected'];
    public const ORDER_STATUSES = ['new', 'in_progress', 'done', 'cancelled'];
    public const RECOMMENDATIONS = ['accept', 'minor', 'major', 'reject'];

    public static function label(string $status): string
    {
        return t('status.' . $status);
    }

    public static function badge(string $status): string
    {
        $cls = match ($status) {
            'submitted', 'new', 'pending' => 'blue',
            'under_review', 'in_progress', 'awaiting' => 'amber',
            'revision' => 'orange',
            'accepted', 'paid', 'done', 'completed' => 'green',
            'published' => 'teal',
            'rejected', 'cancelled', 'declined', 'withdrawn' => 'red',
            default => 'gray',
        };
        return '<span class="badge badge-' . $cls . '">' . e(t('status.' . $status)) . '</span>';
    }

    public static function canDecide(string $from, string $to): bool
    {
        return in_array($to, self::DECISIONS[$from] ?? [], true);
    }

    public static function log(int $submissionId, string $action, string $note = ''): void
    {
        DB::insert('submission_events', [
            'submission_id' => $submissionId,
            'user_id' => Auth::id() ?: null,
            'action' => $action,
            'note' => $note,
            'created_at' => now(),
        ]);
    }

    /** Maqola yopilganda (rad, qabul, qaytarib olish) kutilayotgan taqrizlarni bekor qiladi. */
    public static function cancelPendingReviews(int $submissionId): void
    {
        $pending = DB::all("SELECT id, reviewer_id FROM reviews WHERE submission_id = ? AND status = 'pending'", [$submissionId]);
        foreach ($pending as $r) {
            DB::update('reviews', ['status' => 'cancelled', 'completed_at' => now()], 'id = ?', [$r['id']]);
            notify((int)$r['reviewer_id'], t('notify.review_cancelled', ['id' => $submissionId]));
        }
        if ($pending) {
            self::log($submissionId, 'review_cancelled');
        }
    }

    /** Maqola uchun to'lov kerakmi va holati qanday. */
    public static function payment(array $submission): ?array
    {
        return DB::one(
            'SELECT * FROM payments WHERE submission_id = ? ORDER BY id DESC LIMIT 1',
            [(int)$submission['id']]
        );
    }

    public static function isPaidOrFree(array $submission): bool
    {
        if ((float)$submission['fee'] <= 0) {
            return true;
        }
        $p = self::payment($submission);
        return $p && $p['status'] === 'paid';
    }

    /** Maqola mualliflari (JSON) ro'yxati. */
    public static function authors(array $submission): array
    {
        $list = json_decode((string)($submission['authors'] ?? ''), true);
        return is_array($list) ? $list : [];
    }

    public static function authorNames(array $submission): string
    {
        return implode(', ', array_filter(array_map(fn($a) => trim((string)($a['name'] ?? '')), self::authors($submission))));
    }
}
