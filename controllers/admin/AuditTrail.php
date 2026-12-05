<?php

require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Loader.php';
require_once __DIR__ . '/../../models/AuditTrailModel.php';

use Ramsey\Uuid\Uuid;

class AuditTrail
{
    private AuditTrailModel $model;
    private Loader $load;

    public function __construct()
    {
        Auth::startSession();

        // Ketentuan: Hanya admin yang bisa mengakses fitur jejak audit ini
        if (!Auth::check()) {
            Auth::flash('login_error', 'Silakan login terlebih dahulu untuk mengakses Jejak Audit.');
            header('Location: ' . BASE_URL . '/login');
            exit;
        }

        if (!Auth::hasRole('admin')) {
            http_response_code(403);
            require __DIR__ . '/../../views/errors/403.php';
            exit;
        }

        $this->model = new AuditTrailModel();
        $this->load  = new Loader();
    }

    /**
     * Halaman Utama: Daftar Jejak Audit (Tabel terurut dari data terbaru)
     * Path: /admin/jejak-audit
     */
    public function index(): void
    {
        $search    = isset($_GET['q']) ? trim((string)$_GET['q']) : null;
        $action    = isset($_GET['action']) && in_array(strtoupper(trim((string)$_GET['action'])), ['INSERT', 'UPDATE', 'DELETE', 'LOGIN', 'LOGOUT', 'LOGIN_FAILED'], true)
                        ? strtoupper(trim((string)$_GET['action']))
                        : null;
        $table     = isset($_GET['table']) ? strtolower(trim((string)$_GET['table'])) : null;
        $startDate = isset($_GET['start_date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', trim((string)$_GET['start_date']))
                        ? trim((string)$_GET['start_date'])
                        : null;
        $endDate   = isset($_GET['end_date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', trim((string)$_GET['end_date']))
                        ? trim((string)$_GET['end_date'])
                        : null;

        $page    = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
        $perPage = isset($_GET['per_page']) ? max(5, min(100, (int)$_GET['per_page'])) : 15;

        $filters = [
            'q'          => $search,
            'action'     => $action,
            'table'      => $table,
            'start_date' => $startDate,
            'end_date'   => $endDate,
        ];

        $totalData  = $this->model->countAll($filters);
        $totalPages = max(1, (int)ceil($totalData / $perPage));

        if ($page > $totalPages && $totalData > 0) {
            $page = $totalPages;
        }

        $auditList = $this->model->getPaginated($filters, $page, $perPage);
        $stats     = $this->model->getStats();
        $tables    = $this->model->getDistinctTables();

        $this->load->view('views/admin/jejak-audit/index.php', [
            'auditList'   => $auditList,
            'search'      => $search,
            'action'      => $action,
            'table'       => $table,
            'startDate'   => $startDate,
            'endDate'     => $endDate,
            'page'        => $page,
            'currentPage' => $page,
            'perPage'     => $perPage,
            'totalData'   => $totalData,
            'totalPages'  => $totalPages,
            'stats'       => $stats,
            'tables'      => $tables,
            'currentUser' => Auth::user(),
            'success'     => Auth::pullFlash('success'),
            'error'       => Auth::pullFlash('error'),
        ]);
    }

    /**
     * Halaman / Endpoint Detail Jejak Audit
     * Path: /admin/jejak-audit/{id}/detail
     */
    public function detail(string $id): void
    {
        if (!Uuid::isValid($id)) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            exit;
        }

        $audit = $this->model->getById($id);

        if ($audit === null) {
            http_response_code(404);
            require __DIR__ . '/../../views/errors/404.php';
            exit;
        }

        // Jika request meminta format JSON (untuk modal interaktif dinamis)
        $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
               || (isset($_GET['format']) && strtolower((string)$_GET['format']) === 'json');

        if ($isAjax) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'status' => 'success',
                'data'   => $audit,
            ]);
            exit;
        }

        $this->load->view('views/admin/audit-trail/detail.php', [
            'audit'       => $audit,
            'currentUser' => Auth::user(),
        ]);
    }
}

