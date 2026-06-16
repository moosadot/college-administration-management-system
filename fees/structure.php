<?php
ob_start();
session_start();

if (!isset($_SESSION['admin'])) {
    header("Location: ../index.php");
    exit;
}

include '../db.php';

// ── Global Course Filter Logic ──
$selected_course = 'All';
if (isset($_GET['course'])) {
    $selected_course = $_GET['course'];
    if ($selected_course === 'All') {
        unset($_SESSION['active_course']);
    } else {
        $_SESSION['active_course'] = $selected_course;
    }
} elseif (isset($_SESSION['active_course'])) {
    $selected_course = $_SESSION['active_course'];
}

$cond = ($selected_course !== 'All') ? "WHERE course = '" . mysqli_real_escape_string($conn, $selected_course) . "'" : "";

$msg = '';

// Handle Add/Edit Fee Type
if (isset($_POST['save_fee'])) {
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    $fee_name = mysqli_real_escape_string($conn, $_POST['fee_name']);
    $amount = (float)$_POST['amount'];
    $course = mysqli_real_escape_string($conn, $_POST['course']);
    $semester = (int)$_POST['semester'];

    if ($id > 0) {
        $q = "UPDATE fee_types SET fee_name='$fee_name', amount=$amount, course='$course', semester=$semester WHERE id=$id";
    } else {
        $q = "INSERT INTO fee_types (fee_name, amount, course, semester) VALUES ('$fee_name', $amount, '$course', $semester)";
    }

    if (mysqli_query($conn, $q)) {
        $msg = "Fee structure saved successfully.";
    } else {
        $msg = "Error: " . mysqli_error($conn);
    }
}

// Handle Delete
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    mysqli_query($conn, "DELETE FROM fee_types WHERE id=$id");
    header("Location: structure.php");
    exit;
}

$fee_types_res = mysqli_query($conn, "SELECT * FROM fee_types $cond ORDER BY course, semester, fee_name");
$fee_types_data = [];
if ($fee_types_res) {
    while($row = mysqli_fetch_assoc($fee_types_res)) {
        $fee_types_data[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fee Structure – Nova Crest</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <style>
        *, *::before, *::after { margin: 0; padding: 0; box-sizing: border-box; }

        :root {
            --sidebar-w:    260px;
            --text-main:    #ffffff;
            --text-muted:   rgba(255, 255, 255, 0.65);
        }

        html, body {
            height: 100vh; 
            width: 100vw;
            font-family: 'Inter', sans-serif;
            color: var(--text-main);
            overflow: hidden; 
            margin: 0; 
            padding: 0;
            background: #0d0f12;
        }

        /* --- LIQUID BACKGROUND (Monochrome Grey Theme) --- */
        .liquid-bg { position: fixed; top: 0; left: 0; width: 100vw; height: 100vh; background: #0d0f12; z-index: 0; overflow: hidden; }
        .liquid-blob { position: absolute; border-radius: 50%; filter: blur(100px); opacity: 0.7; animation: liquidFlow 25s infinite alternate cubic-bezier(0.4, 0, 0.2, 1); }
        .blob-1 { width: 55vw; height: 55vw; background: #2f3542; top: -10vw; left: -10vw; }
        .blob-2 { width: 45vw; height: 45vw; background: #57606f; bottom: -10vw; right: -5vw; animation-delay: -5s; }
        .blob-3 { width: 45vw; height: 45vw; background: #1e222b; top: 40vh; left: 30vw; animation-delay: -10s; }

        @keyframes liquidFlow {
            0%   { transform: translate(0, 0) scale(1) rotate(0deg); }
            50%  { transform: translate(5vw, 10vh) scale(1.1) rotate(45deg); }
            100% { transform: translate(-5vw, -5vh) scale(0.9) rotate(90deg); }
        }

        .glass-app-container { position: relative; z-index: 2; width: 100vw; height: 100vh; display: flex; background: transparent; overflow: hidden; }

        /* SIDEBAR STYLING */
        .sidebar { width: var(--sidebar-w) !important; background: rgba(10, 10, 15, 0.2) !important; border-right: 1px solid rgba(255, 255, 255, 0.05) !important; backdrop-filter: blur(40px) saturate(120%) !important; -webkit-backdrop-filter: blur(40px) saturate(120%) !important; padding: 32px 24px !important; flex-shrink: 0; overflow-y: auto; display: flex !important; flex-direction: column !important; box-shadow: 5px 0 20px rgba(0,0,0,0.1) !important; }
        .sidebar::-webkit-scrollbar { display: none; }
        .sidebar-brand { border-bottom: none !important; margin-bottom: 8px !important; padding: 0 !important; display: flex !important; align-items: center !important; gap: 12px !important; }
        .sidebar .brand-text strong { font-size: 14px !important; letter-spacing: 0 !important; text-transform: none !important; color: #fff !important; font-family: 'Inter', sans-serif !important; }
        .sidebar .brand-text span { display: none !important; }
        .sidebar .brand-icon { width: 36px !important; height: 36px !important; flex-shrink:0 !important; display:flex !important; }
        .sidebar .brand-icon img { width: 100% !important; height: 100% !important; border-radius: 50% !important; border: none !important; box-shadow: none !important; filter: none !important; object-fit: contain !important; }
        .sidebar .nav-label { font-size: 11px !important; text-transform: uppercase !important; letter-spacing: 1.5px !important; color: rgba(255,255,255,0.4) !important; font-weight: 700 !important; padding: 16px 12px 8px !important; display: block !important; }
        .sidebar .nav-link { display: flex !important; align-items: center !important; padding: 12px 14px !important; font-size: 13px !important; color: rgba(255,255,255,0.7) !important; border-radius: 12px !important; gap: 12px !important; font-weight: 500 !important; margin-bottom: 4px !important; transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1) !important; text-decoration: none !important; }
        .sidebar .nav-link i { width: 18px !important; font-size: 14px !important; text-align: center !important; }
        .sidebar .nav-link.active { background: rgba(255,255,255,0.1) !important; color: #ffffff !important; border: 1px solid rgba(255,255,255,0.1) !important; box-shadow: inset 0 0 10px rgba(255,255,255,0.02) !important; }
        .sidebar .nav-link:hover { background: rgba(255,255,255,0.08) !important; color: #ffffff !important; }

        /* Main Content */
        .main-content { flex: 1; padding: 48px 56px; overflow-y: auto; display: flex; flex-direction: column; align-items: center; scrollbar-gutter: stable; overflow-x: hidden; }
        .main-content::-webkit-scrollbar { display: none; }
        
        .top-container { width: 100%; max-width: 1400px; }

        /* Header Section */
        .header-section { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 24px; }
        .header-info h1 { font-size: 32px; font-weight: 700; margin-bottom: 6px; letter-spacing: -0.5px; display: flex; align-items: center; }
        .header-info p { color: rgba(255,255,255,0.6); font-size: 14px; margin-left: 52px; }

        .back-btn { width: 44px; height: 44px; border-radius: 12px; background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.15); color: #fff; display: flex; align-items: center; justify-content: center; text-decoration: none; transition: 0.3s cubic-bezier(0.4, 0, 0.2, 1); backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px); font-size: 16px; margin-right: 12px; }
        .back-btn:hover { background: rgba(255,255,255,0.15); transform: translateX(-4px); box-shadow: 0 4px 12px rgba(0,0,0,0.15); border-color: rgba(255,255,255,0.3); color: #fff; }

        .msg-success { background:rgba(16,185,129,0.1); color:#10b981; padding:14px 20px; border-radius:16px; margin-bottom:24px; border:1px solid rgba(16,185,129,0.2); font-weight:600; font-size:14px; display:flex; align-items:center; gap:10px;}
        .msg-error { background:rgba(239,68,68,0.1); color:#ef4444; padding:14px 20px; border-radius:16px; margin-bottom:24px; border:1px solid rgba(239,68,68,0.2); font-weight:600; font-size:14px; display:flex; align-items:center; gap:10px;}

        /* Fee Nav */
        .fee-nav { display:flex; gap:12px; margin-bottom:32px; background:rgba(255,255,255,0.02); padding:6px; border-radius:20px; border:1px solid rgba(255,255,255,0.1); backdrop-filter:blur(20px); }
        .f-nav-link { flex: 1; text-align: center; color:rgba(255,255,255,0.5); text-decoration:none; font-size:14px; font-weight:600; padding:12px; border-radius:14px; transition:0.3s; border:1px solid transparent; }
        .f-nav-link:hover { color:#fff; }
        .f-nav-link.active { background:rgba(255,255,255,0.1); color:#fff; border:1px solid rgba(255,255,255,0.1); box-shadow:inset 0 0 10px rgba(255,255,255,0.02); }

        /* Panel */
        .panel { background: rgba(255, 255, 255, 0.02); backdrop-filter: blur(40px) saturate(120%); -webkit-backdrop-filter: blur(40px) saturate(120%); border-radius: 24px; padding: 32px; border: 1px solid rgba(255,255,255,0.08); border-top: 1px solid rgba(255,255,255,0.25); border-left: 1px solid rgba(255,255,255,0.15); box-shadow: 0 10px 30px rgba(0,0,0,0.2); margin-bottom:24px; }
        .panel-header { display:flex; align-items:center; justify-content:space-between; margin-bottom:24px; }
        .panel-title { font-size:18px; font-weight:700; color:#fff; display:flex; align-items:center; gap:10px; }

        .search-box { display:flex; align-items:center; background:rgba(255,255,255,0.03); border:1px solid rgba(255,255,255,0.1); padding:10px 16px; border-radius:14px; transition:all 0.2s;}
        .search-box:focus-within { background:rgba(255,255,255,0.06); border-color:rgba(255,255,255,0.2); }
        .search-box i { color:rgba(255,255,255,0.4); margin-right:12px; font-size:14px;}
        .search-box input { background:transparent; border:none; color:#fff; font-family:'Inter'; font-size:14px; outline:none; width:220px; }
        .search-box input::placeholder { color:rgba(255,255,255,0.3); }

        .form-row { display:grid; grid-template-columns:repeat(auto-fit, minmax(180px, 1fr)); gap:18px; margin-bottom:24px; }
        .field label { display:block; font-size:11px; font-weight:600; color:rgba(255,255,255,0.5); text-transform:uppercase; margin-bottom:8px; letter-spacing:1px; }
        .field input, .field select { width:100%; background:rgba(255,255,255,0.05); border:1px solid rgba(255,255,255,0.1); border-radius:12px; padding:12px 16px; color:#fff; font-family:'Inter'; font-size:14px; outline:none; transition:border-color 0.2s; font-weight:500;}
        .field input:focus, .field select:focus { border-color:rgba(255,255,255,0.3); background:rgba(255,255,255,0.08);}

        .btn-set { background:rgba(255,255,255,0.1); color:#fff; border:1px solid rgba(255,255,255,0.2); padding:12px 24px; border-radius:12px; font-weight:600; cursor:pointer; font-family:'Inter'; transition:0.2s; font-size:14px;}
        .btn-set:hover { background:rgba(255,255,255,0.15); transform:translateY(-1px); }
        
        .btn-reset { background:transparent; color:rgba(255,255,255,0.5); border:1px solid rgba(255,255,255,0.1); padding:12px 24px; border-radius:12px; font-weight:600; cursor:pointer; font-family:'Inter'; transition:0.2s; font-size:14px; margin-left:12px;}
        .btn-reset:hover { background:rgba(255,255,255,0.05); color:#fff; }

        table { width:100%; border-collapse:collapse; }
        th, td { padding:16px 20px; text-align:left; border-bottom:1px solid rgba(255,255,255,0.05); }
        th { font-size:11px; font-weight:600; text-transform:uppercase; color:rgba(255,255,255,0.5); letter-spacing:1px; }
        td { font-size:14px; color:rgba(255,255,255,0.9); }
        tbody tr { transition:all 0.2s; }
        tbody tr:hover { background:rgba(255,255,255,0.02); }

        .actions { display:flex; gap:10px; }
        .btn-icon { width:36px; height:36px; border-radius:10px; display:flex; align-items:center; justify-content:center; transition:0.2s; text-decoration:none; }
        .btn-edit { background:rgba(255,255,255,0.05); color:rgba(255,255,255,0.8); border:1px solid rgba(255,255,255,0.1); }
        .btn-edit:hover { background:rgba(255,255,255,0.1); color:#fff; }
        .btn-delete { background:rgba(239,68,68,0.1); color:#ef4444; border:1px solid rgba(239,68,68,0.2); }
        .btn-delete:hover { background:rgba(239,68,68,0.2); color:#fff; }

        /* Custom Selects */
        .custom-select-wrapper { position: relative; width: 100%; font-family: 'Inter'; font-weight:500;}
        .custom-select-trigger { width: 100%; padding: 12px 16px; border-radius: 12px; background: rgba(255,255,255,0.05); color: #fff; border: 1px solid rgba(255,255,255,0.1); cursor: pointer; display: flex; justify-content: space-between; align-items: center; transition: all 0.2s; font-size:14px; outline:none;}
        .custom-select-trigger:hover { border-color: rgba(255,255,255,0.2); }
        .custom-select-options { position: absolute; top: 100%; left: 0; right: 0; margin-top: 5px; background: #1e222b; border: 1px solid rgba(255,255,255,0.1); border-radius: 12px; box-shadow: 0 10px 25px rgba(0,0,0,0.5); max-height: 250px; overflow-y: auto; z-index: 99; padding: 8px; visibility: hidden; opacity: 0; transform: translateY(-10px); transition: all 0.2s; }
        .custom-select-wrapper.open .custom-select-options { visibility: visible; opacity: 1; transform: translateY(0); }
        .custom-select-option { padding: 10px 14px; border-radius: 8px; cursor: pointer; color: rgba(255,255,255,0.8); transition: background 0.2s; font-size:14px; }
        .custom-select-option:hover { background: rgba(255,255,255,0.1); color:#fff; }
        .custom-select-option.selected { background: rgba(255,255,255,0.15); color: #fff; font-weight: 600; }
    </style>
</head>
<body>

<div class="liquid-bg">
    <div class="liquid-blob blob-1"></div>
    <div class="liquid-blob blob-2"></div>
    <div class="liquid-blob blob-3"></div>
</div>

<div class="glass-app-container">
    <?php 
    ob_start();
    $relPath = "../"; 
    include '../includes/sidebar.php'; 
    $sidebarHtml = ob_get_clean();
    echo $sidebarHtml;
    ?>

    <main class="main-content">
        <div class="top-container">
            <div class="header-section">
                <div class="header-info">
                    <h1 style="display:flex; align-items:center;">
                        <a href="../dashboard.php" class="back-btn"><i class="fas fa-arrow-left"></i></a>
                        Fees Structure
                        <form action="/college_admin_system/set_course.php" method="POST" style="display:inline-flex; align-items:center; margin-left:12px; vertical-align:middle; margin-bottom:0;">
    <input type="hidden" name="return_url" value="<?= htmlspecialchars($_SERVER['REQUEST_URI']) ?>">
    <select name="course" onchange="this.form.submit()" style="appearance:none; -webkit-appearance:none; font-size:14px; padding:6px 32px 6px 16px; border-radius:12px; background: rgba(255,255,255,0.05) url('data:image/svg+xml;utf8,<svg fill=%22%23ffffff%22 height=%2224%22 viewBox=%220 0 24 24%22 width=%2224%22 xmlns=%22http://www.w3.org/2000/svg%22><path d=%22M7 10l5 5 5-5z%22/></svg>') no-repeat right 8px center; border:1px solid rgba(255,255,255,0.15); color: rgba(255,255,255,0.8); font-family:'Inter', sans-serif; font-weight:600; outline:none; cursor:pointer; backdrop-filter:blur(12px); -webkit-backdrop-filter:blur(12px); transition: 0.2s;">
        <?php $currCourse = $_SESSION['active_course'] ?? 'All'; ?>
        <option value="All" style="color:#000;" <?= $currCourse === 'All' || $currCourse === 'Both' ? 'selected' : '' ?>>All Courses</option>
        <option value="BCA" style="color:#000;" <?= $currCourse === 'BCA' ? 'selected' : '' ?>>BCA</option>
        <option value="BBA" style="color:#000;" <?= $currCourse === 'BBA' ? 'selected' : '' ?>>BBA</option>
        <option value="BCom" style="color:#000;" <?= $currCourse === 'BCom' ? 'selected' : '' ?>>BCom</option>
    </select>
</form>
                    </h1>
                    <p style="margin-left:52px;">Define standard fee amounts and structures</p>
                </div>
            </div>

            <!-- Nav -->
            <nav class="fee-nav">
                <a href="structure.php" class="f-nav-link active">Fee Structure</a>
                <a href="manage_fees.php" class="f-nav-link">Student Fees</a>
                <a href="pending_report.php" class="f-nav-link">Pending Fees</a>
            </nav>

            <?php if($msg): ?>
                <div class="<?= strpos($msg, 'Error') !== false ? 'msg-error' : 'msg-success' ?>"><i class="fas <?= strpos($msg, 'Error') !== false ? 'fa-exclamation-circle' : 'fa-check-circle' ?>"></i> <?= htmlspecialchars($msg) ?></div>
            <?php endif; ?>

            <div class="panel" style="position:relative; z-index:10;">
                <div class="panel-header" style="margin-bottom:24px;">
                    <div class="panel-title" id="form-title"><i class="fas fa-plus-circle" style="color:rgba(255,255,255,0.5);"></i> Add Fee Type</div>
                </div>
                <form method="POST">
                    <input type="hidden" name="id" id="fee_id" value="0">
                    <div class="form-row">
                        <div class="field"><label>Fee Name</label><input type="text" name="fee_name" id="fee_name" placeholder="e.g. Tuition Fee" required></div>
                        <div class="field"><label>Amount (₹)</label><input type="number" step="0.01" name="amount" id="amount" placeholder="0.00" required></div>
                        <div class="field"><label>Course</label>
                            <?php if ($selected_course !== 'All'): ?>
                                <input type="text" name="course" id="course" value="<?= htmlspecialchars($selected_course) ?>" readonly style="background:rgba(255,255,255,0.02); border-color:rgba(255,255,255,0.05); color:rgba(255,255,255,0.4); pointer-events:none;">
                            <?php else: ?>
                                <select name="course" id="course" required>
                                    <option value="BBA">BBA</option><option value="BCA">BCA</option><option value="B.Tech">B.Tech</option>
                                </select>
                            <?php endif; ?>
                        </div>
                        <div class="field"><label>Semester</label>
                            <select name="semester" id="semester" required>
                                <?php for($i=1;$i<=8;$i++) echo "<option value='$i'>$i</option>"; ?>
                            </select>
                        </div>
                    </div>
                    <button type="submit" name="save_fee" class="btn-set">Save Structure</button>
                    <button type="button" onclick="resetForm()" class="btn-reset">Reset</button>
                </form>
            </div>

            <div class="panel">
                <div class="panel-header">
                    <div class="panel-title"><i class="fas fa-table" style="color:rgba(255,255,255,0.5);"></i> Defined Fees</div>
                    <div class="search-box">
                        <i class="fas fa-search"></i>
                        <input type="text" id="searchInput" placeholder="Search structure...">
                    </div>
                </div>
                <table>
                    <thead>
                        <tr><th>Fee Name</th><th>Amount</th><th>Course</th><th>Semester</th><th style="text-align:right;">Actions</th></tr>
                    </thead>
                    <tbody>
                        <?php if(empty($fee_types_data)): ?>
                            <tr><td colspan="5" style="text-align:center; color:rgba(255,255,255,0.5); padding: 30px;">No structures found.</td></tr>
                        <?php endif; ?>
                        <?php foreach($fee_types_data as $row): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($row['fee_name']) ?></strong></td>
                            <td style="font-weight:600; color:rgba(255,255,255,0.9);">₹<?= number_format($row['amount'], 2) ?></td>
                            <td><?= $row['course'] ?></td>
                            <td>Sem <?= $row['semester'] ?></td>
                            <td class="actions" style="justify-content:flex-end;">
                                <a href="javascript:void(0)" onclick='editFee(<?= json_encode($row) ?>)' class="btn-icon btn-edit"><i class="fas fa-edit"></i></a>
                                <a href="?delete=<?= $row['id'] ?>" onclick="return confirm('Delete this fee structure?')" class="btn-icon btn-delete"><i class="fas fa-trash"></i></a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>

<script>
    function syncCustomSelect(selectId) {
        let sel = document.getElementById(selectId);
        if(!sel || sel.tagName.toLowerCase() !== 'select') return;
        let wrap = sel.nextElementSibling;
        if(wrap && wrap.classList.contains('custom-select-wrapper')) {
            wrap.querySelector('.custom-select-trigger span').textContent = sel.options[sel.selectedIndex].text;
            wrap.querySelectorAll('.custom-select-option').forEach((opt, idx) => {
                opt.classList.toggle('selected', idx === sel.selectedIndex);
            });
        }
    }

    function editFee(data) {
        document.getElementById('fee_id').value = data.id;
        document.getElementById('fee_name').value = data.fee_name;
        document.getElementById('amount').value = data.amount;
        let courseEl = document.getElementById('course');
        if (courseEl) {
            courseEl.value = data.course;
            syncCustomSelect('course');
        }
        document.getElementById('semester').value = data.semester;
        syncCustomSelect('semester');
        document.getElementById('form-title').innerHTML = '<i class="fas fa-edit" style="color:rgba(255,255,255,0.5);"></i> Edit Fee Type';
    }
    
    function resetForm() {
        document.getElementById('fee_id').value = 0;
        document.getElementById('fee_name').value = '';
        document.getElementById('amount').value = '';
        let courseEl = document.getElementById('course');
        if (courseEl && courseEl.tagName.toLowerCase() === 'select') {
            courseEl.value = 'BBA';
            syncCustomSelect('course');
        }
        document.getElementById('semester').value = 1;
        syncCustomSelect('semester');
        document.getElementById('form-title').innerHTML = '<i class="fas fa-plus-circle" style="color:rgba(255,255,255,0.5);"></i> Add Fee Type';
    }
    
    document.getElementById('searchInput').addEventListener('keyup', function() {
        let val = this.value.toLowerCase();
        let rows = document.querySelectorAll('tbody tr');
        rows.forEach(row => {
            let text = row.textContent.toLowerCase();
            row.style.display = text.includes(val) ? '' : 'none';
        });
    });

    document.addEventListener('DOMContentLoaded', function() {
        const selects = document.querySelectorAll('select');
        selects.forEach(select => {
            select.style.display = 'none';
            
            const wrapper = document.createElement('div');
            wrapper.className = 'custom-select-wrapper';
            
            const trigger = document.createElement('div');
            trigger.className = 'custom-select-trigger';
            trigger.innerHTML = `<span>${select.options[select.selectedIndex]?.text || ''}</span><i class="fas fa-chevron-down" style="font-size:12px;color:rgba(255,255,255,0.5)"></i>`;
            
            const optionsList = document.createElement('div');
            optionsList.className = 'custom-select-options';
            
            Array.from(select.options).forEach((option, index) => {
                const optionDiv = document.createElement('div');
                optionDiv.className = 'custom-select-option';
                optionDiv.textContent = option.text;
                if (option.selected) optionDiv.classList.add('selected');
                
                optionDiv.addEventListener('click', function(e) {
                    e.stopPropagation();
                    select.selectedIndex = index;
                    trigger.querySelector('span').textContent = option.text;
                    optionsList.querySelectorAll('.custom-select-option').forEach(o => o.classList.remove('selected'));
                    this.classList.add('selected');
                    wrapper.classList.remove('open');
                });
                optionsList.appendChild(optionDiv);
            });
            
            wrapper.appendChild(trigger);
            wrapper.appendChild(optionsList);
            select.parentNode.insertBefore(wrapper, select.nextSibling);
            
            trigger.addEventListener('click', function(e) {
                e.stopPropagation();
                const isOpen = wrapper.classList.contains('open');
                document.querySelectorAll('.custom-select-wrapper').forEach(w => w.classList.remove('open'));
                if (!isOpen) wrapper.classList.add('open');
            });
        });
        
        document.addEventListener('click', function() {
            document.querySelectorAll('.custom-select-wrapper').forEach(w => w.classList.remove('open'));
        });
    });
</script>
</body>
</html>




