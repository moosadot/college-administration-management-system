<?php
ob_start();
session_start();
if (!isset($_SESSION['admin']) && !isset($_SESSION['faculty'])) { header("Location: ../index.php"); exit; }
$isAdmin = isset($_SESSION['admin']);

include '../db.php';

$success = '';
$error = '';

if (isset($_POST['submit'])) {
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    $course = mysqli_real_escape_string($conn, $_POST['course']);
    $status = mysqli_real_escape_string($conn, $_POST['status']);
    $deadline = mysqli_real_escape_string($conn, $_POST['deadline']);
    $assigned_students = isset($_POST['students']) ? $_POST['students'] : [];

    $q = "INSERT INTO projects (title, description, course, status, deadline) 
          VALUES ('$title', '$description', '$course', '$status', '$deadline')";

    if (mysqli_query($conn, $q)) {
        $new_id = mysqli_insert_id($conn);
        if (!empty($assigned_students)) {
            foreach ($assigned_students as $student_id) {
                $sid_safe = mysqli_real_escape_string($conn, $student_id);
                mysqli_query($conn, "INSERT INTO project_students (project_id, student_id) VALUES ($new_id, '$sid_safe')");
            }
        }
        header("Location: view_projects.php?toast=added");
        exit;
    } else {
        $error = "Error: " . mysqli_error($conn);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Project – Nova Crest University</title>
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

        /* --- LIQUID BACKGROUND --- */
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
        
        .top-container { width: 100%; max-width: 600px; }

        /* Header Section */
        .header-section { display: flex; align-items: center; gap: 16px; margin-bottom: 32px; }
        .header-info h1 { font-size: 28px; font-weight: 700; margin-bottom: 4px; letter-spacing: -0.5px; display: flex; align-items: center; }
        .header-info p { color: rgba(255,255,255,0.6); font-size: 14px; }

        .back-btn { width: 44px; height: 44px; border-radius: 12px; background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.15); color: #fff; display: flex; align-items: center; justify-content: center; text-decoration: none; transition: 0.3s cubic-bezier(0.4, 0, 0.2, 1); backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px); font-size: 16px; flex-shrink: 0; }
        .back-btn:hover { background: rgba(255,255,255,0.15); transform: translateX(-4px); box-shadow: 0 4px 12px rgba(0,0,0,0.15); border-color: rgba(255,255,255,0.3); color: #fff; }

        /* Form Card */
        .form-card { width: 100%; background: rgba(255, 255, 255, 0.02); backdrop-filter: blur(40px) saturate(120%); -webkit-backdrop-filter: blur(40px) saturate(120%); border: 1px solid rgba(255,255,255,0.08); border-top: 1px solid rgba(255,255,255,0.25); border-left: 1px solid rgba(255,255,255,0.15); border-radius: 24px; padding: 40px; box-shadow: 0 10px 30px rgba(0,0,0,0.2); }
        
        .form-card-title { display: flex; align-items: center; gap: 12px; font-size: 18px; font-weight: 700; color: #fff; margin-bottom: 32px; padding-bottom: 20px; border-bottom: 1px solid rgba(255,255,255,0.08); }
        .form-card-title .icon { width: 44px; height: 44px; border-radius: 12px; background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); display: flex; align-items: center; justify-content: center; font-size: 20px; }

        .field { margin-bottom: 24px; }
        .field label { display: block; font-size: 13px; font-weight: 600; color: rgba(255,255,255,0.7); margin-bottom: 10px; }
        .input-wrap { position: relative; }
        .input-wrap i { position: absolute; left: 16px; top: 50%; transform: translateY(-50%); color: rgba(255,255,255,0.4); font-size: 14px; pointer-events: none; }
        .input-wrap i.fa-align-left { top: 22px; }
        
        input, select, textarea { 
            width: 100%; padding: 14px 16px 14px 44px; border-radius: 14px; border: 1px solid rgba(255,255,255,0.15); background: rgba(255,255,255,0.05); color: #fff; font-family: 'Inter', sans-serif; font-size: 14px; outline: none; transition: all 0.25s; 
        }
        textarea { min-height: 100px; resize: vertical; }
        select { appearance: none; background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='rgba(255,255,255,0.5)' stroke-width='2'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E"); background-repeat: no-repeat; background-position: right 16px center; padding-right: 40px; }
        select option { background: #1e222b; color: #fff; }
        input:focus, select:focus, textarea:focus { border-color: rgba(255,255,255,0.3); background: rgba(255,255,255,0.08); }
        input::placeholder, textarea::placeholder { color: rgba(255,255,255,0.3); }
        input[type="date"] { color-scheme: dark; }

        .student-checklist { max-height: 240px; overflow-y: auto; padding: 12px; background: rgba(255,255,255,0.02); border: 1px solid rgba(255,255,255,0.1); border-radius: 14px; display:flex; flex-direction:column; gap:8px;}
        .student-checklist::-webkit-scrollbar { width:8px; height:8px; }
        .student-checklist::-webkit-scrollbar-track { background:transparent; }
        .student-checklist::-webkit-scrollbar-thumb { background:rgba(255,255,255,0.2); border-radius:10px; border:2px solid transparent; background-clip:content-box; }
        
        .student-item { display: flex; align-items: center; gap: 12px; padding: 10px 12px; border-radius: 10px; cursor: pointer; transition: 0.2s; border:1px solid transparent;}
        .student-item:hover { background: rgba(255,255,255,0.05); border-color:rgba(255,255,255,0.1);}
        .student-item img { width: 32px; height: 32px; border-radius: 8px; border: 1px solid rgba(255,255,255,0.1); }
        .student-item span { font-size: 14px; color: #fff; font-weight:500;}
        .student-item input[type="checkbox"] { appearance:none; -webkit-appearance:none; width:18px !important; height:18px !important; padding:0 !important; border:2px solid rgba(255,255,255,0.3); border-radius:6px; background:transparent; cursor:pointer; display:grid; place-content:center; transition:0.2s; margin:0; margin-right:4px; flex-shrink:0;}
        .student-item input[type="checkbox"]::before { content:""; width:10px; height:10px; transform:scale(0); transition:0.15s transform ease-in-out; background-color:#fff; clip-path:polygon(14% 44%, 0 65%, 50% 100%, 100% 16%, 80% 0%, 43% 62%); }
        .student-item input[type="checkbox"]:checked { background:rgba(255,255,255,0.2); border-color:#fff; }
        .student-item input[type="checkbox"]:checked::before { transform:scale(1); }
        
        .course-badge { font-size: 11px; color: rgba(255,255,255,0.6); font-weight:700; text-transform:uppercase; letter-spacing:0.5px; padding: 2px 6px; border-radius: 6px; margin-left: auto; }

        .id-preview { display: flex; align-items: center; gap: 10px; padding: 12px 16px; border-radius: 12px; background: rgba(255,255,255,0.02); border: 1px solid rgba(255,255,255,0.1); font-size: 13px; color: rgba(255,255,255,0.6); margin-bottom: 28px; }
        .id-preview span { color: #fff; font-weight: 700; }

        .msg { display: flex; align-items: center; gap: 10px; font-size: 14px; font-weight: 600; padding: 14px 18px; border-radius: 12px; margin-bottom: 24px; }
        .msg.success { color: #10b981; background: rgba(16, 185, 129, 0.1); border: 1px solid rgba(16, 185, 129, 0.2); }
        .msg.error { color: #ef4444; background: rgba(239, 68, 68, 0.1); border: 1px solid rgba(239, 68, 68, 0.2); }

        .form-actions { display: flex; gap: 12px; margin-top: 16px; }
        .btn-submit { flex: 1; padding: 16px; border-radius: 14px; cursor: pointer; font-family: 'Inter', sans-serif; font-size: 15px; font-weight: 700; color: #fff; background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.25); transition: all 0.2s; }
        .btn-submit:hover { transform: translateY(-2px); background: rgba(255,255,255,0.15); }
        .btn-reset { padding: 16px 24px; border: 1px solid rgba(255,255,255,0.1); border-radius: 14px; cursor: pointer; color: rgba(255,255,255,0.6); background: rgba(255,255,255,0.05); transition: all 0.2s; }
        .btn-reset:hover { background: rgba(255,255,255,0.1); color:#fff;}

        .view-link { display: flex; align-items: center; justify-content: center; gap: 8px; margin-top: 24px; font-size: 14px; color: rgba(255,255,255,0.5); text-decoration: none; transition: color 0.2s; font-weight:500;}
        .view-link:hover { color: #fff; }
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
                <a href="view_projects.php" class="back-btn"><i class="fas fa-arrow-left"></i></a>
                <div class="header-info">
                    <h1>Add New Project</h1>
                    <p>Create and assign a new academic project</p>
                </div>
            </div>

            <div class="form-card">
                <div class="form-card-title">
                    <div class="icon"><i class="fas fa-folder-open"></i></div>
                    Project Details
                </div>

                <?php if ($success): ?><div class="msg success"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($success) ?></div><?php endif; ?>
                <?php if ($error): ?><div class="msg error"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div><?php endif; ?>



                <form method="POST">
                    <div class="field">
                        <label>Project Title</label>
                        <div class="input-wrap">
                            <i class="fas fa-heading"></i>
                            <input type="text" name="title" placeholder="e.g. AI Chatbot" required>
                        </div>
                    </div>
                    <div class="field">
                        <label>Description</label>
                        <div class="input-wrap">
                            <i class="fas fa-align-left"></i>
                            <textarea name="description" placeholder="Brief objectives..."></textarea>
                        </div>
                    </div>
                    <div class="field">
                        <label>Course Context</label>
                        <div class="input-wrap">
                            <i class="fas fa-graduation-cap"></i>
                            <?php $sess = $_SESSION['active_course'] ?? 'All'; ?>
                            <?php if ($sess !== 'All' && !empty($sess)): ?>
                                <select disabled style="opacity:0.8; cursor:not-allowed;">
                                    <option value="<?= htmlspecialchars($sess) ?>" selected><?= htmlspecialchars($sess) ?></option>
                                </select>
                                <input type="hidden" name="course" value="<?= htmlspecialchars($sess) ?>">
                            <?php else: ?>
                                <select name="course" required>
                                    <option value="" disabled selected>Select Course</option>
                                    <option value="BCA">BCA</option><option value="BBA">BBA</option><option value="BCom">BCom</option>
                                </select>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="field">
                        <label>Status</label>
                        <div class="input-wrap">
                            <i class="fas fa-spinner"></i>
                            <select name="status">
                                <option value="Pending">Pending</option><option value="Ongoing">Ongoing</option><option value="Completed">Completed</option>
                            </select>
                        </div>
                    </div>
                    <div class="field">
                        <label>Deadline</label>
                        <div class="input-wrap">
                            <i class="fas fa-calendar-day"></i>
                            <input type="date" name="deadline">
                        </div>
                    </div>
                    <div class="field">
                        <label>Assign Students</label>
                        <div class="student-checklist">
                            <?php
                            $stCond = "";
                            if ($sess !== 'All' && !empty($sess)) {
                                $stCond = " WHERE course = '$sess' ";
                            }
                            $stuRes = mysqli_query($conn, "SELECT * FROM students $stCond ORDER BY course ASC, name ASC");
                            while ($s = mysqli_fetch_assoc($stuRes)):
                                $img = !empty($s['profile_image']) ? '../uploads/students/' . $s['profile_image'] : 'https://ui-avatars.com/api/?name='.urlencode($s['name']).'&background=random&color=fff&size=48';
                            ?>
                            <label class="student-item">
                                <input type="checkbox" name="students[]" value="<?= $s['student_id'] ?>">
                                <img src="<?= $img ?>" alt="">
                                <span><?= htmlspecialchars($s['name']) ?></span>
                                <div class="course-badge"><?= htmlspecialchars($s['course']) ?></div>
                            </label>
                            <?php endwhile; ?>
                        </div>
                    </div>
                    <div class="form-actions">
                        <button type="submit" name="submit" class="btn-submit">Create Project</button>
                        <button type="reset" class="btn-reset"><i class="fas fa-undo"></i></button>
                    </div>
                </form>
                <a href="view_projects.php" class="view-link"><i class="fas fa-arrow-left"></i> Back to Projects List</a>
            </div>
        </div>
    </main>
</div>
</body>
</html>




