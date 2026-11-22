<?php
require_once 'koneksi.php';
requireLoginPetugas();
$namaPetugas = namaPetugas();
$idPetugas   = (int) $_SESSION['id_petugas'];
$activePage  = 'petugas-verifikasi.php';

// ── Aksi: Verifikasi / Tolak ──
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_penitipan = (int)($_POST['id_penitipan'] ?? 0);
    $aksi         = $_POST['aksi'] ?? '';
    $kandang      = trim($_POST['kandang'] ?? '');

    $titipan = dbFetchOne("SELECT * FROM penitipan WHERE id_penitipan = ? AND status = 'Menunggu Verifikasi'", [$id_penitipan]);

    if ($titipan) {
        if ($aksi === 'verifikasi') {
            dbExecute(
                "UPDATE penitipan SET status = 'Aktif', id_petugas = ?, kandang = ?, terverifikasi_at = NOW() WHERE id_penitipan = ?",
                [$idPetugas, $kandang ?: $titipan['kandang'], $id_penitipan]
            );
            $_SESSION['verifikasi_success'] = 'Titipan #PS-' . str_pad($id_penitipan, 3, '0', STR_PAD_LEFT) . ' berhasil diverifikasi dan kini berstatus Aktif.';
        } elseif ($aksi === 'tolak') {
            dbExecute(
                "UPDATE penitipan SET status = 'Batal', id_petugas = ? WHERE id_penitipan = ?",
                [$idPetugas, $id_penitipan]
            );
            $_SESSION['verifikasi_success'] = 'Titipan #PS-' . str_pad($id_penitipan, 3, '0', STR_PAD_LEFT) . ' ditolak/dibatalkan.';
        }
    }
    header('Location: petugas-verifikasi.php');
    exit;
}

$daftar = dbFetchAll("
  SELECT pt.id_penitipan, pt.tanggal_masuk, pt.tanggal_keluar, pt.kandang, pt.catatan,
         h.nama_hewan, h.jenis_hewan, h.ras, h.umur, h.berat, h.keterangan AS keterangan_hewan,
         pm.nama_pemilik, pm.no_hp, pm.email
  FROM penitipan pt
  JOIN hewan h ON h.id_hewan = pt.id_hewan
  JOIN pemilik pm ON pm.id_pemilik = h.id_pemilik
  WHERE pt.status = 'Menunggu Verifikasi'
  ORDER BY pt.tanggal_masuk ASC
");

$highlightId = (int)($_GET['id'] ?? 0);
?>
<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Verifikasi Penitipan | PawStay</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="style.css">
</head>
<body>
<?php include 'partials/petugas-header.php'; ?>

      <div class="page-heading">
        <div class="page-heading-copy">
          <span class="page-icon"><i class="bi bi-patch-check"></i></span>
          <div>
            <p class="eyebrow mb-1">Petugas</p>
            <h1 style="font-size:22px;font-weight:700;margin-bottom:2px">Memverifikasi Data Penitipan</h1>
            <p class="text-muted mb-0" style="font-size:13px">Periksa pengajuan penitipan baru dari pengguna, lalu setujui atau tolak.</p>
          </div>
        </div>
      </div>

      <?php if (!empty($_SESSION['verifikasi_success'])): ?>
        <div class="alert alert-success mb-3" style="background:#f0fdf4;border:1px solid #86efac;color:#166534;padding:12px 16px;border-radius:8px;font-size:13px;">
          <i class="bi bi-check-circle"></i> <?= htmlspecialchars($_SESSION['verifikasi_success']) ?>
        </div>
        <?php unset($_SESSION['verifikasi_success']); ?>
      <?php endif; ?>

      <?php if (count($daftar) === 0): ?>
      <div class="panel">
        <div style="text-align:center;padding:60px 20px;color:var(--text-muted);">
          <i class="bi bi-inbox" style="font-size:40px;display:block;margin-bottom:10px;"></i>
          Tidak ada pengajuan penitipan yang menunggu verifikasi saat ini.
        </div>
      </div>
      <?php else: ?>

      <div class="row g-3">
        <?php foreach ($daftar as $d):
          $spesiesEmoji = ['kucing'=>'🐱','anjing'=>'🐶','burung'=>'🐦','kelinci'=>'🐰','lainnya'=>'🐾'];
          $emoji = $spesiesEmoji[strtolower($d['jenis_hewan'])] ?? '🐾';
          $isHighlight = $highlightId === (int)$d['id_penitipan'];
        ?>
        <div class="col-lg-6">
          <div class="panel h-100" <?= $isHighlight ? 'style="border:2px solid var(--brand-primary);"' : '' ?>>
            <div class="panel-header">
              <h2 class="section-title h6 mb-0">
                <?= $emoji ?> #PS-<?= str_pad($d['id_penitipan'], 3, '0', STR_PAD_LEFT) ?> — <?= htmlspecialchars($d['nama_hewan']) ?>
              </h2>
              <span class="badge badge-warning">Menunggu Verifikasi</span>
            </div>
            <div style="padding:16px;font-size:13.5px;">
              <div class="row g-2 mb-2">
                <div class="col-6"><strong>Jenis:</strong> <?= htmlspecialchars($d['jenis_hewan']) ?></div>
                <div class="col-6"><strong>Ras:</strong> <?= htmlspecialchars($d['ras'] ?? '-') ?></div>
                <div class="col-6"><strong>Umur:</strong> <?= $d['umur'] ? $d['umur'] . ' bln' : '-' ?></div>
                <div class="col-6"><strong>Berat:</strong> <?= $d['berat'] ? $d['berat'] . ' kg' : '-' ?></div>
              </div>
              <hr style="margin:10px 0;border-color:var(--border-color)">
              <div class="mb-2"><strong>Pemilik:</strong> <?= htmlspecialchars($d['nama_pemilik']) ?></div>
              <div class="mb-2"><strong>Kontak:</strong> <?= htmlspecialchars($d['no_hp']) ?> · <?= htmlspecialchars($d['email']) ?></div>
              <div class="mb-2"><strong>Tanggal Masuk:</strong> <?= date('d M Y', strtotime($d['tanggal_masuk'])) ?></div>
              <div class="mb-2"><strong>Tanggal Keluar:</strong> <?= $d['tanggal_keluar'] ? date('d M Y', strtotime($d['tanggal_keluar'])) : '-' ?></div>
              <?php if ($d['keterangan_hewan']): ?>
              <div class="mb-2"><strong>Catatan Hewan:</strong> <?= htmlspecialchars($d['keterangan_hewan']) ?></div>
              <?php endif; ?>

              <form method="POST" class="mt-3">
                <input type="hidden" name="id_penitipan" value="<?= $d['id_penitipan'] ?>">
                <div class="form-group mb-2">
                  <label class="form-label">Tetapkan Kandang</label>
                  <input class="form-control" type="text" name="kandang" placeholder="contoh: A-03" value="<?= htmlspecialchars($d['kandang'] ?? '') ?>">
                </div>
                <div class="d-flex gap-2">
                  <button type="submit" name="aksi" value="verifikasi" class="btn btn-primary btn-sm flex-fill">
                    <i class="bi bi-check-circle"></i> Verifikasi &amp; Aktifkan
                  </button>
                  <button type="submit" name="aksi" value="tolak" class="btn btn-light btn-sm flex-fill" onclick="return confirm('Yakin ingin menolak/membatalkan titipan ini?')">
                    <i class="bi bi-x-circle"></i> Tolak
                  </button>
                </div>
              </form>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>

      <?php endif; ?>

<?php include 'partials/petugas-footer.php'; ?>
