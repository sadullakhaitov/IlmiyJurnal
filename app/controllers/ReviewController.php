<?php
declare(strict_types=1);

final class ReviewController
{
    public static function index(): void
    {
        $user = Auth::require();
        $reviews = DB::all(
            'SELECT r.*, s.title, s.status AS submission_status, j.title_uz AS j_title_uz, j.title_ru AS j_title_ru, j.title_en AS j_title_en
             FROM reviews r JOIN submissions s ON s.id = r.submission_id JOIN journals j ON j.id = s.journal_id
             WHERE r.reviewer_id = ? ORDER BY (r.status = \'pending\') DESC, r.id DESC',
            [$user['id']]
        );
        view('dashboard/reviews', ['title' => t('nav.reviews'), 'reviews' => $reviews]);
    }

    private static function load(int $id): array
    {
        Auth::require();
        $r = DB::one('SELECT * FROM reviews WHERE id = ?', [$id]);
        if (!$r) {
            abort(404);
        }
        $isReviewer = (int)$r['reviewer_id'] === Auth::id();
        $s = DB::one('SELECT * FROM submissions WHERE id = ?', [$r['submission_id']]);
        $isEditor = Auth::canManageSubmission($s);
        if (!$isReviewer && !$isEditor) {
            abort(403);
        }
        return [$r, $s, $isReviewer];
    }

    public static function show(string $id): void
    {
        [$r, $s, $isReviewer] = self::load((int)$id);
        if (!$isReviewer) {
            redirect(url('/submission/' . $s['id']));
        }
        $journal = DB::one('SELECT * FROM journals WHERE id = ?', [$s['journal_id']]);
        // Yashirin taqriz: taqrizchi faqat qo'lyozma va tahrirlangan variantlarni ko'radi.
        $files = DB::all(
            "SELECT * FROM submission_files WHERE submission_id = ? AND kind IN ('manuscript', 'revision') ORDER BY id",
            [$s['id']]
        );
        view('dashboard/review', [
            'title' => t('review.title', ['id' => $s['id']]),
            'review' => $r,
            's' => $s,
            'journal' => $journal,
            'files' => $files,
            'errors' => [],
        ]);
    }

    public static function submit(string $id): void
    {
        [$r, $s, $isReviewer] = self::load((int)$id);
        if (!$isReviewer || $r['status'] !== 'pending') {
            abort(403);
        }
        if (!in_array($s['status'], Workflow::REVIEWABLE, true)) {
            flash('error', t('review.closed'));
            redirect(url('/reviews'));
        }
        $rec = (string)input('recommendation');
        $commentsAuthor = mb_substr((string)input('comments_author'), 0, 20000);
        $errors = [];
        if (!in_array($rec, Workflow::RECOMMENDATIONS, true)) {
            $errors[] = t('validation.recommendation');
        }
        if (mb_strlen($commentsAuthor) < 20) {
            $errors[] = t('validation.review_comments');
        }
        $file = null;
        if (!$errors) {
            try {
                $file = store_upload('review_file', UPLOAD_DOC_EXT);
            } catch (InvalidArgumentException $e) {
                $errors[] = $e->getMessage();
            }
        }
        if ($errors) {
            $files = DB::all(
                "SELECT * FROM submission_files WHERE submission_id = ? AND kind IN ('manuscript', 'revision') ORDER BY id",
                [$s['id']]
            );
            view('dashboard/review', [
                'title' => t('review.title', ['id' => $s['id']]),
                'review' => $r, 's' => $s, 'files' => $files, 'errors' => $errors,
                'journal' => DB::one('SELECT * FROM journals WHERE id = ?', [$s['journal_id']]),
            ]);
            return;
        }
        DB::update('reviews', [
            'status' => 'completed',
            'recommendation' => $rec,
            'comments_author' => $commentsAuthor,
            'comments_editor' => mb_substr((string)input('comments_editor'), 0, 20000),
            'file' => $file['stored'] ?? null,
            'completed_at' => now(),
        ], 'id = ?', [$r['id']]);
        Workflow::log((int)$s['id'], 'review_completed', t('rec.' . $rec));
        foreach (SubmissionController::editorsOf((int)$s['journal_id']) as $editorId) {
            notify($editorId, t('notify.review_completed', ['id' => $s['id']]), url('/submission/' . $s['id']));
        }
        flash('success', t('review.thanks'));
        redirect(url('/reviews'));
    }

    public static function decline(string $id): void
    {
        [$r, $s, $isReviewer] = self::load((int)$id);
        if (!$isReviewer || $r['status'] !== 'pending') {
            abort(403);
        }
        DB::update('reviews', ['status' => 'declined', 'completed_at' => now()], 'id = ?', [$r['id']]);
        Workflow::log((int)$s['id'], 'review_declined');
        foreach (SubmissionController::editorsOf((int)$s['journal_id']) as $editorId) {
            notify($editorId, t('notify.review_declined', ['id' => $s['id']]), url('/submission/' . $s['id']));
        }
        redirect(url('/reviews'));
    }

    /** Taqriz fayli: taqrizchi, muharrir; muallif — qaror chiqqandan keyin. */
    public static function file(string $id): void
    {
        Auth::require();
        $r = DB::one('SELECT * FROM reviews WHERE id = ?', [(int)$id]);
        if (!$r || !$r['file']) {
            abort(404);
        }
        $s = DB::one('SELECT * FROM submissions WHERE id = ?', [$r['submission_id']]);
        $allowed = (int)$r['reviewer_id'] === Auth::id()
            || Auth::canManageSubmission($s)
            || ((int)$s['user_id'] === Auth::id() && $r['status'] === 'completed'
                && in_array($s['status'], ['revision', 'accepted', 'rejected', 'published'], true));
        if (!$allowed) {
            abort(403);
        }
        $ext = pathinfo($r['file'], PATHINFO_EXTENSION);
        send_file(upload_path($r['file']), 'review-' . $s['id'] . '-' . $r['id'] . '.' . $ext);
    }
}
