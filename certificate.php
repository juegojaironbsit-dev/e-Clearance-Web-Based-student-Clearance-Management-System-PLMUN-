<?php
require 'config.php';
require 'layout.php';
require_role('student');

$stmt = $pdo->prepare(
    'SELECT st.id, st.student_no, st.program, st.year_level, st.section, u.full_name
     FROM students st JOIN users u ON u.id = st.user_id WHERE st.user_id = ?'
);
$stmt->execute([$_SESSION['user']['id']]);
$student = $stmt->fetch();
$period = active_period($pdo);

if (!$student || !$period) { header('Location: student.php'); exit; }

$q = $pdo->prepare(
    'SELECT s.office_name, r.status, r.updated_at
     FROM signatories s
     LEFT JOIN clearance_records r ON r.signatory_id = s.id AND r.student_id = ? AND r.period_id = ?
     ORDER BY s.office_name'
);
$q->execute([$student['id'], $period['id']]);
$rows = $q->fetchAll();
$allCleared = $rows && count(array_filter($rows, fn($r) => $r['status'] === 'cleared')) === count($rows);

$a = $pdo->prepare(
    'SELECT pa.approved_at, u.full_name FROM professor_approvals pa
     JOIN users u ON u.id = pa.professor_id WHERE pa.student_id = ? AND pa.period_id = ?'
);
$a->execute([$student['id'], $period['id']]);
$approval = $a->fetch();

// The certificate only exists once every office and the professor have signed off.
if (!$allCleared || !$approval) { header('Location: student.php'); exit; }

render_header('Clearance Certificate', 'Clearance Certificate', '<a href="student.php">Back</a> · ');
?>
<p class="no-print"><button class="primary" onclick="window.print()">Print certificate</button></p>
<div class="paper">
  <div class="center">
    <img src="<?= e(logo_url()) ?>" alt="" height="80" onerror="this.style.display='none'">
    <div><strong><?= e(SCHOOL_NAME) ?></strong></div>
    <h1>CLEARANCE CERTIFICATE</h1>
    <div class="muted"><?= e(period_label($period)) ?></div>
  </div>

  <p style="margin-top:2rem">
    This is to certify that <strong><?= e($student['full_name']) ?></strong>
    (Student No. <strong><?= e($student['student_no']) ?></strong>),
    <?= e($student['program']) ?>, <?= e(year_label((int)$student['year_level'])) ?> - <?= e($student['section']) ?>,
    has been cleared of all accountabilities by the offices listed below for
    <?= e(period_label($period)) ?>.
  </p>

  <table>
    <tr><th>Office</th><th>Status</th><th>Date</th></tr>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><?= e($r['office_name']) ?></td>
        <td>Cleared</td>
        <td><?= e(date('M j, Y', strtotime($r['updated_at']))) ?></td>
      </tr>
    <?php endforeach; ?>
  </table>

  <div class="sign-grid">
    <div class="sign-box"><strong><?= e($approval['full_name']) ?></strong><br>Professor — final approval<br>
      <?= e(date('M j, Y', strtotime($approval['approved_at']))) ?></div>
    <div class="sign-box">Registrar / Authorized Signature</div>
  </div>
</div>
<?php render_footer(); ?>
