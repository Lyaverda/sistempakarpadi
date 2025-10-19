<?php
require_once '../config.php';
require_once '../auth.php';

// Cek apakah user sudah login dan merupakan admin
requireAdmin();

// Statistik dashboard
function getStatistics($conn) {
    $stats = [];
    
    // Total users
    $query = "SELECT COUNT(*) as total FROM users";
    $result = $conn->query($query);
    $stats['total_users'] = $result->fetch_assoc()['total'];
    
    // Total diagnosa
    $query = "SELECT COUNT(*) as total FROM diagnosis_results";
    $result = $conn->query($query);
    $stats['total_diagnoses'] = $result->fetch_assoc()['total'];
    
    // Total gejala
    $query = "SELECT COUNT(*) as total FROM symptoms";
    $result = $conn->query($query);
    $stats['total_symptoms'] = $result->fetch_assoc()['total'];
    
    // Total penyakit
    $query = "SELECT COUNT(*) as total FROM diseases";
    $result = $conn->query($query);
    $stats['total_diseases'] = $result->fetch_assoc()['total'];
    
    // Total aturan
    $query = "SELECT COUNT(*) as total FROM rules";
    $result = $conn->query($query);
    $stats['total_rules'] = $result->fetch_assoc()['total'];
    
    return $stats;
}

 $stats = getStatistics($conn);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Sistem Pakar Penyakit Padi</title>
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
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            padding: 20px;
            text-align: center;
        }
        
        .stat-value {
            font-size: 36px;
            font-weight: bold;
            color: #16a34a;
            margin: 10px 0;
        }
        
        .stat-label {
            color: #6b7280;
            font-size: 14px;
        }
        
        .content-card {
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            padding: 20px;
            margin-bottom: 20px;
        }
        
        .content-card h3 {
            margin-top: 0;
            color: #1f2937;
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
        
        .btn-sm {
            padding: 4px 8px;
            font-size: 12px;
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
                <h1>Admin Panel - Sistem Pakar Penyakit Padi</h1>
                <p>Kelola data gejala, penyakit, dan aturan sistem pakar</p>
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
                    <li><a href="dashboard.php" class="active">Dashboard</a></li>
                    <li><a href="manage_symptoms.php">Kelola Gejala</a></li>
                    <li><a href="manage_diseases.php">Kelola Penyakit</a></li>
                    <li><a href="manage_rules.php">Kelola Aturan</a></li>
                    <li><a href="manage_users.php">Kelola Pengguna</a></li>
                </ul>
            </div>

            <!-- Main Content -->
            <div class="main-content">
                <h2>Dashboard</h2>
                
                <!-- Statistics Cards -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-label">Total Pengguna</div>
                        <div class="stat-value"><?= $stats['total_users'] ?></div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-label">Total Diagnosa</div>
                        <div class="stat-value"><?= $stats['total_diagnoses'] ?></div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-label">Total Gejala</div>
                        <div class="stat-value"><?= $stats['total_symptoms'] ?></div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-label">Total Penyakit</div>
                        <div class="stat-value"><?= $stats['total_diseases'] ?></div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-label">Total Aturan</div>
                        <div class="stat-value"><?= $stats['total_rules'] ?></div>
                    </div>
                </div>

                <!-- Recent Diagnoses -->
                <div class="content-card">
                    <h3>Diagnosa Terbaru</h3>
                    <div class="table-container">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Tanggal</th>
                                    <th>User</th>
                                    <th>Gejala</th>
                                    <th>Penyakit</th>
                                    <th>CF</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $query = "SELECT dr.*, d.name as disease_name, u.username 
                                          FROM diagnosis_results dr
                                          JOIN diseases d ON dr.disease_id = d.id
                                          JOIN users u ON dr.user_id = u.id
                                          ORDER BY dr.diagnosis_date DESC
                                          LIMIT 5";
                                $result = $conn->query($query);
                                
                                if ($result->num_rows > 0) {
                                    while ($row = $result->fetch_assoc()) {
                                        echo "<tr>";
                                        echo "<td>" . date('d/m/Y H:i', strtotime($row['diagnosis_date'])) . "</td>";
                                        echo "<td>" . $row['username'] . "</td>";
                                        echo "<td>" . substr($row['symptoms_ids'], 0, 30) . "...</td>";
                                        echo "<td>" . $row['disease_name'] . "</td>";
                                        echo "<td>" . number_format($row['cf_value'] * 100, 0) . "%</td>";
                                        echo "</tr>";
                                    }
                                } else {
                                    echo "<tr><td colspan='5'>Belum ada data diagnosa</td></tr>";
                                }
                                ?>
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
</body>
</html>