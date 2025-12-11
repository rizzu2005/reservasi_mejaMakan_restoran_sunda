<?php
require_once 'includes/db.php';
if (session_status() === PHP_SESSION_NONE)
  session_start();
if (!isset($_SESSION['id']) || ($_SESSION['role'] ?? '') !== 'admin') {
  header("Location: login.php?role=admin");
  exit;
}

/* set status */
if (isset($_GET['set']) && isset($_GET['id'])) {
  $id = (int) $_GET['id'];
  $set = $_GET['set'];
  if (in_array($set, ['pending', 'confirmed', 'cancelled', 'booked'], true)) {
    $stmt = $conn->prepare("UPDATE reservations SET status=? WHERE id=?");
    $stmt->bind_param("si", $set, $id);
    $stmt->execute();
  }
  header("Location: admin_dashboard.php");
  exit;
}

/* hapus reservasi */
if (isset($_GET['delete'])) {
  $id = (int) $_GET['delete'];
  $stmt = $conn->prepare("DELETE FROM reservations WHERE id=?");
  $stmt->bind_param("i", $id);
  $stmt->execute();
  header("Location: admin_dashboard.php");
  exit;
}

/* data reservasi semua user */
$q = $conn->query("
  SELECT r.id, u.username, t.table_name, r.reserve_date, r.reserve_time, r.guests, r.status
  FROM reservations r
  JOIN users u ON u.id=r.user_id
  JOIN tables t ON t.id=r.table_id
  ORDER BY r.reserve_date DESC, r.reserve_time DESC, r.id DESC
");

/* info meja & kapasitas (view-only) */
$tables = $conn->query("SELECT id, table_name, capacity FROM tables ORDER BY id ASC");

require_once 'includes/header.php';
?>
<h1 style="text-align:center">Dashboard Admin</h1>

<div class="card" style="color:#660B05">
  <h3>Daftar Meja & Kapasitas</h3>
  <div class="row">
    <?php while ($t = $tables->fetch_assoc()): ?>
      <div class="card" style="color:#660B05">
        <b><?= htmlspecialchars($t['table_name']) ?></b><br>
        Kapasitas: <?= (int) $t['capacity'] ?> orang
      </div>
    <?php endwhile; ?>
  </div>

</div>

<div>
  <h3 style="color:#660B05">Semua Reservasi</h3>
  <table>
    <thead>
      <tr>
        <th>User</th>
        <th>Meja</th>
        <th>Tanggal</th>
        <th>Waktu</th>
        <th>Tamu</th>
        <th>Status</th>
        <th>Aksi</th>
      </tr>
    </thead>
    <tbody>
      <?php while ($r = $q->fetch_assoc()): ?>
        <tr>
          <td><?= htmlspecialchars($r['username']) ?></td>
          <td><?= htmlspecialchars($r['table_name']) ?></td>
          <td><?= htmlspecialchars($r['reserve_date']) ?></td>
          <td><?= htmlspecialchars(substr($r['reserve_time'], 0, 5)) ?></td>
          <td style="text-align:center;"><?= (int) $r['guests'] ?></td>
          <td><?= htmlspecialchars($r['status']) ?></td>
          <td style="white-space:nowrap; text-align:center;">
            <a class="btn cancel" href="?set=cancelled&id=<?= (int) $r['id'] ?>">Tolak</a>
            <a class="btn booked" href="?set=booked&id=<?= (int) $r['id'] ?>">Terima</a>
            <a class="btn danger" href="?delete=<?= (int) $r['id'] ?>"
              onclick="return confirm('Hapus reservasi ini?')">Hapus</a>
          </td>
        </tr>
      <?php endwhile; ?>
    </tbody>
  </table>
</div>