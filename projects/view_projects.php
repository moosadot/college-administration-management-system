<?php
ob_start();
session_start();
if (!isset($_SESSION['admin']) && !isset($_SESSION['faculty']) && !isset($_SESSION['student_id'])) { header("Location: ../index.php"); exit; }
$isAdmin = isset($_SESSION['admin']);
$isFaculty = isset($_SESSION['faculty']);
$isStudent = isset($_SESSION['student_id']);
$studentId = $_SESSION['student_id'] ?? '';
$studentCourse = $_SESSION['student_course'] ?? '';
include '../db.php';

// Delete single project
if (isset($_POST['delete_id'])) {
    if (!$isAdmin) { header("Location: view_projects.php"); exit; }
    $del = (int)$_POST['delete_id'];
    mysqli_query($conn, "DELETE FROM project_students WHERE project_id=$del");
    mysqli_query($conn, "DELETE FROM projects WHERE id=$del");
    header("Location: view_projects.php?toast=deleted"); exit;
}

// Clear all projects
if (isset($_POST['clear_all'])) {
    if (!$isAdmin) { header("Location: view_projects.php"); exit; }
    mysqli_query($conn, "DELETE FROM project_students");
    mysqli_query($conn, "DELETE FROM projects");
    header("Location: view_projects.php?toast=cleared"); exit;
}

// Export Excel
if (isset($_GET['export'])) {
    $cond = ""; // This cond is for the export query specifically, using alias 'p'
    if (!empty($_SESSION['active_course']) && $_SESSION['active_course'] !== 'Both') {
        $sc_safe = mysqli_real_escape_string($conn, $_SESSION['active_course']);
        $cond = "WHERE p.course = '$sc_safe'";
    }
    $exp = mysqli_query($conn, "SELECT p.*, GROUP_CONCAT(s.name SEPARATOR ', ') as members
        FROM projects p
        LEFT JOIN project_students ps ON p.id = ps.project_id
        LEFT JOIN students s ON ps.student_id = s.student_id
        $cond
        GROUP BY p.id ORDER BY p.id DESC");
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="projects_'.date('Y-m-d').'.xls"');
    echo "<table border='1'><tr><th>ID</th><th>Title</th><th>Description</th><th>Course</th><th>Status</th><th>Deadline</th><th>Assigned Students</th><th>Attached File</th></tr>";
    
    // Base URL for links
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS']==='on' ? "https" : "http";
    $host = $_SERVER['HTTP_HOST'];
    $dir = str_replace('\\', '/', dirname($_SERVER['PHP_SELF']));
    $parentDir = str_replace('/projects', '', $dir);
    $baseUrl = $protocol . "://" . $host . $parentDir . "/uploads/projects/";

    while ($r = mysqli_fetch_assoc($exp)) {
        $fileText = 'None';
        if (!empty($r['project_file'])) {
            $cleanName = substr($r['project_file'], 11); // remove timestamp
            $fileUrl = $baseUrl . rawurlencode($r['project_file']);
            $fileText = "<a href=\"{$fileUrl}\">" . htmlspecialchars($cleanName) . "</a>";
        }
        echo "<tr><td>{$r['id']}</td><td>{$r['title']}</td><td>{$r['description']}</td><td>{$r['course']}</td><td>{$r['status']}</td><td>{$r['deadline']}</td><td>".($r['members']??'None')."</td><td>{$fileText}</td></tr>";
    }
    echo "</table>"; exit;
}

// Stats
$condStats = "";
$condStatus = "";
$condJoin = "";
if (!empty($_SESSION['active_course']) && $_SESSION['active_course'] !== 'Both') {
    $sc_safe = mysqli_real_escape_string($conn, $_SESSION['active_course']);
    $condStats = "WHERE course = '$sc_safe'";
    $condStatus = " AND course = '$sc_safe'";
    $condJoin = "WHERE p.course = '$sc_safe'";
}
$total     = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as t FROM projects $condStats"))['t'];
$pending   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as t FROM projects WHERE status='Pending' $condStatus"))['t'];
$ongoing   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as t FROM projects WHERE status='Ongoing' $condStatus"))['t'];
$completed = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as t FROM projects WHERE status='Completed' $condStatus"))['t'];

if ($isStudent) {
    // Only show projects student is assigned to OR projects assigned to their specific course
    $sc_safe = mysqli_real_escape_string($conn, $studentCourse);
    $projects = mysqli_query($conn, "SELECT p.*, COUNT(ps2.id) as member_count
        FROM projects p
        LEFT JOIN project_students ps ON p.id = ps.project_id AND ps.student_id = '$studentId'
        LEFT JOIN project_students ps2 ON p.id = ps2.project_id
        WHERE (p.course = '$sc_safe' OR p.course = 'Both' OR ps.student_id = '$studentId')
        GROUP BY p.id ORDER BY p.id DESC");
} else {
    $projects = mysqli_query($conn, "SELECT p.*, COUNT(ps.id) as member_count
        FROM projects p
        LEFT JOIN project_students ps ON p.id=ps.project_id
        $condJoin
        GROUP BY p.id ORDER BY p.id DESC");
}

$toast = $_GET['toast'] ?? '';
$toastMap = [
    'deleted'       => ['🗑️ Project deleted.', 'red'],
    'cleared'       => ['🗑️ All projects cleared.', 'red'],
    'added'         => ['✅ Project added successfully!', 'green'],
    'updated'       => ['✅ Project updated successfully!', 'green'],
    'uploaded'      => ['✅ File uploaded successfully!', 'green'],
    'upload_failed' => ['❌ File upload failed.', 'red'],
    'no_file'       => ['⚠️ No file was selected.', 'yellow'],
    'file_deleted'  => ['🗑️ Attached file deleted.', 'red'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Projects – Nova Crest University</title>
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
        .header-section { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 32px; }
        .header-info h1 { font-size: 32px; font-weight: 700; margin-bottom: 6px; letter-spacing: -0.5px; display: flex; align-items: center; }
        .header-info p { color: rgba(255,255,255,0.6); font-size: 14px; margin-left: 52px; }

        .back-btn { width: 44px; height: 44px; border-radius: 12px; background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.15); color: #fff; display: flex; align-items: center; justify-content: center; text-decoration: none; transition: 0.3s cubic-bezier(0.4, 0, 0.2, 1); backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px); font-size: 16px; margin-right: 12px; }
        .back-btn:hover { background: rgba(255,255,255,0.15); transform: translateX(-4px); box-shadow: 0 4px 12px rgba(0,0,0,0.15); border-color: rgba(255,255,255,0.3); color: #fff; }

        .topbar-right { display:flex; align-items:center; gap:12px; }

        .btn { padding:10px 20px; border-radius:12px; font-size:14px; font-weight:600; text-decoration:none; transition:all 0.3s; cursor:pointer; font-family:'Inter'; display:inline-flex; align-items:center; height:42px; gap:8px;}
        .btn:hover { transform:translateY(-1px); }
        .btn-view { background:rgba(255,255,255,0.1); color:#fff; border:1px solid rgba(255,255,255,0.15); }
        .btn-view:hover { background:rgba(255,255,255,0.15); }
        .btn-danger { background:rgba(239,68,68,0.1); color:#ef4444; border:1px solid rgba(239,68,68,0.2); }
        .btn-danger:hover { background:rgba(239,68,68,0.2); }
        .btn-primary { background:rgba(255,255,255,0.15); color:#fff; border:1px solid rgba(255,255,255,0.25); }
        .btn-primary:hover { background:rgba(255,255,255,0.25); }

        /* Mini stats */
        .mini-stats { display:grid; grid-template-columns:repeat(4,1fr); gap:16px; margin-bottom:32px; }
        .mini-card { background:rgba(255,255,255,0.02); backdrop-filter:blur(20px) saturate(1.4); -webkit-backdrop-filter:blur(20px) saturate(1.4); border:1px solid rgba(255,255,255,0.08); border-top:1px solid rgba(255,255,255,0.2); border-left:1px solid rgba(255,255,255,0.1); border-radius:20px; padding:24px; position:relative; overflow:hidden; box-shadow:0 10px 30px rgba(0,0,0,0.15); transition:transform 0.2s; }
        .mini-card:hover { transform:translateY(-3px); }
        .mini-card-label { font-size:12px; color:rgba(255,255,255,0.5); font-weight:600; text-transform:uppercase; letter-spacing:1px; margin-bottom:8px; }
        .mini-card-val { font-size:32px; font-weight:800; line-height:1; color:#fff;}

        /* Filters */
        .filters { display:flex; align-items:center; gap:16px; margin-bottom:32px; flex-wrap:wrap; background:rgba(255,255,255,0.02); border:1px solid rgba(255,255,255,0.08); padding:16px; border-radius:20px; backdrop-filter:blur(20px);}
        .search-box { flex:1; min-width:250px; position:relative; }
        .search-box i { position:absolute; left:16px; top:50%; transform:translateY(-50%); color:rgba(255,255,255,0.4); font-size:14px; pointer-events:none; }
        .search-box input { width:100%; height:44px; padding-left:44px; border-radius:14px; border:1px solid rgba(255,255,255,0.1); background:rgba(255,255,255,0.04); color:#fff; font-family:'Inter'; font-size:14px; outline:none; transition:0.3s; }
        .search-box input::placeholder { color:rgba(255,255,255,0.3); }
        .search-box input:focus { border-color:rgba(255,255,255,0.3); background:rgba(255,255,255,0.08); }
        
        .filter-select { height:44px; padding:0 35px 0 16px; border-radius:14px; border:1px solid rgba(255,255,255,0.1); background:rgba(255,255,255,0.04); color:#fff; font-family:'Inter'; font-size:14px; font-weight:500; outline:none; cursor:pointer; appearance:none; background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='rgba(255,255,255,0.5)' stroke-width='2'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E"); background-repeat:no-repeat; background-position:right 14px center; transition:0.3s;}
        .filter-select:hover { background:rgba(255,255,255,0.08); }
        .filter-select option { background:#1e222b; color:#fff; }

        /* Project cards grid */
        .projects-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(340px,1fr)); gap:24px; }

        .project-card { background:rgba(255,255,255,0.02); backdrop-filter:blur(24px) saturate(1.5); -webkit-backdrop-filter:blur(24px) saturate(1.5); border:1px solid rgba(255,255,255,0.08); border-top:1px solid rgba(255,255,255,0.2); border-left:1px solid rgba(255,255,255,0.1); border-radius:24px; padding:28px; position:relative; overflow:hidden; box-shadow:0 10px 30px rgba(0,0,0,0.15); transition:transform 0.25s,box-shadow 0.25s; display:flex; flex-direction:column; gap:16px; }
        .project-card:hover { transform:translateY(-5px); box-shadow:0 15px 40px rgba(0,0,0,0.3); background:rgba(255,255,255,0.03); border-color:rgba(255,255,255,0.15); }

        /* Status stripe */
        .project-card.status-pending  { border-left: 3px solid rgba(251, 191, 36, 0.8); }
        .project-card.status-ongoing  { border-left: 3px solid rgba(96, 165, 250, 0.8); }
        .project-card.status-completed{ border-left: 3px solid rgba(16, 185, 129, 0.8); }

        .card-top { display:flex; align-items:flex-start; justify-content:space-between; gap:12px; }
        .card-title { font-size:18px; font-weight:700; color:#fff; line-height:1.3; }
        .card-course { font-size:11px; font-weight:700; padding:4px 10px; border-radius:8px; text-transform:uppercase; letter-spacing:0.5px;}
        .course-bca { background:rgba(255,255,255,0.08); color:rgba(255,255,255,0.8); border:1px solid rgba(255,255,255,0.1); }
        .course-bba { background:rgba(255,255,255,0.08); color:rgba(255,255,255,0.8); border:1px solid rgba(255,255,255,0.1); }
        .course-both { background:rgba(255,255,255,0.08); color:rgba(255,255,255,0.8); border:1px solid rgba(255,255,255,0.1); }

        .card-desc { font-size:14px; color:rgba(255,255,255,0.6); line-height:1.6; }

        .card-meta { display:flex; align-items:center; gap:16px; flex-wrap:wrap; }
        .meta-item { display:flex; align-items:center; gap:6px; font-size:13px; color:rgba(255,255,255,0.5); font-weight:500;}
        .meta-item i { font-size:12px; }

        .status-pill { display:inline-flex; align-items:center; gap:6px; padding:4px 12px; border-radius:20px; font-size:12px; font-weight:600; text-transform:uppercase; letter-spacing:0.5px;}
        .pill-pending  { background:rgba(251,191,36,0.1); color:#fbbf24; border:1px solid rgba(251,191,36,0.2); }
        .pill-ongoing  { background:rgba(96,165,250,0.1); color:#60a5fa; border:1px solid rgba(96,165,250,0.2); }
        .pill-completed{ background:rgba(16,185,129,0.1); color:#10b981; border:1px solid rgba(16,185,129,0.2); }

        /* Progress bar inside card */
        .card-progress { margin-top:4px; }
        .progress-label { display:flex; justify-content:space-between; font-size:12px; font-weight:600; color:rgba(255,255,255,0.6); margin-bottom:8px; }
        .progress-track { height:6px; background:rgba(255,255,255,0.05); border-radius:10px; overflow:hidden; border:1px solid rgba(255,255,255,0.05);}
        .progress-fill { height:100%; border-radius:10px; transition:width 1s cubic-bezier(0.22,1,0.36,1); }
        .fill-pending  { width:10%; background:rgba(251,191,36,0.8); }
        .fill-ongoing  { width:55%; background:rgba(96,165,250,0.8); }
        .fill-completed{ width:100%; background:rgba(16,185,129,0.8); }

        /* Members avatars */
        .members-row { display:flex; align-items:center; gap:8px; flex-wrap:wrap; margin-top:4px;}
        .member-chip { display:inline-flex; align-items:center; gap:6px; padding:4px 10px 4px 4px; border-radius:20px; background:rgba(255,255,255,0.05); border:1px solid rgba(255,255,255,0.1); font-size:12px; color:rgba(255,255,255,0.8); font-weight:500;}
        .member-chip img { width:22px; height:22px; border-radius:50%; }
        .more-chip { font-size:12px; color:rgba(255,255,255,0.5); padding:4px 10px; border-radius:20px; background:rgba(255,255,255,0.03); border:1px solid rgba(255,255,255,0.08); font-weight:500;}

        /* Card actions */
        .card-actions { display:flex; gap:10px; margin-top:auto; padding-top:20px; border-top:1px solid rgba(255,255,255,0.08); }
        .card-action-btn { flex:1; display:flex; align-items:center; justify-content:center; gap:6px; padding:10px; border-radius:12px; font-family:'Inter'; font-size:13px; font-weight:600; cursor:pointer; border:none; transition:all 0.2s; height:40px;}
        .action-upload { background:rgba(255,255,255,0.05); color:rgba(255,255,255,0.9); border:1px solid rgba(255,255,255,0.1); }
        .action-upload:hover { background:rgba(255,255,255,0.1); }
        .action-edit { background:rgba(255,255,255,0.05); color:rgba(255,255,255,0.9); border:1px solid rgba(255,255,255,0.1); }
        .action-edit:hover { background:rgba(255,255,255,0.1); }
        .action-del { background:rgba(239,68,68,0.1); color:#ef4444; border:1px solid rgba(239,68,68,0.2); }
        .action-del:hover { background:rgba(239,68,68,0.15); }

        /* File Preview */
        .file-preview-box { position:relative; margin-top:12px; border-radius:16px; overflow:hidden; background:rgba(255,255,255,0.02); border:1px solid rgba(255,255,255,0.08); transition:all 0.2s; }
        .file-preview-box:hover { border-color:rgba(255,255,255,0.15); background:rgba(255,255,255,0.04); }
        .file-preview-img-link { display:block; width:100%; height:120px; text-decoration:none; overflow:hidden; }
        .file-preview-img { width:100%; height:100%; background-size:cover; background-position:center; background-repeat:no-repeat; transition:transform 0.4s; }
        .file-preview-img-link:hover .file-preview-img { transform:scale(1.05); }
        .btn-del-file { position:absolute; top:10px; right:10px; z-index:10; width:30px; height:30px; border-radius:8px; background:rgba(13,15,18,0.8); backdrop-filter:blur(5px); border:1px solid rgba(255,255,255,0.1); color:rgba(255,255,255,0.8); display:flex; align-items:center; justify-content:center; cursor:pointer; transition:all 0.2s; font-size:12px; }
        .btn-del-file:hover { background:#ef4444; color:#fff; border-color:#ef4444; }
        .file-preview-doc-link { display:flex; align-items:center; gap:16px; padding:16px; text-decoration:none; color:var(--text); }
        .doc-icon { font-size:24px; color:rgba(255,255,255,0.8); background:rgba(255,255,255,0.05); border:1px solid rgba(255,255,255,0.1); width:48px; height:48px; display:flex; align-items:center; justify-content:center; border-radius:12px; flex-shrink:0; }
        .doc-info { display:flex; flex-direction:column; gap:4px; overflow:hidden; }
        .doc-name { font-size:14px; font-weight:600; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; color:#fff;}
        .doc-view { font-size:12px; color:rgba(255,255,255,0.5); font-weight:500;}

        /* Empty state */
        .empty-state { text-align:center; padding:80px 20px; color:rgba(255,255,255,0.5); }
        .empty-state .emoji { font-size:64px; margin-bottom:20px; opacity:0.8;}
        .empty-state p { font-size:16px; font-weight:500;}

        /* Modals */
        .modal-overlay { display:none; position:fixed; inset:0; z-index:1000; background:rgba(13,15,18,0.8); backdrop-filter:blur(15px); align-items:center; justify-content:center; padding:20px; }
        .modal-overlay.show { display:flex; }
        .modal { background:rgba(255,255,255,0.02); backdrop-filter:blur(40px) saturate(120%); border:1px solid rgba(255,255,255,0.1); width:100%; max-width:560px; max-height:90vh; overflow-y:auto; border-radius:24px; padding:36px; position:relative; box-shadow:0 25px 50px rgba(0,0,0,0.5); animation:modalIn 0.3s cubic-bezier(0.2,1,0.3,1); border-top:1px solid rgba(255,255,255,0.25); border-left:1px solid rgba(255,255,255,0.15);}
        @keyframes modalIn { from { opacity:0; transform:scale(0.96) translateY(20px); } to { opacity:1; transform:scale(1) translateY(0); } }
        
        .modal-header { display:flex; align-items:center; justify-content:space-between; margin-bottom:28px; }
        .modal-header h3 { font-size:22px; font-weight:700; color:#fff; }
        .modal-close { width:36px; height:36px; border-radius:10px; background:rgba(255,255,255,0.05); border:1px solid rgba(255,255,255,0.1); color:rgba(255,255,255,0.6); cursor:pointer; display:flex; align-items:center; justify-content:center; font-size:14px; transition:all 0.2s; }
        .modal-close:hover { color:#fff; background:rgba(255,255,255,0.1); }

        /* Form inside modal */
        .mfield { margin-bottom:20px; }
        .mfield label { display:block; font-size:13px; font-weight:600; color:rgba(255,255,255,0.7); margin-bottom:8px; }
        
        .mfield input:not([type="checkbox"]), .mfield textarea, .mfield select {
            width:100%; padding:12px 16px; border-radius:12px; border:1px solid rgba(255,255,255,0.15); background:rgba(255,255,255,0.05); color:#fff; font-family:'Inter'; font-size:14px; outline:none; transition:0.3s;
        }
        .mfield textarea { resize:vertical; min-height:100px; }
        .mfield select { appearance:none; cursor:pointer; background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='rgba(255,255,255,0.5)' stroke-width='2'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E"); background-repeat:no-repeat; background-position:right 14px center; padding-right:36px; }
        .mfield select option { background:#1e222b; color:#fff;}
        .mfield input:not([type="checkbox"])::placeholder, .mfield textarea::placeholder { color:rgba(255,255,255,0.3); }
        .mfield input:not([type="checkbox"]):focus, .mfield textarea:focus, .mfield select:focus { border-color:rgba(255,255,255,0.3); background:rgba(255,255,255,0.08); }
        .mfield input[type="date"] { color-scheme:dark; }

        input[type="file"] { width:100%; padding:10px; border-radius:12px; border:1px solid rgba(255,255,255,0.15); background:rgba(255,255,255,0.05); color:#fff; font-family:'Inter'; font-size:14px; cursor:pointer; outline:none; transition:0.3s; }
        input[type="file"]::-webkit-file-upload-button { background:rgba(255,255,255,0.1); border:1px solid rgba(255,255,255,0.1); color:#fff; padding:8px 16px; border-radius:8px; margin-right:16px; transition:0.2s; cursor:pointer; font-family:'Inter'; font-weight:600; }
        input[type="file"]::-webkit-file-upload-button:hover { background:rgba(255,255,255,0.15); }

        /* Students checkbox list */
        .student-checklist { max-height:200px; overflow-y:auto; display:flex; flex-direction:column; gap:8px; padding:12px; background:rgba(255,255,255,0.02); border:1px solid rgba(255,255,255,0.1); border-radius:12px;}
        .student-checklist::-webkit-scrollbar { width:8px; height:8px; }
        .student-checklist::-webkit-scrollbar-track { background:transparent; }
        .student-checklist::-webkit-scrollbar-thumb { background:rgba(255,255,255,0.2); border-radius:10px; border:2px solid transparent; background-clip:content-box; }
        
        .student-check-item { display:flex; align-items:center; gap:12px; padding:8px 12px; border-radius:10px; border:1px solid transparent; cursor:pointer; transition:all 0.2s; }
        .student-check-item:hover { background:rgba(255,255,255,0.05); border-color:rgba(255,255,255,0.1);}
        
        .student-check-item input[type="checkbox"] { appearance:none; -webkit-appearance:none; width:18px !important; height:18px !important; padding:0 !important; border:2px solid rgba(255,255,255,0.3); border-radius:6px; background:transparent; cursor:pointer; display:grid; place-content:center; transition:0.2s; margin:0; flex-shrink:0; }
        .student-check-item input[type="checkbox"]::before { content:""; width:10px; height:10px; transform:scale(0); transition:0.15s transform ease-in-out; background-color:#fff; clip-path:polygon(14% 44%, 0 65%, 50% 100%, 100% 16%, 80% 0%, 43% 62%); }
        .student-check-item input[type="checkbox"]:checked { background:rgba(255,255,255,0.2); border-color:#fff; }
        .student-check-item input[type="checkbox"]:checked::before { transform:scale(1); }

        .student-check-item img { width:28px; height:28px; border-radius:8px; border:1px solid rgba(255,255,255,0.1); }
        .student-check-item span { font-size:14px; color:#fff; font-weight:500;}
        .student-check-item .s-course { font-size:11px; color:rgba(255,255,255,0.5); font-weight:700; margin-left:auto; text-transform:uppercase; letter-spacing:0.5px;}
        
        .course-group-header { font-size:11px; font-weight:700; color:rgba(255,255,255,0.5); text-transform:uppercase; letter-spacing:1px; padding:12px 4px 6px; border-bottom:1px solid rgba(255,255,255,0.1); display:flex; align-items:center; gap:8px; margin-top:4px;}

        .modal-submit { width:100%; padding:14px; border:none; border-radius:12px; cursor:pointer; font-family:'Inter'; font-size:15px; font-weight:700; color:#fff; background:rgba(255,255,255,0.1); border:1px solid rgba(255,255,255,0.2); transition:all 0.2s; margin-top:12px; }
        .modal-submit:hover { background:rgba(255,255,255,0.15); transform:translateY(-2px); }

        /* Confirm modal */
        .confirm-modal { max-width:400px; text-align:center; }
        .confirm-modal .modal-icon { font-size:48px; margin-bottom:16px; opacity:0.9;}
        .confirm-modal h3 { font-size:20px; font-weight:700; color:#fff; margin-bottom:10px; }
        .confirm-modal p { font-size:14px; color:rgba(255,255,255,0.6); margin-bottom:28px; line-height:1.5; }
        .confirm-btns { display:flex; gap:12px; justify-content:center; }
        .confirm-btns button { padding:12px 24px; border-radius:12px; font-family:'Inter'; font-size:14px; font-weight:600; cursor:pointer; border:none; transition:all 0.2s; }
        .btn-cancel-modal { background:rgba(255,255,255,0.05); color:#fff; border:1px solid rgba(255,255,255,0.1)!important; }
        .btn-cancel-modal:hover { background:rgba(255,255,255,0.1); }
        .btn-confirm-del { background:rgba(239,68,68,0.15); color:#ef4444; border:1px solid rgba(239,68,68,0.3)!important; }
        .btn-confirm-del:hover { background:rgba(239,68,68,0.25); }

        /* Toast */
        .toast{position:fixed;top:24px;left:50%;transform:translateX(-50%);z-index:99999;display:flex;align-items:center;gap:10px;padding:14px 20px;border-radius:16px;font-size:14px;font-weight:600;box-shadow:0 8px 24px rgba(0,0,0,0.3);animation:toastIn 0.4s cubic-bezier(0.22,1,0.36,1) both,toastOut 0.4s 2.8s ease forwards;pointer-events:none;}
        .toast-green{background:rgba(16,185,129,0.1);border:1px solid rgba(16,185,129,0.2);color:#10b981;}
        .toast-red{background:rgba(239,68,68,0.1);border:1px solid rgba(239,68,68,0.2);color:#ef4444;}
        .toast-yellow{background:rgba(251,191,36,0.1);border:1px solid rgba(251,191,36,0.2);color:#fbbf24;}
        @keyframes toastIn{from{opacity:0;transform:translate(-50%,-12px);}to{opacity:1;transform:translate(-50%,0);}}
        @keyframes toastOut{from{opacity:1;transform:translate(-50%,0);}to{opacity:0;transform:translate(-50%,-8px);visibility:hidden;}}
    </style>
</head>
<body>
<div class="liquid-bg">
    <div class="liquid-blob blob-1"></div>
    <div class="liquid-blob blob-2"></div>
    <div class="liquid-blob blob-3"></div>
</div>

<?php if ($toast && isset($toastMap[$toast])): ?>
<div class="toast toast-<?= $toastMap[$toast][1] ?>"><?= $toastMap[$toast][0] ?></div>
<?php endif; ?>

<div class="modal-overlay" id="modalForm">
<div class="modal">
    <div class="modal-header">
        <h3 id="modalFormTitle">📂 Add New Project</h3>
        <button class="modal-close" onclick="closeModal('modalForm')"><i class="fas fa-xmark"></i></button>
    </div>
    <form method="POST" action="save_project.php">
        <input type="hidden" name="project_id" id="fProjectId">
        <div class="mfield"><label>Project Title *</label><input type="text" name="title" id="fTitle" placeholder="e.g. Library Management System" required></div>
        <div class="mfield"><label>Description</label><textarea name="description" id="fDesc" placeholder="Brief description of the project..."></textarea></div>
        <?php $sess = $_SESSION['active_course'] ?? 'All'; ?>
        <input type="hidden" name="course" value="<?= htmlspecialchars($sess !== 'All' ? $sess : 'BCA') ?>" id="fCourse">
        <div class="mfield"><label>Status</label>
            <select name="status" id="fStatus">
                <option value="Pending">Pending</option>
                <option value="Ongoing">Ongoing</option>
                <option value="Completed">Completed</option>
            </select>
        </div>
        <div class="mfield"><label>Deadline</label><input type="date" name="deadline" id="fDeadline"></div>
        <div class="mfield">
            <label>Assign Students</label>
            <div class="student-checklist" id="studentChecklist">
                <?php
                $sess = $_SESSION['active_course'] ?? 'All';
                $stCond = "";
                if ($sess !== 'All' && !empty($sess) && $sess !== 'Both') {
                    $safeC = mysqli_real_escape_string($conn, $sess);
                    $stCond = " WHERE course = '$safeC' ";
                } elseif (!$isAdmin) {
                    $safeC = mysqli_real_escape_string($conn, $_SESSION['faculty_dept']);
                    $stCond = " WHERE course = '$safeC' ";
                }
                $allStudents = mysqli_query($conn, "SELECT * FROM students $stCond ORDER BY course ASC, name ASC");
                $lastCourse = '';
                while ($s = mysqli_fetch_assoc($allStudents)):
                    if ($s['course'] !== $lastCourse) {
                        $lastCourse = $s['course'];
                        echo '<div class="course-group-header"><i class="fas fa-graduation-cap"></i> ' . htmlspecialchars($lastCourse) . ' Students</div>';
                    }
                    $p_img_modal = !empty($s['profile_image']) ? '../uploads/students/' . htmlspecialchars($s['profile_image']) : 'https://ui-avatars.com/api/?name='.urlencode($s['name']).'&background=random&color=fff&size=48';
                ?>
                <label class="student-check-item">
                    <input type="checkbox" name="students[]" value="<?= htmlspecialchars($s['student_id']) ?>" class="stu-cb" data-sid="<?= htmlspecialchars($s['student_id']) ?>">
                    <img src="<?= $p_img_modal ?>" alt="">
                    <span><?= htmlspecialchars($s['name']) ?></span>
                    <span class="s-course"><?= htmlspecialchars($s['course']) ?></span>
                </label>
                <?php endwhile; ?>
            </div>
        </div>
        <button type="submit" class="modal-submit" id="modalSubmitBtn"><i class="fas fa-plus" style="margin-right:8px;"></i> Add Project</button>
    </form>
</div>
</div>

<div class="modal-overlay" id="modalDelete">
<div class="modal confirm-modal">
    <div class="modal-icon">🗑️</div>
    <h3>Delete Project?</h3>
    <p>This project and all its student assignments will be permanently deleted.</p>
    <form method="POST">
        <input type="hidden" name="delete_id" id="deleteIdInput">
        <div class="confirm-btns">
            <button type="button" class="btn-cancel-modal" onclick="closeModal('modalDelete')">Cancel</button>
            <button type="submit" class="btn-confirm-del">Yes, Delete</button>
        </div>
    </form>
</div>
</div>

<div class="modal-overlay" id="modalClear">
<div class="modal confirm-modal">
    <div class="modal-icon">⚠️</div>
    <h3>Clear All Projects?</h3>
    <p>All <strong><?= $total ?> projects</strong> will be permanently deleted. This cannot be undone.</p>
    <form method="POST">
        <input type="hidden" name="clear_all" value="1">
        <div class="confirm-btns">
            <button type="button" class="btn-cancel-modal" onclick="closeModal('modalClear')">Cancel</button>
            <button type="submit" class="btn-confirm-del">Yes, Clear All</button>
        </div>
    </form>
</div>
</div>

<div class="modal-overlay" id="modalUpload">
<div class="modal">
    <div class="modal-header">
        <h3><i class="fas fa-upload" style="margin-right:10px; color:rgba(255,255,255,0.7);"></i> Upload File</h3>
        <button class="modal-close" onclick="closeModal('modalUpload')"><i class="fas fa-xmark"></i></button>
    </div>
    <form method="POST" action="upload_project_file.php" enctype="multipart/form-data">
        <input type="hidden" name="project_id" id="uploadProjectId">
        <div class="mfield">
            <label>Select File</label>
            <input type="file" name="project_file" required>
        </div>
        <button type="submit" class="modal-submit"><i class="fas fa-cloud-arrow-up" style="margin-right:8px;"></i> Upload File</button>
    </form>
</div>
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
                        Projects
                        <?php if($isAdmin): ?>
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
                        <?php endif; ?>
                    </h1>
                    <p style="margin-left:52px;">All college projects — <?= $total ?> total</p>
                </div>
                <div class="topbar-right">
                    <a href="?export=1" class="btn btn-view"><i class="fas fa-file-excel" style="color:rgba(255,255,255,0.5);"></i> Export</a>
                    <?php if($isAdmin): ?>
                    <button class="btn btn-danger" onclick="openModal('modalClear')"><i class="fas fa-trash"></i> Clear All</button>
                    <?php endif; ?>
                    <?php if(!$isStudent): ?>
                    <a href="add_project.php" class="btn btn-primary"><i class="fas fa-plus"></i> Add Project</a>
                    <?php endif; ?>
                </div>
            </div>

            <div class="mini-stats">
                <div class="mini-card"><div class="mini-card-label">Total Projects</div><div class="mini-card-val"><?= $total ?></div></div>
                <div class="mini-card"><div class="mini-card-label">Pending</div><div class="mini-card-val" style="color:#fbbf24"><?= $pending ?></div></div>
                <div class="mini-card"><div class="mini-card-label">Ongoing</div><div class="mini-card-val" style="color:#60a5fa"><?= $ongoing ?></div></div>
                <div class="mini-card"><div class="mini-card-label">Completed</div><div class="mini-card-val" style="color:#10b981"><?= $completed ?></div></div>
            </div>

            <div class="filters">
                <div class="search-box">
                    <i class="fas fa-search"></i>
                    <input type="text" id="searchInput" placeholder="Search projects...">
                </div>
                <select class="filter-select" id="statusFilter">
                    <option value="">All Status</option>
                    <option value="pending">Pending</option>
                    <option value="ongoing">Ongoing</option>
                    <option value="completed">Completed</option>
                </select>
            </div>

            <div class="projects-grid" id="projectsGrid">
                <?php mysqli_data_seek($projects, 0); while ($p = mysqli_fetch_assoc($projects)):
                    $statusLower = strtolower($p['status']);
                    $courseLower = strtolower($p['course']);
                    $members = mysqli_query($conn, "SELECT s.name, s.student_id, s.profile_image FROM project_students ps JOIN students s ON ps.student_id=s.student_id WHERE ps.project_id={$p['id']}");
                    $memberList = [];
                    while ($m = mysqli_fetch_assoc($members)) $memberList[] = $m;
                ?>
                <div class="project-card status-<?= $statusLower ?>" data-status="<?= $statusLower ?>" data-course="<?= $courseLower ?>" data-title="<?= strtolower(htmlspecialchars($p['title'])) ?>">
                    <div class="card-top">
                        <div class="card-title"><?= htmlspecialchars($p['title']) ?></div>
                        <span class="card-course course-<?= $courseLower === 'both' ? 'both' : $courseLower ?>"><?= htmlspecialchars($p['course']) ?></span>
                    </div>
                    <?php if ($p['description']): ?>
                    <div class="card-desc"><?= htmlspecialchars($p['description']) ?></div>
                    <?php endif; ?>
                    <div class="card-meta">
                        <span class="status-pill pill-<?= $statusLower ?>">
                            <i class="fas <?= $statusLower==='pending'?'fa-clock':($statusLower==='ongoing'?'fa-spinner':'fa-circle-check') ?>"></i>
                            <?= htmlspecialchars($p['status']) ?>
                        </span>
                        <?php if ($p['deadline']): ?>
                        <span class="meta-item"><i class="fas fa-calendar"></i> <?= date('d M Y', strtotime($p['deadline'])) ?></span>
                        <?php endif; ?>
                        <span class="meta-item"><i class="fas fa-users"></i> <?= count($memberList) ?> students</span>
                    </div>

                    <div class="card-progress">
                        <div class="progress-label"><span>Progress</span><span><?= $statusLower==='pending'?'10%':($statusLower==='ongoing'?'55%':'100%') ?></span></div>
                        <div class="progress-track"><div class="progress-fill fill-<?= $statusLower ?>"></div></div>
                    </div>

                    <?php if (!empty($memberList)): ?>
                    <div class="members-row">
                        <?php foreach (array_slice($memberList, 0, 3) as $m): 
                            $p_img_chip = !empty($m['profile_image']) ? '../uploads/students/' . htmlspecialchars($m['profile_image']) : 'https://ui-avatars.com/api/?name='.urlencode($m['name']).'&background=random&color=fff&size=36';
                        ?>
                        <span class="member-chip">
                            <img src="<?= $p_img_chip ?>" alt="">
                            <?= htmlspecialchars(explode(' ', $m['name'])[0]) ?>
                        </span>
                        <?php endforeach; ?>
                        <?php if (count($memberList) > 3): ?>
                        <span class="more-chip">+<?= count($memberList)-3 ?> more</span>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>

                    <?php if (!empty($p['project_file'])): 
                        $ext = strtolower(pathinfo($p['project_file'], PATHINFO_EXTENSION));
                        $isImage = in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp']);
                        $fileUrl = "../uploads/projects/" . htmlspecialchars($p['project_file']);
                    ?>
                    <div class="file-preview-box">
                        <form method="POST" action="delete_project_file.php" onsubmit="return confirm('Are you sure you want to delete this attached file?');">
                            <input type="hidden" name="project_id" value="<?= $p['id'] ?>">
                            <button type="submit" class="btn-del-file" title="Delete File"><i class="fas fa-trash-alt"></i></button>
                        </form>
                        <?php if ($isImage): ?>
                            <a href="<?= $fileUrl ?>" target="_blank" class="file-preview-img-link" title="Click to view image">
                                <div class="file-preview-img" style="background-image: url('<?= $fileUrl ?>');"></div>
                            </a>
                        <?php else: ?>
                            <a href="<?= $fileUrl ?>" target="_blank" class="file-preview-doc-link" title="Click to view file">
                                <div class="doc-icon"><i class="fas fa-file-alt"></i></div>
                                <div class="doc-info">
                                    <span class="doc-name"><?= htmlspecialchars($p['project_file']) ?></span>
                                    <span class="doc-view">Click to view attached file</span>
                                </div>
                            </a>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>

                    <div class="card-actions">
                        <button class="card-action-btn action-upload" onclick="openUploadModal(<?= $p['id'] ?>)">
                            <i class="fas fa-upload"></i> Upload
                        </button>
                        <?php if(!$isStudent): ?>
                        <button class="card-action-btn action-edit" onclick='openEditModal(<?= json_encode([
                            "id"=>$p['id'],"title"=>$p['title'],"description"=>$p['description'],
                            "course"=>$p['course'],"status"=>$p['status'],"deadline"=>$p['deadline'],
                            "students"=>array_column($memberList,'student_id')
                        ]) ?>)'>
                            <i class="fas fa-pen"></i> Edit
                        </button>
                        <button class="card-action-btn action-del" onclick="confirmDelete(<?= $p['id'] ?>)">
                            <i class="fas fa-trash-alt"></i> Delete
                        </button>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>

            <?php if ($total == 0): ?>
            <div class="empty-state"><div class="emoji">📂</div><p>No projects yet. Click <strong>Add Project</strong> to get started!</p></div>
            <?php endif; ?>
        </div>
    </main>
</div>

<script>
// Filter
function applyFilters() {
    const q = document.getElementById('searchInput').value.toLowerCase();
    const status = document.getElementById('statusFilter').value;
    let visible = 0;
    document.querySelectorAll('.project-card').forEach(card => {
        const matchQ = card.dataset.title.includes(q) || card.textContent.toLowerCase().includes(q);
        const matchS = !status || card.dataset.status === status;
        card.style.display = (matchQ && matchS) ? '' : 'none';
        if (matchQ && matchS) visible++;
    });
}
document.getElementById('searchInput')?.addEventListener('input', applyFilters);
document.getElementById('statusFilter')?.addEventListener('change', applyFilters);

// Modals
function openModal(id)  { document.getElementById(id).classList.add('show'); }
function closeModal(id) { document.getElementById(id).classList.remove('show'); }
document.querySelectorAll('.modal-overlay').forEach(el => {
    el.addEventListener('click', e => { if (e.target === el) el.classList.remove('show'); });
});

function openEditModal(data) {
    document.getElementById('modalFormTitle').textContent = '✏️ Edit Project';
    document.getElementById('modalSubmitBtn').innerHTML = '<i class="fas fa-floppy-disk" style="margin-right:8px;"></i> Save Changes';
    document.getElementById('fProjectId').value = data.id;
    document.getElementById('fTitle').value = data.title;
    document.getElementById('fDesc').value = data.description || '';
    document.getElementById('fCourse').value = data.course;
    document.getElementById('fStatus').value = data.status;
    document.getElementById('fDeadline').value = data.deadline || '';
    document.querySelectorAll('.stu-cb').forEach(cb => {
        cb.checked = data.students.includes(cb.dataset.sid);
    });
    openModal('modalForm');
}

function openUploadModal(id) {
    document.getElementById('uploadProjectId').value = id;
    openModal('modalUpload');
}

function confirmDelete(id) {
    document.getElementById('deleteIdInput').value = id;
    openModal('modalDelete');
}
</script>
</body>
</html>




