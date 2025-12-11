<?php
require_once 'includes/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();
if(!isset($_SESSION['id'])){ header("Location: login.php"); exit; }

// cancel action
if(isset($_GET['cancel'])){
  $rid = (int)$_GET['cancel'];
  $stmt = $conn->prepare("UPDATE reservations SET status='cancelled' WHERE id=? AND user_id=?");
  $stmt->bind_param("ii", $rid, $_SESSION['id']);
  $stmt->execute();
  header("Location: my_reservations.php");
  exit;
}

$stmt = $conn->prepare("
  SELECT r.id, t.table_name, r.reserve_date, r.reserve_time, r.guests, r.status
  FROM reservations r
  JOIN tables t ON t.id = r.table_id
  WHERE r.user_id=?
  ORDER BY r.reserve_date DESC, r.reserve_time DESC
");
$stmt->bind_param("i", $_SESSION['id']);
$stmt->execute();
$res = $stmt->get_result();

require_once 'includes/header.php';
?>
<h2>Reservasi Saya</h2>
<table>
  <thead>
    <tr>
      <th>ID</th><th>Meja</th><th>Tanggal</th><th>Waktu</th><th>Tamu</th><th>Status</th><th>Aksi</th>
    </tr>
  </thead>
  <tbody>
    <?php while($row = $res->fetch_assoc()): ?>
    <tr>
      <td><?= (int)$row['id'] ?></td>
      <td><?= htmlspecialchars($row['table_name']) ?></td>
      <td><?= htmlspecialchars($row['reserve_date']) ?></td>
      <td><?= htmlspecialchars(substr($row['reserve_time'],0,5)) ?></td>
      <td><?= (int)$row['guests'] ?></td>
      <td><?= htmlspecialchars($row['status']) ?></td>
      <td>
        <?php if($row['status']==='booked'): ?>
          <a class="btn danger" href="?cancel=<?= (int)$row['id'] ?>" onclick="return confirm('Batalkan reservasi ini?')">Batalkan</a>
        <?php else: ?>
          -
        <?php endif; ?>
      </td>
    </tr>
    <?php endwhile; ?>
  </tbody>
</table>
<?php require_once 'includes/footer.php'; ?>
