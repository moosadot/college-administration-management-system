<?php
ob_start();
session_start();
if (!isset($_SESSION['admin'])) {
    header("Location: ../index.php");
    exit;
}
include '../db.php';

// Handle Quick Resolve All for a student
if (isset($_POST['resolve_all_sid'])) {
    $sid = (int)$_POST['resolve_all_sid'];
    mysqli_query($conn, "UPDATE disciplinary_actions SET status = 'Resolved' WHERE student_id = $sid AND status = 'Active'");
    mysqli_query($conn, "DELETE FROM hall_tickets WHERE student_id = $sid AND status = 'Hold'");
    header("Location: manage.php?toast=resolved");
    exit;
}

$course_filter = "";
if (!empty($_SESSION['active_course']) && $_SESSION['active_course'] !== 'Both') {
    $sc_safe = mysqli_real_escape_string($conn, $_SESSION['active_course']);
    $course_filter = " AND s.course = '$sc_safe'";
}

$stats = [
    'total_active' => mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as t FROM disciplinary_actions d JOIN students s ON d.student_id = s.id WHERE d.status = 'Active' $course_filter"))['t'],
    'warnings' => mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as t FROM disciplinary_actions d JOIN students s ON d.student_id = s.id WHERE d.action_type = 'Warning' AND d.status = 'Active' $course_filter"))['t'],
    'suspensions' => mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as t FROM disciplinary_actions d JOIN students s ON d.student_id = s.id WHERE d.action_type = 'Suspension' AND d.status = 'Active' $course_filter"))['t'],
    'terminations' => mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as t FROM disciplinary_actions d JOIN students s ON d.student_id = s.id WHERE d.action_type = 'Termination' AND d.status = 'Active' $course_filter"))['t'],
];

$course_cond = "";
if (!empty($_SESSION['active_course']) && $_SESSION['active_course'] !== 'Both') {
    $sc_safe = mysqli_real_escape_string($conn, $_SESSION['active_course']);
    $course_cond = "WHERE course = '$sc_safe'";
}

$query = "
    SELECT s.id as s_db_id, s.name as student_name, s.student_id as roll_no, s.course, s.profile_image,
           (SELECT COUNT(*) FROM disciplinary_actions WHERE student_id = s.id AND status = 'Active') as active_issues,
           (SELECT action_type FROM disciplinary_actions WHERE student_id = s.id ORDER BY created_at DESC LIMIT 1) as last_action_type
    FROM students s
    $course_cond
    ORDER BY active_issues DESC, s.name ASC
";
$result = mysqli_query($conn, $query);
$toast = $_GET['toast'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Disciplinary – Nova Crest University</title>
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
            height: 100vh; width: 100vw;
            font-family: 'Inter', sans-serif;
            color: var(--text-main);
            overflow: hidden; 
            background: #0d0f12;
        }

        /* --- LIQUID BACKGROUND --- */
        .liquid-bg { position: fixed; inset: 0; z-index: 0; overflow: hidden; pointer-events: none; }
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

        /* SIDEBAR STYLING - Standardized */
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
        .sidebar .sidebar-footer { margin-top: auto !important; padding-top: 16px !important; border-top: 1px solid rgba(255,255,255,0.05) !important; }

        /* Main Content */
        .main-content { flex: 1; padding: 48px 56px; overflow-y: auto; display: flex; flex-direction: column; align-items: center; scrollbar-gutter: stable; }
        .main-content::-webkit-scrollbar { display: none; }
        .top-container { width: 100%; max-width: 1400px; }

        /* Header Section */
        .header-section { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 32px; gap: 16px; flex-wrap: wrap; }
        .header-left { display: flex; gap: 16px; align-items: center; }
        .header-info h1 { font-size: 32px; font-weight: 700; display: flex; align-items: center; gap: 12px; }
        .course-tag { font-size: 12px; padding: 4px 12px; border-radius: 12px; background: rgba(255,255,255,0.1); color: var(--text-muted); border: 1px solid rgba(255,255,255,0.15); text-transform: uppercase; letter-spacing: 1px; font-weight: 700; }
        .header-info p { color: var(--text-muted); font-size: 14px; margin-top: 4px; }

        .back-btn { width: 44px; height: 44px; border-radius: 12px; background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.15); color: #fff; display: flex; align-items: center; justify-content: center; text-decoration: none; transition: 0.3s cubic-bezier(0.4, 0, 0.2, 1); backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px); font-size: 16px; }
        .back-btn:hover { background: rgba(255,255,255,0.15); transform: translateX(-4px); box-shadow: 0 4px 12px rgba(0,0,0,0.15); border-color: rgba(255,255,255,0.3); color: #fff; }

        /* Stat Cards */
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 20px; margin-bottom: 40px; }
        .stat-card { background: rgba(255,255,255,0.02); backdrop-filter: blur(24px) saturate(1.5); border: 1px solid rgba(255,255,255,0.08); border-top: 1px solid rgba(255,255,255,0.2); border-left: 1px solid rgba(255,255,255,0.1); border-radius: 24px; padding: 24px; position: relative; transition: 0.3s; box-shadow: 0 10px 30px rgba(0,0,0,0.15); overflow: hidden; }
        .stat-card:hover { transform: translateY(-5px); }
        .stat-icon { width: 48px; height: 48px; border-radius: 14px; display: flex; align-items: center; justify-content: center; font-size: 20px; margin-bottom: 16px; }
        .stat-label { font-size: 12px; font-weight: 700; color: var(--text-muted); text-transform: uppercase; letter-spacing: 1px; margin-bottom: 8px; }
        .stat-value { font-size: 32px; font-weight: 800; line-height: 1; }

        .bg-red { background: rgba(239, 68, 68, 0.1); color: #ef4444; }
        .bg-yellow { background: rgba(251, 191, 36, 0.1); color: #fbbf24; }
        .bg-orange { background: rgba(251, 146, 60, 0.1); color: #fb923c; }
        .bg-cyan { background: rgba(34, 211, 238, 0.1); color: #22d3ee; }

        /* Table Panel */
        .panel { background: rgba(255,255,255,0.02); backdrop-filter: blur(24px) saturate(1.5); border: 1px solid rgba(255,255,255,0.08); border-top: 1px solid rgba(255,255,255,0.2); border-left: 1px solid rgba(255,255,255,0.1); border-radius: 24px; overflow: hidden; box-shadow: 0 10px 30px rgba(0,0,0,0.15); }
        .panel-header { padding: 24px 32px; border-bottom: 1px solid rgba(255,255,255,0.05); display: flex; justify-content: space-between; align-items: center; }
        .panel-title { font-size: 16px; font-weight: 700; display: flex; align-items: center; gap: 10px; }
        
        .search-box { position: relative; width: 280px; }
        .search-box i { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: var(--text-muted); font-size: 13px; }
        .search-box input { width: 100%; background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.15); border-radius: 12px; padding: 10px 14px 10px 40px; color: #fff; font-family: 'Inter'; font-size: 14px; outline: none; transition: 0.2s; }
        .search-box input:focus { border-color: rgba(255,255,255,0.3); background: rgba(255,255,255,0.08); }

        .table-responsive { width: 100%; overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; min-width: 900px; }
        th { text-align: left; padding: 16px 32px; font-size: 11px; font-weight: 700; text-transform: uppercase; color: var(--text-muted); letter-spacing: 1px; background: rgba(255,255,255,0.03); border-bottom: 1px solid rgba(255,255,255,0.05); }
        td { padding: 16px 32px; font-size: 14px; border-bottom: 1px solid rgba(255,255,255,0.03); vertical-align: middle; }
        tbody tr:hover { background: rgba(255,255,255,0.02); }

        .student-cell { display: flex; align-items: center; gap: 14px; }
        .avatar { width: 42px; height: 42px; border-radius: 14px; object-fit: cover; border: 1px solid rgba(255,255,255,0.1); }
        .student-link { font-weight: 700; color: #fff; text-decoration: none; transition: 0.2s; font-size: 14px; }
        .student-link:hover { color: #fff; text-decoration: underline; }
        .roll-no { font-size: 11px; color: var(--text-muted); font-weight: 500; margin-top: 2px; }

        .badge { display: inline-flex; align-items: center; gap: 6px; padding: 4px 12px; border-radius: 10px; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; border: 1px solid transparent; }
        .badge-hold { background: rgba(239, 68, 68, 0.1); color: #ef4444; border-color: rgba(239, 68, 68, 0.2); }
        .badge-clear { background: rgba(16, 185, 129, 0.1); color: #10b981; border-color: rgba(16, 185, 129, 0.2); }
        .badge-active { background: rgba(245, 158, 11, 0.1); color: #f59e0b; border-color: rgba(245, 158, 11, 0.2); }
        .badge-generic { background: rgba(255,255,255,0.05); color: var(--text-muted); border-color: rgba(255,255,255,0.1); }

        .actions { display: flex; gap: 8px; justify-content: flex-end; }
        .btn-action { width: 36px; height: 36px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 14px; cursor: pointer; transition: 0.2s; border: 1px solid transparent; background: rgba(255,255,255,0.05); color: #fff; text-decoration: none; }
        .btn-action:hover { background: rgba(255,255,255,0.15); transform: translateY(-1px); }
        .btn-resolve { color: #10b981; background: rgba(16, 185, 129, 0.1); border-color: rgba(16, 185, 129, 0.2); }
        .btn-resolve:hover { background: rgba(16, 185, 129, 0.2); color: #10b981; }

        /* Toast Notification */
        .toast { position: fixed; top: 24px; left: 50%; transform: translateX(-50%); z-index: 9999; display: flex; align-items: center; gap: 10px; padding: 14px 24px; border-radius: 16px; font-size: 14px; font-weight: 700; background: rgba(16, 185, 129, 0.1); border: 1px solid rgba(16, 185, 129, 0.2); color: #10b981; backdrop-filter: blur(12px); box-shadow: 0 10px 30px rgba(0,0,0,0.3); animation: toastIn 0.4s cubic-bezier(0.22,1,0.36,1) forwards, toastOut 0.4s 2.8s ease forwards; }
        @keyframes toastIn { from { opacity:0; transform:translate(-50%, -10px); } to { opacity:1; transform:translate(-50%, 0); } }
        @keyframes toastOut { from { opacity:1; } to { opacity:0; transform:translate(-50%, -5px); visibility:hidden; } }

    </style>
</head>
<body>

<div class="liquid-bg">
    <div class="liquid-blob blob-1"></div>
    <div class="liquid-blob blob-2"></div>
    <div class="liquid-blob blob-3"></div>
</div>

<?php if ($toast): ?>
<div class="toast"><i class="fas fa-check-circle"></i> Student record resolved successfully.</div>
<?php endif; ?>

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
                <div class="header-left">
                    <a href="../dashboard.php" class="back-btn"><i class="fas fa-arrow-left"></i></a>
                    <div class="header-info">
                        <h1 style="display:flex;align-items:center;">
                            Disciplinary
                            <form action="../set_course.php" method="POST" style="display:inline-flex; align-items:center; margin-left:12px; margin-bottom:0;">
                                <input type="hidden" name="return_url" value="<?= htmlspecialchars($_SERVER['REQUEST_URI']) ?>">
                                <select name="course" onchange="this.form.submit()" style="appearance:none; -webkit-appearance:none; font-size:12px; padding:4px 28px 4px 12px; border-radius:12px; background: rgba(255,255,255,0.1) url('data:image/svg+xml;utf8,<svg fill=%22%23ffffff%22 height=%2220%22 viewBox=%220 0 24 24%22 width=%2220%22 xmlns=%22http://www.w3.org/2000/svg%22><path d=%22M7 10l5 5 5-5z%22/></svg>') no-repeat right 4px center; border:1px solid rgba(255,255,255,0.15); color: rgba(255,255,255,0.8); font-family:'Inter', sans-serif; font-weight:700; outline:none; cursor:pointer; text-transform:uppercase; letter-spacing:1px; transition:0.2s;">
                                    <?php $currCourse = $_SESSION['active_course'] ?? 'Both'; ?>
                                    <option value="Both" style="color:#000;" <?= $currCourse === 'All' || $currCourse === 'Both' ? 'selected' : '' ?>>ALL</option>
                                    <option value="BCA" style="color:#000;" <?= $currCourse === 'BCA' ? 'selected' : '' ?>>BCA</option>
                                    <option value="BBA" style="color:#000;" <?= $currCourse === 'BBA' ? 'selected' : '' ?>>BBA</option>
                                    <option value="BCom" style="color:#000;" <?= $currCourse === 'BCom' ? 'selected' : '' ?>>BCOM</option>
                                </select>
                            </form>
                        </h1>
                        <p>Track conduct, warnings and institutional actions</p>
                    </div>
                </div>
            </div>

            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon bg-red"><i class="fas fa-gavel"></i></div>
                    <div class="stat-label">Active Issues</div>
                    <div class="stat-value"><?= $stats['total_active'] ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon bg-yellow"><i class="fas fa-triangle-exclamation"></i></div>
                    <div class="stat-label">Warnings</div>
                    <div class="stat-value"><?= $stats['warnings'] ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon bg-orange"><i class="fas fa-user-slash"></i></div>
                    <div class="stat-label">Suspensions</div>
                    <div class="stat-value"><?= $stats['suspensions'] ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon bg-cyan"><i class="fas fa-user-xmark"></i></div>
                    <div class="stat-label">Terminations</div>
                    <div class="stat-value"><?= $stats['terminations'] ?></div>
                </div>
            </div>

            <div class="panel">
                <div class="panel-header">
                    <div class="panel-title"><i class="fas fa-users-shield"></i> Student Conduct Directory</div>
                    <div class="search-box">
                        <i class="fas fa-search"></i>
                        <input type="text" id="searchInput" onkeyup="filterTable()" placeholder="Search student name...">
                    </div>
                </div>
                <div class="table-responsive">
                    <table id="conductTable">
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Course</th>
                                <th>Hall Ticket</th>
                                <th>Active Issues</th>
                                <th>Latest Action</th>
                                <th style="text-align:right;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($row = mysqli_fetch_assoc($result)): ?>
                            <tr>
                                <td>
                                    <div class="student-cell">
                                        <?php 
                                            $avatar = !empty($row['profile_image']) 
                                                ? '../uploads/students/' . htmlspecialchars($row['profile_image']) 
                                                : 'https://ui-avatars.com/api/?name=' . urlencode($row['student_name']) . '&background=1a1c21&color=fff&size=80';
                                        ?>
                                        <img src="<?= $avatar ?>" class="avatar">
                                        <div>
                                            <a href="add_action.php?sid=<?= $row['s_db_id'] ?>" class="student-link"><?= htmlspecialchars($row['student_name']) ?></a>
                                            <div class="roll-no"><?= htmlspecialchars($row['roll_no']) ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td><span style="font-weight:600; color:rgba(255,255,255,0.8);"><?= htmlspecialchars($row['course']) ?></span></td>
                                <td>
                                    <?php if($row['active_issues'] > 0): ?>
                                        <span class="badge badge-hold"><i class="fas fa-ban"></i> On Hold</span>
                                    <?php else: ?>
                                        <span class="badge badge-clear"><i class="fas fa-check"></i> Eligible</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if($row['active_issues'] > 0): ?>
                                        <span class="badge badge-active"><?= $row['active_issues'] ?> Active Case(s)</span>
                                    <?php else: ?>
                                        <span style="color:var(--text-muted); font-size:12px;">Clear</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if($row['last_action_type']): ?>
                                        <span class="badge badge-generic"><?= $row['last_action_type'] ?></span>
                                    <?php else: ?>
                                        <span style="opacity:0.3; font-size:12px;">No Record</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="actions">
                                        <?php if($row['active_issues'] > 0): ?>
                                            <form method="POST" style="display:inline;" onsubmit="return confirm('Resolve all active issues for this student?')">
                                                <input type="hidden" name="resolve_all_sid" value="<?= $row['s_db_id'] ?>">
                                                <button type="submit" class="btn-action btn-resolve" title="Resolve All"><i class="fas fa-check"></i></button>
                                            </form>
                                        <?php endif; ?>
                                        <a href="../students/edit_student.php?id=<?= $row['s_db_id'] ?>&tab=disciplinary&ref=disciplinary" class="btn-action" title="View Full Log"><i class="fas fa-eye"></i></a>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                            <?php if(mysqli_num_rows($result) == 0): ?>
                                <tr><td colspan="6" style="text-align:center; color:var(--text-muted); padding:60px;">No students found for this selection.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>
</div>

<script>
function filterTable() {
    let input = document.getElementById("searchInput");
    let filter = input.value.toLowerCase();
    let rows = document.querySelector("#conductTable tbody").rows;
    for (let row of rows) {
        let name = row.cells[0].textContent.toLowerCase();
        row.style.display = name.includes(filter) ? "" : "none";
    }
}
</script>
</body>
</html>


