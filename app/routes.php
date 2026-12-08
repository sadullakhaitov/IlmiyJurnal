<?php
declare(strict_types=1);

$r = new Router();

/* Ochiq sahifalar */
$r->get('/', [PublicController::class, 'home']);
$r->get('/journals', [PublicController::class, 'journals']);
$r->get('/journal/{slug}', [PublicController::class, 'journal']);
$r->get('/journal/{slug}/archive', [PublicController::class, 'archive']);
$r->get('/journal/{slug}/info/{section}', [PublicController::class, 'journalInfo']);
$r->get('/journal/{slug}/issue/{id}', [PublicController::class, 'issue']);
$r->get('/issue/{id}/pdf', [PublicController::class, 'issuePdf']);
$r->get('/article/{id}', [PublicController::class, 'article']);
$r->get('/article/{id}/pdf', [PublicController::class, 'articlePdf']);
$r->get('/search', [PublicController::class, 'search']);
$r->get('/services', [PublicController::class, 'services']);
$r->get('/page/{slug}', [PublicController::class, 'page']);

/* Kirish / ro'yxatdan o'tish */
$r->get('/login', [AuthController::class, 'loginForm']);
$r->post('/login', [AuthController::class, 'login']);
$r->get('/register', [AuthController::class, 'registerForm']);
$r->post('/register', [AuthController::class, 'register']);
$r->post('/logout', [AuthController::class, 'logout']);

/* Shaxsiy kabinet (muallif) */
$r->get('/dashboard', [DashboardController::class, 'index']);
$r->get('/profile', [DashboardController::class, 'profile']);
$r->post('/profile', [DashboardController::class, 'saveProfile']);
$r->get('/notifications', [DashboardController::class, 'notifications']);
$r->post('/notifications/read', [DashboardController::class, 'readNotifications']);
$r->get('/submit', [SubmissionController::class, 'create']);
$r->post('/submit', [SubmissionController::class, 'store']);
$r->get('/submission/{id}', [SubmissionController::class, 'show']);
$r->post('/submission/{id}/revision', [SubmissionController::class, 'revision']);
$r->post('/submission/{id}/withdraw', [SubmissionController::class, 'withdraw']);
$r->get('/file/{id}', [SubmissionController::class, 'file']);
$r->get('/payments', [PaymentController::class, 'index']);
$r->post('/payment/{id}/receipt', [PaymentController::class, 'receipt']);
$r->get('/payment/{id}/receipt', [PaymentController::class, 'viewReceipt']);
$r->get('/services/{slug}/order', [PaymentController::class, 'orderForm']);
$r->post('/services/{slug}/order', [PaymentController::class, 'order']);
$r->get('/orders', [PaymentController::class, 'orders']);
$r->get('/order/{id}/file/{kind}', [PaymentController::class, 'orderFile']);

/* Taqrizchi */
$r->get('/reviews', [ReviewController::class, 'index']);
$r->get('/review/{id}', [ReviewController::class, 'show']);
$r->post('/review/{id}', [ReviewController::class, 'submit']);
$r->post('/review/{id}/decline', [ReviewController::class, 'decline']);
$r->get('/review/{id}/file', [ReviewController::class, 'file']);

/* Muharrir */
$r->get('/editor', [EditorController::class, 'index']);
$r->post('/submission/{id}/assign', [EditorController::class, 'assignReviewer']);
$r->post('/submission/{id}/decision', [EditorController::class, 'decision']);
$r->post('/submission/{id}/publish', [EditorController::class, 'publish']);
$r->post('/review/{id}/cancel', [EditorController::class, 'cancelReview']);

/* Admin panel */
$r->get('/admin', [AdminController::class, 'dashboard']);
foreach (['journals', 'issues', 'services', 'pages'] as $res) {
    $r->get("/admin/$res", [AdminController::class, $res]);
    $r->get("/admin/$res/new", [AdminController::class, 'edit' . ucfirst($res)]);
    $r->post("/admin/$res/new", [AdminController::class, 'save' . ucfirst($res)]);
    $r->get("/admin/$res/{id}", [AdminController::class, 'edit' . ucfirst($res)]);
    $r->post("/admin/$res/{id}", [AdminController::class, 'save' . ucfirst($res)]);
    $r->post("/admin/$res/{id}/delete", [AdminController::class, 'delete' . ucfirst($res)]);
}
$r->get('/admin/users', [AdminController::class, 'users']);
$r->get('/admin/users/{id}', [AdminController::class, 'editUsers']);
$r->post('/admin/users/{id}', [AdminController::class, 'saveUsers']);
$r->get('/admin/payments', [AdminController::class, 'payments']);
$r->post('/admin/payments/{id}', [AdminController::class, 'updatePayment']);
$r->get('/admin/orders', [AdminController::class, 'orders']);
$r->get('/admin/orders/{id}', [AdminController::class, 'showOrder']);
$r->post('/admin/orders/{id}', [AdminController::class, 'updateOrder']);
$r->get('/admin/settings', [AdminController::class, 'settings']);
$r->post('/admin/settings', [AdminController::class, 'saveSettings']);

return $r;
