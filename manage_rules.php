<?php
require_once '../config.php';
require_once '../auth.php';

// Cek apakah user sudah login dan merupakan admin
requireAdmin();

// Mengambil data gejala
function getSymptoms($conn) {
    $query = "SELECT * FROM symptoms ORDER BY id";
    $result = $conn->query($query);
    $symptoms = [];
    
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $symptoms[] = $row;
        }
    }
    
    return $symptoms;
}

// Mengambil data penyakit
function getDiseases($conn) {
    $query = "SELECT * FROM diseases ORDER BY id";
    $result = $conn->query($query);
    $diseases = [];
    
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $diseases[] = $row;
        }
    }
    
    return $diseases;
}

// Proses tambah aturan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_rule'])) {
    $disease_id = $_POST['disease_id'];
    $symptoms_ids = isset($_POST['symptoms_ids']) ? $_POST['symptoms_ids'] : [];
    $cf = $_POST['cf'];
    
    if (!empty($disease_id) && !empty($symptoms_ids) && !empty($cf)) {
        $symptoms_str = implode(',', $symptoms_ids);
        
        $query = "INSERT INTO rules (disease_id, symptoms_ids, cf) VALUES (?, ?, ?)";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("ssd", $disease_id, $symptoms_str, $cf);
        
        if ($stmt->execute()) {
            $success = "Aturan berhasil ditambahkan!";
        } else {
            $error = "Gagal menambahkan aturan: " . $conn->error;
        }
        
        $stmt->close();
    } else {
        $error = "Penyakit, gejala, dan CF harus diisi!";
    }
}

// Proses edit aturan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_rule'])) {
    $id = $_POST['id'];
    $disease_id = $_POST['disease_id'];
    $symptoms_ids = isset($_POST['symptoms_ids']) ? $_POST['symptoms_ids'] : [];
    $cf = $_POST['cf'];
    
    if (!empty($id) && !empty($disease_id) && !empty($symptoms_ids) && !empty($cf)) {
        $symptoms_str = implode(',', $symptoms_ids);
        
        $query = "UPDATE rules SET disease_id = ?, symptoms_ids = ?, cf = ? WHERE id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("ssdi", $disease_id, $symptoms_str, $cf, $id);
        
        if ($stmt->execute()) {
            $success = "Aturan berhasil diperbarui!";
        } else {
            $error = "Gagal memperbarui aturan: " . $conn->error;
        }
        
        $stmt->close();
    } else {
        $error = "ID, penyakit, gejala, dan CF harus diisi!";
    }
}

// Proses hapus aturan
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    
    $query = "DELETE FROM rules WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        $success = "Aturan berhasil dihapus!";
    } else {
        $error = "Gagal menghapus aturan: " . $conn->error;
    }
    
    $stmt->close();
}

// Mengambil data aturan
 $query = "SELECT r.*, d.name as disease_name 
          FROM rules r
          JOIN diseases d ON r.disease_id = d.id
          ORDER BY r.id";
 $result = $conn->query($query);
 $rules = [];
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $rules[] = $row;
    }
}

 $symptoms = getSymptoms($conn);
 $diseases = getDiseases($conn);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Aturan - Sistem Pakar Penyakit Padi</title>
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
            margin: 5% auto;
            padding: 20px;
            border-radius: 8px;
            width: 600px;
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
        
        .checkbox-group {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 10px;
            margin-top: 5px;
        }
        
        .checkbox-item {
            display: flex;
            align-items: center;
            gap: 8px;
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
        
        .cf-input {
            width: 100px;
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <div style="font-size: 40px; color: #16a34a;">🌱</div>
            <div>
                <h1>Kelola Aturan - Sistem Pakar Penyakit Padi</h1>
                <p>Tambah, edit, atau hapus aturan sistem pakar</p>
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
                    <li><a href="manage_diseases.php">Kelola Penyakit</a></li>
                    <li><a href="manage_rules.php" class="active">Kelola Aturan</a></li>
                    <li><a href="manage_users.php">Kelola Pengguna</a></li>
                </ul>
            </div>

            <!-- Main Content -->
            <div class="main-content">
                <div class="content-header">
                    <h2>Data Aturan</h2>
                    <button class="btn-primary" onclick="document.getElementById('addModal').style.display='block'">+ Tambah Aturan</button>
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
                                    <th>Penyakit</th>
                                    <th>Gejala</th>
                                    <th>CF</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($rules)): ?>
                                    <?php foreach ($rules as $rule): ?>
                                        <tr>
                                            <td><?= $rule['id'] ?></td>
                                            <td><?= $rule['disease_name'] ?></td>
                                            <td>
                                                <?php 
                                                    $symptom_ids = explode(',', $rule['symptoms_ids']);
                                                    $symptom_names = [];
                                                    foreach ($symptom_ids as $id) {
                                                        foreach ($symptoms as $symptom) {
                                                            if ($symptom['id'] === $id) {
                                                                $symptom_names[] = $symptom['name'];
                                                                break;
                                                            }
                                                        }
                                                    }
                                                    echo implode(', ', $symptom_names);
                                                ?>
                                            </td>
                                            <td><?= $rule['cf'] ?></td>
                                            <td>
                                                <div class="action-buttons">
                                                    <button class="btn-primary btn-sm" onclick="editRule(<?= $rule['id'] ?>, '<?= $rule['disease_id'] ?>', '<?= $rule['symptoms_ids'] ?>', <?= $rule['cf'] ?>)">Edit</button>
                                                    <a href="?delete=<?= $rule['id'] ?>" class="btn-danger btn-sm" onclick="return confirm('Apakah Anda yakin ingin menghapus aturan ini?')">Hapus</a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="5">Belum ada data aturan</td>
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
                <h3>Tambah Aturan Baru</h3>
                <span class="close" onclick="document.getElementById('addModal').style.display='none'">&times;</span>
            </div>
            <form method="post">
                <div class="form-group">
                    <label for="disease_id">Penyakit</label>
                    <select id="disease_id" name="disease_id" class="form-control" required>
                        <option value="">-- Pilih Penyakit --</option>
                        <?php foreach ($diseases as $disease): ?>
                            <option value="<?= $disease['id'] ?>"><?= $disease['name'] ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Gejala (pilih minimal satu)</label>
                    <div class="checkbox-group">
                        <?php foreach ($symptoms as $symptom): ?>
                            <div class="checkbox-item">
                                <input type="checkbox" id="symptom_<?= $symptom['id'] ?>" name="symptoms_ids[]" value="<?= $symptom['id'] ?>">
                                <label for="symptom_<?= $symptom['id'] ?>"><?= $symptom['name'] ?></label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="form-group">
                    <label for="cf">Certainty Factor (0-1)</label>
                    <input type="number" id="cf" name="cf" class="form-control cf-input" min="0" max="1" step="0.01" required>
                </div>
                <div class="form-group">
                    <button type="submit" name="add_rule" class="btn-primary">Simpan</button>
                    <button type="button" class="btn-secondary" onclick="document.getElementById('addModal').style.display='none'">Batal</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Edit Aturan</h3>
                <span class="close" onclick="document.getElementById('editModal').style.display='none'">&times;</span>
            </div>
            <form method="post">
                <input type="hidden" id="edit_id" name="id">
                <div class="form-group">
                    <label for="edit_disease_id">Penyakit</label>
                    <select id="edit_disease_id" name="disease_id" class="form-control" required>
                        <option value="">-- Pilih Penyakit --</option>
                        <?php foreach ($diseases as $disease): ?>
                            <option value="<?= $disease['id'] ?>"><?= $disease['name'] ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Gejala (pilih minimal satu)</label>
                    <div class="checkbox-group" id="edit_symptoms_container">
                        <?php foreach ($symptoms as $symptom): ?>
                            <div class="checkbox-item">
                                <input type="checkbox" id="edit_symptom_<?= $symptom['id'] ?>" name="symptoms_ids[]" value="<?= $symptom['id'] ?>">
                                <label for="edit_symptom_<?= $symptom['id'] ?>"><?= $symptom['name'] ?></label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="form-group">
                    <label for="edit_cf">Certainty Factor (0-1)</label>
                    <input type="number" id="edit_cf" name="cf" class="form-control cf-input" min="0" max="1" step="0.01" required>
                </div>
                <div class="form-group">
                    <button type="submit" name="edit_rule" class="btn-primary">Simpan Perubahan</button>
                    <button type="button" class="btn-secondary" onclick="document.getElementById('editModal').style.display='none'">Batal</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function editRule(id, diseaseId, symptomsIds, cf) {
            document.getElementById('edit_id').value = id;
            document.getElementById('edit_disease_id').value = diseaseId;
            document.getElementById('edit_cf').value = cf;
            
            // Uncheck all symptoms first
            const checkboxes = document.querySelectorAll('#edit_symptoms_container input[type="checkbox"]');
            checkboxes.forEach(checkbox => checkbox.checked = false);
            
            // Check the selected symptoms
            const symptomIdsArray = symptomsIds.split(',');
            symptomIdsArray.forEach(symptomId => {
                const checkbox = document.getElementById(`edit_symptom_${symptomId}`);
                if (checkbox) {
                    checkbox.checked = true;
                }
            });
            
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