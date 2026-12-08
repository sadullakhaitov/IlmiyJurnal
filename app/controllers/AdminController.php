<?php
declare(strict_types=1);

final class AdminController
{
    /* ================= Umumiy forma yordamchilari ================= */

    /**
     * Maydon tavsifi: [nomi, turi, yorliq kaliti, qo'shimcha]
     * Turlar: text, number, textarea, html, checkbox, image, select, ml_text, ml_textarea, ml_html (ml_ = 3 tilda)
     */
    private static function collect(array $fields, ?array $current = null): array
    {
        $data = [];
        foreach ($fields as $f) {
            [$name, $type] = $f;
            switch ($type) {
                case 'ml_text':
                case 'ml_textarea':
                case 'ml_html':
                    foreach (LOCALES as $loc) {
                        $v = (string)input($name . '_' . $loc);
                        $data[$name . '_' . $loc] = $type === 'ml_html' ? safe_html($v) : $v;
                    }
                    break;
                case 'html':
                    $data[$name] = safe_html((string)input($name));
                    break;
                case 'checkbox':
                    $data[$name] = empty($_POST[$name]) ? 0 : 1;
                    break;
                case 'number':
                    $data[$name] = is_numeric(input($name)) ? input($name) + 0 : 0;
                    break;
                case 'image':
                    $up = store_upload($name, UPLOAD_IMG_EXT, 5 * 1024 * 1024, true);
                    if ($up) {
                        $data[$name] = $up['stored'];
                    } elseif (!empty($_POST[$name . '_remove'])) {
                        $data[$name] = null;
                    }
                    break;
                case 'pdf':
                    $up = store_upload($name, UPLOAD_PDF_EXT, 100 * 1024 * 1024);
                    if ($up) {
                        $data[$name] = $up['stored'];
                    } elseif (!empty($_POST[$name . '_remove'])) {
                        $data[$name] = null;
                    }
                    break;
                default:
                    $data[$name] = mb_substr((string)input($name), 0, 65000);
            }
        }
        return $data;
    }

    private static function form(string $title, array $fields, array $row, string $action, array $errors = [], string $backUrl = ''): void
    {
        view('admin/form', compact('title', 'fields', 'row', 'action', 'errors', 'backUrl'), 'admin/layout');
    }

    /* ================= Bosh sahifa ================= */

    public static function dashboard(): void
    {
        Auth::requireAdmin();
        $stats = [
            'journals' => (int)DB::val('SELECT COUNT(*) FROM journals'),
            'users' => (int)DB::val('SELECT COUNT(*) FROM users'),
            'submissions' => (int)DB::val('SELECT COUNT(*) FROM submissions'),
            'published' => (int)DB::val("SELECT COUNT(*) FROM submissions WHERE status = 'published'"),
            'new_submissions' => (int)DB::val("SELECT COUNT(*) FROM submissions WHERE status = 'submitted'"),
            'pending_payments' => (int)DB::val("SELECT COUNT(*) FROM payments WHERE status = 'pending'"),
            'new_orders' => (int)DB::val("SELECT COUNT(*) FROM orders WHERE status = 'new'"),
            'revenue' => (float)DB::val("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status = 'paid'"),
        ];
        $recent = DB::all(
            'SELECT s.id, s.title, s.status, s.created_at, u.name AS author_name FROM submissions s JOIN users u ON u.id = s.user_id ORDER BY s.id DESC LIMIT 8'
        );
        view('admin/dashboard', ['title' => t('admin.title'), 'stats' => $stats, 'recent' => $recent], 'admin/layout');
    }

    /* ================= Jurnallar ================= */

    private static function journalFields(): array
    {
        return [
            ['title', 'ml_text', 'field.title', ['required' => true]],
            ['slug', 'text', 'field.slug', ['help' => 'field.slug_help']],
            ['description', 'ml_html', 'field.description'],
            ['guidelines', 'ml_html', 'field.guidelines', ['help' => 'field.guidelines_help']],
            ['board', 'ml_html', 'field.board'],
            ['issn_print', 'text', 'field.issn_print'],
            ['issn_online', 'text', 'field.issn_online'],
            ['frequency', 'text', 'field.frequency'],
            ['languages', 'text', 'field.languages'],
            ['founded', 'text', 'field.founded'],
            ['indexing', 'textarea', 'field.indexing', ['help' => 'field.indexing_help']],
            ['fee', 'number', 'field.fee', ['help' => 'field.fee_help']],
            ['cover', 'image', 'field.cover'],
            ['sort', 'number', 'field.sort'],
            ['active', 'checkbox', 'field.active'],
        ];
    }

    public static function journals(): void
    {
        Auth::requireAdmin();
        $rows = DB::all(
            "SELECT j.*, (SELECT COUNT(*) FROM submissions s WHERE s.journal_id = j.id) AS sub_count,
                (SELECT COUNT(*) FROM issues i WHERE i.journal_id = j.id) AS issue_count
             FROM journals j ORDER BY j.sort, j.id"
        );
        view('admin/journals', ['title' => t('admin.journals'), 'rows' => $rows], 'admin/layout');
    }

    public static function editJournals(?string $id = null): void
    {
        Auth::requireAdmin();
        $row = $id ? DB::one('SELECT * FROM journals WHERE id = ?', [(int)$id]) : ['active' => 1, 'fee' => 0, 'sort' => 0];
        if (!$row) {
            abort(404);
        }
        self::form($id ? t('admin.edit_journal') : t('admin.new_journal'), self::journalFields(), $row,
            url('/admin/journals/' . ($id ?: 'new')), [], url('/admin/journals'));
    }

    public static function saveJournals(?string $id = null): void
    {
        Auth::requireAdmin();
        $current = $id ? DB::one('SELECT * FROM journals WHERE id = ?', [(int)$id]) : null;
        if ($id && !$current) {
            abort(404);
        }
        $errors = [];
        try {
            $data = self::collect(self::journalFields(), $current);
        } catch (InvalidArgumentException $e) {
            $data = [];
            $errors[] = $e->getMessage();
        }
        if (!$errors) {
            if (trim($data['title_uz'] . $data['title_ru'] . $data['title_en']) === '') {
                $errors[] = t('validation.title');
            }
            $data['slug'] = slugify($data['slug'] !== '' ? $data['slug'] : ($data['title_en'] ?: $data['title_uz'] ?: $data['title_ru']));
            if (DB::val('SELECT COUNT(*) FROM journals WHERE slug = ? AND id <> ?', [$data['slug'], (int)$id])) {
                $errors[] = t('validation.slug_taken');
            }
        }
        if ($errors) {
            self::form(t('admin.edit_journal'), self::journalFields(), array_merge($current ?? [], $_POST),
                url('/admin/journals/' . ($id ?: 'new')), $errors, url('/admin/journals'));
            return;
        }
        if ($id) {
            DB::update('journals', $data, 'id = ?', [(int)$id]);
        } else {
            $data['created_at'] = now();
            $id = (string)DB::insert('journals', $data);
        }
        flash('success', t('common.saved'));
        redirect(url('/admin/journals'));
    }

    public static function deleteJournals(string $id): void
    {
        Auth::requireAdmin();
        if (DB::val('SELECT COUNT(*) FROM submissions WHERE journal_id = ?', [(int)$id])) {
            flash('error', t('admin.journal_has_submissions'));
            redirect(url('/admin/journals'));
        }
        DB::transaction(function () use ($id) {
            DB::delete('issues', 'journal_id = ?', [(int)$id]);
            DB::delete('journal_editors', 'journal_id = ?', [(int)$id]);
            DB::delete('journals', 'id = ?', [(int)$id]);
        });
        flash('success', t('common.deleted'));
        redirect(url('/admin/journals'));
    }

    /* ================= Sonlar (muharrirlar ham o'z jurnali uchun) ================= */

    private static function issueFields(): array
    {
        [$w, $p] = EditorController::journalScope('id');
        $options = [];
        foreach (DB::all("SELECT * FROM journals WHERE $w ORDER BY sort, id", $p) as $j) {
            $options[$j['id']] = tr($j, 'title');
        }
        return [
            ['journal_id', 'select', 'field.journal', ['options' => $options]],
            ['volume', 'number', 'field.volume'],
            ['number', 'number', 'field.number'],
            ['year', 'number', 'field.year'],
            ['title', 'text', 'field.issue_title', ['help' => 'field.issue_title_help']],
            ['cover', 'image', 'field.cover'],
            ['pdf', 'pdf', 'field.issue_pdf'],
            ['published', 'checkbox', 'field.published'],
        ];
    }

    public static function issues(): void
    {
        Auth::requireEditor();
        [$w, $p] = EditorController::journalScope('i.journal_id');
        $journalId = input_int('journal');
        if ($journalId) {
            $w .= ' AND i.journal_id = ?';
            $p[] = $journalId;
        }
        $rows = DB::all(
            "SELECT i.*, j.title_uz, j.title_ru, j.title_en,
                (SELECT COUNT(*) FROM submissions s WHERE s.issue_id = i.id AND s.status = 'published') AS article_count
             FROM issues i JOIN journals j ON j.id = i.journal_id WHERE $w ORDER BY i.year DESC, i.volume DESC, i.number DESC",
            $p
        );
        [$w2, $p2] = EditorController::journalScope('id');
        view('admin/issues', [
            'title' => t('admin.issues'),
            'rows' => $rows,
            'journals' => DB::all("SELECT * FROM journals WHERE $w2 ORDER BY sort, id", $p2),
            'journalId' => $journalId,
        ], 'admin/layout');
    }

    private static function loadIssue(?string $id): ?array
    {
        if (!$id) {
            return null;
        }
        $row = DB::one('SELECT * FROM issues WHERE id = ?', [(int)$id]);
        if (!$row) {
            abort(404);
        }
        if (!Auth::canEditJournal((int)$row['journal_id'])) {
            abort(403);
        }
        return $row;
    }

    public static function editIssues(?string $id = null): void
    {
        Auth::requireEditor();
        $row = self::loadIssue($id) ?? ['journal_id' => input_int('journal'), 'volume' => 1, 'number' => 1, 'year' => (int)date('Y'), 'published' => 0];
        $articles = $id ? DB::all(
            "SELECT id, title, pages, status FROM submissions WHERE issue_id = ? ORDER BY published_at, id",
            [(int)$id]
        ) : [];
        view('admin/form', [
            'title' => $id ? t('admin.edit_issue') : t('admin.new_issue'),
            'fields' => self::issueFields(),
            'row' => $row,
            'action' => url('/admin/issues/' . ($id ?: 'new')),
            'errors' => [],
            'backUrl' => url('/admin/issues'),
            'issueArticles' => $articles,
        ], 'admin/layout');
    }

    public static function saveIssues(?string $id = null): void
    {
        Auth::requireEditor();
        $current = self::loadIssue($id);
        $errors = [];
        try {
            $data = self::collect(self::issueFields(), $current);
        } catch (InvalidArgumentException $e) {
            $data = [];
            $errors[] = $e->getMessage();
        }
        if (!$errors) {
            $data['journal_id'] = (int)$data['journal_id'];
            if (!$data['journal_id'] || !Auth::canEditJournal($data['journal_id'])
                || !DB::val('SELECT COUNT(*) FROM journals WHERE id = ?', [$data['journal_id']])) {
                $errors[] = t('validation.journal');
            }
            if ((int)$data['year'] < 1900 || (int)$data['year'] > 2100) {
                $errors[] = t('validation.year');
            }
        }
        if ($errors) {
            self::form(t('admin.edit_issue'), self::issueFields(), array_merge($current ?? [], $_POST),
                url('/admin/issues/' . ($id ?: 'new')), $errors, url('/admin/issues'));
            return;
        }
        if ($data['published'] && empty($current['published_at'])) {
            $data['published_at'] = now();
        }
        if ($id) {
            DB::update('issues', $data, 'id = ?', [(int)$id]);
        } else {
            $data['created_at'] = now();
            DB::insert('issues', $data);
        }
        flash('success', t('common.saved'));
        redirect(url('/admin/issues', ['journal' => $data['journal_id']]));
    }

    public static function deleteIssues(string $id): void
    {
        Auth::requireEditor();
        $row = self::loadIssue($id);
        if (DB::val('SELECT COUNT(*) FROM submissions WHERE issue_id = ?', [(int)$id])) {
            flash('error', t('admin.issue_has_articles'));
        } else {
            DB::delete('issues', 'id = ?', [(int)$id]);
            flash('success', t('common.deleted'));
        }
        redirect(url('/admin/issues', ['journal' => $row['journal_id']]));
    }

    /* ================= Xizmatlar ================= */

    private static function serviceFields(): array
    {
        return [
            ['name', 'ml_text', 'field.name'],
            ['slug', 'text', 'field.slug', ['help' => 'field.slug_help']],
            ['description', 'ml_textarea', 'field.description'],
            ['price', 'number', 'field.price'],
            ['icon', 'select', 'field.icon', ['options' => array_combine(SERVICE_ICONS, SERVICE_ICONS)]],
            ['sort', 'number', 'field.sort'],
            ['active', 'checkbox', 'field.active'],
        ];
    }

    public static function services(): void
    {
        Auth::requireAdmin();
        view('admin/services', ['title' => t('admin.services'), 'rows' => DB::all('SELECT * FROM services ORDER BY sort, id')], 'admin/layout');
    }

    public static function editServices(?string $id = null): void
    {
        Auth::requireAdmin();
        $row = $id ? DB::one('SELECT * FROM services WHERE id = ?', [(int)$id]) : ['active' => 1, 'price' => 0, 'sort' => 0];
        if (!$row) {
            abort(404);
        }
        self::form($id ? t('admin.edit_service') : t('admin.new_service'), self::serviceFields(), $row,
            url('/admin/services/' . ($id ?: 'new')), [], url('/admin/services'));
    }

    public static function saveServices(?string $id = null): void
    {
        Auth::requireAdmin();
        $data = self::collect(self::serviceFields());
        $data['slug'] = slugify($data['slug'] !== '' ? $data['slug'] : ($data['name_en'] ?: $data['name_uz']));
        $errors = [];
        if (trim($data['name_uz'] . $data['name_ru'] . $data['name_en']) === '') {
            $errors[] = t('validation.name');
        }
        if (DB::val('SELECT COUNT(*) FROM services WHERE slug = ? AND id <> ?', [$data['slug'], (int)$id])) {
            $errors[] = t('validation.slug_taken');
        }
        if ($errors) {
            self::form(t('admin.edit_service'), self::serviceFields(), $_POST, url('/admin/services/' . ($id ?: 'new')), $errors, url('/admin/services'));
            return;
        }
        $id ? DB::update('services', $data, 'id = ?', [(int)$id]) : DB::insert('services', $data);
        flash('success', t('common.saved'));
        redirect(url('/admin/services'));
    }

    public static function deleteServices(string $id): void
    {
        Auth::requireAdmin();
        if (DB::val('SELECT COUNT(*) FROM orders WHERE service_id = ?', [(int)$id])) {
            DB::update('services', ['active' => 0], 'id = ?', [(int)$id]);
            flash('info', t('admin.service_deactivated'));
        } else {
            DB::delete('services', 'id = ?', [(int)$id]);
            flash('success', t('common.deleted'));
        }
        redirect(url('/admin/services'));
    }

    /* ================= Sahifalar ================= */

    private static function pageFields(): array
    {
        return [
            ['title', 'ml_text', 'field.title'],
            ['slug', 'text', 'field.slug', ['help' => 'field.slug_help']],
            ['body', 'ml_html', 'field.body'],
            ['in_menu', 'checkbox', 'field.in_menu'],
            ['in_footer', 'checkbox', 'field.in_footer'],
            ['sort', 'number', 'field.sort'],
        ];
    }

    public static function pages(): void
    {
        Auth::requireAdmin();
        view('admin/pages', ['title' => t('admin.pages'), 'rows' => DB::all('SELECT * FROM pages ORDER BY sort, id')], 'admin/layout');
    }

    public static function editPages(?string $id = null): void
    {
        Auth::requireAdmin();
        $row = $id ? DB::one('SELECT * FROM pages WHERE id = ?', [(int)$id]) : ['in_footer' => 1, 'sort' => 0];
        if (!$row) {
            abort(404);
        }
        self::form($id ? t('admin.edit_page') : t('admin.new_page'), self::pageFields(), $row,
            url('/admin/pages/' . ($id ?: 'new')), [], url('/admin/pages'));
    }

    public static function savePages(?string $id = null): void
    {
        Auth::requireAdmin();
        $data = self::collect(self::pageFields());
        $data['slug'] = slugify($data['slug'] !== '' ? $data['slug'] : ($data['title_en'] ?: $data['title_uz']));
        $data['updated_at'] = now();
        $errors = [];
        if (trim($data['title_uz'] . $data['title_ru'] . $data['title_en']) === '') {
            $errors[] = t('validation.title');
        }
        if (DB::val('SELECT COUNT(*) FROM pages WHERE slug = ? AND id <> ?', [$data['slug'], (int)$id])) {
            $errors[] = t('validation.slug_taken');
        }
        if ($errors) {
            self::form(t('admin.edit_page'), self::pageFields(), $_POST, url('/admin/pages/' . ($id ?: 'new')), $errors, url('/admin/pages'));
            return;
        }
        $id ? DB::update('pages', $data, 'id = ?', [(int)$id]) : DB::insert('pages', $data);
        flash('success', t('common.saved'));
        redirect(url('/admin/pages'));
    }

    public static function deletePages(string $id): void
    {
        Auth::requireAdmin();
        DB::delete('pages', 'id = ?', [(int)$id]);
        flash('success', t('common.deleted'));
        redirect(url('/admin/pages'));
    }

    /* ================= Foydalanuvchilar ================= */

    public static function users(): void
    {
        Auth::requireAdmin();
        $where = '1 = 1';
        $params = [];
        $q = trim((string)input('q'));
        if ($q !== '') {
            $where .= ' AND (name LIKE ? OR email LIKE ? OR affiliation LIKE ?)';
            array_push($params, "%$q%", "%$q%", "%$q%");
        }
        $role = (string)input('role');
        if (in_array($role, ['admin', 'editor', 'reviewer'], true)) {
            $where .= " AND is_$role = 1";
        }
        $result = paginate("SELECT COUNT(*) FROM users WHERE $where", "SELECT * FROM users WHERE $where ORDER BY id DESC", $params, 30);
        view('admin/users', ['title' => t('admin.users'), 'result' => $result, 'q' => $q, 'role' => $role], 'admin/layout');
    }

    public static function editUsers(string $id): void
    {
        Auth::requireAdmin();
        $user = DB::one('SELECT * FROM users WHERE id = ?', [(int)$id]);
        if (!$user) {
            abort(404);
        }
        view('admin/user', [
            'title' => $user['name'],
            'user' => $user,
            'journals' => DB::all('SELECT * FROM journals ORDER BY sort, id'),
            'assigned' => array_map('intval', array_column(DB::all('SELECT journal_id FROM journal_editors WHERE user_id = ?', [$user['id']]), 'journal_id')),
            'submissionCount' => (int)DB::val('SELECT COUNT(*) FROM submissions WHERE user_id = ?', [$user['id']]),
        ], 'admin/layout');
    }

    public static function saveUsers(string $id): void
    {
        Auth::requireAdmin();
        $user = DB::one('SELECT * FROM users WHERE id = ?', [(int)$id]);
        if (!$user) {
            abort(404);
        }
        $data = [
            'name' => mb_substr((string)input('name'), 0, 191) ?: $user['name'],
            'affiliation' => mb_substr((string)input('affiliation'), 0, 255),
            'degree' => mb_substr((string)input('degree'), 0, 255),
            'phone' => mb_substr((string)input('phone'), 0, 50),
            'is_admin' => empty($_POST['is_admin']) ? 0 : 1,
            'is_editor' => empty($_POST['is_editor']) ? 0 : 1,
            'is_reviewer' => empty($_POST['is_reviewer']) ? 0 : 1,
            'active' => empty($_POST['active']) ? 0 : 1,
        ];
        if ((int)$user['id'] === Auth::id()) {
            $data['is_admin'] = 1; // o'zini adminlikdan chiqarib qo'ymaslik uchun
            $data['active'] = 1;
        }
        $password = (string)($_POST['new_password'] ?? '');
        if ($password !== '') {
            if (mb_strlen($password) < 8) {
                flash('error', t('validation.password'));
                redirect(url('/admin/users/' . $user['id']));
            }
            $data['password'] = password_hash($password, PASSWORD_DEFAULT);
        }
        DB::transaction(function () use ($user, $data) {
            DB::update('users', $data, 'id = ?', [$user['id']]);
            DB::delete('journal_editors', 'user_id = ?', [$user['id']]);
            if ($data['is_editor']) {
                foreach ((array)($_POST['journals'] ?? []) as $jid) {
                    if (DB::val('SELECT COUNT(*) FROM journals WHERE id = ?', [(int)$jid])) {
                        DB::insert('journal_editors', ['journal_id' => (int)$jid, 'user_id' => $user['id']]);
                    }
                }
            }
        });
        flash('success', t('common.saved'));
        redirect(url('/admin/users/' . $user['id']));
    }

    /* ================= To'lovlar ================= */

    public static function payments(): void
    {
        Auth::requireAdmin();
        $status = (string)input('status');
        $where = '1 = 1';
        $params = [];
        if (in_array($status, Workflow::PAYMENT_STATUSES, true)) {
            $where .= ' AND p.status = ?';
            $params[] = $status;
        }
        $result = paginate(
            "SELECT COUNT(*) FROM payments p WHERE $where",
            "SELECT p.*, u.name AS user_name, u.email AS user_email, s.title AS submission_title,
                sv.name_uz AS s_name_uz, sv.name_ru AS s_name_ru, sv.name_en AS s_name_en
             FROM payments p JOIN users u ON u.id = p.user_id
             LEFT JOIN submissions s ON s.id = p.submission_id
             LEFT JOIN orders o ON o.id = p.order_id
             LEFT JOIN services sv ON sv.id = o.service_id
             WHERE $where ORDER BY (p.status = 'pending') DESC, p.id DESC",
            $params,
            30
        );
        view('admin/payments', ['title' => t('admin.payments'), 'result' => $result, 'status' => $status], 'admin/layout');
    }

    public static function updatePayment(string $id): void
    {
        Auth::requireAdmin();
        $p = DB::one('SELECT * FROM payments WHERE id = ?', [(int)$id]);
        if (!$p) {
            abort(404);
        }
        $status = (string)input('status');
        if (!in_array($status, ['paid', 'rejected', 'awaiting'], true)) {
            abort(400);
        }
        $note = mb_substr((string)input('note'), 0, 1000);
        DB::update('payments', [
            'status' => $status,
            'note' => $note !== '' ? $note : $p['note'],
            'paid_at' => $status === 'paid' ? now() : null,
            'method' => $p['method'] ?: 'manual',
        ], 'id = ?', [$p['id']]);

        if ($status === 'paid' && $p['order_id']) {
            DB::update('orders', ['status' => 'in_progress', 'updated_at' => now()], "id = ? AND status = 'new'", [$p['order_id']]);
        }
        if ($p['submission_id']) {
            $s = DB::one('SELECT * FROM submissions WHERE id = ?', [$p['submission_id']]);
            Workflow::log((int)$p['submission_id'], 'payment_' . $status, $note);
            if ($status === 'paid' && $s) {
                foreach (SubmissionController::editorsOf((int)$s['journal_id']) as $editorId) {
                    notify($editorId, t('notify.payment_confirmed_editor', ['id' => $s['id']]), url('/submission/' . $s['id']));
                }
            }
        }
        $link = $p['submission_id'] ? url('/submission/' . $p['submission_id']) : url('/payments');
        notify((int)$p['user_id'], t('notify.payment_' . $status, ['id' => $p['id'], 'note' => $note]), $link);
        flash('success', t('common.saved'));
        back('/admin/payments');
    }

    /* ================= Buyurtmalar ================= */

    public static function orders(): void
    {
        Auth::requireAdmin();
        $status = (string)input('status');
        $where = '1 = 1';
        $params = [];
        if (in_array($status, Workflow::ORDER_STATUSES, true)) {
            $where .= ' AND o.status = ?';
            $params[] = $status;
        }
        $result = paginate(
            "SELECT COUNT(*) FROM orders o WHERE $where",
            "SELECT o.*, u.name AS user_name, sv.name_uz, sv.name_ru, sv.name_en,
                (SELECT p.status FROM payments p WHERE p.order_id = o.id ORDER BY p.id DESC LIMIT 1) AS payment_status
             FROM orders o JOIN users u ON u.id = o.user_id JOIN services sv ON sv.id = o.service_id
             WHERE $where ORDER BY o.id DESC",
            $params,
            30
        );
        view('admin/orders', ['title' => t('admin.orders'), 'result' => $result, 'status' => $status], 'admin/layout');
    }

    public static function showOrder(string $id): void
    {
        Auth::requireAdmin();
        $o = DB::one(
            'SELECT o.*, u.name AS user_name, u.email AS user_email, u.phone AS user_phone, sv.name_uz, sv.name_ru, sv.name_en
             FROM orders o JOIN users u ON u.id = o.user_id JOIN services sv ON sv.id = o.service_id WHERE o.id = ?',
            [(int)$id]
        );
        if (!$o) {
            abort(404);
        }
        $payment = DB::one('SELECT * FROM payments WHERE order_id = ? ORDER BY id DESC LIMIT 1', [$o['id']]);
        view('admin/order', ['title' => t('order.number', ['id' => $o['id']]), 'o' => $o, 'payment' => $payment], 'admin/layout');
    }

    public static function updateOrder(string $id): void
    {
        Auth::requireAdmin();
        $o = DB::one('SELECT * FROM orders WHERE id = ?', [(int)$id]);
        if (!$o) {
            abort(404);
        }
        $status = (string)input('status');
        if (!in_array($status, Workflow::ORDER_STATUSES, true)) {
            abort(400);
        }
        $data = ['status' => $status, 'admin_note' => mb_substr((string)input('admin_note'), 0, 5000), 'updated_at' => now()];
        try {
            $file = store_upload('result_file', UPLOAD_DOC_EXT);
            if ($file) {
                $data['result_file'] = $file['stored'];
            }
        } catch (InvalidArgumentException $e) {
            flash('error', $e->getMessage());
            redirect(url('/admin/orders/' . $o['id']));
        }
        DB::update('orders', $data, 'id = ?', [$o['id']]);
        if ($status !== $o['status'] || isset($data['result_file'])) {
            notify((int)$o['user_id'], t('notify.order_updated', ['id' => $o['id'], 'status' => Workflow::label($status)]), url('/orders'));
        }
        flash('success', t('common.saved'));
        redirect(url('/admin/orders/' . $o['id']));
    }

    /* ================= Sozlamalar ================= */

    public const SETTINGS = [
        'site_name' => 'ml_text',
        'site_tagline' => 'ml_text',
        'site_description' => 'ml_textarea',
        'contact_address' => 'ml_text',
        'contact_phone' => 'text',
        'contact_email' => 'text',
        'payment_details' => 'ml_textarea',
        'mail_enabled' => 'checkbox',
        'mail_from' => 'text',
    ];

    public static function settings(): void
    {
        Auth::requireAdmin();
        $row = [];
        foreach (DB::all('SELECT name, value FROM settings') as $r) {
            $row[$r['name']] = $r['value'];
        }
        $fields = [];
        foreach (self::SETTINGS as $name => $type) {
            $fields[] = [$name, $type, 'setting.' . $name];
        }
        self::form(t('admin.settings'), $fields, $row, url('/admin/settings'));
    }

    public static function saveSettings(): void
    {
        Auth::requireAdmin();
        foreach (self::SETTINGS as $name => $type) {
            if (str_starts_with($type, 'ml_')) {
                foreach (LOCALES as $loc) {
                    save_setting($name . '_' . $loc, mb_substr((string)input($name . '_' . $loc), 0, 5000));
                }
            } elseif ($type === 'checkbox') {
                save_setting($name, empty($_POST[$name]) ? '0' : '1');
            } else {
                save_setting($name, mb_substr((string)input($name), 0, 5000));
            }
        }
        flash('success', t('common.saved'));
        redirect(url('/admin/settings'));
    }
}

const SERVICE_ICONS = ['doi', 'shield', 'pen', 'globe', 'layout', 'book', 'star', 'file'];
