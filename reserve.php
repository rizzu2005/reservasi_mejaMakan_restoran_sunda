<?php
require_once 'includes/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();
if(!isset($_SESSION['id'])){ header("Location: login.php"); exit; }

// preselect table if query present
$pref_table_id = isset($_GET['table_id']) ? (int)$_GET['table_id'] : 0;

// fetch tables list
$tables = $conn->query("SELECT id, table_name, capacity FROM tables ORDER BY id");

// handle submit
if($_SERVER['REQUEST_METHOD'] === 'POST'){
  $table_id = (int)($_POST['table_id'] ?? 0);
  $reserve_date = $_POST['reserve_date'] ?? '';
  $reserve_time = $_POST['reserve_time'] ?? '';
  $guests = (int)($_POST['guests'] ?? 0);

  // capacity check
  $stmt = $conn->prepare("SELECT capacity FROM tables WHERE id=?");
  $stmt->bind_param("i", $table_id);
  $stmt->execute();
  $capRes = $stmt->get_result()->fetch_assoc();
  if(!$capRes){ $error="Meja tidak ditemukan."; }
  elseif($guests < 1){ $error="Jumlah tamu minimal 1."; }
  elseif($guests > (int)$capRes['capacity']){ $error = "Jumlah tamu melebihi kapasitas meja."; }
  else {
    // check double booking same table+datetime
    $stmt = $conn->prepare("SELECT id FROM reservations WHERE table_id=? AND reserve_date=? AND reserve_time=? AND status='booked' LIMIT 1");
    $stmt->bind_param("iss", $table_id, $reserve_date, $reserve_time);
    $stmt->execute();
    $dup = $stmt->get_result();
    if($dup->num_rows > 0){
      $error = "Meja sudah dipesan pada waktu tersebut.";
    } else {
      $stmt = $conn->prepare("INSERT INTO reservations(user_id, table_id, reserve_date, reserve_time, guests, status) VALUES(?, ?, ?, ?, ?, 'booked')");
      $stmt->bind_param("iissi", $_SESSION['id'], $table_id, $reserve_date, $reserve_time, $guests);
      if($stmt->execute()){
        header("Location: my_reservations.php");
        exit;
      } else {
        $error = "Gagal menyimpan reservasi.";
      }
    }
  }
}

require_once 'includes/header.php';
?>
<h2>Buat Reservasi</h2>
<?php if(!empty($error)): ?><p class="alert"><?= htmlspecialchars($error) ?></p><?php endif; ?>
<form method="post">
  <label>Pilih Meja</label>
  <select name="table_id" required>
    <?php
      // requery to iterate (previous resource consumed by fetch)
      $tables2 = $conn->query("SELECT id, table_name, capacity FROM tables ORDER BY id");
      while($t = $tables2->fetch_assoc()):
    ?>
      <option value="<?= (int)$t['id'] ?>" <?= $pref_table_id===(int)$t['id']?'selected':'' ?>>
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

  <button class="btn primary" type="submit">Simpan Reservasi</button>
</form>
<?php require_once 'includes/footer.php'; ?>
