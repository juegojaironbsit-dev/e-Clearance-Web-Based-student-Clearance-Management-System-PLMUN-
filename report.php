<?php
require 'config.php';
require 'layout.php';
require_role('admin');

$periodId = (int)($_GET['period'] ?? 0);
if ($periodId) {
    $ps = $pdo->prepare('SELECT * FROM clearance_periods WHERE id = ?');
    $ps->execute([$periodId]);
    $period = $ps->fetch() ?: null;
} else {
    $period = active_period($pdo);
}

$total = (int)$pdo->query('SELECT COUNT(*) FROM signatories')->fetchColumn();
$rows = [];
if ($period) {
    $q = $pdo->prepare(
        "SELECT st.student_no, u.full_name, st.program, st.year_level, st.section, pr.full_name AS professor_name,
            (SELECT COUNT(*) FROM clearance_records r WHERE r.student_id = st.id AND r.period_id = :p1 AND r.status = 'cleared') AS cleared,
            (SELECT COUNT(*) FROM clearance_records r WHERE r.student_id = st.id AND r.period_id = :p2 AND r.status = 'deficient') AS deficient,
            (SELECT COUNT(*) FROM professor_approvals a WHERE a.student_id = st.id AND a.period_id = :p3) AS approved
         FROM students st
         JOIN users u ON u.id = st.user_id
         LEFT JOIN users pr ON pr.id = st.professor_id
         ORDER BY st.program, st.year_level, st.section, u.full_name"
    );
    $q->execute([':p1' => $period['id'], ':p2' => $period['id'], ':p3' => $period['id']]);
    $rows = $q->fetchAll();
}
$fully = count(array_filter($rows, fn($r) => $r['approved'] > 0));

render_header('Report', 'Clearance Report', '<a href="admin.php">Dashboard</a> · ');
?>
<section class="card">
  <h2>Clearance report<?= $period ? ' — ' . e(period_label($period)) : '' ?></h2>
  <?php if (!$period): ?>
    <p class="muted">No clearance period selected.</p>
  <?php else: ?>
    <p><strong><?= $fully ?></strong> of <strong><?= count($rows) ?></strong> students fully cleared and approved.
       <button class="no-print" onclick="window.print()" style="float:right">Print</button></p>
    <table>
      <tr><th>Student No.</th><th>Name</th><th>Program</th><th>Year-Section</th><th>Offices</th><th>Professor</th><th>Result</th></tr>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td><?= e($r['student_no']) ?></td>
          <td><?= e($r['full_name']) ?></td>
          <td><?= e($r['program']) ?></td>
          <td><?= e(year_label((int)$r['year_level'])) ?> - <?= e($r['section']) ?></td>
          <td><?= (int)$r['cleared'] ?>/<?= $total ?><?= $r['deficient'] > 0 ? ' · ' . (int)$r['deficient'] . ' deficient' : '' ?></td>
          <td><?= e($r['professor_name'] ?? '—') ?></td>
          <td>
            <?php if ($r['approved']): ?><span class="badge cleared">Cleared</span>
            <?php elseif ($r['deficient'] > 0): ?><span class="badge deficient">Deficient</span>
            <?php else: ?><span class="badge pending">In progress</span><?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </table>
  <?php endif; ?>
</section>
<?php render_footer(); ?>
