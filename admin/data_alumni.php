<?php
// load koneksi database
require_once '../config/database.php';

// load fungsi
require_once '../includes/functions.php';

// cek login admin
if (!isLoggedIn() || $_SESSION['role'] != 'admin') {
    redirect('../login.php');
}

// ambil data alumni
$stmt = $pdo->query("SELECT * FROM alumni ORDER BY tahun_lulus DESC, nama_lengkap ASC");
$alumni = $stmt->fetchAll(PDO::FETCH_ASSOC);

// hitung total alumni
$total_alumni = count($alumni);

// hitung alumni per jurusan
$jurusan_count = [];
foreach ($alumni as $a) {
    if (!isset($jurusan_count[$a['jurusan']])) {
        $jurusan_count[$a['jurusan']] = 0;
    }
    $jurusan_count[$a['jurusan']]++;
}

// hitung alumni per tahun lulus
$tahun_count = [];
foreach ($alumni as $a) {
    if (!isset($tahun_count[$a['tahun_lulus']])) {
        $tahun_count[$a['tahun_lulus']] = 0;
    }
    $tahun_count[$a['tahun_lulus']]++;
}

include '../includes/header.php';
?>

<div class="container-fluid px-4">
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800"><i class="fas fa-user-graduate me-2"></i>Data Alumni</h1>
        <a href="export_alumni.php" class="d-none d-sm-inline-block btn btn-sm btn-primary shadow-sm">
            <i class="fas fa-download fa-sm text-white-50"></i> Export Data
        </a>
    </div>

    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Total Alumni</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $total_alumni; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-user-graduate fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">RPL</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $jurusan_count['RPL'] ?? 0; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-laptop-code fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-info shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">KULINER</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $jurusan_count['KULINER'] ?? 0; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-utensils fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-warning shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">BUSANA</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $jurusan_count['BUSANA'] ?? 0; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-tshirt fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="card shadow mb-4">
                <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                    <h6 class="m-0 font-weight-bold text-primary">Daftar Alumni</h6>
                    <div class="dropdown no-arrow">
                        <a class="dropdown-toggle" href="#" role="button" id="dropdownMenuLink" 
                           data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                            <i class="fas fa-ellipsis-v fa-sm fa-fw text-gray-400"></i>
                        </a>
                        <div class="dropdown-menu dropdown-menu-right shadow animated--fade-in" 
                             aria-labelledby="dropdownMenuLink">
                            <div class="dropdown-header">Opsi:</div>
                            <a class="dropdown-item" href="#" data-toggle="modal" data-target="#filterModal">
                                <i class="fas fa-filter me-2"></i>Filter Data
                            </a>
                            <a class="dropdown-item" href="#">
                                <i class="fas fa-print me-2"></i>Cetak Laporan
                            </a>
                            <div class="dropdown-divider"></div>
                            <a class="dropdown-item" href="#">
                                <i class="fas fa-sync me-2"></i>Refresh Data
                            </a>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover" id="dataTable" width="100%" cellspacing="0">
                            <thead class="thead-dark">
                                <tr>
                                    <th style="width:5%">No</th>
                                    <th>Username</th>
                                    <th>Nama Lengkap</th>
                                    <th>Jurusan</th>
                                    <th>Kelas</th>
                                    <th>Email</th>
                                    <th>Tahun Lulus</th>
                                    <th>Tanggal Masuk Alumni</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($alumni) > 0): ?>
                                    <?php $no = 1; ?>
                                    <?php foreach ($alumni as $row): ?>
                                        <tr>
                                            <td><?php echo $no++; ?></td>
                                            <td><?php echo htmlspecialchars($row['username']); ?></td>
                                            <td><?php echo htmlspecialchars($row['nama_lengkap']); ?></td>
                                            <td>
                                                <span class="badge badge-<?php echo getJurusanColor($row['jurusan']); ?>">
                                                    <?php echo $row['jurusan']; ?>
                                                </span>
                                            </td>
                                            <td><?php echo htmlspecialchars($row['kelas']); ?></td>
                                            <td>
                                                <?php if (!empty($row['email'])): ?>
                                                    <a href="mailto:<?php echo $row['email']; ?>">
                                                        <?php echo htmlspecialchars($row['email']); ?>
                                                    </a>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <span class="badge badge-secondary">
                                                    <?php echo $row['tahun_lulus']; ?>
                                                </span>
                                            </td>
                                            <td><?php echo formatTanggal($row['created_at']); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="8" class="text-center py-4">
                                            <div class="py-3">
                                                <i class="fas fa-user-graduate fa-3x text-muted mb-3"></i>
                                                <p class="text-muted">Belum ada data alumni</p>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Filter Modal -->
<div class="modal fade" id="filterModal" tabindex="-1" role="dialog" aria-labelledby="filterModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="filterModalLabel">Filter Data Alumni</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form>
                    <div class="form-group">
                        <label for="jurusanFilter">Jurusan</label>
                        <select class="form-control" id="jurusanFilter">
                            <option value="">Semua Jurusan</option>
                            <option value="RPL">RPL</option>
                            <option value="KULINER">KULINER</option>
                            <option value="BUSANA">BUSANA</option>
                            <option value="ATPH">ATPH</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="tahunFilter">Tahun Lulus</label>
                        <select class="form-control" id="tahunFilter">
                            <option value="">Semua Tahun</option>
                            <?php
                            $current_year = date('Y');
                            for ($year = $current_year; $year >= 2000; $year--) {
                                echo "<option value='$year'>$year</option>";
                            }
                            ?>
                        </select>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-primary" id="applyFilter">Terapkan Filter</button>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    // Inisialisasi DataTable
    $('#dataTable').DataTable({
        "language": {
            "url": "//cdn.datatables.net/plug-ins/1.10.24/i18n/Indonesian.json"
        },
        "columnDefs": [
            { "orderable": false, "targets": [0, 7] }
        ],
        "order": [[6, 'desc']],
        "responsive": true,
        "dom": '<"row"<"col-sm-12 col-md-6"l><"col-sm-12 col-md-6"f>>rt<"row"<"col-sm-12 col-md-5"i><"col-sm-12 col-md-7"p>>'
    });

    // Fungsi filter
    $('#applyFilter').click(function() {
        var jurusan = $('#jurusanFilter').val();
        var tahun = $('#tahunFilter').val();
        
        // Reload halaman dengan parameter filter
        window.location.href = 'data_alumni.php?jurusan=' + jurusan + '&tahun=' + tahun;
    });
});
</script>

<style>
.card {
    border-radius: 10px;
    box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
}

.table th {
    border-top: none;
    font-weight: 600;
}

.badge {
    font-weight: 500;
    padding: 0.5em 0.8em;
    color: #000 !important;
}

#dataTable_wrapper {
    padding: 0;
}

#dataTable_filter input {
    border-radius: 20px;
    padding: 5px 15px;
    border: 1px solid #ddd;
}

#dataTable_length select {
    border-radius: 5px;
    padding: 5px;
    border: 1px solid #ddd;
}
</style>

<?php include '../includes/footer.php'; ?>