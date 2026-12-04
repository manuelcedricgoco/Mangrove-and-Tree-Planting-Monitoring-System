<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_role('admin');

$page_title = 'Users';
$current_page = 'users';
$breadcrumb = 'Admin / Users';
$extra_css = ['dashboard.css'];
$extra_js = ['user-actions.js'];

$search   = trim($_GET['q'] ?? '');
$role_f   = $_GET['role'] ?? '';
$status_f = $_GET['status'] ?? '';
// Only known values are ever echoed back into the page (they were previously
// reflected raw into the pagination links — a reflected XSS vector).
if (!in_array($role_f, ['admin','volunteer','citizen'], true)) $role_f = '';
if (!in_array($status_f, ['pending','active','suspended','archived','rejected'], true)) $status_f = '';
$page     = max(1, (int) ($_GET['page'] ?? 1));
$per_page = 10;

$where = ['1=1'];
$params = [];
if ($search !== '') { $where[] = "(first_name LIKE ? OR last_name LIKE ? OR email LIKE ?)"; $params = array_merge($params, ["%$search%","%$search%","%$search%"]); }
if (in_array($role_f, ['admin','volunteer','citizen'], true)) { $where[] = "role = ?"; $params[] = $role_f; }
if (in_array($status_f, ['pending','active','suspended','archived','rejected'], true)) { $where[] = "status = ?"; $params[] = $status_f; }
$where_sql = implode(' AND ', $where);

$total = $pdo->prepare("SELECT COUNT(*) FROM users WHERE $where_sql");
$total->execute($params);
$total_rows = (int) $total->fetchColumn();
$p = paginate($total_rows, $per_page, $page);

$stmt = $pdo->prepare("SELECT user_id, first_name, last_name, email, role, barangay, status, profile_picture, created_at FROM users WHERE $where_sql ORDER BY created_at DESC LIMIT $per_page OFFSET {$p['offset']}");
$stmt->execute($params);
$users = $stmt->fetchAll();

include __DIR__ . '/../includes/partials/head.php';
?>
<div class="app-shell">
  <?php include __DIR__ . '/../includes/partials/sidebar.php'; ?>
  <div class="main-content">
    <?php include __DIR__ . '/../includes/partials/topbar.php'; ?>
    <div class="content-area page-transition">
      <div class="card">
        <div class="toolbar">
          <form class="search-box" method="GET">
            <i class="fa-solid fa-magnifying-glass"></i>
            <input type="text" name="q" class="form-control" placeholder="Search name or email..." value="<?= clean($search) ?>">
          </form>
          <div class="filter-group">
            <form method="GET" class="d-flex gap-8">
              <input type="hidden" name="q" value="<?= clean($search) ?>">
              <select name="role" class="form-control" onchange="this.form.submit()">
                <option value="">All Roles</option>
                <option value="admin" <?= $role_f==='admin'?'selected':'' ?>>Admin</option>
                <option value="volunteer" <?= $role_f==='volunteer'?'selected':'' ?>>Volunteer</option>
                <option value="citizen" <?= $role_f==='citizen'?'selected':'' ?>>Citizen</option>
              </select>
              <select name="status" class="form-control" onchange="this.form.submit()">
                <option value="">All Status</option>
                <option value="pending" <?= $status_f==='pending'?'selected':'' ?>>Pending</option>
                <option value="active" <?= $status_f==='active'?'selected':'' ?>>Active</option>
                <option value="suspended" <?= $status_f==='suspended'?'selected':'' ?>>Suspended</option>
                <option value="archived" <?= $status_f==='archived'?'selected':'' ?>>Archived</option>
                <option value="rejected" <?= $status_f==='rejected'?'selected':'' ?>>Rejected</option>
              </select>
            </form>
          </div>
        </div>

        <div class="table-wrapper">
          <table class="data-table">
            <thead><tr><th>User</th><th>Role</th><th>Barangay</th><th>Status</th><th>Joined</th><th>Actions</th></tr></thead>
            <tbody>
            <?php if (empty($users)): ?>
              <tr><td colspan="6"><div class="empty-state"><i class="fa-solid fa-user-slash"></i><h4>No users found</h4><p>Try adjusting your search or filters.</p></div></td></tr>
            <?php else: foreach ($users as $u):
              $photo = !empty($u['profile_picture']) ? UPLOAD_URL . $u['profile_picture'] : BASE_URL . '/assets/images/default-avatar.svg';
              $status_badge = ['pending'=>'badge-warning','active'=>'badge-success','suspended'=>'badge-danger','archived'=>'badge-archived','rejected'=>'badge-gray'][$u['status']];
            ?>
              <tr>
                <td class="table-cell-block" data-label="User"><div class="d-flex align-center gap-12"><img src="<?= $photo ?>" class="table-avatar"><div><div style="font-weight:600;"><?= clean($u['first_name'].' '.$u['last_name']) ?></div><div class="text-muted" style="font-size:0.78rem;"><?= clean($u['email']) ?></div></div></div></td>
                <td data-label="Role"><span class="badge badge-info"><?= ucfirst($u['role']) ?></span></td>
                <td data-label="Barangay"><?= clean($u['barangay']) ?></td>
                <td data-label="Status"><span class="badge <?= $status_badge ?>"><?= ucfirst($u['status']) ?></span></td>
                <td data-label="Joined"><?= date('M j, Y', strtotime($u['created_at'])) ?></td>
                <td class="table-cell-block" data-label="Actions">
                  <div class="table-actions">
                    <?php if ((int) $u['user_id'] === (int) $_SESSION['user_id']): ?>
                      <span class="text-muted" style="font-size:0.78rem;">You</span>
                    <?php elseif ($u['status'] === 'pending'): ?>
                      <div class="icon-btn" title="Approve" onclick="userAction(<?= $u['user_id'] ?>,'approve')"><i class="fa-solid fa-check" style="color:var(--color-success);"></i></div>
                      <div class="icon-btn" title="Reject" onclick="userAction(<?= $u['user_id'] ?>,'reject')"><i class="fa-solid fa-xmark" style="color:var(--color-danger);"></i></div>
                    <?php elseif ($u['status'] === 'active'): ?>
                      <?php if ($u['role'] !== 'admin'): ?>
                        <div class="icon-btn" title="Suspend" onclick="userAction(<?= $u['user_id'] ?>,'suspend')"><i class="fa-solid fa-ban" style="color:var(--color-warning);"></i></div>
                        <div class="icon-btn" title="Archive" onclick="userAction(<?= $u['user_id'] ?>,'archive')"><i class="fa-solid fa-box-archive" style="color:var(--text-muted);"></i></div>
                      <?php endif; ?>
                    <?php elseif ($u['status'] === 'archived'): ?>
                      <div class="icon-btn" title="Cancel/Restore" onclick="userAction(<?= $u['user_id'] ?>,'activate')"><i class="fa-solid fa-rotate-left" style="color:var(--color-success);"></i></div>
                      <div class="icon-btn" title="Delete" onclick="userAction(<?= $u['user_id'] ?>,'delete')"><i class="fa-solid fa-trash" style="color:var(--color-danger);"></i></div>
                    <?php else: ?>
                      <div class="icon-btn" title="Reactivate" onclick="userAction(<?= $u['user_id'] ?>,'activate')"><i class="fa-solid fa-rotate-left" style="color:var(--color-success);"></i></div>
                      <?php if ($u['role'] !== 'admin'): ?>
                        <div class="icon-btn" title="Archive" onclick="userAction(<?= $u['user_id'] ?>,'archive')"><i class="fa-solid fa-box-archive" style="color:var(--text-muted);"></i></div>
                      <?php endif; ?>
                    <?php endif; ?>
                  </div>
                </td>
              </tr>
            <?php endforeach; endif; ?>
            </tbody>
          </table>
        </div>

        <div class="pagination">
          <?php for ($i = 1; $i <= $p['total_pages']; $i++): ?>
            <a href="?<?= clean(http_build_query(['page' => $i, 'q' => $search, 'role' => $role_f, 'status' => $status_f])) ?>" class="<?= $i === $p['current_page'] ? 'active' : '' ?>"<?= $i === $p['current_page'] ? ' aria-current="page"' : '' ?>><?= $i ?></a>
          <?php endfor; ?>
        </div>
      </div>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../includes/partials/scripts.php'; ?>
