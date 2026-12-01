<?php
require 'config.php';
require 'layout.php';
require_role('professor');

$uid = (int)$_SESSION['user']['id'];
$period = active_period($pdo);
$total = (int)$pdo->query('SELECT COUNT(*) FROM signatories')->fetchColumn();
$msg = ''; $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $period) {
    $sid = (int)($_POST['student_id'] ?? 0);
    $own = $pdo->prepare('SELECT COUNT(*) FROM students WHERE id = ? AND professor_id = ?');
    $own->execute([$sid, $uid]);
    $cl = $pdo->prepare("SELECT COUNT(*) FROM clearance_records WHERE student_id = ? AND period_id = ? AND status = 'cleared'");
    $cl->execute([$sid, $period['id']]);

    if ((int)$own->fetchColumn() === 1 && $total > 0 && (int)$cl->fetchColumn() === $total) {
        $pdo->prepare('INSERT IGNORE INTO professor_approvals (student_id, period_id, professor_id) VALUES (?, ?, ?)')
            ->execute([$sid, $period['id'], $uid]);
        $msg = 'Final approval recorded.';
    } else {
        $err = 'This student cannot be approved yet (not all offices have cleared them).';
    }
}

$students = [];
if ($period) {
    $q = $pdo->prepare(
        "SELECT st.id, u.full_name, st.student_no, st.program, st.year_level, st.section,
            (SELECT COUNT(*) FROM clearance_records r WHERE r.student_id = st.id AND r.period_id = ? AND r.status = 'cleared') AS cleared,
            (SELECT COUNT(*) FROM clearance_records r WHERE r.student_id = st.id AND r.period_id = ? AND r.status = 'deficient') AS deficient,
            (SELECT COUNT(*) FROM professor_approvals a WHERE a.student_id = st.id AND a.period_id = ?) AS approved
         FROM students st
         JOIN users u ON u.id = st.user_id
         WHERE st.professor_id = ?
         ORDER BY st.program, st.year_level, st.section, u.full_name"
    );
    $q->execute([$period['id'], $period['id'], $period['id'], $uid]);
    $students = $q->fetchAll();
}

render_header('Professor Portal', 'Professor' . ($period ? ' — ' . period_label($period) : ''));
?>
<?php if ($msg): ?><div class="alert ok"><?= e($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert"><?= e($err) ?></div><?php endif; ?>
<?php if (!$period): ?><div class="alert">No active clearance period. Ask the administrator to open one.</div><?php endif; ?>

<section class="card">
  <h2>My Students</h2>
  <?php if (!$students): ?><p class="muted">No students assigned to you yet.</p><?php else: ?>
  <table>
    <tr><th>Name</th><th>Program / Year-Section</th><th>Progress</th><th>Status</th><th>Action</th></tr>
    <?php foreach ($students as $s):
      $pct = $total ? (int)round(($s['cleared'] / $total) * 100) : 0;
      $ready = $total > 0 && (int)$s['cleared'] === $total;
    ?>
      <tr>
        <td><?= e($s['full_name']) ?><br><span class="muted"><?= e($s['student_no']) ?></span></td>
        <td><?= e($s['program']) ?><br><span class="muted"><?= e(year_label((int)$s['year_level'])) ?> - <?= e($s['section']) ?></span></td>
        <td>
          <div class="bar small"><div class="fill" style="width: <?= $pct ?>%"></div></div>
          <?= (int)$s['cleared'] ?>/<?= $total ?> offices
          <?php if ($s['deficient'] > 0): ?><span class="badge deficient"><?= (int)$s['deficient'] ?> deficient</span><?php endif; ?>
        </td>
        <td>
          <?php if ($s['approved']): ?><span class="badge cleared">Approved</span>
          <?php elseif ($ready): ?><span class="badge pending">Ready for approval</span>
          <?php else: ?><span class="badge">In progress</span><?php endif; ?>
        </td>
        <td>
          <?php if ($ready && !$s['approved']): ?>
            <form method="post" data-once>
              <input type="hidden" name="student_id" value="<?= (int)$s['id'] ?>">
              <button class="primary">Give final approval</button>
            </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
  </table>
  <?php endif; ?>
</section>
<?php render_footer(); ?>
