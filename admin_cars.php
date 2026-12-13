<?php
require_once 'config/db.php';
if (($_SESSION['role'] ?? '') !== 'admin') { header("Location: home.php"); exit; }
require_once 'includes/car_svg.php';
$message = '';
$error = '';
$editing = null;

function validate_car_input($name, $price, $color, $bonus) {
    if ($name === '') return 'Nama mobil wajib diisi.';
    if ($price < 0 || $bonus < 0) return 'Harga dan speed bonus tidak boleh negatif.';
    if (!preg_match('/^#[0-9a-fA-F]{6}$/', $color)) return 'Warna harus format hex, contoh #ff0000.';
    return '';
}

// Returns [image_path|null, error]. null path + no error = no file chosen (keep existing on edit).
function handle_car_image_upload() {
    if (!isset($_FILES['car_image']) || !is_array($_FILES['car_image'])) {
        return [null, ''];
    }
    $file = $_FILES['car_image'];
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return [null, ''];
    }
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK || empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
        return [null, 'Upload gambar gagal. Coba lagi.'];
    }
    if ((int)($file['size'] ?? 0) > 10 * 1024 * 1024) {
        return [null, 'Ukuran gambar melebihi 10 MB.'];
    }
    $info = @getimagesize($file['tmp_name']);
    $mimeToExt = [
        'image/png'  => 'png',
        'image/jpeg' => 'jpg',
        'image/webp' => 'webp',
        'image/gif'  => 'gif',
    ];
    if ($info === false || !isset($mimeToExt[$info['mime']])) {
        return [null, 'File harus berupa gambar PNG, JPG, WEBP, atau GIF.'];
    }
    $dir = __DIR__ . '/assets/img';
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    $filename = 'car_' . time() . '_' . bin2hex(random_bytes(8)) . '.' . $mimeToExt[$info['mime']];
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $filename)) {
        return [null, 'Gagal menyimpan gambar ke assets/img/. Periksa izin folder.'];
    }
    return ['assets/img/' . $filename, ''];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postAction = $_POST['action'] ?? '';

    if ($postAction === 'delete_car') {
        $carId = (int)($_POST['car_id'] ?? 0);
        if ($carId > 0) {
            $conn->begin_transaction();
            try {
                $stmt = $conn->prepare('DELETE FROM user_cars WHERE car_id = ?');
                $stmt->bind_param('i', $carId); $stmt->execute(); $stmt->close();
                $stmt = $conn->prepare('UPDATE users SET active_car_id = NULL WHERE active_car_id = ?');
                $stmt->bind_param('i', $carId); $stmt->execute(); $stmt->close();
                $stmt = $conn->prepare('DELETE FROM cars WHERE id = ?');
                $stmt->bind_param('i', $carId);
                $stmt->execute();
                $deleted = $stmt->affected_rows > 0;
                $stmt->close();
                $conn->commit();
                if ((int)($_SESSION['active_car_id'] ?? 0) === $carId) { $_SESSION['active_car_id'] = 1; }
                $message = $deleted ? 'Mobil berhasil dihapus.' : 'Mobil tidak ditemukan.';
                if (!$deleted) { $error = 'Mobil tidak ditemukan.'; $message = ''; }
            } catch (Throwable $e) {
                $conn->rollback();
                $error = 'Gagal menghapus mobil.';
            }
        }
    } elseif ($postAction === 'add_car' || $postAction === 'edit_car') {
        $name  = trim($_POST['name'] ?? '');
        $price = (int)($_POST['price'] ?? 0);
        $color = trim($_POST['color_code'] ?? '#ff0000');
        $bonus = (int)($_POST['speed_bonus'] ?? 0);
        $carId = (int)($_POST['car_id'] ?? 0);
        $validationError = validate_car_input($name, $price, $color, $bonus);
        [$uploadedImagePath, $uploadError] = $validationError === '' ? handle_car_image_upload() : [null, ''];

        if ($validationError !== '') {
            $error = $validationError;
        } elseif ($uploadError !== '') {
            $error = $uploadError;
        } elseif ($postAction === 'add_car') {
            $stmt = $conn->prepare('INSERT INTO cars (name, price, color_code, speed_bonus, image_path) VALUES (?, ?, ?, ?, ?)');
            $stmt->bind_param('sisis', $name, $price, $color, $bonus, $uploadedImagePath);
            if ($stmt->execute()) {
                $message = 'Mobil ' . $name . ' berhasil ditambahkan ke toko.';
            } else {
                $error = 'Gagal menambah mobil.';
                if ($uploadedImagePath !== null) { @unlink(__DIR__ . '/' . $uploadedImagePath); }
            }
            $stmt->close();
        } else {
            if ($carId <= 0) {
                $error = 'Mobil tidak ditemukan.';
                if ($uploadedImagePath !== null) { @unlink(__DIR__ . '/' . $uploadedImagePath); }
            } elseif ($uploadedImagePath !== null) {
                $stmt = $conn->prepare('UPDATE cars SET name = ?, price = ?, color_code = ?, speed_bonus = ?, image_path = ? WHERE id = ?');
                $stmt->bind_param('sisisi', $name, $price, $color, $bonus, $uploadedImagePath, $carId);
                if ($stmt->execute()) {
                    $message = 'Mobil ' . $name . ' berhasil diperbarui.';
                } else {
                    $error = 'Gagal memperbarui mobil.';
                    @unlink(__DIR__ . '/' . $uploadedImagePath);
                }
                $stmt->close();
            } else {
                $stmt = $conn->prepare('UPDATE cars SET name = ?, price = ?, color_code = ?, speed_bonus = ? WHERE id = ?');
                $stmt->bind_param('sisii', $name, $price, $color, $bonus, $carId);
                if ($stmt->execute()) {
                    $message = 'Mobil ' . $name . ' berhasil diperbarui.';
                } else {
                    $error = 'Gagal memperbarui mobil.';
                }
                $stmt->close();
            }
        }
    }
}

if (isset($_GET['edit_id'])) {
    $editId = (int)$_GET['edit_id'];
    if ($editId > 0) {
        $stmt = $conn->prepare('SELECT id, name, price, color_code, speed_bonus, image_path FROM cars WHERE id = ? LIMIT 1');
        $stmt->bind_param('i', $editId);
        $stmt->execute();
        $editing = $stmt->get_result()->fetch_assoc() ?: null;
        $stmt->close();
        if (!$editing) { $error = 'Mobil tidak ditemukan.'; }
    }
}

$cars = $conn->query('SELECT id, name, price, color_code, speed_bonus, image_path FROM cars ORDER BY price ASC, id ASC')->fetch_all(MYSQLI_ASSOC);
$coin = (int)($_SESSION['coin'] ?? 200);
$nama = $_SESSION['nama'] ?? 'Guest';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Tambah Mobil — Balap²</title>
<link rel="stylesheet" href="assets/css/style.css">
<style>
  .nav-coin{background:linear-gradient(135deg,#ff1e27,#b3000c);color:#fff;padding:6px 14px;border-radius:999px;font-weight:900;}
  .wrap{max-width:760px;margin:0 auto;padding:28px 20px 40px;}
  .wrap h1{color:var(--orange);font-style:italic;}
  .wrap label{display:block;margin:14px 0 6px;color:#cfe3f5;font-size:14px;}
  .wrap input[type="text"],.wrap input[type="number"],.wrap input[type="file"]{width:100%;box-sizing:border-box;padding:12px;border-radius:8px;border:2px solid var(--blue);background:#0b0c10;color:#fafafa;}
  .wrap input:focus{outline:none;border-color:var(--orange);}
  .row-color{display:flex;gap:10px;align-items:center;}
  .row-color input[type="color"]{width:56px;height:44px;border:2px solid var(--blue);border-radius:8px;background:#0b0c10;padding:4px;cursor:pointer;}
  .btn{width:100%;margin-top:20px;padding:13px;border:none;border-radius:999px;background:linear-gradient(135deg,#ff1e27,#b3000c);color:#fff;font-weight:900;font-style:italic;cursor:pointer;}
  .alert{padding:12px;border-radius:8px;margin:14px 0;text-align:center;}
  .alert.error{background:#3a1414;border:2px solid var(--red);}
  .alert.success{background:#12331f;border:2px solid #2ecc71;}
  table{width:100%;border-collapse:collapse;margin-top:14px;}
  th,td{border:1px solid #2a3441;padding:10px;text-align:left;}
  th{color:var(--orange);}
  .swatch{display:inline-block;width:18px;height:18px;border-radius:4px;border:1px solid #fafafa;vertical-align:middle;margin-right:6px;}
  .btn-small{display:inline-block;padding:7px 14px;border-radius:999px;border:2px solid var(--orange);background:transparent;color:#fff;font-weight:900;font-style:italic;text-decoration:none;cursor:pointer;font-size:13px;}
  .btn-danger{border-color:var(--red);background:linear-gradient(135deg,var(--red),#b91c1c);}
  .inline-form{display:inline;}
  .edit-note{color:var(--blue);font-weight:bold;}
  td.preview{width:150px;}
</style>
</head>
<body>
<?php include 'includes/bg_video.php'; ?>
<nav class="navbar">
  <div>
    <span class="brand">Balap<sup>2</sup></span>
    <a href="home.php">Game</a>
    <a href="shop.php">Toko</a>
    <a href="garage.php">Garasi</a>
    <a href="about.php">About</a><a href="leaderboard.php">Leaderboard</a><a href="profile.php">Profil</a>
    <?php if (($_SESSION['role'] ?? '') === 'admin'): ?><a href="admin_cars.php">Tambah Mobil</a><?php endif; ?>
  </div>
  <div>
    <button type="button" class="sound-toggle" data-sound-toggle aria-label="Suara">🔊</button><span class="nav-coin">🪙 <?= $coin ?> Coin — <?= htmlspecialchars($nama) ?></span>
    <a class="logout-btn" href="logout.php">Logout</a>
  </div>
</nav>

<main class="wrap">
  <h1><?= $editing ? 'Edit Mobil' : 'Tambah Mobil Baru' ?></h1>
  <p><?= $editing ? 'Perbarui data mobil, lalu simpan perubahan.' : 'Mobil baru langsung muncul di Toko setelah disimpan.' ?></p>
  <?php if ($editing): ?><p class="edit-note">Mengedit: <?= htmlspecialchars($editing['name']) ?> (ID <?= (int)$editing['id'] ?>)</p><?php endif; ?>

  <?php if ($error): ?><div class="alert error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
  <?php if ($message): ?><div class="alert success"><?= htmlspecialchars($message) ?></div><?php endif; ?>

  <form method="post" action="admin_cars.php" enctype="multipart/form-data">
    <input type="hidden" name="action" value="<?= $editing ? 'edit_car' : 'add_car' ?>">
    <?php if ($editing): ?><input type="hidden" name="car_id" value="<?= (int)$editing['id'] ?>"><?php endif; ?>
    <label for="name">Nama Mobil</label>
    <input id="name" name="name" type="text" required placeholder="cth. Skyline R34 V-Spec II" value="<?= $editing ? htmlspecialchars($editing['name']) : '' ?>">
    <label for="price">Harga (Coin)</label>
    <input id="price" name="price" type="number" min="0" step="1" required value="<?= $editing ? (int)$editing['price'] : 500 ?>">
    <label for="color_code">Warna (Hex)</label>
    <div class="row-color">
      <input id="color_pick" type="color" value="<?= $editing && preg_match('/^#[0-9a-fA-F]{6}$/', (string)$editing['color_code']) ? $editing['color_code'] : '#ff0000' ?>" oninput="document.getElementById('color_code').value=this.value">
      <input id="color_code" name="color_code" type="text" value="<?= $editing ? htmlspecialchars($editing['color_code'] ?? '#ff0000') : '#ff0000' ?>" pattern="#[0-9a-fA-F]{6}" required>
    </div>
    <label for="speed_bonus">Speed Bonus (%)</label>
    <input id="speed_bonus" name="speed_bonus" type="number" min="0" step="1" required value="<?= $editing ? (int)$editing['speed_bonus'] : 5 ?>">
    <label for="car_image">Gambar Mobil (opsional<?= $editing ? ', kosongkan agar gambar sekarang tetap dipakai' : '' ?>)</label>
    <input id="car_image" name="car_image" type="file" accept="image/png,image/jpeg,image/webp,image/gif">
    <?php if ($editing && !empty($editing['image_path'])): ?><p style="color:#9fb4c8;font-size:13px;">Gambar sekarang: <?= htmlspecialchars($editing['image_path']) ?></p><?php endif; ?>
    <button class="btn btn-victory" type="submit"><?= $editing ? 'Simpan Perubahan' : 'Tambah Mobil' ?></button>
    <?php if ($editing): ?><p style="text-align:center;"><a href="admin_cars.php" style="color:var(--orange)">Batal edit</a></p><?php endif; ?>
  </form>

  <h2 style="color:var(--blue)">Mobil di Toko</h2>
  <table>
    <tr><th>Preview</th><th>Nama</th><th>Harga</th><th>Warna</th><th>Speed Bonus</th><th>Aksi</th></tr>
    <?php foreach ($cars as $car): ?>
      <tr>
        <td class="preview"><?= render_car_svg((int)$car['id'], $car['color_code'], $car['name'], ['width' => 140, 'height' => 50, 'image_path' => $car['image_path'] ?? null]) ?></td>
        <td><?= htmlspecialchars($car['name']) ?> <small>(#<?= (int)$car['id'] ?>)</small></td>
        <td><?= (int)$car['price'] ?> Coin</td>
        <td><span class="swatch" style="background:<?= preg_match('/^#[0-9a-fA-F]{6}$/', (string)$car['color_code']) ? $car['color_code'] : '#888888' ?>"></span><?= htmlspecialchars($car['color_code'] ?? '-') ?></td>
        <td><?= (int)$car['speed_bonus'] ?>%</td>
        <td>
          <a class="btn-small" href="admin_cars.php?edit_id=<?= (int)$car['id'] ?>">Edit</a>
          <form class="inline-form" method="post" action="admin_cars.php" onsubmit="return confirm('Hapus mobil ini? Mobil akan hilang dari toko dan garasi user.');">
            <input type="hidden" name="action" value="delete_car">
            <input type="hidden" name="car_id" value="<?= (int)$car['id'] ?>">
            <button class="btn-small btn-danger" type="submit">Hapus</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
  </table>
</main>
<script src="assets/js/sound.js"></script>
</body>
</html>
