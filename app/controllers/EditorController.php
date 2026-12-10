<?php
declare(strict_types=1);

final class EditorController
{
    /** Muharrir faqat o'z jurnallarini ko'radi: SQL shart + parametrlar. */
    public static function journalScope(string $column): array
    {
        $ids = Auth::editorJournalIds();
        if ($ids === null) {
            return ['1 = 1', []];
        }
        if (!$ids) {
            return ['1 = 0', []];
        }
        return [$column . ' IN (' . implode(',', array_fill(0, count($ids), '?')) . ')', $ids];
    }

    public static function index(): void
    {
        Auth::requireEditor();
        [$where, $params] = self::journalScope('s.journal_id');
        $status = (string)input('status');
        if (in_array($status, Workflow::STATUSES, true)) {
            $where .= ' AND s.status = ?';
            $params[] = $status;
        }
        $journalId = input_int('journal');
        if ($journalId) {
            $where .= ' AND s.journal_id = ?';
            $params[] = $journalId;
        }
        $q = trim((string)input('q'));
        if ($q !== '') {
            $where .= ' AND (s.title LIKE ? OR u.name LIKE ? OR s.id = ?)';
            array_push($params, "%$q%", "%$q%", (int)$q);
        }
        $from = "FROM submissions s JOIN journals j ON j.id = s.journal_id JOIN users u ON u.id = s.user_id WHERE $where";
        $result = paginate(
            "SELECT COUNT(*) $from",
            "SELECT s.*, u.name AS author_name, j.title_uz AS j_title_uz, j.title_ru AS j_title_ru, j.title_en AS j_title_en,
                (SELECT COUNT(*) FROM reviews r WHERE r.submission_id = s.id AND r.status = 'completed') AS reviews_done,
                (SELECT COUNT(*) FROM reviews r WHERE r.submission_id = s.id AND r.status IN ('pending','completed')) AS reviews_total
             $from ORDER BY s.updated_at DESC, s.id DESC",
            $params
        );
        [$w2, $p2] = self::journalScope('journal_id');
        $counts = [];
        foreach (DB::all("SELECT status, COUNT(*) AS c FROM submissions WHERE $w2 GROUP BY status", $p2) as $row) {
            $counts[$row['status']] = (int)$row['c'];
        }
        [$w3, $p3] = self::journalScope('id');
        view('editor/index', [
            'title' => t('nav.editor'),
            'result' => $result,
            'status' => $status,
            'counts' => $counts,
            'journals' => DB::all("SELECT * FROM journals WHERE $w3 ORDER BY sort, id", $p3),
            'journalId' => $journalId,
            'q' => $q,
        ]);
    }

    private static function loadForEditor(int $id): array
    {
        Auth::requireEditor();
        $s = DB::one('SELECT * FROM submissions WHERE id = ?', [$id]);
        if (!$s) {
            abort(404);
        }
        if (!Auth::canManageSubmission($s)) {
            abort(403);
        }
        return $s;
    }

    public static function assignReviewer(string $id): void
    {
        $s = self::loadForEditor((int)$id);
        if (!in_array($s['status'], ['submitted', 'under_review'], true)) {
            flash('error', t('editor.cannot_assign'));
            back('/submission/' . $s['id']);
        }
        $reviewer = DB::one('SELECT * FROM users WHERE id = ? AND is_reviewer = 1 AND active = 1', [input_int('reviewer_id')]);
        if (!$reviewer || (int)$reviewer['id'] === (int)$s['user_id']) {
            flash('error', t('editor.bad_reviewer'));
            back('/submission/' . $s['id']);
        }
        $exists = DB::val(
            "SELECT COUNT(*) FROM reviews WHERE submission_id = ? AND reviewer_id = ? AND status = 'pending'",
            [$s['id'], $reviewer['id']]
        );
        if ($exists) {
            flash('error', t('editor.already_assigned'));
            back('/submission/' . $s['id']);
        }
        $due = (string)input('due_date');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $due)) {
            $due = date('Y-m-d', strtotime('+14 days'));
        }
        $rid = DB::insert('reviews', [
            'submission_id' => $s['id'], 'reviewer_id' => $reviewer['id'], 'status' => 'pending',
            'due_date' => $due, 'created_at' => now(),
        ]);
        if ($s['status'] === 'submitted') {
            DB::update('submissions', ['status' => 'under_review', 'updated_at' => now()], 'id = ?', [$s['id']]);
        } else {
            DB::update('submissions', ['updated_at' => now()], 'id = ?', [$s['id']]);
        }
        Workflow::log((int)$s['id'], 'reviewer_assigned', $reviewer['name']);
        notify((int)$reviewer['id'], t('notify.review_assigned', ['id' => $s['id'], 'date' => fmt_date($due)]), url('/review/' . $rid));
        flash('success', t('editor.reviewer_assigned'));
        redirect(url('/submission/' . $s['id']));
    }

    public static function cancelReview(string $id): void
    {
        Auth::requireEditor();
        $r = DB::one('SELECT * FROM reviews WHERE id = ?', [(int)$id]);
        if (!$r) {
            abort(404);
        }
        $s = self::loadForEditor((int)$r['submission_id']);
        if ($r['status'] === 'pending') {
            DB::update('reviews', ['status' => 'cancelled'], 'id = ?', [$r['id']]);
            Workflow::log((int)$s['id'], 'review_cancelled');
            notify((int)$r['reviewer_id'], t('notify.review_cancelled', ['id' => $s['id']]));
        }
        redirect(url('/submission/' . $s['id']));
    }

    public static function decision(string $id): void
    {
        $s = self::loadForEditor((int)$id);
        $to = (string)input('decision');
        if (!Workflow::canDecide($s['status'], $to)) {
            flash('error', t('editor.bad_decision'));
            back('/submission/' . $s['id']);
        }
        $note = mb_substr((string)input('note'), 0, 5000);
        DB::update('submissions', ['status' => $to, 'updated_at' => now()], 'id = ?', [$s['id']]);
        Workflow::log((int)$s['id'], 'decision_' . $to, $note);
        if (in_array($to, ['accepted', 'rejected'], true)) {
            Workflow::cancelPendingReviews((int)$s['id']);
        }

        if ($to === 'accepted' && (float)$s['fee'] > 0) {
            $existing = DB::one(
                "SELECT * FROM payments WHERE submission_id = ? AND status IN ('awaiting', 'pending', 'paid')",
                [$s['id']]
            );
            if (!$existing) {
                DB::insert('payments', [
                    'user_id' => $s['user_id'], 'submission_id' => $s['id'], 'amount' => $s['fee'],
                    'status' => 'awaiting', 'created_at' => now(),
                ]);
            }
        }

        $msg = t('notify.decision', ['id' => $s['id'], 'status' => Workflow::label($to)]);
        if ($to === 'accepted' && (float)$s['fee'] > 0) {
            $msg .= ' ' . t('notify.payment_required', ['amount' => money($s['fee'])]);
        }
        notify((int)$s['user_id'], $msg, url('/submission/' . $s['id']));
        flash('success', t('editor.decision_saved'));
        redirect(url('/submission/' . $s['id']));
    }

    public static function publish(string $id): void
    {
        $s = self::loadForEditor((int)$id);
        if ($s['status'] !== 'accepted') {
            flash('error', t('editor.not_accepted'));
            back('/submission/' . $s['id']);
        }
        if (!Workflow::isPaidOrFree($s)) {
            flash('error', t('editor.not_paid'));
            back('/submission/' . $s['id']);
        }
        $issue = DB::one('SELECT * FROM issues WHERE id = ? AND journal_id = ?', [input_int('issue_id'), $s['journal_id']]);
        if (!$issue) {
            flash('error', t('editor.choose_issue'));
            back('/submission/' . $s['id']);
        }
        try {
            $file = store_upload('final_file', UPLOAD_PDF_EXT);
        } catch (InvalidArgumentException $e) {
            flash('error', $e->getMessage());
            back('/submission/' . $s['id']);
        }
        if (!$file && !$s['final_file']) {
            flash('error', t('editor.final_required'));
            back('/submission/' . $s['id']);
        }
        $update = [
            'status' => 'published',
            'issue_id' => $issue['id'],
            'pages' => mb_substr((string)input('pages'), 0, 30),
            'doi' => mb_substr(preg_replace('#^https?://(dx\.)?doi\.org/#i', '', (string)input('doi')), 0, 191),
            'published_at' => now(),
            'updated_at' => now(),
        ];
        if ($file) {
            $update['final_file'] = $file['stored'];
            DB::insert('submission_files', [
                'submission_id' => $s['id'], 'user_id' => Auth::id(), 'kind' => 'final',
                'original_name' => $file['original'], 'stored_name' => $file['stored'], 'size' => $file['size'],
                'created_at' => now(),
            ]);
        }
        DB::update('submissions', $update, 'id = ?', [$s['id']]);
        if (!empty($_POST['publish_issue']) && !(int)$issue['published']) {
            DB::update('issues', ['published' => 1, 'published_at' => now()], 'id = ?', [$issue['id']]);
        }
        Workflow::log((int)$s['id'], 'published', PublicController::issueLabel($issue));
        notify((int)$s['user_id'], t('notify.published', ['id' => $s['id']]), url('/article/' . $s['id']));
        flash('success', t('editor.published'));
        redirect(url('/submission/' . $s['id']));
    }
}
