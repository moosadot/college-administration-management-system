<?php
ob_start();
session_start();
if (!isset($_SESSION['student_id']) && !isset($_SESSION['admin'])) { header("Location: ../index.php"); exit; }
include '../db.php';

$student_id = $_SESSION['student_id'] ?? 0;
$student_name = $_SESSION['student_name'] ?? 'Administrator';
$student_course = $_SESSION['student_course'] ?? 'All';

$project_id = (int)($_GET['id'] ?? 0);
if (!$project_id) { header("Location: projects.php"); exit; }

$p_q = mysqli_query($conn, "SELECT p.* FROM projects p WHERE p.id = $project_id");
$project = mysqli_fetch_assoc($p_q);
if (!$project) { header("Location: projects.php"); exit; }

$msg = '';
$msgType = '';

if (isset($_POST['upload'])) {
    if (isset($_FILES['project_file']) && $_FILES['project_file']['error'] == 0) {
        $allowed = ['pdf','doc','docx','zip','rar','jpg','png'];
        $ext = strtolower(pathinfo($_FILES['project_file']['name'], PATHINFO_EXTENSION));
        
        if (in_array($ext, $allowed)) {
            $newFileName = time() . '_' . basename($_FILES['project_file']['name']);
            $targetDir = "../uploads/projects/";
            
            if (!is_dir($targetDir)) { mkdir($targetDir, 0777, true); }
            
            if (move_uploaded_file($_FILES['project_file']['tmp_name'], $targetDir . $newFileName)) {
                // Remove old file if it exists
                if (!empty($project['project_file']) && file_exists($targetDir . $project['project_file'])) {
                    unlink($targetDir . $project['project_file']);
                }
                
                mysqli_query($conn, "UPDATE projects SET project_file = '$newFileName' WHERE id = $project_id");
                // Option: to update status to Completed upon upload
                // mysqli_query($conn, "UPDATE projects SET status = 'Completed' WHERE id = $project_id");
                
                header("Location: view_project.php?id=$project_id&toast=uploaded");
                exit;
            } else {
                $msg = "Error moving the uploaded file.";
                $msgType = "error";
            }
        } else {
            $msg = "Invalid file format. Allowed: " . implode(", ", $allowed);
            $msgType = "error";
        }
    } else {
        $msg = "Please select a valid file to upload.";
        $msgType = "error";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Project – Nova Crest</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <style>
        *, *::before, *::after { margin:0; padding:0; box-sizing:border-box; }
        :root {
            --deep:#0d0f12; --purple1:#2f3542; --purple2:#57606f; --purple3:#a4b0be;
            --glass-bg:rgba(255,255,255,0.02); --glass-border:rgba(255,255,255,0.08);
            --text:#f0e6ff; --muted:rgba(220,190,255,0.60);
            --sidebar-bg:rgba(10,10,15,0.2); --sidebar-w:250px;
            --green:#7dffb3; --red:#ff8787; --blue:#60a5fa;
        }
        
        html, body { height:100%; font-family:'Outfit',sans-serif; background:var(--deep); color:var(--text); overflow:hidden; }

        .blob-wrap { position:fixed; inset:0; pointer-events:none; z-index:0; }
        .blob { position:absolute; border-radius:50%; filter:blur(90px); opacity:0.4; animation:drift 16s ease-in-out infinite alternate; }
        .blob-1 { width:520px;height:520px; background:radial-gradient(circle,#2f3542,#1e222b 60%,transparent); top:-120px;right:-80px; }
        .blob-2 { width:420px;height:420px; background:radial-gradient(circle,#57606f,#2f3542 55%,transparent); bottom:-100px;left:-60px; animation-duration:14s; }
        
        @keyframes drift { 0%{transform:translate(0,0) scale(1);} 100%{transform:translate(20px,-10px) scale(1.03);} }
        body::after { content:''; position:fixed; inset:0; background-image:url("data:image/svg+xml,%3Csvg viewBox='0 0 256 256' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.9' numOctaves='4' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)' opacity='0.04'/%3E%3C/svg%3E"); pointer-events:none; z-index:1; opacity:0.35; }

        .layout { display:flex; height:100vh; overflow:hidden; position:relative; z-index:2; }

        .sidebar { width:var(--sidebar-w); height:100%; flex-shrink:0; background:var(--sidebar-bg); backdrop-filter:blur(30px) saturate(1.5); border-right:1px solid var(--glass-border); padding:28px 18px; display:flex; flex-direction:column; gap:4px; overflow-y:auto; }
        .sidebar-brand { display:flex; align-items:center; gap:12px; padding:0 8px 24px; border-bottom:1px solid var(--glass-border); margin-bottom:10px; }
        .brand-icon { width:48px; height:48px; display:flex; align-items:center; justify-content:center; }
        .brand-icon img { width:100%; height:100%; object-fit:contain; border-radius:50%; border:1.5px solid rgba(255,255,255,0.3); }
        .brand-text strong { display:block; font-size:11.5px; font-weight:800; color:var(--text); letter-spacing:0.04em; white-space:nowrap; text-transform:uppercase; }
        .brand-text span { font-size:10px; color:var(--muted); letter-spacing:0.05em; }

        .nav-link { display:flex; align-items:center; gap:11px; padding:11px 12px; border-radius:11px; color:var(--muted); text-decoration:none; font-size:13.5px; font-weight:500; transition:all 0.2s; position:relative; border:1px solid transparent; }
        .nav-link i { width:17px; text-align:center; font-size:14px; }
        .nav-link:hover { background:rgba(255,255,255,0.18); color:var(--text); border-color:rgba(255,255,255,0.18); }
        .nav-link.active { background:rgba(255,255,255,0.22); color:#fff; border-color:rgba(255,255,255,0.25); box-shadow:0 0 16px rgba(255,255,255,0.15); }
        
        .main { flex:1; height:100%; padding:32px 28px; overflow-y:scroll; animation:fadeUp 0.4s cubic-bezier(0.22,1,0.36,1) forwards; display:flex; flex-direction:column; align-items:center;}
        @keyframes fadeUp { from{opacity:0;transform:translateY(16px);} to{opacity:1;transform:translateY(0);} }
        
        .topbar { width:100%; max-width:600px; display:flex; align-items:center; gap:14px; margin-bottom:28px; }
        .back-btn { width: 44px; height: 44px; border-radius: 12px; background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.15); color: #fff; display: flex; align-items: center; justify-content: center; text-decoration: none; transition: 0.3s cubic-bezier(0.4, 0, 0.2, 1); backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px); font-size: 16px; flex-shrink:0; }
        .back-btn:hover { background: rgba(255,255,255,0.15); transform: translateX(-4px); box-shadow: 0 4px 12px rgba(0,0,0,0.15); border-color: rgba(255,255,255,0.3); color: #fff; }
        .page-title h2 { font-size:22px; font-weight:700; background:linear-gradient(135deg,#f0e6ff,#c084fc); -webkit-background-clip:text; -webkit-text-fill-color:transparent; }
        
        .form-card { width:100%; max-width:600px; background:var(--glass-bg); backdrop-filter:blur(24px) saturate(1.5); border:1px solid var(--glass-border); border-radius:24px; padding:36px; padding-bottom:32px; box-shadow:0 8px 32px rgba(0,0,0,0.2); position:relative; overflow:hidden; }
        .form-card::before { content:''; position:absolute; top:0; left:15%; right:15%; height:1px; background:linear-gradient(90deg,transparent,rgba(200,160,255,0.5),transparent); }
        
        .form-header { text-align:center; margin-bottom:30px; }
        .form-header h3 { font-size:20px; font-weight:700; color:#fff; margin-bottom:8px; }
        .form-header p { font-size:14px; color:var(--muted); }
        
        .msg { display:flex; align-items:center; gap:9px; font-size:13px; font-weight:500; padding:11px 15px; border-radius:11px; margin-bottom:20px; }
        .msg.error { color:var(--red); background:rgba(255,135,135,0.10); border:1px solid rgba(255,135,135,0.22); }
        
        .upload-area { position:relative; width:100%; height:200px; border:2px dashed var(--glass-border); border-radius:16px; background:rgba(20,20,25,0.3); display:flex; flex-direction:column; align-items:center; justify-content:center; cursor:pointer; transition:all 0.2s; margin-bottom:24px; text-align:center; }
        .upload-area:hover, .upload-area.active { border-color:var(--purple3); background:rgba(255,255,255,0.1); }
        .upload-area i { font-size:40px; color:var(--purple3); margin-bottom:14px; opacity:0.8; }
        .upload-text { font-size:15px; font-weight:600; color:var(--text); margin-bottom:6px; }
        .upload-sub { font-size:12px; color:var(--muted); }
        
        input[type="file"] { position:absolute; inset:0; width:100%; height:100%; opacity:0; cursor:pointer; }
        
        .btn-submit { display:flex; align-items:center; justify-content:center; gap:8px; width:100%; padding:14px; border-radius:13px; font-size:15px; font-weight:700; background:linear-gradient(135deg,var(--purple1),var(--purple2)); color:#fff; border:none; cursor:pointer; transition:all 0.2s; box-shadow:0 4px 15px rgba(255,255,255,0.3); }
        .btn-submit:hover { transform:translateY(-2px); box-shadow:0 8px 25px rgba(255,255,255,0.4); }
    </style>
</head>
<body>

<div class="blob-wrap">
    <div class="blob blob-1"></div><div class="blob blob-2"></div>
</div>

<div class="layout">
    <?php $relPath = "../"; include '../includes/sidebar.php'; ?>

    <main class="main">
        <div class="topbar">
            <a href="view_project.php?id=<?= $project_id ?>" class="back-btn"><i class="fas fa-arrow-left"></i></a>
            <div class="page-title">
                <h2>Submit Work</h2>
            </div>
        </div>

        <div class="form-card">
            <div class="form-header">
                <h3><?= htmlspecialchars($project['title']) ?></h3>
                <p>Upload your finalized project deliverables</p>
            </div>
            
            <?php if ($msg): ?>
                <div class="msg <?= $msgType ?>"><i class="fas fa-circle-exclamation"></i> <?= htmlspecialchars($msg) ?></div>
            <?php endif; ?>
            
            <form method="POST" enctype="multipart/form-data">
                <div class="upload-area" id="dropArea">
                    <i class="fas fa-cloud-upload-alt"></i>
                    <div class="upload-text" id="fileName">Click to Browse or Drag & Drop File</div>
                    <div class="upload-sub">PDF, DOC, ZIP, RAR, JPG, PNG (Max 10MB)</div>
                    <input type="file" name="project_file" id="fileInput" required>
                </div>
                
                <button type="submit" name="upload" class="btn-submit"><i class="fas fa-paper-plane"></i> Submit Final Project</button>
            </form>
        </div>
    </main>
</div>

<script>
    const fileInput = document.getElementById('fileInput');
    const fileName = document.getElementById('fileName');
    const dropArea = document.getElementById('dropArea');

    fileInput.addEventListener('change', function() {
        if(this.files && this.files.length > 0) {
            fileName.textContent = this.files[0].name;
            fileName.style.color = 'var(--purple3)';
            dropArea.style.borderColor = 'var(--purple3)';
            dropArea.style.background = 'rgba(255,255,255,0.1)';
        }
    });
</script>
</body>
</html>


