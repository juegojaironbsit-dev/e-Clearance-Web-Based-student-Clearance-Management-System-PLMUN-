<?php
require 'config.php';
require 'layout.php';
require_role('admin');

$msg = ''; $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';
    try {
        $st = $pdo->prepare("SELECT * FROM registration_requests WHERE id = ? AND status = 'pending'");
        $st->execute([$id]);
        $req = $st->fetch();
        if (!$req) {
            throw new RuntimeException('That request was already handled.');
        }
        if ($action === 'approve') {
            $pdo->beginTransaction();
            $pdo->prepare('INSERT INTO users (username, password_hash, full_name, role) VALUES (?, ?, ?, ?)')
                ->execute([$req['username'], $req['password_hash'], $req['full_name'], 'student']);
            $uid = (int)$pdo->lastInsertId();
            $pdo->prepare('INSERT INTO students (user_id, student_no, program, year_level, section, professor_id) VALUES (?, ?, ?, ?, ?, ?)')
                ->execute([$uid, $req['student_no'], $req['program'], $req['year_level'], $req['section'], $req['professor_id']]);
            $pdo->prepare("UPDATE registration_requests SET status = 'approved' WHERE id = ?")->execute([$id]);
            $pdo->commit();
            $msg = 'Approved. ' . $req['full_name'] . ' can now log in.';
        } elseif ($action === 'reject') {
            $pdo->prepare("UPDATE registration_requests SET status = 'rejected' WHERE id = ?")->execute([$id]);
            $msg = 'Request rejected.';
        }
    } catch (RuntimeException $ex) {
        $err = $ex->getMessage();
    } catch (PDOException $ex) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        $err = $ex->getCode() === '23000' ? 'That username or student number is already in use.' : 'Database error.';
    }
}

$pending = $pdo->query(
    "SELECT r.*, p.full_name AS professor_name
     FROM registration_requests r
     LEFT JOIN users p ON p.id = r.professor_id
     WHERE r.status = 'pending' ORDER BY r.id"
)->fetchAll();

render_header('Registrations', 'Registration Requests', '<a href="admin.php">Dashboard</a> · ');
?>
<?php if ($msg): ?><div class="alert ok"><?= e($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert"><?= e($err) ?></div><?php endif; ?>

<section class="card">
  <h2>Pending registrations</h2>
  <?php if (!$pending): ?><p class="muted">No pending requests.</p><?php else: ?>
  <table>
    <tr><th>Name</th><th>Student No.</th><th>Program</th><th>Year-Section</th><th>Professor</th><th></th></tr>
    <?php foreach ($pending as $r): ?>
      <tr>
        <td><?= e($r['full_name']) ?><br><span class="muted"><?= e($r['username']) ?></span></td>
        <td><?= e($r['student_no']) ?></td>
        <td><?= e($r['program']) ?></td>
        <td><?= e(year_label((int)$r['year_level'])) ?> - <?= e($r['section']) ?></td>
        <td><?= e($r['professor_name'] ?? '—') ?></td>
        <td>
          <form method="post" class="inline" data-once>
            <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
            <button name="action" value="approve" class="primary">Approve</button>
            <button name="action" value="reject" class="warn">Reject</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
  </table>
  <?php endif; ?>
</section>
<?php render_footer(); ?>
