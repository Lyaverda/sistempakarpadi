<?php
require_once 'config.php';
require_once 'auth.php';

if (isLoggedIn()) {

    // Ambil data dari database
    function getSymptoms($conn) {
        $query = "SELECT * FROM symptoms ORDER BY CAST(SUBSTRING(id, 2) AS UNSIGNED)";
        $result = $conn->query($query);
        $symptoms = [];
        if ($result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $symptoms[$row['id']] = $row['name'];
            }
        }
        return $symptoms;
    }

    function getDiseases($conn) {
        $query = "SELECT * FROM diseases ORDER BY id";
        $result = $conn->query($query);
        $diseases = [];
        while ($row = $result->fetch_assoc()) {
            $diseases[$row['id']] = $row['name'];
        }
        return $diseases;
    }

    function getRules($conn) {
        $query = "SELECT * FROM rules ORDER BY id";
        $result = $conn->query($query);
        $rules = [];
        while ($row = $result->fetch_assoc()) {
            $rules[] = [
                'if' => explode(',', $row['symptoms_ids']),
                'then' => $row['disease_id'],
                'cf' => $row['cf']
            ];
        }
        return $rules;
    }

    function forwardChaining($knownSymptoms, $rules) {
        $diseaseCF = [];
        foreach ($rules as $rule) {
            if (array_intersect($rule['if'], $knownSymptoms) == $rule['if']) {
                $disease = $rule['then'];
                $cfRule = $rule['cf'];
                if (isset($diseaseCF[$disease])) {
                    $oldCF = $diseaseCF[$disease];
                    $diseaseCF[$disease] = $oldCF + $cfRule * (1 - $oldCF);
                } else {
                    $diseaseCF[$disease] = $cfRule;
                }
            }
        }
        return $diseaseCF;
    }

    function saveDiagnosisResult($conn, $userId, $symptoms, $diseaseId, $cfValue) {
        $symptoms_str = implode(',', $symptoms);
        $date = date('Y-m-d H:i:s');
        $query = "INSERT INTO diagnosis_results (diagnosis_date, symptoms_ids, disease_id, cf_value, user_id)
                  VALUES (?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("sssdi", $date, $symptoms_str, $diseaseId, $cfValue, $userId);
        $stmt->execute();
        $stmt->close();
    }

    $symptoms = getSymptoms($conn);
    $diseases = getDiseases($conn);
    $rules = getRules($conn);
    $selectedSymptoms = isset($_POST['selectedSymptoms']) ? explode(',', $_POST['selectedSymptoms']) : [];
    $result = null;
    $usedRules = [];

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['diagnose'])) {
        if (empty($selectedSymptoms)) {
            $error = "Pilih minimal satu gejala!";
        } else {
            $forwardResult = forwardChaining($selectedSymptoms, $rules);
            $sortedResults = [];
            foreach ($forwardResult as $diseaseId => $cf) {
                if ($cf >= 0.2) {
                    $sortedResults[] = [
                        'disease' => $diseases[$diseaseId],
                        'cf' => $cf,
                        'id' => $diseaseId
                    ];
                }
            }
            usort($sortedResults, fn($a, $b) => $b['cf'] <=> $a['cf']);
            if (!empty($sortedResults)) {
                foreach ($sortedResults as $item) {
                    saveDiagnosisResult($conn, $_SESSION['user_id'], $selectedSymptoms, $item['id'], $item['cf']);
                }
            }
            $result = $sortedResults;

            // Ambil rules yang digunakan
            $usedRules = [];
            foreach ($rules as $rule) {
                if (array_intersect($rule['if'], $selectedSymptoms) == $rule['if']) {
                    $symptomNames = [];
                    foreach ($rule['if'] as $symptom_id) {
                        $query = $conn->query("SELECT name FROM symptoms WHERE id='$symptom_id'");
                        if ($row = $query->fetch_assoc()) {
                            $symptomNames[] = $row['name'];
                        }
                    }
                    $usedRules[] = [
                        'conditions' => $symptomNames,
                        'conclusion' => $diseases[$rule['then']],
                        'cf' => $rule['cf']
                    ];
                }
            }
        }
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset'])) {
        $selectedSymptoms = [];
        $result = null;
    }
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Sistem Pakar Diagnosa Penyakit Padi</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .menu-btn {
            text-decoration: none;
            padding: 6px 12px;
            border-radius: 6px;
            background-color: #9ca3af;
            color: white;
            margin-left: 5px;
            transition: background-color 0.2s;
        }

        .menu-btn:hover {
            background-color: #6b7280;
        }

        .menu-btn.active {
            background-color: #16a34a;
        }

        .logout-btn:hover {
            background-color: #dc2626;
        }

        /* Styling untuk hasil diagnosa */
        .diagnosis-result-card {
            border: 2px solid #f87171;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 15px;
            background-color: #fef2f2;
        }

        .diagnosis-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }

        .disease-name {
            font-size: 24px;
            font-weight: bold;
            color: #1f2937;
        }

        .certainty-badge {
            background-color: #ef4444;
            color: white;
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: bold;
        }

        .cf-info {
            display: flex;
            gap: 30px;
            margin-top: 15px;
        }

        .cf-circular {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 10px;
        }

        .circular-progress {
            width: 140px;
            height: 140px;
            border-radius: 50%;
            background: conic-gradient(#f97316 var(--percentage), #e5e7eb var(--percentage));
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }

        .circular-progress-inner {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            background-color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-direction: column;
            text-align: center;
        }

        .circular-percentage {
            font-size: 32px;
            font-weight: bold;
            color: #1f2937;
        }

        .circular-text {
            font-size: 12px;
            color: #6b7280;
        }

        .cf-bar-container {
            flex: 1;
            height: 20px;
            background-color: #e5e7eb;
            border-radius: 10px;
            overflow: hidden;
            margin-top: 5px;
        }

        .cf-bar {
            height: 100%;
            background: linear-gradient(90deg, #f97316, #facc15);
            transition: width 0.3s ease;
        }

        .cf-value {
            font-size: 14px;
            color: #6b7280;
            margin-top: 5px;
        }

        /* Rules section */
        .rules-section {
            margin-top: 25px;
            padding-top: 25px;
            border-top: 1px solid #e5e7eb;
        }

        .rules-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }

        .rules-title {
            font-size: 20px;
            font-weight: bold;
            color: #1f2937;
        }

        .rules-show-btn {
            background-color: #16a34a;
            color: white;
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: bold;
            cursor: pointer;
            border: none;
            transition: background-color 0.2s;
        }

        .rules-show-btn:hover {
            background-color: #15803d;
        }

        .rule-item {
            background-color: #dbeafe;
            border-left: 4px solid #3b82f6;
            padding: 15px;
            margin-bottom: 12px;
            border-radius: 8px;
            font-size: 14px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .rule-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background-color: #3b82f6;
            color: white;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            font-size: 14px;
            font-weight: bold;
            margin-right: 15px;
            flex-shrink: 0;
        }

        .rule-content {
            flex: 1;
        }

        .rule-text {
            color: #1e40af;
            line-height: 1.6;
        }

        .rule-if {
            font-weight: 600;
            color: #1e40af;
        }

        .rule-then {
            font-weight: 600;
            color: #1e40af;
        }

        .rule-check {
            color: #16a34a;
            font-size: 24px;
            margin-left: 15px;
        }

        .result-container h2 {
            color: #1f2937;
            margin-bottom: 20px;
            font-size: 28px;
        }
    </style>
</head>

<body>
<div class="container">
    <div class="header">
        <div style="font-size:40px;color:#16a34a;">🌱</div>
        <div>
            <h1>Sistem Pakar Diagnosa Penyakit Padi</h1>
            <p>Menggunakan <b>Forward Chaining</b> & <b>Certainty Factor</b></p>
        </div>
    </div>

    <div class="card">
        <div class="user-info">
            <div>Selamat datang, <b><?= $_SESSION['full_name']; ?></b> (<?= ucfirst($_SESSION['user_role']); ?>)</div>
            <div class="user-actions">
                <?php 
                    $currentPage = basename($_SERVER['PHP_SELF']); 
                ?>

                <a href="history.php" 
                   class="menu-btn <?= ($currentPage == 'history.php') ? 'active' : '' ?>">Riwayat Diagnosa</a>

                <?php if (hasRole('admin')): ?>
                    <a href="admin/dashboard.php" 
                       class="menu-btn <?= (strpos($_SERVER['REQUEST_URI'], 'admin/dashboard.php') !== false) ? 'active' : '' ?>">Admin Panel</a>
                <?php endif; ?>

                <a href="auth.php?logout=1" class="menu-btn logout-btn">Logout</a>
            </div>
        </div>
    </div>

    <div class="card">
        <h2>Pilih Gejala</h2>
        <form method="post" id="formGejala">
            <input type="hidden" name="selectedSymptoms" id="selectedSymptoms" value="<?= implode(',', $selectedSymptoms); ?>">
            <div class="symptoms-grid">
                <?php foreach ($symptoms as $code => $name): ?>
                    <div class="symptom-item <?= in_array($code, $selectedSymptoms) ? 'selected' : ''; ?>" 
                         data-code="<?= $code; ?>">
                        <span class="symptom-code"><?= $code; ?></span> - <?= $name; ?>
                    </div>
                <?php endforeach; ?>
            </div>
            <br>
            <button type="submit" name="diagnose" class="btn btn-primary">Diagnosa</button>
            <button type="submit" name="reset" class="btn btn-secondary">Reset</button>
        </form>
    </div>

    <?php if (isset($error)): ?>
    <div class="card"><p style="color:red;"><?= $error; ?></p></div>
<?php elseif ($result): ?>
    <div class="card result-container">
        <h2>Hasil Diagnosa</h2>
        <?php foreach ($result as $r): 
            $cfPercent = $r['cf'] * 100;
        ?>
            <div class="diagnosis-result-card">
                <div class="diagnosis-header">
                    <div class="disease-name"><?= $r['disease']; ?></div>
                    <div class="certainty-badge">
                        <?php 
                            if ($cfPercent >= 85) {
                                echo "Sangat Yakin";
                            } elseif ($cfPercent >= 70) {
                                echo "Paling Mungkin";
                            } elseif ($cfPercent >= 50) {
                                echo "Cukup Yakin";
                            } else {
                                echo "Kurang Yakin";
                            }
                        ?>
                    </div>
                </div>

                <div class="cf-info">
                    <div style="flex: 1;">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                            <strong style="color: #1f2937;">Certainty Factor</strong>
                            <span style="font-size: 18px; font-weight: bold; color: #1f2937;"><?= number_format($cfPercent, 0); ?>%</span>
                        </div>
                        <div style="width: 100%; background-color: #e5e7eb; height: 12px; border-radius: 6px; overflow: hidden;">
                            <div style="width: <?= $cfPercent; ?>%; background-color: #f97316; height: 12px; border-radius: 6px; transition: width 0.3s ease;"></div>
                        </div>
                        <div style="margin-top: 8px; font-size: 13px; color: #6b7280;">
                            CF Value: <?= number_format($r['cf'], 4); ?>
                        </div>
                    </div>
                </div>

                <?php if (!empty($usedRules)): ?>
                <div class="rules-section">
                    <div class="rules-header">
                        <div class="rules-title">Proses Forward Chaining</div>
                        <button class="rules-show-btn" onclick="toggleRules(this)">Sembunyikan</button>
                    </div>
                    <div class="rules-content" id="rulesContent">
                        <?php foreach ($usedRules as $idx => $rule): ?>
                            <div class="rule-item">
                                <span class="rule-badge">R<?= $idx + 1; ?></span>
                                <div class="rule-content">
                                    <div class="rule-text">
                                        <span class="rule-if">IF</span> <?= implode(' AND ', $rule['conditions']); ?>
                                        <br>
                                        <span class="rule-then">THEN</span> <?= $rule['conclusion']; ?>
                                        <br>
                                        <small style="color: #666;">CF = <?= number_format($rule['cf'] * 100, 1); ?>%</small>
                                    </div>
                                </div>
                                <span class="rule-check">✓</span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>


    </div>
<?php endif; ?>

    <div class="footer">
        <p>Sistem Pakar dengan Forward Chaining & Certainty Factor</p>
    </div>
</div>

<script>
document.querySelectorAll('.symptom-item').forEach(item => {
    item.addEventListener('click', () => {
        item.classList.toggle('selected');
        const code = item.dataset.code;
        const input = document.getElementById('selectedSymptoms');
        let selected = input.value ? input.value.split(',') : [];
        if (item.classList.contains('selected')) {
            selected.push(code);
        } else {
            selected = selected.filter(c => c !== code);
        }
        input.value = selected.join(',');
    });
});

function toggleRules(btn) {
    const content = document.getElementById('rulesContent');
    if (content.style.display === 'none') {
        content.style.display = 'block';
        btn.textContent = 'Sembunyikan';
    } else {
        content.style.display = 'none';
        btn.textContent = 'Tampilkan';
    }
}
</script>
</body>
</html>
<?php
} else {
    header("Location: login.php");
    exit;
}
?>