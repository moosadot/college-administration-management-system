<?php
ob_start();
session_start();
if (!isset($_SESSION['student_id']) && !isset($_SESSION['admin'])) { header("Location: ../index.php"); exit; }
include '../db.php';

$student_id = $_SESSION['student_id'] ?? 0;
$student_name = $_SESSION['student_name'] ?? 'Administrator';
$student_code = $_SESSION['student_code'] ?? 'ADMIN';
$student_course = $_SESSION['student_course'] ?? 'All';
$student_semester = $_SESSION['student_semester'] ?? 1;

$project_id = (int)($_GET['id'] ?? 0);
if (!$project_id) { header("Location: projects.php"); exit; }

// Fetch Project
$p_q = mysqli_query($conn, "SELECT * FROM projects WHERE id = $project_id");
$project = mysqli_fetch_assoc($p_q);

if (!$project) { header("Location: projects.php"); exit; }

// Fetch Students assigned to this project
$members = mysqli_query($conn, "SELECT s.name, s.student_id, s.profile_image FROM project_students ps JOIN students s ON ps.student_id=s.student_id WHERE ps.project_id=$project_id");
$memberList = [];
while ($m = mysqli_fetch_assoc($members)) {
    $memberList[] = $m;
}

$statusLower = strtolower($project['status']);
$statusClr = ($statusLower === 'completed') ? 'var(--green)' : (($statusLower === 'ongoing') ? 'var(--blue)' : 'var(--yellow)');
$prog = ($statusLower === 'completed') ? 100 : (($statusLower === 'ongoing') ? 60 : 10);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Project Details – Nova Crest</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <style>
        *, *::before, *::after { margin:0; padding:0; box-sizing:border-box; }
        :root {
            --deep:#0d0f12; --purple1:#2f3542; --purple2:#57606f; --purple3:#a4b0be;
            --glass-bg:rgba(255,255,255,0.02); --glass-border:rgba(255,255,255,0.08);
            --text:#f0e6ff; --muted:rgba(220,190,255,0.60);
            --sidebar-bg:rgba(10,10,15,0.2); --sidebar-w:250px;
            --green:#7dffb3; --red:#ff8787; --yellow:#fbbf24; --blue:#60a5fa;
        }
        
        html, body { height:100%; font-family:'Outfit',sans-serif; background:var(--deep); color:var(--text); overflow:hidden; }
        
        /* Custom Scrollbar */
        ::-webkit-scrollbar { width:8px; height:8px; }
        ::-webkit-scrollbar-track { background:rgba(0,0,0,0.1); }
        ::-webkit-scrollbar-thumb { background:rgba(255,255,255,0.25); border-radius:10px; border:2px solid transparent; background-clip:content-box; }
        ::-webkit-scrollbar-thumb:hover { background:rgba(255,255,255,0.45); }

        .blob-wrap { position:fixed; inset:0; pointer-events:none; z-index:0; }
        .blob { position:absolute; border-radius:50%; filter:blur(90px); opacity:0.45; animation:drift 16s ease-in-out infinite alternate; }
        .blob-1 { width:550px; height:550px; background:radial-gradient(circle,#2f3542,#1e222b 60%,transparent); top:-150px; right:-100px; animation-duration:18s; }
        .blob-2 { width:450px; height:450px; background:radial-gradient(circle,#57606f,#2f3542 55%,transparent); bottom:-120px; left:-80px; animation-duration:14s; animation-delay:-5s; }
        .blob-3 { width:300px; height:300px; background:radial-gradient(circle,#1e222b,#0d0f12 60%,transparent); top:45%; left:48%; animation-duration:20s; animation-delay:-9s; }
        .blob-4 { width:220px; height:220px; background:radial-gradient(circle,#4b5261,#2f3542 60%,transparent); top:20%; left:12%; animation-duration:11s; animation-delay:-3s; }
        @keyframes drift { 0%{transform:translate(0,0) scale(1);} 33%{transform:translate(40px,-30px) scale(1.06);} 66%{transform:translate(-25px,40px) scale(0.96);} 100%{transform:translate(20px,-10px) scale(1.03);} }
        body::after { content:''; position:fixed; inset:0; background-image:url("data:image/svg+xml,%3Csvg viewBox='0 0 256 256' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.9' numOctaves='4' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)' opacity='0.04'/%3E%3C/svg%3E"); pointer-events:none; z-index:1; opacity:0.35; }
        
        .layout { display:flex; height:100vh; overflow:hidden; position:relative; z-index:2; }
        
        /* Main Layout */
        .main { flex:1; height:100%; padding:32px 28px; overflow-y:scroll; scrollbar-gutter:stable; animation:fadeUp 0.4s cubic-bezier(0.22,1,0.36,1) forwards; }
        @keyframes fadeUp { from{opacity:0;transform:translateY(18px);} to{opacity:1;transform:translateY(0);} }
        
        /* Topbar */
        .topbar { display:flex; align-items:center; gap:14px; margin-bottom:28px; }
        .back-btn { width: 44px; height: 44px; border-radius: 12px; background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.15); color: #fff; display: flex; align-items: center; justify-content: center; text-decoration: none; transition: 0.3s cubic-bezier(0.4, 0, 0.2, 1); backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px); font-size: 16px; flex-shrink:0; }
        .back-btn:hover { background: rgba(255,255,255,0.15); transform: translateX(-4px); box-shadow: 0 4px 12px rgba(0,0,0,0.15); border-color: rgba(255,255,255,0.3); color: #fff; }
        .page-title h2 { font-size:24px; font-weight:700; background:linear-gradient(135deg,#f0e6ff,#c084fc); -webkit-background-clip:text; -webkit-text-fill-color:transparent; }
        
        .content-grid { display:grid; grid-template-columns:1fr 340px; gap:24px; align-items:start; padding-bottom:40px; }
        @media(max-width:1000px) { .content-grid { grid-template-columns:1fr; } }
        
        /* Glass Panels */
        .glass-panel { background:var(--glass-bg); backdrop-filter:blur(24px) saturate(1.5); border:1px solid var(--glass-border); border-radius:22px; padding:32px; position:relative; overflow:hidden; }
        .glass-panel::before { content:''; position:absolute; top:0; left:15%; right:15%; height:1px; background:linear-gradient(90deg,transparent,rgba(200,160,255,0.4),transparent); }
        
        .glass-sidebar { display:flex; flex-direction:column; gap:24px; }
        
        /* Project Header */
        .project-title { font-size:28px; font-weight:800; color:#fff; line-height:1.2; margin-bottom:12px; }
        .badge { display:inline-flex; align-items:center; border-radius:8px; font-size:11px; font-weight:800; text-transform:uppercase; letter-spacing:1px; padding:4px 12px; background:rgba(255,255,255,0.15); color:var(--purple3); border:1px solid rgba(255,255,255,0.2); }
        
        .meta-strip { display:flex; align-items:center; gap:20px; margin-top:24px; padding-bottom:24px; border-bottom:1px solid rgba(255,255,255,0.06); flex-wrap:wrap; }
        .meta-item { display:flex; align-items:center; gap:10px; font-size:13.5px; color:var(--muted); font-weight:500; }
        .meta-item i { color:var(--purple3); font-size:15px; }
        
        .description-sec { margin-top:28px; }
        .sec-title { font-size:16px; font-weight:700; color:#fff; margin-bottom:12px; display:flex; align-items:center; gap:8px; }
        .description-text { font-size:15px; color:rgba(220,190,255,0.8); line-height:1.75; }
        
        /* Resource Box */
        .attachment-box { margin-top:32px; display:flex; align-items:center; gap:18px; padding:18px; border-radius:18px; background:rgba(0,0,0,0.18); border:1px solid rgba(255,255,255,0.06); transition:0.2s; }
        .attachment-box:hover { border-color:rgba(255,255,255,0.3); background:rgba(255,255,255,0.08); }
        .att-icon { font-size:24px; color:var(--purple3); width:50px; height:50px; display:flex; align-items:center; justify-content:center; background:rgba(255,255,255,0.12); border-radius:14px; flex-shrink:0; }
        .att-info { flex:1; min-width:0; }
        .att-info h4 { font-size:14.5px; font-weight:700; color:#fff; margin-bottom:3px; }
        .att-info p { font-size:12px; color:var(--muted); }
        .att-btn { display:flex; align-items:center; gap:8px; padding:10px 18px; border-radius:12px; background:#8b5cf6; color:#fff; text-decoration:none; font-size:13px; font-weight:700; box-shadow:0 4px 12px rgba(255,255,255,0.3); }
        .att-btn:hover { transform:translateY(-2px); filter:brightness(1.1); }
        
        /* Side Panel Stats */
        .side-panel { background:var(--glass-bg); backdrop-filter:blur(24px) saturate(1.5); border:1px solid var(--glass-border); border-radius:24px; padding:28px; position:relative; overflow:hidden; }
        .side-title { font-size:15px; font-weight:700; color:#fff; margin-bottom:18px; display:flex; align-items:center; gap:10px; }
        
        .status-header { display:flex; justify-content:space-between; align-items:center; margin-bottom:14px; }
        .status-label { font-size:12px; font-weight:800; text-transform:uppercase; letter-spacing:1.5px; display:flex; align-items:center; gap:10px; color:var(--text); }
        .dot { width:10px; height:10px; border-radius:50%; }
        
        .progress-bar { height:6px; background:rgba(255,255,255,0.08); border-radius:10px; overflow:hidden; margin:12px 0 8px; }
        .progress-fill { height:100%; border-radius:10px; transition:1s cubic-bezier(0.22,1,0.36,1); }
        .progress-text { font-size:12px; font-weight:600; color:var(--muted); text-align:right; }
        
        /* Team List */
        .student-list { display:flex; flex-direction:column; gap:12px; }
        .student-item { display:flex; align-items:center; gap:14px; padding:12px; border-radius:16px; background:rgba(255,255,255,0.03); border:1px solid rgba(255,255,255,0.06); transition:0.2s; }
        .student-item:hover { background:rgba(255,255,255,0.06); }
        .student-item img { width:38px; height:38px; border-radius:50%; object-fit:cover; border:1px solid var(--glass-border); }
        .s-info { flex:1; min-width:0; }
        .s-name { font-size:14px; font-weight:700; color:#fff; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
        .s-id { font-size:11.5px; color:var(--muted); margin-top:3px; }
        .s-badge { font-size:10px; background:rgba(125,255,179,0.15); color:var(--green); padding:2px 8px; border-radius:6px; font-weight:700; border:1px solid rgba(125,255,179,0.2); }
        
        .upload-action { margin-top:24px; padding-top:24px; border-top:1px solid rgba(255,255,255,0.08); }
        .btn-submit-work { display:flex; align-items:center; justify-content:center; gap:10px; width:100%; padding:15px; border-radius:14px; background:rgba(96,165,250,0.12); border:1px solid rgba(96,165,250,0.3); color:var(--blue); font-size:14px; font-weight:700; text-decoration:none; transition:0.3s; }
        .btn-submit-work:hover { background:rgba(96,165,250,0.22); color:#fff; transform:translateY(-3px); box-shadow:0 4px 15px rgba(96,165,250,0.2); }
    </style>
</head>
<body>

<div class="blob-wrap">
    <div class="blob blob-1"></div><div class="blob blob-2"></div><div class="blob blob-3"></div><div class="blob blob-4"></div>
</div>

<div class="layout">
    <?php $relPath = "../"; include '../includes/sidebar.php'; ?>

    <main class="main">
        <div class="topbar">
            <a href="projects.php" class="back-btn"><i class="fas fa-arrow-left"></i></a>
            <div class="page-title">
                <h2>Project Overview <span style="font-size:14px; margin-left:10px; padding:3px 10px; border-radius:8px; background:rgba(255,255,255,0.15); color:var(--purple3); border:1px solid rgba(255,255,255,0.2); vertical-align:middle; text-transform:uppercase; letter-spacing:1px; line-height:1; font-weight:700; display:inline-flex; align-items:center; justify-content:center;"><?= htmlspecialchars($project['course']) ?></span></h2>
            </div>
        </div>

        <div class="content-grid">
            <div class="glass-panel">
                <div class="project-title"><?= htmlspecialchars($project['title']) ?></div>
                <div><span class="badge">Project Assignment</span></div>
                
                <div class="meta-strip">
                    <div class="meta-item"><i class="fas fa-calendar-alt"></i> Deadline: <?= $project['deadline'] ? date('d F Y', strtotime($project['deadline'])) : 'No Deadline' ?></div>
                    <div class="meta-item"><i class="fas fa-users"></i> <?= count($memberList) ?> Students Assigned</div>
                </div>
                
                <div class="description-sec">
                    <div class="sec-title">Project Objectives & Description</div>
                    <div class="description-text">
                        <?= nl2br(htmlspecialchars($project['description'] ?? 'No description has been provided for this project assignment.')) ?>
                    </div>
                </div>
                
                <?php if(!empty($project['project_file'])): ?>
                <div class="attachment-box">
                    <div class="att-icon"><i class="fas fa-file-pdf"></i></div>
                    <div class="att-info">
                        <h4>Attached Resource File</h4>
                        <p>Provided by the faculty</p>
                    </div>
                    <?php 
                    $cleanName = substr($project['project_file'], 11);
                    $fileUrl = "../uploads/projects/" . rawurlencode($project['project_file']);
                    ?>
                    <a href="<?= $fileUrl ?>" target="_blank" class="att-btn"><i class="fas fa-download"></i> View File</a>
                </div>
                <?php endif; ?>
            </div>
            
            <div class="glass-sidebar">
                <div class="side-panel">
                    <div class="status-header">
                        <div class="status-label"><div class="dot" style="background:<?= $statusClr ?>; box-shadow:0 0 10px <?= $statusClr ?>;"></div> <?= htmlspecialchars($project['status']) ?></div>
                    </div>
                    <div class="progress-bar"><div class="progress-fill" style="width:<?= $prog ?>%; background:<?= $statusClr ?>; box-shadow:0 0 10px <?= $statusClr ?>;"></div></div>
                    <div class="progress-text"><?= $prog ?>% Complete</div>
                    
                    <div class="upload-action">
                        <a href="upload_project.php?id=<?= $project['id'] ?>" class="btn-submit-work">
                            <i class="fas fa-cloud-upload-alt"></i> Submit Project Work
                        </a>
                    </div>
                </div>
                
                <div class="side-panel">
                    <div class="side-title"><i class="fas fa-users-rectangle"></i> Project Team</div>
                    <div class="student-list">
                        <?php foreach($memberList as $m): 
                            $isMe = ($m['student_id'] == $student_code);
                            $img = !empty($m['profile_image']) ? '../uploads/students/'.$m['profile_image'] : 'https://ui-avatars.com/api/?name='.urlencode($m['name']).'&background=random&color=fff';
                        ?>
                        <div class="student-item" <?= $isMe ? 'style="border-color:var(--purple3); background:rgba(255,255,255,0.1);"' : '' ?>>
                            <img src="<?= $img ?>" alt="">
                            <div class="s-info">
                                <div class="s-name"><?= htmlspecialchars($m['name']) ?> <?= $isMe ? '(You)' : '' ?></div>
                                <div class="s-id"><?= htmlspecialchars($m['student_id']) ?></div>
                            </div>
                            <?php if($isMe): ?><div class="s-badge">Me</div><?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                        <?php if(empty($memberList)): ?>
                            <p style="font-size:13px; color:var(--muted); text-align:center; padding:10px;">No students assigned yet.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

</body>
</html>


