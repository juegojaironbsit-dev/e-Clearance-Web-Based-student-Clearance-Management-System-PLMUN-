<?php
require 'config.php';
require 'layout.php';
require_role('signatory');

$stmt = $pdo->prepare('SELECT id, office_name FROM signatories WHERE user_id = ?');
$stmt->execute([$_SESSION['user']['id']]);
$sig = $stmt->fetch();
$period = active_period($pdo);
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $sig && $period) {
    $status = $_POST['status'] ?? '';
    $remarks = trim($_POST['remarks'] ?? '');
    if (in_array($status, ['cleared', 'deficient'], true)) {
        $up = $pdo->prepare(
            'INSERT INTO clearance_records (student_id, signatory_id, period_id, status, remarks)
             VALUES (?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE status = VALUES(status), remarks = VALUES(remarks)'
        );
        $up->execute([(int)($_POST['student_id'] ?? 0), $sig['id'], $period['id'], $status, $remarks ?: null]);
        $msg = 'Saved.';
    }
}

$students = [];
if ($sig && $period) {
    $q = $pdo->prepare(
        'SELECT st.id, u.full_name, st.student_no, st.program, st.year_level, st.section, r.status, r.remarks
         FROM students st
         JOIN users u ON u.id = st.user_id
         LEFT JOIN clearance_records r
           ON r.student_id = st.id AND r.signatory_id = ? AND r.period_id = ?
         ORDER BY st.program, st.year_level, st.section, u.full_name'
    );
    $q->execute([$sig['id'], $period['id']]);
    $students = $q->fetchAll();
}

render_header('Signatory Portal', $sig['office_name'] ?? 'Signatory');
?>
<?php if ($msg): ?><div class="alert ok"><?= e($msg) ?></div><?php endif; ?>
<?php if (!$period): ?><div class="alert">No active clearance period. Ask the administrator to open one.</div><?php endif; ?>

<section class="card">
  <h2>Students<?= $period ? ' — ' . e(period_label($period)) : '' ?></h2>
  <table>
    <tr><th>Name</th><th>Program / Year-Section</th><th>Status</th><th>Action</th></tr>
    <?php foreach ($students as $s): $st = $s['status'] ?? 'pending'; ?>
      <tr>
        <td><?= e($s['full_name']) ?><br><span class="muted"><?= e($s['student_no']) ?></span></td>
        <td><?= e($s['program']) ?><br><span class="muted"><?= e(year_label((int)$s['year_level'])) ?> - <?= e($s['section']) ?></span></td>
        <td><span class="badge <?= e($st) ?>"><?= e(ucfirst($st)) ?></span></td>
        <td>
          <form method="post" class="inline" data-once>
            <input type="hidden" name="student_id" value="<?= (int)$s['id'] ?>">
            <input name="remarks" placeholder="Remarks (e.g. Incomplete / Violation)" value="<?= e($s['remarks'] ?? '') ?>">
            <button name="status" value="cleared" class="primary">Clear</button>
            <button name="status" value="deficient" class="warn">Deficient</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
  </table>
  <?php if (!$students): ?><p class="muted">No students registered yet.</p><?php endif; ?>
</section>
<?php render_footer(); ?>
