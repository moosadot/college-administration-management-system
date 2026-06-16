<?php
ob_start();
session_start();
if (!isset($_SESSION['admin'])) { header("Location: ../index.php"); exit; }
include '../db.php';

$id = (int)$_GET['id'];
$fRes = mysqli_query($conn, "SELECT * FROM faculty WHERE id=$id");
$faculty = mysqli_fetch_assoc($fRes);
if (!$faculty) { header("Location: view_faculty.php"); exit; }

if (isset($_POST['assign'])) {
    $subject_id = (int)$_POST['subject_id'];
    mysqli_query($conn, "INSERT IGNORE INTO faculty_subjects (faculty_id, subject_id) VALUES ($id, $subject_id)");
}
if (isset($_GET['remove'])) {
    $sid = (int)$_GET['remove'];
    mysqli_query($conn, "DELETE FROM faculty_subjects WHERE faculty_id=$id AND subject_id=$sid");
    header("Location: assign_subjects.php?id=$id"); exit;
}

$courseFilter = "";
if (isset($_SESSION['active_course']) && !in_array($_SESSION['active_course'], ['All', 'Both'])) {
    $activeC = mysqli_real_escape_string($conn, $_SESSION['active_course']);
    $courseFilter = " AND course='$activeC'";
}

$assignedRes = mysqli_query($conn, "SELECT s.* FROM subjects s JOIN faculty_subjects fs ON s.id=fs.subject_id WHERE fs.faculty_id=$id");
$availableRes = mysqli_query($conn, "SELECT * FROM subjects WHERE id NOT IN (SELECT subject_id FROM faculty_subjects WHERE faculty_id=$id) $courseFilter ORDER BY course, subject_name");

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Assign Subjects – <?= htmlspecialchars($faculty['name']) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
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
        html,body{height:100vh;margin:0;padding:0;font-family:'Outfit',sans-serif;background:var(--deep);color:var(--text);overflow:hidden;}
        
        /* Custom Scrollbar */
        ::-webkit-scrollbar { width:8px; height:8px; }
        ::-webkit-scrollbar-track { background:rgba(0,0,0,0.1); }
        ::-webkit-scrollbar-thumb { background:rgba(255,255,255,0.3); border-radius:10px; border:2px solid transparent; background-clip:content-box; }
        ::-webkit-scrollbar-thumb:hover { background:rgba(255,255,255,0.5); border:2px solid transparent; background-clip:content-box; }

        .blob-wrap{position:fixed;inset:0;pointer-events:none;z-index:0;}
        .blob{position:absolute;border-radius:50%;filter:blur(90px);opacity:0.45;animation:drift 16s ease-in-out infinite alternate;}
        .blob-1{width:550px;height:550px;background:radial-gradient(circle,#2f3542,#1e222b 60%,transparent);top:-150px;right:-100px;animation-duration:18s;}
        .blob-2{width:450px;height:450px;background:radial-gradient(circle,#57606f,#2f3542 55%,transparent);bottom:-120px;left:-80px;animation-duration:14s;animation-delay:-5s;}
        @keyframes drift{0%{transform:translate(0,0) scale(1);}100%{transform:translate(20px,-10px) scale(1.03);}}
        body::after{content:''; position:fixed; inset:0; background-image:url("data:image/svg+xml,%3Csvg viewBox='0 0 256 256' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.9' numOctaves='4' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)' opacity='0.04'/%3E%3C/svg%3E"); pointer-events:none; z-index:1; opacity:0.35;}

        .layout{display:flex;height:100vh;overflow:hidden;position:relative;z-index:2;}

        /* Sidebar */
        .sidebar{width:var(--sidebar-w);height:100%;flex-shrink:0;background:var(--sidebar-bg);backdrop-filter:blur(30px) saturate(1.5);-webkit-backdrop-filter:blur(30px) saturate(1.5);border-right:1px solid var(--glass-border);padding:28px 18px;display:flex;flex-direction:column;gap:4px;overflow-y:auto;}
        .sidebar-brand{display:flex;align-items:center;gap:12px;padding:0 8px 24px;border-bottom:1px solid var(--glass-border);margin-bottom:10px;}
        .brand-icon {
            width:48px; height:48px;
            background:transparent;
            border:none;
            display:flex; align-items:center; justify-content:center;
            box-shadow:none;
            overflow:visible;
            flex-shrink:0;
        }
        .brand-icon img { 
            width:100%; height:100%; 
            object-fit:contain; 
            border-radius: 50%;
            border: 1.5px solid rgba(255, 255, 255, 0.3);
            box-shadow: 0 0 10px rgba(255, 255, 255, 0.2);
            filter: drop-shadow(0 0 8px rgba(255,255,255,0.4));
        }
        .brand-text strong { display:block; font-size:11.5px; font-weight:800; color:var(--text); letter-spacing:0.04em; white-space:nowrap; text-transform:uppercase; }
        .brand-text span   { font-size:10px; color:var(--muted); letter-spacing:0.05em; }
        .nav-label{font-size:10px;font-weight:600;letter-spacing:0.15em;color:var(--muted);text-transform:uppercase;padding:14px 10px 5px;}
        .nav-link{display:flex;align-items:center;gap:11px;padding:11px 12px;border-radius:11px;color:var(--muted);text-decoration:none;font-size:13.5px;font-weight:500;transition:all 0.2s;position:relative;border:1px solid transparent;}
        .nav-link i{width:17px;text-align:center;font-size:14px;}
        .nav-link:hover{background:rgba(255,255,255,0.18);color:var(--text);border-color:rgba(255,255,255,0.18);}
        .nav-link.active{background:rgba(255,255,255,0.22);color:#fff;border-color:rgba(255,255,255,0.25);box-shadow:0 0 16px rgba(255,255,255,0.15);}
        .nav-link.active::before{content:'';position:absolute;left:0;top:22%;bottom:22%;width:3px;border-radius:2px;background:linear-gradient(180deg,rgba(255,255,255,0.6),rgba(255,255,255,0.9));}
        .sidebar-footer{margin-top:auto;padding-top:12px;border-top:1px solid var(--glass-border);}
        .nav-link.logout:hover{background:rgba(255,135,135,0.12);color:var(--red);border-color:rgba(255,135,135,0.22);}

        /* Main */
        .main{flex:1;height:100%;padding:32px 28px;overflow-y:scroll;scrollbar-gutter:stable;}
        .topbar{display:flex;align-items:center;justify-content:space-between;margin-bottom:28px;}
        .topbar-left{display:flex;align-items:center;}
        .back-btn { width: 44px; height: 44px; border-radius: 12px; background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.15); color: #fff; display: flex; align-items: center; justify-content: center; text-decoration: none; transition: 0.3s cubic-bezier(0.4, 0, 0.2, 1); backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px); font-size: 16px; margin-right:14px; vertical-align:middle; }
        .back-btn:hover { background: rgba(255,255,255,0.15); transform: translateX(-4px); box-shadow: 0 4px 12px rgba(0,0,0,0.15); border-color: rgba(255,255,255,0.3); color: #fff; }
        .page-title h2{font-size:22px;font-weight:700;background:linear-gradient(135deg,#f0e6ff,#c084fc);-webkit-background-clip:text;-webkit-text-fill-color:transparent;display:flex;align-items:center;}

        /* Card Layout */
        .card{max-width:600px; background:var(--glass-bg); backdrop-filter:blur(24px); border:1px solid var(--glass-border); border-radius:24px; padding:32px;}
        h3{margin-bottom:16px; font-size:16px; color:var(--purple3); text-transform:uppercase; letter-spacing:1px;}
        .item{display:flex; align-items:center; justify-content:space-between; padding:12px 16px; border-radius:12px; background:rgba(255,255,255,0.03); margin-bottom:10px; border:1px solid rgba(255,255,255,0.05);}
        .item span{font-size:14px; font-weight:500;}
        .remove-btn{color:var(--red); text-decoration:none; font-size:12px; font-weight:600;}
        
        select{width:100%; padding:14px; border-radius:12px; background:rgba(60,20,120,0.25); color:var(--text); border:1px solid var(--glass-border); outline:none; margin-bottom:14px; font-family:'Outfit'; color-scheme: dark;}
        select option { background:#1a0a35; color:var(--text); }
        .btn-add{width:100%; padding:14px; border-radius:12px; background:linear-gradient(135deg,var(--purple1),var(--purple2)); color:#fff; border:none; font-weight:700; cursor:pointer; font-family:'Outfit'; transition:transform 0.2s;}
        .btn-add:hover{transform:translateY(-2px); filter:brightness(1.1);}
        /* Custom Select to allow styled scrollbars */
        .custom-select-wrapper { position: relative; width: 100%; margin-bottom: 14px; font-family: 'Outfit'; }
        .custom-select-trigger { width: 100%; padding: 14px; border-radius: 12px; background: rgba(60,20,120,0.25); color: var(--text); border: 1px solid var(--glass-border); cursor: pointer; display: flex; justify-content: space-between; align-items: center; transition: all 0.2s; }
        .custom-select-trigger:hover { background: rgba(255,255,255,0.3); }
        .custom-select-options { position: absolute; top: 100%; left: 0; right: 0; margin-top: 5px; background: rgba(40,15,90,0.6); backdrop-filter: blur(30px); -webkit-backdrop-filter: blur(30px); border: 1px solid var(--glass-border); border-radius: 12px; box-shadow: 0 10px 25px rgba(0,0,0,0.5); max-height: 250px; overflow-y: auto; z-index: 99; padding: 8px; visibility: hidden; opacity: 0; transform: translateY(-10px); transition: all 0.2s; }
        .custom-select-wrapper.open .custom-select-options { visibility: visible; opacity: 1; transform: translateY(0); }
        .custom-select-option { padding: 10px 14px; border-radius: 8px; cursor: pointer; color: var(--text); transition: background 0.2s; }
        .custom-select-option:hover { background: rgba(255,255,255,0.2); }
        .custom-select-option.selected { background: rgba(255,255,255,0.5); color: #fff; font-weight: 500; }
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
            <div class="topbar-left">
                <a href="view_faculty.php" class="back-btn"><i class="fas fa-arrow-left"></i></a>
                <div class="page-title">
                    <h2>📚 Assign Subjects: <?= htmlspecialchars($faculty['name']) ?> <form action="/college_admin_system/set_course.php" method="POST" style="display:inline-flex; align-items:center; margin-left:12px; vertical-align:middle; margin-bottom:0;">
    <input type="hidden" name="return_url" value="<?= htmlspecialchars($_SERVER['REQUEST_URI']) ?>">
    <select name="course" onchange="this.form.submit()" style="appearance:none; -webkit-appearance:none; font-size:14px; padding:6px 32px 6px 16px; border-radius:12px; background: rgba(255,255,255,0.05) url('data:image/svg+xml;utf8,<svg fill=%22%23ffffff%22 height=%2224%22 viewBox=%220 0 24 24%22 width=%2224%22 xmlns=%22http://www.w3.org/2000/svg%22><path d=%22M7 10l5 5 5-5z%22/></svg>') no-repeat right 8px center; border:1px solid rgba(255,255,255,0.15); color: rgba(255,255,255,0.8); font-family:'Inter', sans-serif; font-weight:600; outline:none; cursor:pointer; backdrop-filter:blur(12px); -webkit-backdrop-filter:blur(12px); transition: 0.2s;">
        <?php $currCourse = $_SESSION['active_course'] ?? 'All'; ?>
        <option value="All" style="color:#000;" <?= $currCourse === 'All' || $currCourse === 'Both' ? 'selected' : '' ?>>All Courses</option>
        <option value="BCA" style="color:#000;" <?= $currCourse === 'BCA' ? 'selected' : '' ?>>BCA</option>
        <option value="BBA" style="color:#000;" <?= $currCourse === 'BBA' ? 'selected' : '' ?>>BBA</option>
        <option value="BCom" style="color:#000;" <?= $currCourse === 'BCom' ? 'selected' : '' ?>>BCom</option>
    </select>
</form></h2>
                </div>
            </div>
        </div>

        <div class="card">
            <div style="margin-bottom:30px;">
                <h3>Current Assignments</h3>
                <?php if(mysqli_num_rows($assignedRes) == 0): ?>
                    <p style="color:var(--muted); font-size:14px;">No subjects assigned yet.</p>
                <?php else: ?>
                    <?php while($s = mysqli_fetch_assoc($assignedRes)): ?>
                    <div class="item">
                        <span><strong><?= htmlspecialchars($s['course']) ?></strong> - <?= htmlspecialchars($s['subject_name']) ?></span>
                        <a href="?id=<?= $id ?>&remove=<?= $s['id'] ?>" class="remove-btn">Remove</a>
                    </div>
                    <?php endwhile; ?>
                <?php endif; ?>
            </div>

            <form method="POST">
                <h3>Assign New Subject</h3>
                <select name="subject_id" required>
                    <option value="">-- Select Subject --</option>
                    <?php while($s = mysqli_fetch_assoc($availableRes)): ?>
                        <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['course']) ?> - <?= htmlspecialchars($s['subject_name']) ?></option>
                    <?php endwhile; ?>
                </select>
                <button type="submit" name="assign" class="btn-add">Assign Subject</button>
            </form>
        </div>
    </main>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const selects = document.querySelectorAll('select');
    selects.forEach(select => {
        select.style.display = 'none';
        
        const wrapper = document.createElement('div');
        wrapper.className = 'custom-select-wrapper';
        
        const trigger = document.createElement('div');
        trigger.className = 'custom-select-trigger';
        trigger.innerHTML = `<span>${select.options[select.selectedIndex].text}</span><i class="fas fa-chevron-down" style="font-size:12px;color:rgba(220,190,255,0.6)"></i>`;
        
        const optionsList = document.createElement('div');
        optionsList.className = 'custom-select-options';
        
        Array.from(select.options).forEach((option, index) => {
            const optionDiv = document.createElement('div');
            optionDiv.className = 'custom-select-option';
            optionDiv.textContent = option.text;
            if (option.selected && option.value !== '') optionDiv.classList.add('selected');
            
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




