<?php
require_once 'includes/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();
if(!isset($_SESSION['id']) || ($_SESSION['role']??'')!=='user'){ header("Location: login.php?role=user"); exit; }
$user_id = (int)$_SESSION['id'];

/* aksi batalkan */
if(isset($_GET['cancel'])){
  $rid = (int)$_GET['cancel'];
  $stmt = $conn->prepare("UPDATE reservations SET status='cancelled' WHERE id=? AND user_id=?");
  $stmt->bind_param("ii", $rid, $user_id);
  $stmt->execute();
  header("Location: user_dashboard.php"); exit;
}

/* submit reservasi baru */
if($_SERVER['REQUEST_METHOD']==='POST'){
  $table_id = (int)($_POST['table_id'] ?? 0);
  $date     = $_POST['reserve_date'] ?? '';
  $time     = $_POST['reserve_time'] ?? '';
  $guests   = (int)($_POST['guests'] ?? 0);

  // cek meja & kapasitas
  $stmt = $conn->prepare("SELECT capacity FROM tables WHERE id=?");
  $stmt->bind_param("i",$table_id);
  $stmt->execute();
  $row = $stmt->get_result()->fetch_assoc();

  if(!$row){
    $error = "Meja tidak ditemukan.";
  }elseif($guests < 1){
    $error = "Jumlah tamu minimal 1.";
  }elseif($guests > (int)$row['capacity']){
    $error = "Jumlah tamu melebihi kapasitas meja.";
  }else{
    // cegah double-booking (meja, tanggal, jam)
    $stmt = $conn->prepare("SELECT id FROM reservations WHERE table_id=? AND reserve_date=? AND reserve_time=? AND status IN ('pending','confirmed','booked') LIMIT 1");
    $stmt->bind_param("iss", $table_id, $date, $time);
    $stmt->execute();
    $dup = $stmt->get_result();
    if($dup->num_rows>0){
      $error = "Meja sudah dipesan pada waktu tersebut.";
    }else{
      $stmt = $conn->prepare("INSERT INTO reservations(user_id, table_id, reserve_date, reserve_time, guests, status) VALUES(?, ?, ?, ?, ?, 'pending')");
      $stmt->bind_param("iissi", $user_id, $table_id, $date, $time, $guests);
      if($stmt->execute()){
        $success = "Reservasi dibuat. Status: pending (menunggu konfirmasi admin).";
      }else{
        $error = "Gagal menyimpan reservasi.";
      }
    }
  }
}

/* data dropdown meja */
$tables = $conn->query("SELECT id, table_name, capacity FROM tables ORDER BY id ASC");

/* daftar reservasi user */
$stmt = $conn->prepare("
  SELECT r.id, t.table_name, r.reserve_date, r.reserve_time, r.guests, r.status
  FROM reservations r
  JOIN tables t ON t.id = r.table_id
  WHERE r.user_id=?
  ORDER BY r.reserve_date DESC, r.reserve_time DESC
");
$stmt->bind_param("i",$user_id);
$stmt->execute();
$list = $stmt->get_result();

require_once 'includes/header.php';
?>
<h1 style="text-align:center;">Dashboard User</h1>

<div class="card">
  <h1 style="color:#660B05;">Buat Reservasi</h1>
  <?php if(!empty($error)): ?><p class="alert"><?= htmlspecialchars($error) ?></p><?php endif; ?>
  <?php if(!empty($success)): ?><p class="alert" style="background:#660B05;border-color:#660B05">✅ <?= htmlspecialchars($success) ?></p><?php endif; ?>
  <form method="post">
    <label style="font-weight:bold; font-size:20px; color:#660B05;">Pilih Meja</label>
    <select name="table_id" required>
      <?php while($t = $tables->fetch_assoc()): ?>
        <option value="<?= (int)$t['id'] ?>">
          <?= htmlspecialchars($t['table_name']) ?> (kapasitas <?= (int)$t['capacity'] ?>)
        </option>
      <?php endwhile; ?>
    </select>

    <label>Tanggal</label>
    <input type="date" name="reserve_date" required>

    <label>Waktu</label>
    <input type="time" name="reserve_time" required>

    <label>Jumlah Tamu</label>
    <input type="number" name="guests" min="1" required>

    <button class="btn simpan" type="submit">Simpan</button>
  </form>
  
</div>

<div class="card">
  <h1 style="color:#660B05;">Reservasi Saya</h1>
  <table>
    <thead><tr>
      <th>Meja</th>
      <th>Tanggal</th>
      <th>Waktu</th>
      <th>Tamu</th>
      <th>Status</th>
      <th>Aksi</th></tr>
    </thead>
    <tbody>
      <?php while($r = $list->fetch_assoc()): ?>
      <tr>
        <td><?= htmlspecialchars($r['table_name']) ?></td>
        <td><?= htmlspecialchars($r['reserve_date']) ?></td>
        <td style="text-align: center;"><?= htmlspecialchars(substr($r['reserve_time'],0,5)) ?></td>
        <td><?= (int)$r['guests'] ?></td>
        <td style="text-align: center; color:#660B05;"><?= htmlspecialchars($r['status']) ?></td>
        <td style="text-align: center;">
          <?php if($r['status']!=='cancelled'): ?>
            <a class="btn danger" href="?cancel=<?= (int)$r['id'] ?>" onclick="return confirm('Batalkan reservasi ini?')">Batalkan</a>
          <?php else: ?>-<?php endif; ?>
        </td>
      </tr>
      <?php endwhile; ?>
    </tbody>
  </table>
</div>
