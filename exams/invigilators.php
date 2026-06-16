<?php
ob_start();
session_start();
if (!isset($_SESSION['admin']) && !isset($_SESSION['faculty'])) { header("Location: ../index.php"); exit; }
$isAdmin = isset($_SESSION['admin']);
include '../db.php';

if (isset($_POST['delete_id'])) {
    $id = (int)$_POST['delete_id'];
    mysqli_query($conn, "DELETE FROM exam_invigilators WHERE invigilator_id=$id");
    mysqli_query($conn, "DELETE FROM invigilators WHERE id=$id");
    header("Location: invigilators.php?toast=deleted"); exit;
}

if (isset($_POST['add'])) {
    $name = mysqli_real_escape_string($conn, trim($_POST['name']));
    $dept = mysqli_real_escape_string($conn, trim($_POST['department']));
    $phone = mysqli_real_escape_string($conn, trim($_POST['phone']));
    $email = mysqli_real_escape_string($conn, trim($_POST['email']));
    if ($name) {
        mysqli_query($conn, "INSERT INTO invigilators (name,department,phone,email) VALUES ('$name','$dept','$phone','$email')");
        header("Location: invigilators.php?toast=added"); exit;
    }
}

$invigs = mysqli_query($conn, "SELECT i.*, COUNT(ei.id) as exam_count FROM invigilators i LEFT JOIN exam_invigilators ei ON i.id=ei.invigilator_id GROUP BY i.id ORDER BY i.name ASC");
$total = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as t FROM invigilators"))['t'];
$toast = $_GET['toast'] ?? '';
$toastMap = ['added'=>['✅ Invigilator added!','green'],'deleted'=>['🗑️ Invigilator removed.','red']];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invigilators – Nova Crest University</title>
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
        .liquid-bg { position: fixed; top: 0; left: 0; width: 100vw; height: 100vh; background: #0d0f12; z-index: 0; overflow: hidden; pointer-events: none;}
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

        .header-section { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 32px; flex-wrap:wrap; gap:16px;}
        .header-left { display:flex; gap:16px;}
        .header-info h1 { font-size: 32px; font-weight: 700; margin-bottom: 6px; letter-spacing: -0.5px; display: flex; align-items: center; }
        .header-info p { color: rgba(255,255,255,0.6); font-size: 14px; margin-left: 0;}

        .back-btn { width: 44px; height: 44px; border-radius: 12px; background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.15); color: #fff; display: flex; align-items: center; justify-content: center; text-decoration: none; transition: 0.3s cubic-bezier(0.4, 0, 0.2, 1); backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px); font-size: 16px; flex-shrink: 0; }
        .back-btn:hover { background: rgba(255,255,255,0.15); transform: translateX(-4px); box-shadow: 0 4px 12px rgba(0,0,0,0.15); border-color: rgba(255,255,255,0.3); color: #fff; }

        /* Content grid */
        .content-grid { display:grid; grid-template-columns:320px 1fr; gap:24px; align-items:start;}

        /* Add form */
        .add-panel { background:rgba(255,255,255,0.02); backdrop-filter:blur(24px) saturate(1.5); -webkit-backdrop-filter:blur(24px) saturate(1.5); border:1px solid rgba(255,255,255,0.08); border-top:1px solid rgba(255,255,255,0.2); border-left:1px solid rgba(255,255,255,0.1); border-radius:20px; padding:24px; box-shadow:0 10px 30px rgba(0,0,0,0.15);}
        .panel-title { font-size:16px; font-weight:600; color:#fff; margin-bottom:20px; display:flex; align-items:center; gap:8px;}
        .panel-title i { color:rgba(255,255,255,0.5);}
        .field { margin-bottom:16px;}
        .field label { display:block; font-size:13px; font-weight:500; color:rgba(255,255,255,0.6); margin-bottom:8px;}
        .field input { width:100%; padding:12px 16px; border-radius:12px; border:1px solid rgba(255,255,255,0.15); background:rgba(255,255,255,0.05); color:#fff; font-family:'Inter'; font-size:14px; outline:none; transition:0.3s;}
        .field input::placeholder { color:rgba(255,255,255,0.3);}
        .field input:focus { border-color:rgba(255,255,255,0.3); background:rgba(255,255,255,0.08);}
        .add-submit { width:100%; padding:12px; border:none; border-radius:12px; cursor:pointer; font-family:'Inter'; font-size:14px; font-weight:600; color:#fff; background:rgba(255,255,255,0.15); border:1px solid rgba(255,255,255,0.25); transition:all 0.2s; margin-top:8px;}
        .add-submit:hover { background:rgba(255,255,255,0.25); transform:translateY(-1px);}

        /* Cards grid */
        .invig-cards { display:grid; grid-template-columns:repeat(auto-fill,minmax(280px,1fr)); gap:16px;}
        .invig-card { background:rgba(255,255,255,0.02); backdrop-filter:blur(24px); border:1px solid rgba(255,255,255,0.08); border-top:1px solid rgba(255,255,255,0.2); border-left:1px solid rgba(255,255,255,0.1); border-radius:20px; padding:24px; box-shadow:0 10px 30px rgba(0,0,0,0.15); transition:transform 0.2s;}
        .invig-card:hover { transform:translateY(-3px);}
        .ic-top { display:flex; align-items:center; gap:12px; margin-bottom:16px;}
        .ic-avatar { width:48px; height:48px; border-radius:50%; background:rgba(255,255,255,0.05); border:2px solid rgba(255,255,255,0.1); display:flex; align-items:center; justify-content:center; font-size:16px; font-weight:700; color:#fff; flex-shrink:0;}
        .ic-name { font-size:15px; font-weight:700; color:#fff;}
        .ic-dept { font-size:13px; color:rgba(255,255,255,0.5);}
        .ic-contacts { display:flex; flex-direction:column; gap:8px; margin-bottom:16px;}
        .ic-contact { display:flex; align-items:center; gap:8px; font-size:13px; color:rgba(255,255,255,0.6);}
        .ic-contact i { color:rgba(255,255,255,0.4); font-size:12px; width:16px; text-align:center;}
        .ic-footer { display:flex; align-items:center; justify-content:space-between; padding-top:16px; border-top:1px solid rgba(255,255,255,0.08);}
        .ic-exams { font-size:13px; color:rgba(255,255,255,0.5);}
        .ic-exams strong { color:#fff;}
        .btn-del-card { display:flex; align-items:center; gap:6px; padding:8px 12px; border-radius:10px; background:rgba(239,68,68,0.1); border:1px solid rgba(239,68,68,0.2); color:#ef4444; cursor:pointer; font-family:'Inter'; font-size:13px; font-weight:600; transition:all 0.2s;}
        .btn-del-card:hover { background:rgba(239,68,68,0.2);}

        /* Confirm modal */
        .modal-overlay { display:none; position:fixed; inset:0; z-index:1000; background:rgba(13,15,18,0.8); backdrop-filter:blur(15px); align-items:center; justify-content:center; padding:20px; }
        .modal-overlay.show { display:flex; }
        .modal { background:rgba(255,255,255,0.02); backdrop-filter:blur(40px) saturate(120%); border:1px solid rgba(255,255,255,0.1); width:100%; max-width:400px; text-align:center; border-radius:24px; padding:36px; position:relative; box-shadow:0 25px 50px rgba(0,0,0,0.5); animation:modalIn 0.3s cubic-bezier(0.2,1,0.3,1); border-top:1px solid rgba(255,255,255,0.25); border-left:1px solid rgba(255,255,255,0.15);}
        @keyframes modalIn { from { opacity:0; transform:scale(0.96) translateY(20px); } to { opacity:1; transform:scale(1) translateY(0); } }
        
        .modal .ci { font-size:48px; margin-bottom:16px; opacity:0.9;}
        .modal h3 { font-size:20px; font-weight:700; color:#fff; margin-bottom:10px;}
        .modal p { font-size:14px; color:rgba(255,255,255,0.6); margin-bottom:28px; line-height:1.5;}
        .confirm-btns { display:flex; gap:12px; justify-content:center;}
        .confirm-btns button { padding:12px 24px; border-radius:12px; font-family:'Inter'; font-size:14px; font-weight:600; cursor:pointer; border:none; transition:all 0.2s;}
        .btn-cancel-m { background:rgba(255,255,255,0.05); color:#fff; border:1px solid rgba(255,255,255,0.1)!important;}
        .btn-cancel-m:hover { background:rgba(255,255,255,0.1);}
        .btn-del-confirm { background:rgba(239,68,68,0.15); color:#ef4444; border:1px solid rgba(239,68,68,0.3)!important;}
        .btn-del-confirm:hover { background:rgba(239,68,68,0.25);}

        /* Toast */
        .toast{position:fixed;top:24px;left:50%;transform:translateX(-50%);z-index:99999;display:flex;align-items:center;gap:10px;padding:14px 20px;border-radius:16px;font-size:14px;font-weight:600;box-shadow:0 8px 24px rgba(0,0,0,0.3);animation:toastIn 0.4s cubic-bezier(0.22,1,0.36,1) both,toastOut 0.4s 2.8s ease forwards;pointer-events:none;}
        .toast-green{background:rgba(16,185,129,0.1);border:1px solid rgba(16,185,129,0.2);color:#10b981;}
        .toast-red{background:rgba(239,68,68,0.1);border:1px solid rgba(239,68,68,0.2);color:#ef4444;}

        @media(max-width:900px){.content-grid{grid-template-columns:1fr;}}
        @media(max-width:600px){.main-content{padding:32px 24px;}}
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

<div class="modal-overlay" id="modalDel">
<div class="modal">
    <div class="ci">👤</div>
    <h3>Remove Invigilator?</h3>
    <p>This invigilator will be removed from all exam assignments.</p>
    <form method="POST">
        <input type="hidden" name="delete_id" id="delId">
        <div class="confirm-btns">
            <button type="button" class="btn-cancel-m" onclick="closeModal('modalDel')">Cancel</button>
            <button type="submit" class="btn-del-confirm">Yes, Remove</button>
        </div>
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
                <div class="header-left">
                    <a href="view_exams.php" class="back-btn"><i class="fas fa-arrow-left"></i></a>
                    <div class="header-info">
                        <h1>Invigilators</h1>
                        <p>Manage exam invigilators — <?= $total ?> total</p>
                    </div>
                </div>
            </div>

            <div class="content-grid" <?= !$isAdmin ? 'style="display:grid; grid-template-columns: 1fr;"' : '' ?>>
                <!-- Add form -->
                <?php if($isAdmin): ?>
                <div class="add-panel">
                    <div class="panel-title"><i class="fas fa-user-plus"></i> Add Invigilator</div>
                    <form method="POST">
                        <div class="field"><label>Full Name *</label><input type="text" name="name" placeholder="e.g. Dr. Ramesh Kumar" required></div>
                        <div class="field"><label>Department</label><input type="text" name="department" placeholder="e.g. Computer Science"></div>
                        <div class="field"><label>Phone</label><input type="text" name="phone" placeholder="e.g. 9876543210"></div>
                        <div class="field"><label>Email</label><input type="email" name="email" placeholder="e.g. name@college.edu"></div>
                        <button type="submit" name="add" class="add-submit"><i class="fas fa-plus" style="margin-right:6px;"></i> Add Invigilator</button>
                    </form>
                </div>
                <?php endif; ?>

                <!-- Cards -->
                <div class="invig-cards">
                    <?php while ($iv = mysqli_fetch_assoc($invigs)):
                        $initials = implode('', array_map(fn($w)=>strtoupper($w[0]), array_slice(explode(' ', $iv['name']), 0, 2)));
                    ?>
                    <div class="invig-card">
                        <div class="ic-top">
                            <div class="ic-avatar"><?= $initials ?></div>
                            <div>
                                <div class="ic-name"><?= htmlspecialchars($iv['name']) ?></div>
                                <div class="ic-dept"><?= htmlspecialchars($iv['department']) ?></div>
                            </div>
                        </div>
                        <div class="ic-contacts">
                            <div class="ic-contact"><i class="fas fa-phone"></i><?= htmlspecialchars($iv['phone'] ?: '—') ?></div>
                            <div class="ic-contact"><i class="fas fa-envelope"></i><?= htmlspecialchars($iv['email'] ?: '—') ?></div>
                        </div>
                        <div class="ic-footer">
                            <div class="ic-exams">Assigned to <strong><?= $iv['exam_count'] ?></strong> exam(s)</div>
                            <?php if($isAdmin): ?>
                            <button class="btn-del-card" onclick="confirmDel(<?= $iv['id'] ?>)"><i class="fas fa-trash-can"></i> Remove</button>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endwhile; ?>
                    <?php if ($total == 0): ?>
                    <div style="padding:40px;color:rgba(255,255,255,0.4);font-size:14px;text-align:center;grid-column:1/-1;border:1px dashed rgba(255,255,255,0.1);border-radius:20px;">No invigilators yet. Add one from the form!</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>
</div>

<script>
function openModal(id){document.getElementById(id).classList.add('show');}
function closeModal(id){document.getElementById(id).classList.remove('show');}
document.querySelectorAll('.modal-overlay').forEach(el=>el.addEventListener('click',e=>{if(e.target===el)el.classList.remove('show');}));
function confirmDel(id){document.getElementById('delId').value=id;openModal('modalDel');}
</script>
</body>
</html>

