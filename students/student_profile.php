<?php
session_start();
if (!isset($_SESSION['admin'])) { exit('Unauthorized'); }
include '../db.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$id) exit('Invalid ID');

$q = mysqli_query($conn, "SELECT * FROM students WHERE id=$id");
$s = mysqli_fetch_assoc($q);
if (!$s) exit('Student not found');

// Stats Calculation
$stu_id_str = mysqli_real_escape_string($conn, $s['student_id']);
$att_res = mysqli_query($conn, "SELECT 
    COUNT(NULLIF(status, 'Absent')) as present, 
    COUNT(*) as total 
    FROM attendance WHERE student_id = '$stu_id_str'");
$att_data = mysqli_fetch_assoc($att_res);
$attendance = $att_data['total'] > 0 ? round(($att_data['present'] / $att_data['total']) * 100) : '0';

$fee_res = mysqli_query($conn, "SELECT SUM(amount) as total FROM student_fees WHERE student_id = $id AND status = 'Pending'");
$pending_fees = mysqli_fetch_assoc($fee_res)['total'] ?? 0;

$marks_res = mysqli_query($conn, "SELECT AVG((marks_obtained / max_marks) * 100) as gpa FROM marks JOIN subjects ON marks.subject_id = subjects.id WHERE student_id = $id");
$gpa_val = @mysqli_fetch_assoc($marks_res)['gpa'] ?? 0;
$gpa = round($gpa_val / 10, 1); // 10.0 scale

$avatar = !empty($s['profile_image']) ? '../uploads/students/'.$s['profile_image'] : 'https://ui-avatars.com/api/?name='.urlencode($s['name']).'&background=random&color=fff&size=100';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --deep:#0d0620; --purple1:#6c2fc7; --purple2:#9b4dff; --purple3:#c084fc;
            --glass-bg:rgba(80,30,160,0.18); --glass-border:rgba(180,120,255,0.22);
            --text:#f0e6ff; --muted:rgba(220,190,255,0.60);
            --green:#7dffb3; --red:#ff6b9d; --yellow:#fbbf24; --blue:#60a5fa;
        }
        body { font-family:'Outfit',sans-serif; background:transparent; color:var(--text); margin:0; padding:0; overflow:hidden; }
        
        .profile-container { padding: 30px; animation: fadeUp 0.4s ease-out; }
        @keyframes fadeUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }

        .card-header { display:flex; gap:25px; align-items:center; margin-bottom:30px; }
        .card-avatar { width:90px; height:90px; border-radius:24px; object-fit:cover; border:3px solid var(--purple2); box-shadow:0 10px 25px rgba(0,0,0,0.4); }
        .card-name-wrap h2 { font-size:24px; font-weight:800; color:#fff; margin-bottom:4px; letter-spacing:-0.4px; }
        .card-name-wrap p { font-size:12px; color:var(--muted); font-weight:700; text-transform:uppercase; letter-spacing:1px; margin-bottom:8px; }
        
        .badge { display:inline-block; padding:3px 12px; border-radius:20px; font-size:10px; font-weight:700; background:rgba(139,92,246,0.15); border:1px solid rgba(160,100,255,0.2); color:var(--purple3); }

        .card-stats-grid { display:grid; grid-template-columns:repeat(2, 1fr); gap:12px; }
        .card-stat-box { background:rgba(255,255,255,0.035); border:1px solid rgba(255,255,255,0.06); border-radius:18px; padding:18px; transition:0.3s; }
        .card-stat-box:hover { background:rgba(255,255,255,0.07); transform:translateY(-3px); border-color:rgba(255,255,255,0.1); }
        .card-stat-box label { font-size:9.5px; font-weight:700; color:var(--muted); text-transform:uppercase; letter-spacing:1px; margin-bottom:8px; display:block; }
        .card-stat-box .val { font-size:20px; font-weight:800; }
        
        .btn-action-group { display:flex; gap:10px; margin-top:24px; }
        .btn-mini { flex:1; padding:12px; border-radius:12px; font-size:12px; font-weight:700; text-align:center; text-decoration:none; transition:0.2s; border:1px solid transparent; display:flex; align-items:center; justify-content:center; gap:8px; }
        .btn-purple { background:rgba(139,92,246,0.25); color:#fff; border:1px solid rgba(139,92,246,0.3); }
        .btn-purple:hover { background:rgba(139,92,246,0.35); transform:translateY(-2px); }
        .btn-outline { background:rgba(255,255,255,0.04); border-color:var(--glass-border); color:var(--muted); }
        .btn-outline:hover { background:rgba(255,255,255,0.08); color:var(--text); }
        .btn-purple:hover { background:rgba(139,92,246,0.35); transform:translateY(-2px); }
        .btn-outline { background:rgba(255,255,255,0.04); border-color:var(--glass-border); color:var(--muted); }
        .btn-outline:hover { background:rgba(255,255,255,0.08); color:var(--text); }

        .info-grid { display: flex; flex-direction: column; gap: 14px; background: rgba(255,255,255,0.03); padding: 24px; border-radius: 20px; border: 1px solid rgba(255,255,255,0.05); }
        .info-item { display: flex; align-items: center; gap: 12px; }
        .info-item i { width: 18px; color: var(--purple3); font-size: 14px; text-align: center; }
        .info-item span { font-size: 14px; font-weight: 500; color: var(--text); }
        .info-item label { font-size: 10px; color: var(--muted); text-transform: uppercase; font-weight: 700; letter-spacing: 0.05em; margin-bottom: 2px; display: block; }
    </style>
</head>
<body>
    <div class="profile-container">
        <div class="card-header">
            <img src="<?= $avatar ?>" class="card-avatar" alt="">
            <div class="card-name-wrap">
                <p><?= htmlspecialchars($s['student_id']) ?> • ACADEMIC RECORD</p>
                <h2><?= htmlspecialchars($s['name']) ?></h2>
                <div class="badge"><?= htmlspecialchars($s['course']) ?> DEPARTMENT</div>
            </div>
        </div>

        <div class="info-grid">
            <div class="info-item">
                <i class="fas fa-envelope"></i>
                <div>
                    <label>Email Address</label>
                    <span><?= htmlspecialchars($s['email']) ?></span>
                </div>
            </div>
            <div class="info-item">
                <i class="fas fa-id-card"></i>
                <div>
                    <label>Assigned Student ID</label>
                    <span><?= htmlspecialchars($s['student_id']) ?></span>
                </div>
            </div>
            <div class="info-item">
                <i class="fas fa-calendar-alt"></i>
                <div>
                    <label>Enrollment Details</label>
                    <span>Student in <?= htmlspecialchars($s['course']) ?> • Account Active</span>
                </div>
            </div>
        </div>

        <div class="btn-action-group">
            <a href="edit_student.php?id=<?= $id ?>" target="_parent" class="btn-mini btn-purple"><i class="fas fa-user-gear"></i> Manage Student</a>
        </div>
    </div>
</body>
</html>
