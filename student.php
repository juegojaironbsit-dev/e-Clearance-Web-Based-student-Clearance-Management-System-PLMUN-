<?php
require 'config.php';
require 'layout.php';
require_role('student');

$stmt = $pdo->prepare('SELECT id, student_no, program, year_level, section FROM students WHERE user_id = ?');
$stmt->execute([$_SESSION['user']['id']]);
$student = $stmt->fetch();
$period = active_period($pdo);

$rows = [];
$approved = false;
if ($student && $period) {
    $q = $pdo->prepare(
        'SELECT s.office_name, r.status, r.remarks
         FROM signatories s
         LEFT JOIN clearance_records r
           ON r.signatory_id = s.id AND r.student_id = ? AND r.period_id = ?
         ORDER BY s.office_name'
    );
    $q->execute([$student['id'], $period['id']]);
    $rows = $q->fetchAll();

    $a = $pdo->prepare('SELECT COUNT(*) FROM professor_approvals WHERE student_id = ? AND period_id = ?');
    $a->execute([$student['id'], $period['id']]);
    $approved = (int)$a->fetchColumn() > 0;
}
$total = count($rows);
$cleared = count(array_filter($rows, fn($r) => $r['status'] === 'cleared'));
$pct = $total ? (int)round(($cleared / $total) * 100) : 0;
$allCleared = $total > 0 && $cleared === $total;

render_header('My Clearance', 'Student Clearance');
?>
<?php if (!$period): ?><div class="alert">No active clearance period yet. Please wait for the administrator to open one.</div><?php endif; ?>

<section class="card">
  <h2>Clearance progress<?= $period ? ' — ' . e(period_label($period)) : '' ?></h2>
  <?php if ($student): ?>
    <div class="student-meta">
      <span><strong>Student No.:</strong> <?= e($student['student_no']) ?></span>
      <span><strong>Program:</strong> <?= e($student['program']) ?></span>
      <span><strong>Year &amp; Section:</strong> <?= e(year_label((int)$student['year_level'])) ?> - <?= e($student['section']) ?></span>
    </div>
  <?php endif; ?>
  <div class="bar"><div class="fill" style="width: <?= $pct ?>%"></div></div>
  <p><?= $cleared ?> of <?= $total ?> offices cleared (<?= $pct ?>%)</p>
  <?php if ($allCleared && $approved): ?>
    <a class="btn primary" href="certificate.php" target="_blank">View / print clearance certificate</a>
  <?php elseif ($allCleared): ?>
    <p class="muted">All offices have cleared you. Waiting for your professor's final approval.</p>
  <?php endif; ?>
</section>

<section class="card">
  <h2>Offices</h2>
  <table>
    <tr><th>Office</th><th>Status</th><th>Remarks</th></tr>
    <?php foreach ($rows as $r): $st = $r['status'] ?? 'pending'; ?>
      <tr>
        <td><?= e($r['office_name']) ?></td>
        <td><span class="badge <?= e($st) ?>"><?= e(ucfirst($st)) ?></span></td>
        <td><?= e($r['remarks'] ?? '') ?></td>
      </tr>
    <?php endforeach; ?>
  </table>
</section>
<?php render_footer(); ?>
