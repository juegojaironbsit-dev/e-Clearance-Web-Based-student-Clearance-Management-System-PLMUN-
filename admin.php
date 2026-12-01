<?php
require 'config.php';
require 'layout.php';
require_role('admin');

$msg = ''; $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'add_user') {
            $role = $_POST['role'] ?? '';
            $username = trim($_POST['username'] ?? '');
            $name = trim($_POST['full_name'] ?? '');
            $pass = $_POST['password'] ?? '';
            if (!in_array($role, ['student', 'signatory', 'professor', 'admin'], true)
                || $username === '' || $name === '' || strlen($pass) < 6) {
                throw new RuntimeException('Fill in all fields (password must be at least 6 characters).');
            }

            $pdo->beginTransaction();
            $pdo->prepare('INSERT INTO users (username, password_hash, full_name, role) VALUES (?, ?, ?, ?)')
                ->execute([$username, password_hash($pass, PASSWORD_DEFAULT), $name, $role]);
            $newId = (int)$pdo->lastInsertId();

            if ($role === 'student') {
                $no = trim($_POST['student_no'] ?? '');
                $program = trim($_POST['program'] ?? '');
                $year = (int)($_POST['year_level'] ?? 0);
                $section = trim($_POST['section'] ?? '');
                $prof = (int)($_POST['professor_id'] ?? 0) ?: null;
                if ($no === '' || $program === '' || $year < 1 || $year > 4 || $section === '') {
                    throw new RuntimeException('A student needs a student number, program, year level (1-4) and section.');
                }
                $pdo->prepare('INSERT INTO students (user_id, student_no, program, year_level, section, professor_id) VALUES (?, ?, ?, ?, ?, ?)')
                    ->execute([$newId, $no, $program, $year, $section, $prof]);
            } elseif ($role === 'signatory') {
                $office = trim($_POST['office_name'] ?? '');
                if ($office === '') {
                    throw new RuntimeException('A signatory needs an office name.');
                }
                $pdo->prepare('INSERT INTO signatories (user_id, office_name) VALUES (?, ?)')
                    ->execute([$newId, $office]);
            }
            $pdo->commit();
            $msg = "Account '$username' created.";

        } elseif ($action === 'new_period' || $action === 'set_period') {
            if ($action === 'new_period') {
                $sy = trim($_POST['school_year'] ?? '');
                $sem = $_POST['semester'] ?? '';
                if (!preg_match('/^\d{4}-\d{4}$/', $sy)) {
                    throw new RuntimeException('School year must look like 2026-2027.');
                }
                if (!in_array($sem, ['1st', '2nd', 'Summer'], true)) {
                    throw new RuntimeException('Choose a semester.');
                }
                $find = $pdo->prepare('SELECT id FROM clearance_periods WHERE school_year = ? AND semester = ?');
                $find->execute([$sy, $sem]);
                $pid = $find->fetchColumn();
                if (!$pid) {
                    $pdo->prepare('INSERT INTO clearance_periods (school_year, semester, is_active) VALUES (?, ?, 0)')->execute([$sy, $sem]);
                    $pid = $pdo->lastInsertId();
                }
            } else {
                $pid = (int)($_POST['period_id'] ?? 0);
            }
            $pdo->beginTransaction();
            $pdo->exec('UPDATE clearance_periods SET is_active = 0');
            $pdo->prepare('UPDATE clearance_periods SET is_active = 1 WHERE id = ?')->execute([(int)$pid]);
            $pdo->commit();
            $msg = 'Clearance period is now open.';

        } elseif ($action === 'close_period') {
            $pdo->exec('UPDATE clearance_periods SET is_active = 0');
            $msg = 'Clearance period closed. Its records are kept as history.';
        }
    } catch (RuntimeException $ex) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        $err = $ex->getMessage();
    } catch (PDOException $ex) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        $err = $ex->getCode() === '23000' ? 'That username or student number already exists.' : 'Database error.';
    }
}

$periods = $pdo->query('SELECT * FROM clearance_periods ORDER BY school_year DESC, FIELD(semester, "Summer", "2nd", "1st")')->fetchAll();
$professors = $pdo->query("SELECT id, full_name FROM users WHERE role = 'professor' ORDER BY full_name")->fetchAll();
$users = $pdo->query('SELECT username, full_name, role FROM users ORDER BY id DESC LIMIT 30')->fetchAll();
$active = active_period($pdo);
$pendingCount = (int)$pdo->query("SELECT COUNT(*) FROM registration_requests WHERE status = 'pending'")->fetchColumn();

$links = '<a href="requests.php" class="pending-btn">Registrations'
       . ($pendingCount > 0 ? ' <span class="pending-badge">' . $pendingCount . '</span>' : '')
       . '</a> <a href="report.php">Reports</a> · ';
render_header('Administrator', 'Administrator', $links);
?>
<?php if ($msg): ?><div class="alert ok"><?= e($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert"><?= e($err) ?></div><?php endif; ?>

<section class="card">
  <h2>Clearance period</h2>
  <p>Currently open: <strong><?= $active ? e(period_label($active)) : 'none' ?></strong></p>
  <form method="post" class="inline">
    <input type="hidden" name="action" value="new_period">
    <input name="school_year" placeholder="e.g. 2026-2027" required pattern="\d{4}-\d{4}">
    <select name="semester" required style="width:auto">
      <option value="1st">1st Semester</option>
      <option value="2nd">2nd Semester</option>
      <option value="Summer">Summer</option>
    </select>
    <button class="primary">Open new / reopen period</button>
  </form>
  <?php if ($active): ?>
  <form method="post" class="inline gap">
    <input type="hidden" name="action" value="close_period">
    <button class="warn">Close current period</button>
  </form>
  <?php endif; ?>
  <table class="gap">
    <tr><th>Period</th><th>Status</th><th></th></tr>
    <?php foreach ($periods as $p): ?>
      <tr>
        <td><?= e(period_label($p)) ?></td>
        <td><span class="badge <?= $p['is_active'] ? 'cleared' : '' ?>"><?= $p['is_active'] ? 'Open' : 'Archived' ?></span></td>
        <td>
          <a class="btn" href="report.php?period=<?= (int)$p['id'] ?>">Report</a>
          <?php if (!$p['is_active']): ?>
            <form method="post" style="display:inline">
              <input type="hidden" name="action" value="set_period">
              <input type="hidden" name="period_id" value="<?= (int)$p['id'] ?>">
              <button>Reopen</button>
            </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
  </table>
</section>

<section class="card">
  <h2>Add account</h2>
  <form method="post" class="grid2">
    <input type="hidden" name="action" value="add_user">
    <label>Role
      <select name="role" id="role">
        <option value="student">Student</option>
        <option value="signatory">Signatory</option>
        <option value="professor">Professor</option>
        <option value="admin">Administrator</option>
      </select>
    </label>
    <label>Full name <input name="full_name" required></label>
    <label>Username <input name="username" required></label>
    <label>Password (min 6) <input type="password" name="password" required minlength="6"></label>

    <label data-role="student">Student number <input name="student_no" maxlength="20"></label>
    <label data-role="student">Program / course <input name="program" placeholder="e.g. BS Information Technology"></label>
    <label data-role="student">Year level
      <select name="year_level">
        <?php for ($y = 1; $y <= 4; $y++): ?><option value="<?= $y ?>"><?= e(year_label($y)) ?></option><?php endfor; ?>
      </select>
    </label>
    <label data-role="student">Section <input name="section"></label>
    <label data-role="student">Professor / adviser
      <select name="professor_id">
        <option value="">— none yet —</option>
        <?php foreach ($professors as $a): ?>
          <option value="<?= (int)$a['id'] ?>"><?= e($a['full_name']) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label data-role="signatory">Office name <input name="office_name" placeholder="e.g. Library, Registrar, Guidance"></label>

    <div><button class="primary">Create account</button></div>
  </form>
</section>

<section class="card">
  <h2>Recent accounts</h2>
  <table>
    <tr><th>Username</th><th>Name</th><th>Role</th></tr>
    <?php foreach ($users as $u): ?>
      <tr><td><?= e($u['username']) ?></td><td><?= e($u['full_name']) ?></td><td><?= e(ucfirst($u['role'])) ?></td></tr>
    <?php endforeach; ?>
  </table>
</section>
<script>
  // Show only the extra fields that belong to the chosen role.
  const roleSel = document.getElementById('role');
  function syncRole() {
    document.querySelectorAll('[data-role]').forEach((el) => {
      el.style.display = el.dataset.role === roleSel.value ? '' : 'none';
    });
  }
  roleSel.addEventListener('change', syncRole);
  syncRole();
</script>
<?php render_footer(); ?>
