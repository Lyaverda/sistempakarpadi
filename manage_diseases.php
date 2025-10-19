<?php
require_once '../config.php';
require_once '../auth.php';

// Cek apakah user sudah login dan merupakan admin
requireAdmin();

// Proses tambah penyakit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_disease'])) {
    $id = $_POST['id'];
    $name = $_POST['name'];
    
    if (!empty($id) && !empty($name)) {
        $query = "INSERT INTO diseases (id, name) VALUES (?, ?)";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("ss", $id, $name);
        
        if ($stmt->execute()) {
            $success = "Penyakit berhasil ditambahkan!";
        } else {
            $error = "Gagal menambahkan penyakit: " . $conn->error;
        }
        
        $stmt->close();
    } else {
        $error = "ID dan nama penyakit harus diisi!";
    }
}

// Proses edit penyakit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_disease'])) {
    $id = $_POST['id'];
    $name = $_POST['name'];
    $original_id = $_POST['original_id'];
    
    if (!empty($id) && !empty($name) && !empty($original_id)) {
        $query = "UPDATE diseases SET id = ?, name = ? WHERE id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("sss", $id, $name, $original_id);
        
        if ($stmt->execute()) {
            $success = "Penyakit berhasil diperbarui!";
        } else {
            $error = "Gagal memperbarui penyakit: " . $conn->error;
        }
        
        $stmt->close();
    } else {
        $error = "ID, nama penyakit, dan ID asli harus diisi!";
    }
}

// Proses hapus penyakit
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    
    // Cek apakah penyakit digunakan dalam aturan atau diagnosa
    $query = "SELECT COUNT(*) as count FROM rules WHERE disease_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("s", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $count_rules = $result->fetch_assoc()['count'];
    $stmt->close();
    
    $query = "SELECT COUNT(*) as count FROM diagnosis_results WHERE disease_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("s", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $count_diagnoses = $result->fetch_assoc()['count'];
    $stmt->close();
    
    if ($count_rules > 0 || $count_diagnoses > 0) {
        $error = "Penyakit tidak dapat dihapus karena masih digunakan dalam aturan atau hasil diagnosa!";
    } else {
        $query = "DELETE FROM diseases WHERE id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("s", $id);
        
        if ($stmt->execute()) {
            $success = "Penyakit berhasil dihapus!";
        } else {
            $error = "Gagal menghapus penyakit: " . $conn->error;
        }
        
        $stmt->close();
    }
}

// Mengambil data penyakit
 $query = "SELECT * FROM diseases ORDER BY id";
 $result = $conn->query($query);
 $diseases = [];
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $diseases[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Penyakit - Sistem Pakar Penyakit Padi</title>
    <link rel="stylesheet" href="../style.css">
    <style>
        .admin-container {
            display: flex;
            min-height: calc(100vh - 200px);
        }
        
        .sidebar {
            width: 250px;
            background-color: #1f2937;
            color: white;
            padding: 20px 0;
        }
        
        .sidebar-header {
            padding: 0 20px 20px;
            border-bottom: 1px solid #374151;
            margin-bottom: 20px;
        }
        
        .sidebar-header h2 {
            margin: 0;
            font-size: 20px;
        }
        
        .sidebar-menu {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        
        .sidebar-menu li {
            margin-bottom: 5px;
        }
        
        .sidebar-menu a {
            display: block;
            padding: 12px 20px;
            color: #d1d5db;
            text-decoration: none;
            transition: background-color 0.3s;
        }
        
        .sidebar-menu a:hover,
        .sidebar-menu a.active {
            background-color: #374151;
            color: white;
        }
        
        .main-content {
            flex: 1;
            padding: 20px;
        }
        
        .content-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .btn-primary {
            background-color: #16a34a;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 500;
            text-decoration: none;
            display: inline-block;
        }
        
        .btn-primary:hover {
            background-color: #15803d;
        }
        
        .btn-danger {
            background-color: #ef4444;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 500;
            text-decoration: none;
            display: inline-block;
        }
        
        .btn-danger:hover {
            background-color: #dc2626;
        }
        
        .btn-secondary {
            background-color: #6b7280;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 500;
            text-decoration: none;
            display: inline-block;
        }
        
        .btn-secondary:hover {
            background-color: #4b5563;
        }
        
        .btn-sm {
            padding: 4px 8px;
            font-size: 12px;
        }
        
        .content-card {
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            padding: 20px;
            margin-bottom: 20px;
        }
        
        .table-container {
            overflow-x: auto;
        }
        
        .data-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .data-table th,
        .data-table td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
        }
        
        .data-table th {
            background-color: #f9fafb;
            font-weight: 600;
            color: #374151;
        }
        
        .data-table tr:hover {
            background-color: #f9fafb;
        }
        
        .action-buttons {
            display: flex;
            gap: 8px;
        }
        
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 1000;
        }
        
        .modal-content {
            background-color: white;
            margin: 10% auto;
            padding: 20px;
            border-radius: 8px;
            width: 500px;
            max-width: 90%;
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .close {
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
        }
        
        .form-control {
            width: 100%;
            padding: 10px;
            border: 1px solid #d1d5db;
            border-radius: 4px;
            font-size: 14px;
        }
        
        .alert {
            padding: 12px;
            border-radius: 4px;
            margin-bottom: 20px;
        }
        
        .alert-success {
            background-color: #f0fdf4;
            color: #166534;
            border: 1px solid #bbf7d0;
        }
        
        .alert-error {
            background-color: #fef2f2;
            color: #b91c1c;
            border: 1px solid #fecaca;
        }
        
        .user-info {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .welcome-text {
            font-size: 18px;
            color: #374151;
        }
        
        .user-actions {
            display: flex;
            gap: 10px;
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <div style="font-size: 40px; color: #16a34a;">🌱</div>
            <div>
                <h1>Kelola Penyakit - Sistem Pakar Penyakit Padi</h1>
                <p>Tambah, edit, atau hapus data penyakit padi</p>
            </div>
        </div>

        <!-- User Info -->
        <div class="card" style="padding: 15px 30px; margin-bottom: 20px;">
            <div class="user-info">
                <div class="welcome-text">
                    Selamat datang, <strong><?= $_SESSION['full_name'] ?></strong> 
                    (<?= ucfirst($_SESSION['user_role']) ?>)
                </div>
                <div class="user-actions">
                    <a href="../index.php" class="btn btn-secondary btn-small">Diagnosa</a>
                    <a href="../history.php" class="btn btn-secondary btn-small">Riwayat</a>
                    <a href="../auth.php?logout=1" class="btn btn-secondary btn-small">Logout</a>
                </div>
            </div>
        </div>

        <div class="admin-container">
            <!-- Sidebar -->
            <div class="sidebar">
                <div class="sidebar-header">
                    <h2>Admin Menu</h2>
                </div>
                <ul class="sidebar-menu">
                    <li><a href="dashboard.php">Dashboard</a></li>
                    <li><a href="manage_symptoms.php">Kelola Gejala</a></li>
                    <li><a href="manage_diseases.php" class="active">Kelola Penyakit</a></li>
                    <li><a href="manage_rules.php">Kelola Aturan</a></li>
                    <li><a href="manage_users.php">Kelola Pengguna</a></li>
                </ul>
            </div>

            <!-- Main Content -->
            <div class="main-content">
                <div class="content-header">
                    <h2>Data Penyakit</h2>
                    <button class="btn-primary" onclick="document.getElementById('addModal').style.display='block'">+ Tambah Penyakit</button>
                </div>
                
                <?php if (isset($success)): ?>
                    <div class="alert alert-success"><?= $success ?></div>
                <?php endif; ?>
                
                <?php if (isset($error)): ?>
                    <div class="alert alert-error"><?= $error ?></div>
                <?php endif; ?>
                
                <div class="content-card">
                    <div class="table-container">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Nama Penyakit</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($diseases)): ?>
                                    <?php foreach ($diseases as $disease): ?>
                                        <tr>
                                            <td><?= $disease['id'] ?></td>
                                            <td><?= $disease['name'] ?></td>
                                            <td>
                                                <div class="action-buttons">
                                                    <button class="btn-primary btn-sm" onclick="editDisease('<?= $disease['id'] ?>', '<?= $disease['name'] ?>')">Edit</button>
                                                    <a href="?delete=<?= $disease['id'] ?>" class="btn-danger btn-sm" onclick="return confirm('Apakah Anda yakin ingin menghapus penyakit ini?')">Hapus</a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="3">Belum ada data penyakit</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <div class="footer">
            <p>Sistem Pakar dengan Forward Chaining & Certainty Factor</p>
        </div>
    </div>

    <!-- Add Modal -->
    <div id="addModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Tambah Penyakit Baru</h3>
                <span class="close" onclick="document.getElementById('addModal').style.display='none'">&times;</span>
            </div>
            <form method="post">
                <div class="form-group">
                    <label for="id">ID Penyakit</label>
                    <input type="text" id="id" name="id" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="name">Nama Penyakit</label>
                    <input type="text" id="name" name="name" class="form-control" required>
                </div>
                <div class="form-group">
                    <button type="submit" name="add_disease" class="btn-primary">Simpan</button>
                    <button type="button" class="btn-secondary" onclick="document.getElementById('addModal').style.display='none'">Batal</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Edit Penyakit</h3>
                <span class="close" onclick="document.getElementById('editModal').style.display='none'">&times;</span>
            </div>
            <form method="post">
                <div class="form-group">
                    <label for="edit_id">ID Penyakit</label>
                    <input type="text" id="edit_id" name="id" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="edit_name">Nama Penyakit</label>
                    <input type="text" id="edit_name" name="name" class="form-control" required>
                </div>
                <input type="hidden" id="original_id" name="original_id">
                <div class="form-group">
                    <button type="submit" name="edit_disease" class="btn-primary">Simpan Perubahan</button>
                    <button type="button" class="btn-secondary" onclick="document.getElementById('editModal').style.display='none'">Batal</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function editDisease(id, name) {
            document.getElementById('edit_id').value = id;
            document.getElementById('edit_name').value = name;
            document.getElementById('original_id').value = id;
            document.getElementById('editModal').style.display = 'block';
        }
        
        // Close modal when clicking outside of it
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.style.display = 'none';
            }
        }
    </script>
</body>
</html>