<?php
declare(strict_types=1);

/**
 * To'lovlar va xizmat buyurtmalari.
 * MVP: bank rekvizitlari bo'yicha to'lov + chek (kvitansiya) yuklash, admin tasdiqlaydi.
 * Click/Payme integratsiyasi merchant shartnomasi tuzilgandan keyin qo'shiladi (docs/ROADMAP.md).
 */
final class PaymentController
{
    public static function index(): void
    {
        $user = Auth::require();
        $payments = DB::all(
            'SELECT p.*, s.title AS submission_title, sv.name_uz AS s_name_uz, sv.name_ru AS s_name_ru, sv.name_en AS s_name_en
             FROM payments p
             LEFT JOIN submissions s ON s.id = p.submission_id
             LEFT JOIN orders o ON o.id = p.order_id
             LEFT JOIN services sv ON sv.id = o.service_id
             WHERE p.user_id = ? ORDER BY p.id DESC',
            [$user['id']]
        );
        view('dashboard/payments', [
            'title' => t('nav.payments'),
            'payments' => $payments,
            'details' => setting_tr('payment_details'),
        ]);
    }

    public static function receipt(string $id): void
    {
        $user = Auth::require();
        $p = DB::one('SELECT * FROM payments WHERE id = ? AND user_id = ?', [(int)$id, $user['id']]);
        if (!$p) {
            abort(404);
        }
        if (!in_array($p['status'], ['awaiting', 'rejected'], true)) {
            flash('error', t('payment.cannot_upload'));
            back('/payments');
        }
        try {
            $file = store_upload('receipt', UPLOAD_RECEIPT_EXT, 10 * 1024 * 1024);
        } catch (InvalidArgumentException $e) {
            flash('error', $e->getMessage());
            back('/payments');
        }
        if (!$file) {
            flash('error', t('payment.receipt_required'));
            back('/payments');
        }
        DB::update('payments', [
            'receipt' => $file['stored'],
            'method' => 'manual',
            'status' => 'pending',
            'note' => mb_substr((string)input('note'), 0, 1000),
        ], 'id = ?', [$p['id']]);
        foreach (DB::all('SELECT id FROM users WHERE is_admin = 1 AND active = 1') as $admin) {
            notify((int)$admin['id'], t('notify.receipt_uploaded', ['id' => $p['id'], 'amount' => money($p['amount'])]), url('/admin/payments', ['status' => 'pending']));
        }
        flash('success', t('payment.receipt_sent'));
        back('/payments');
    }

    public static function viewReceipt(string $id): void
    {
        Auth::require();
        $p = DB::one('SELECT * FROM payments WHERE id = ?', [(int)$id]);
        if (!$p || !$p['receipt'] || ((int)$p['user_id'] !== Auth::id() && !Auth::isAdmin())) {
            abort(404);
        }
        $ext = pathinfo($p['receipt'], PATHINFO_EXTENSION);
        send_file(upload_path($p['receipt']), 'receipt-' . $p['id'] . '.' . $ext, true);
    }

    private static function service(string $slug): array
    {
        $s = DB::one('SELECT * FROM services WHERE slug = ? AND active = 1', [$slug]);
        if (!$s) {
            abort(404);
        }
        return $s;
    }

    public static function orderForm(string $slug): void
    {
        $user = Auth::require();
        $service = self::service($slug);
        view('dashboard/order', [
            'title' => tr($service, 'name'),
            'service' => $service,
            'submissions' => DB::all('SELECT id, title FROM submissions WHERE user_id = ? ORDER BY id DESC', [$user['id']]),
            'errors' => [],
        ]);
    }

    public static function order(string $slug): void
    {
        $user = Auth::require();
        $service = self::service($slug);
        $details = mb_substr((string)input('details'), 0, 5000);
        $submissionId = input_int('submission_id') ?: null;
        $errors = [];
        if ($submissionId && !DB::val('SELECT COUNT(*) FROM submissions WHERE id = ? AND user_id = ?', [$submissionId, $user['id']])) {
            $submissionId = null;
        }
        if (mb_strlen($details) < 5 && !$submissionId && empty($_FILES['file']['name'])) {
            $errors[] = t('validation.order_details');
        }
        $file = null;
        if (!$errors) {
            try {
                $file = store_upload('file', UPLOAD_DOC_EXT);
            } catch (InvalidArgumentException $e) {
                $errors[] = $e->getMessage();
            }
        }
        if ($errors) {
            view('dashboard/order', [
                'title' => tr($service, 'name'),
                'service' => $service,
                'submissions' => DB::all('SELECT id, title FROM submissions WHERE user_id = ? ORDER BY id DESC', [$user['id']]),
                'errors' => $errors,
            ]);
            return;
        }
        $orderId = DB::transaction(function () use ($user, $service, $submissionId, $details, $file) {
            $orderId = DB::insert('orders', [
                'user_id' => $user['id'], 'service_id' => $service['id'], 'submission_id' => $submissionId,
                'details' => $details, 'file' => $file['stored'] ?? null, 'price' => $service['price'],
                'status' => 'new', 'created_at' => now(), 'updated_at' => now(),
            ]);
            if ((float)$service['price'] > 0) {
                DB::insert('payments', [
                    'user_id' => $user['id'], 'order_id' => $orderId, 'amount' => $service['price'],
                    'status' => 'awaiting', 'created_at' => now(),
                ]);
            }
            return $orderId;
        });
        foreach (DB::all('SELECT id FROM users WHERE is_admin = 1 AND active = 1') as $admin) {
            notify((int)$admin['id'], t('notify.new_order', ['id' => $orderId, 'service' => tr($service, 'name')]), url('/admin/orders/' . $orderId));
        }
        flash('success', t('order.created', ['id' => $orderId]));
        redirect(url((float)$service['price'] > 0 ? '/payments' : '/orders'));
    }

    public static function orders(): void
    {
        $user = Auth::require();
        $orders = DB::all(
            'SELECT o.*, sv.name_uz, sv.name_ru, sv.name_en FROM orders o JOIN services sv ON sv.id = o.service_id
             WHERE o.user_id = ? ORDER BY o.id DESC',
            [$user['id']]
        );
        view('dashboard/orders', ['title' => t('nav.orders'), 'orders' => $orders]);
    }

    public static function orderFile(string $id, string $kind): void
    {
        Auth::require();
        $o = DB::one('SELECT * FROM orders WHERE id = ?', [(int)$id]);
        if (!$o || !in_array($kind, ['file', 'result_file'], true) || !$o[$kind]) {
            abort(404);
        }
        if ((int)$o['user_id'] !== Auth::id() && !Auth::isAdmin()) {
            abort(403);
        }
        $ext = pathinfo($o[$kind], PATHINFO_EXTENSION);
        send_file(upload_path($o[$kind]), 'order-' . $o['id'] . ($kind === 'result_file' ? '-result' : '') . '.' . $ext);
    }
}
