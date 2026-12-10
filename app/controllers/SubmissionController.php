<?php
declare(strict_types=1);

final class SubmissionController
{
    public static function create(): void
    {
        Auth::require();
        $journals = DB::all('SELECT * FROM journals WHERE active = 1 ORDER BY sort, id');
        view('dashboard/submit', [
            'title' => t('submit.title'),
            'journals' => $journals,
            'selected' => input_int('journal'),
            'errors' => [],
        ]);
    }

    public static function store(): void
    {
        $user = Auth::require();
        $journals = DB::all('SELECT * FROM journals WHERE active = 1 ORDER BY sort, id');
        $journal = DB::one('SELECT * FROM journals WHERE id = ? AND active = 1', [input_int('journal_id')]);

        $authors = [];
        $names = (array)($_POST['author_name'] ?? []);
        foreach ($names as $i => $name) {
            $name = trim((string)$name);
            if ($name === '') {
                continue;
            }
            $authors[] = [
                'name' => mb_substr($name, 0, 191),
                'affiliation' => mb_substr(trim((string)($_POST['author_affiliation'][$i] ?? '')), 0, 255),
                'email' => mb_substr(trim((string)($_POST['author_email'][$i] ?? '')), 0, 191),
                'orcid' => mb_substr(trim((string)($_POST['author_orcid'][$i] ?? '')), 0, 50),
            ];
        }

        $data = [
            'title' => mb_substr((string)input('title'), 0, 500),
            'title_en' => mb_substr((string)input('title_en'), 0, 500),
            'abstract' => mb_substr((string)input('abstract'), 0, 5000),
            'abstract_en' => mb_substr((string)input('abstract_en'), 0, 5000),
            'keywords' => mb_substr((string)input('keywords'), 0, 500),
            'keywords_en' => mb_substr((string)input('keywords_en'), 0, 500),
            'language' => in_array(input('language'), LOCALES, true) ? input('language') : 'uz',
            'cover_letter' => mb_substr((string)input('cover_letter'), 0, 5000),
        ];

        $errors = [];
        if (!$journal) {
            $errors[] = t('validation.journal');
        }
        if (mb_strlen($data['title']) < 5) {
            $errors[] = t('validation.title');
        }
        if (mb_strlen($data['abstract']) < 50) {
            $errors[] = t('validation.abstract');
        }
        if ($data['keywords'] === '') {
            $errors[] = t('validation.keywords');
        }
        if (!$authors) {
            $errors[] = t('validation.authors');
        }
        if (empty($_POST['agree'])) {
            $errors[] = t('validation.agree_submission');
        }
        $file = null;
        if (!$errors) {
            try {
                $file = store_upload('manuscript', UPLOAD_DOC_EXT);
                if (!$file) {
                    $errors[] = t('validation.manuscript');
                }
            } catch (InvalidArgumentException $e) {
                $errors[] = $e->getMessage();
            }
        }
        if ($errors) {
            view('dashboard/submit', [
                'title' => t('submit.title'),
                'journals' => $journals,
                'selected' => input_int('journal_id'),
                'errors' => $errors,
                'authorsOld' => $authors,
            ]);
            return;
        }

        $id = DB::transaction(function () use ($data, $authors, $journal, $user, $file) {
            $id = DB::insert('submissions', $data + [
                'journal_id' => $journal['id'],
                'user_id' => $user['id'],
                'authors' => json_encode($authors, JSON_UNESCAPED_UNICODE),
                'status' => 'submitted',
                'fee' => (float)$journal['fee'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DB::insert('submission_files', [
                'submission_id' => $id, 'user_id' => $user['id'], 'kind' => 'manuscript',
                'original_name' => $file['original'], 'stored_name' => $file['stored'], 'size' => $file['size'],
                'created_at' => now(),
            ]);
            Workflow::log($id, 'submitted');
            return $id;
        });

        foreach (self::editorsOf((int)$journal['id']) as $editorId) {
            notify($editorId, t('notify.new_submission', ['id' => $id, 'journal' => tr($journal, 'title')]), url('/submission/' . $id));
        }
        flash('success', t('submit.success', ['id' => $id]));
        redirect(url('/submission/' . $id));
    }

    /** Jurnal muharrirlari va adminlar ID'lari. */
    public static function editorsOf(int $journalId): array
    {
        $ids = array_column(DB::all(
            'SELECT u.id FROM users u WHERE u.active = 1 AND (u.is_admin = 1 OR u.id IN (SELECT user_id FROM journal_editors WHERE journal_id = ?))',
            [$journalId]
        ), 'id');
        return array_map('intval', $ids);
    }

    /** Maqolani topadi va foydalanuvchining unga huquqini tekshiradi. */
    public static function load(int $id): array
    {
        $s = DB::one('SELECT * FROM submissions WHERE id = ?', [$id]);
        if (!$s) {
            abort(404);
        }
        $isOwner = (int)$s['user_id'] === Auth::id();
        $isEditor = Auth::canManageSubmission($s);
        if (!$isOwner && !$isEditor) {
            abort(403);
        }
        $s['_owner'] = $isOwner;
        $s['_editor'] = $isEditor;
        return $s;
    }

    public static function show(string $id): void
    {
        Auth::require();
        $s = self::load((int)$id);
        $journal = DB::one('SELECT * FROM journals WHERE id = ?', [$s['journal_id']]);
        $files = DB::all('SELECT * FROM submission_files WHERE submission_id = ? ORDER BY id', [$s['id']]);
        $events = DB::all(
            'SELECT e.*, u.name AS user_name FROM submission_events e LEFT JOIN users u ON u.id = e.user_id
             WHERE e.submission_id = ? ORDER BY e.id',
            [$s['id']]
        );
        $reviews = DB::all(
            'SELECT r.*, u.name AS reviewer_name, u.email AS reviewer_email FROM reviews r JOIN users u ON u.id = r.reviewer_id
             WHERE r.submission_id = ? ORDER BY r.id',
            [$s['id']]
        );
        $payment = Workflow::payment($s);
        $data = compact('s', 'journal', 'files', 'events', 'reviews', 'payment');
        $data['title'] = t('submission.number', ['id' => $s['id']]);
        $data['author'] = DB::one('SELECT id, name, email, affiliation FROM users WHERE id = ?', [$s['user_id']]);
        if ($s['_editor']) {
            $data['reviewers'] = DB::all(
                'SELECT id, name, email, affiliation FROM users WHERE is_reviewer = 1 AND active = 1 AND id <> ? ORDER BY name',
                [$s['user_id']]
            );
            $data['issues'] = DB::all(
                'SELECT * FROM issues WHERE journal_id = ? ORDER BY year DESC, volume DESC, number DESC',
                [$s['journal_id']]
            );
        }
        view('dashboard/submission', $data);
    }

    public static function revision(string $id): void
    {
        Auth::require();
        $s = self::load((int)$id);
        if (!$s['_owner'] || $s['status'] !== 'revision') {
            abort(403);
        }
        try {
            $file = store_upload('revision', UPLOAD_DOC_EXT);
        } catch (InvalidArgumentException $e) {
            flash('error', $e->getMessage());
            back('/submission/' . $s['id']);
        }
        if (!$file) {
            flash('error', t('validation.manuscript'));
            back('/submission/' . $s['id']);
        }
        $note = mb_substr((string)input('note'), 0, 5000);
        DB::insert('submission_files', [
            'submission_id' => $s['id'], 'user_id' => Auth::id(), 'kind' => 'revision',
            'original_name' => $file['original'], 'stored_name' => $file['stored'], 'size' => $file['size'],
            'created_at' => now(),
        ]);
        DB::update('submissions', ['status' => 'submitted', 'updated_at' => now()], 'id = ?', [$s['id']]);
        Workflow::log((int)$s['id'], 'revision_submitted', $note);
        foreach (self::editorsOf((int)$s['journal_id']) as $editorId) {
            notify($editorId, t('notify.revision_submitted', ['id' => $s['id']]), url('/submission/' . $s['id']));
        }
        flash('success', t('submission.revision_sent'));
        redirect(url('/submission/' . $s['id']));
    }

    public static function withdraw(string $id): void
    {
        Auth::require();
        $s = self::load((int)$id);
        if (!$s['_owner'] || !in_array($s['status'], ['submitted', 'revision'], true)) {
            abort(403);
        }
        DB::update('submissions', ['status' => 'withdrawn', 'updated_at' => now()], 'id = ?', [$s['id']]);
        Workflow::log((int)$s['id'], 'withdrawn');
        Workflow::cancelPendingReviews((int)$s['id']);
        flash('success', t('submission.withdrawn'));
        redirect(url('/submission/' . $s['id']));
    }

    /** Maqola fayllarini yuklab olish: muallif, muharrir yoki tayinlangan taqrizchi. */
    public static function file(string $id): void
    {
        Auth::require();
        $f = DB::one('SELECT * FROM submission_files WHERE id = ?', [(int)$id]);
        if (!$f) {
            abort(404);
        }
        $s = DB::one('SELECT * FROM submissions WHERE id = ?', [$f['submission_id']]);
        $allowed = (int)$s['user_id'] === Auth::id() || Auth::canManageSubmission($s);
        $asReviewer = false;
        if (!$allowed && in_array($f['kind'], ['manuscript', 'revision'], true)) {
            $allowed = $asReviewer = (bool)DB::val(
                "SELECT COUNT(*) FROM reviews WHERE submission_id = ? AND reviewer_id = ? AND status <> 'declined' AND status <> 'cancelled'",
                [$s['id'], Auth::id()]
            );
        }
        if (!$allowed) {
            abort(403);
        }
        // Yashirin taqriz: taqrizchiga asl fayl nomi (unda muallif ismi bo'lishi mumkin) ko'rsatilmaydi.
        $name = $asReviewer
            ? $f['kind'] . '-' . $s['id'] . '-' . $f['id'] . '.' . strtolower(pathinfo((string)$f['stored_name'], PATHINFO_EXTENSION))
            : (string)$f['original_name'];
        send_file(upload_path($f['stored_name']), $name);
    }
}
