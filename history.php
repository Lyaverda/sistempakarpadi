<?php
require_once 'config.php';
require_once 'auth.php';

// Cek apakah user sudah login
requireLogin();

// Hapus riwayat diagnosa
if (isset($_POST['delete'])) {
    $id = $_POST['delete_id'];

    // Jika admin: bisa hapus semua
    // Jika user biasa: hanya boleh hapus miliknya sendiri
    if (hasRole('admin')) {
        $conn->query("DELETE FROM diagnosis_results WHERE id = '$id'");
    } else {
        $userId = $_SESSION['user_id'];
        $conn->query("DELETE FROM diagnosis_results WHERE id = '$id' AND user_id = '$userId'");
    }

    echo "<script>alert('Riwayat berhasil dihapus'); window.location='history.php';</script>";
}


// Hapus semua riwayat (admin saja)
if (isset($_POST['delete_all']) && hasRole('admin')) {
    $conn->query("DELETE FROM diagnosis_results");
    echo "<script>alert('Semua riwayat berhasil dihapus'); window.location='history.php';</script>";
}

// Mengambil riwayat diagnosa dari database
function getDiagnosisHistory($conn, $userId, $isAdmin) {
    if ($isAdmin) {
        // Admin bisa melihat semua riwayat
        $query = "SELECT dr.*, d.name as disease_name, u.username, u.full_name 
                  FROM diagnosis_results dr
                  JOIN diseases d ON dr.disease_id = d.id
                  JOIN users u ON dr.user_id = u.id
                  ORDER BY dr.diagnosis_date DESC";
    } else {
        // User hanya bisa melihat riwayatnya sendiri
        $query = "SELECT dr.*, d.name as disease_name 
                  FROM diagnosis_results dr
                  JOIN diseases d ON dr.disease_id = d.id
                  WHERE dr.user_id = ?
                  ORDER BY dr.diagnosis_date DESC";
    }
    
    if (!$isAdmin) {
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $result = $stmt->get_result();
    } else {
        $result = $conn->query($query);
    }
    
    $history = [];
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $history[] = $row;
        }
    }
    
    if (!$isAdmin) {
        $stmt->close();
    }
    
    return $history;
}

// Mengambil nama gejala berdasarkan ID
function getSymptomNames($conn, $symptomIds) {
    if (empty($symptomIds)) return [];
    
    $ids = explode(',', $symptomIds);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $types = str_repeat('s', count($ids));
    
    $query = "SELECT id, name FROM symptoms WHERE id IN ($placeholders)";
    $stmt = $conn->prepare($query);
    $stmt->bind_param($types, ...$ids);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $symptoms = [];
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $symptoms[$row['id']] = $row['name'];
        }
    }
    
    $stmt->close();
    return $symptoms;
}

 $isAdmin = hasRole('admin');
 $history = getDiagnosisHistory($conn, $_SESSION['user_id'], $isAdmin);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Diagnosa - Sistem Pakar Penyakit Padi</title>
    <link rel="stylesheet" href="style.css">
    <style>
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
        
        .btn-small {
            padding: 6px 12px;
            font-size: 14px;
            border-radius: 4px;
        }
        
        .history-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        
        .history-table th, .history-table td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
        }
        
        .history-table th {
            background-color: #f9fafb;
            font-weight: bold;
            color: #374151;
        }
        
        .history-table tr:hover {
            background-color: #f9fafb;
        }
        
        .cf-badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            font-weight: bold;
            color: white;
        }
        
        .cf-high {
            background-color: #ef4444;
        }
        
        .cf-medium {
            background-color: #f59e0b;
        }
        
        .cf-low {
            background-color: #10b981;
        }
        
        .symptoms-list {
            max-width: 300px;
        }
        
        .nav-link {
            display: inline-block;
            margin-right: 15px;
            padding: 8px 16px;
            background-color: #f3f4f6;
            border-radius: 6px;
            text-decoration: none;
            color: #374151;
            font-weight: 500;
        }
        
        .nav-link:hover {
            background-color: #e5e7eb;
        }
        
        .nav-link.active {
            background-color: #16a34a;
            color: white;
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <div style="font-size: 40px; color: #16a34a;">🌱</div>
            <div>
                <h1>Riwayat Diagnosa Penyakit Padi</h1>
                <p>Histori hasil diagnosa penyakit padi menggunakan sistem pakar</p>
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
                    <a href="index.php" class="btn btn-secondary btn-small">Diagnosa</a>
                    <?php if ($isAdmin): ?>
                        <a href="admin/dashboard.php" class="btn btn-primary btn-small">Admin Panel</a>
                    <?php endif; ?>
                    <a href="?logout=1" class="btn btn-secondary btn-small">Logout</a>
                </div>
            </div>
        </div>

        <!-- Navigasi -->
        <div class="card" style="padding: 15px 30px; margin-bottom: 20px; display: flex; gap: 10px; align-items: center;">
         <?php if ($isAdmin && !empty($history)): ?>
            <form method="POST" action="history.php" 
              onsubmit="return confirm('Yakin ingin menghapus semua riwayat?');" 
              style="margin: 0;">
            <button type="submit" name="delete_all" 
                    style="background-color:#b91c1c; color:white; border:none; padding:8px 16px; border-radius:6px; cursor:pointer;">
                🗑️ Hapus Semua Riwayat
            </button>
            </form>
        <?php endif; ?>
         <a href="history.php" class="nav-link active">Riwayat</a>
    </div>

        <!-- Riwayat Diagnosa -->
        <div class="card">
            <h2>Riwayat Diagnosa</h2>
            
            <?php if (empty($history)): ?>
                <div class="alert">
                    <div style="font-size: 24px;">📋</div>
                    <p>Belum ada riwayat diagnosa.</p>
                </div>
            <?php else: ?>
                <table class="history-table">
                    <thead>
                        <tr>
                            <th>Tanggal & Waktu</th>
                            <?php if ($isAdmin): ?>
                                <th>User</th>
                            <?php endif; ?>
                            <th>Gejala</th>
                            <th>Penyakit</th>
                            <th>Nilai CF</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($history as $item): ?>
                            <?php 
                                $symptomNames = getSymptomNames($conn, $item['symptoms_ids']);
                                $cfClass = $item['cf_value'] >= 0.8 ? 'cf-high' : 
                                          ($item['cf_value'] >= 0.5 ? 'cf-medium' : 'cf-low');
                            ?>
                            <tr>
                               <td><?= date('d/m/Y H:i', strtotime($item['diagnosis_date'] . ' +7 hours')) ?> WIB</td>
                                <?php if ($isAdmin): ?>
                                    <td><?= $item['full_name'] ?> (<?= $item['username'] ?>)</td>
                                <?php endif; ?>
                                <td class="symptoms-list">
                                    <?php 
                                        $symptomsList = [];
                                        foreach (explode(',', $item['symptoms_ids']) as $id) {
                                            if (isset($symptomNames[$id])) {
                                                $symptomsList[] = $id . ': ' . $symptomNames[$id];
                                            }
                                        }
                                        echo implode('<br>', $symptomsList);
                                    ?>
                                </td>
                                <td><?= $item['disease_name'] ?></td>
                                <td>
                                    <span class="cf-badge <?= $cfClass ?>">
                                        <?= number_format($item['cf_value'] * 100, 0) ?>%
                                    </span>
                                </td>

                                <td>
                                    <form method="POST" action="history.php" onsubmit="return confirm('Yakin ingin menghapus riwayat ini?');">
                                        <input type="hidden" name="delete_id" value="<?= $item['id']; ?>">
                                        <button type="submit" name="delete" style="background-color:#ef4444; color:white; border:none; padding:5px 10px; border-radius:4px; cursor:pointer;">
                                            Hapus
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

        <!-- Footer -->
        <div class="footer">
            <p>Sistem Pakar dengan Forward Chaining & Certainty Factor</p>
        </div>
    </div>
</body>
</html>