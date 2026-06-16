<?php
ob_start();
session_start();
if (!isset($_SESSION['faculty']) && !isset($_SESSION['admin'])) { header("Location: ../index.php"); exit; }
include '../db.php';

$fid = $_SESSION['faculty'] ?? 0;
$fName = $_SESSION['faculty_name'] ?? 'Administrator';

// Count assignments
$examCount = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as t FROM exam_invigilators WHERE faculty_id=$fid"))['t'];

// Get details
$fRes = mysqli_query($conn, "SELECT * FROM faculty WHERE id=$fid");
$fData = mysqli_fetch_assoc($fRes);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Faculty Dashboard – Nova Crest University</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <style>
        *, *::before, *::after { margin:0; padding:0; box-sizing:border-box; }
        :root {
            --deep:#0d0f12; --purple1:#2f3542; --purple2:#57606f; --purple3:#a4b0be;
            --glass-bg:rgba(255,255,255,0.02); --glass-border:rgba(255,255,255,0.08);
            --text:#f0e6ff; --muted:rgba(220,190,255,0.60);
        }
        body{min-height:100vh; font-family:'Outfit',sans-serif; background:var(--deep); color:var(--text); overflow-x:hidden;}
        
        /* Custom Scrollbar */
        ::-webkit-scrollbar { width:10px; height:10px; }
        ::-webkit-scrollbar-track { background:rgba(0,0,0,0.1); }
        ::-webkit-scrollbar-thumb { 
            background: rgba(255,255,255,0.3); 
            border-radius:10px; 
            border:2px solid rgba(13, 6, 32, 0.8); 
            background-clip:padding-box; 
        }
        ::-webkit-scrollbar-thumb:hover { background:rgba(255,255,255,0.5); }

        
        .blob-wrap { position:fixed; inset:0; pointer-events:none; z-index:0; }
        .blob { position:absolute; border-radius:50%; filter:blur(90px); opacity:0.45; animation:drift 16s ease-in-out infinite alternate; }
        .blob-1 { width:550px;height:550px; background:radial-gradient(circle,#2f3542,#1e222b 60%,transparent); top:-150px;right:-100px; animation-duration:18s; }
        .blob-2 { width:450px;height:450px; background:radial-gradient(circle,#57606f,#2f3542 55%,transparent); bottom:-120px;left:-80px; animation-duration:14s;animation-delay:-5s; }
        .blob-3 { width:300px;height:300px; background:radial-gradient(circle,#1e222b,#0d0f12 60%,transparent); top:45%;left:48%; animation-duration:20s;animation-delay:-9s; }
        .blob-4 { width:220px;height:220px; background:radial-gradient(circle,#4b5261,#2f3542 60%,transparent); top:20%;left:12%; animation-duration:11s;animation-delay:-3s; }

        @keyframes drift {
            0%   { transform:translate(0,0) scale(1); }
            33%  { transform:translate(40px,-30px) scale(1.06); }
            66%  { transform:translate(-25px,40px) scale(0.96); }
            100% { transform:translate(20px,-10px) scale(1.03); }
        }

        body::after {
            content:''; position:fixed; inset:0;
            background-image:url("data:image/svg+xml,%3Csvg viewBox='0 0 256 256' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.9' numOctaves='4' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)' opacity='0.04'/%3E%3C/svg%3E");
            pointer-events:none; z-index:1; opacity:0.35;
        }

        .layout { display:flex; height:100vh; overflow:hidden; position:relative; z-index:2; align-items: stretch; }

        /* Sidebar Styles */
        .sidebar{width:250px;height:100%;flex-shrink:0;background:var(--sidebar-bg);backdrop-filter:blur(30px) saturate(1.5);-webkit-backdrop-filter:blur(30px) saturate(1.5);border-right:1px solid var(--glass-border);padding:28px 18px;display:flex;flex-direction:column;gap:4px;overflow-y:auto;}
        .sidebar-brand{display:flex;align-items:center;gap:12px;padding:0 8px 24px;border-bottom:1px solid var(--glass-border);margin-bottom:10px;}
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
        
        .main { flex:1; height:100%; padding:32px 28px; overflow-y:scroll; scrollbar-gutter:stable; position: relative; }
        .header{margin-bottom:40px; display:flex; justify-content:space-between; align-items:center;}
        .header h1{font-size:28px; font-weight:700;}
        .header span{
            color:var(--purple3);
            font-weight:800;
            text-transform:uppercase;
            letter-spacing:1px;
            filter:drop-shadow(0 0 10px rgba(192, 132, 252, 0.3));
        }

        .stat-grid{display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:20px; margin-bottom:40px;}
        .stat-card{
            background:var(--glass-bg); 
            padding:24px; 
            border-radius:24px; 
            border:1px solid var(--glass-border); 
            backdrop-filter:blur(32px);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .stat-card:hover { transform: translateY(-5px); box-shadow: 0 15px 35px rgba(0,0,0,0.3); }
        .stat-icon { width:42px; height:42px; border-radius:12px; display:flex; align-items:center; justify-content:center; font-size:18px; margin-bottom:15px; }
        .ic-purple { background:rgba(255,255,255,0.2); color:var(--purple3); }
        .ic-blue { background:rgba(96,165,250,0.15); color:var(--blue); }
        .ic-green { background:rgba(125,255,179,0.15); color:var(--green); }
        
        .stat-val{font-size:28px; font-weight:700; margin-bottom:4px; letter-spacing:-0.5px;}
        .stat-label{font-size:11px; color:var(--muted); text-transform:uppercase; letter-spacing:0.1em; font-weight:600;}

        .panel{background:var(--glass-bg); border:1px solid var(--glass-border); border-radius:24px; padding:30px; backdrop-filter:blur(24px);}
        .panel h3{margin-bottom:20px; font-size:18px;}
        
        table{width:100%; border-collapse:collapse;}
        th{text-align:left; font-size:12px; font-weight:600; color:var(--muted); padding:12px; border-bottom:1px solid var(--glass-border);}
        td{padding:12px; font-size:14px; border-bottom:1px solid rgba(255,255,255,0.05);}
        
        .btn-profile{display:inline-block; padding:8px 16px; border-radius:10px; background:var(--purple1); color:#fff; text-decoration:none; font-size:13px; font-weight:600;}
        .logout{color:var(--muted); text-decoration:none; font-size:14px;}
        .logout:hover{color:var(--text);}

        /* Profile Dropdown */
        .profile-container { position:relative; cursor:pointer; }
        .profile-dropdown {
            position:absolute; top:100%; right:0; margin-top:15px;
            width:280px; background:rgba(20,20,25,0.96); backdrop-filter:blur(32px);
            border:1px solid var(--glass-border); border-radius:26px;
            padding:22px; display:none; flex-direction:column; gap:8px;
            box-shadow:0 20px 60px rgba(0,0,0,0.7); z-index:100;
            animation: dropdownIn 0.3s cubic-bezier(0.17, 0.67, 0.83, 0.67);
        }
        @keyframes dropdownIn { from{opacity:0; transform:translateY(-12px) scale(0.95);} to{opacity:1; transform:translateY(0) scale(1);} }
        .profile-dropdown.show { display:flex; }
        .dropdown-info { padding:4px 8px 16px; border-bottom:1px solid var(--glass-border); margin-bottom:12px; }
        .dropdown-name { font-size:19px; font-weight:700; color:#fff; }
        .dropdown-sub { font-size:13px; color:var(--muted); margin-top:6px; line-height:1.7; }
        .dropdown-sub div { display:flex; align-items:center; gap:8px; }
        .dropdown-link { display:flex; align-items:center; gap:12px; padding:12px 16px; border-radius:15px; color:var(--text); text-decoration:none; font-size:15px; font-weight:500; transition:all 0.2s; }
        .dropdown-link:hover { background:rgba(255,255,255,0.25); color:#fff; transform:translateX(4px); }
        .logout-btn { color:#ff8787 !important; margin-top:8px; border:1px solid rgba(255,135,135,0.1); }
        .logout-btn:hover { background:rgba(255,135,135,0.18) !important; border-color:rgba(255,135,135,0.3); }
    </style>
</head>
<body>

<div class="blob-wrap" aria-hidden="true">
    <div class="blob blob-1"></div>
    <div class="blob blob-2"></div>
    <div class="blob blob-3"></div>
    <div class="blob blob-4"></div>
</div>

<div class="layout">
    <?php $relPath = "../"; include '../includes/sidebar.php'; ?>

    <main class="main">
        <div class="header">
            <h1>Welcome, <span><?= htmlspecialchars($fName) ?></span></h1>
            <div class="profile-container" id="profileTrigger">
                <div style="display:flex; align-items:center; gap:18px;">

                    <?php if (!empty($fData['profile_image'])): ?>
                        <img src="../uploads/faculty/<?= htmlspecialchars($fData['profile_image']) ?>" alt="Avatar" style="width:48px; height:48px; border-radius:50%; object-fit:cover; border:1.5px solid var(--glass-border); box-shadow:0 0 15px rgba(120,60,200,0.3);">
                    <?php else: ?>
                        <div class="avatar" style="width:48px; height:48px; border-radius:50%; background:var(--purple1); display:flex; align-items:center; justify-content:center; font-size:18px; font-weight:700; border:1.5px solid var(--glass-border); box-shadow:0 0 15px rgba(120,60,200,0.3);"><?= strtoupper(substr($fName, 0, 1)) ?></div>
                    <?php endif; ?>
                </div>
                
                <div class="profile-dropdown" id="profileDropdown">
                    <div class="dropdown-info">
                        <div class="dropdown-name"><?= htmlspecialchars($fName) ?></div>
                        <div class="dropdown-sub">
                            <div><i class="fas fa-building" style="color:var(--purple3); width:16px;"></i> <?= htmlspecialchars($fData['department']) ?></div>
                            <div><i class="fas fa-user-tie" style="color:var(--purple3); width:16px;"></i> <?= htmlspecialchars($fData['designation']) ?></div>
                            <div><i class="fas fa-envelope" style="color:var(--purple3); width:16px;"></i> <?= htmlspecialchars($fData['email'] ?: 'No email') ?></div>
                        </div>
                    </div>
                    <a href="profile.php?id=<?= $fid ?>" class="dropdown-link">
                        <i class="fas fa-user-circle"></i> My Profile
                    </a>
                    <a href="../logout.php" class="dropdown-link logout-btn">
                        <i class="fas fa-right-from-bracket"></i> Sign Out
                    </a>
                </div>
            </div>
        </div>

        <div class="stat-grid">
            <div class="stat-card">
                <div class="stat-icon ic-purple"><i class="fas fa-file-signature"></i></div>
                <div class="stat-val"><?= $examCount ?></div>
                <div class="stat-label">Exam Invigilations</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon ic-blue"><i class="fas fa-building-columns"></i></div>
                <div class="stat-val"><?= htmlspecialchars($fData['department']) ?></div>
                <div class="stat-label">Department</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon ic-green"><i class="fas fa-id-card-clip"></i></div>
                <div class="stat-val"><?= htmlspecialchars($fData['designation']) ?></div>
                <div class="stat-label">Position</div>
            </div>
        </div>

        <div class="panel">
            <h3>Upcoming Exam Duties</h3>
            <table>
                <thead>
                    <tr>
                        <th>Subject</th>
                        <th>Course</th>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Location</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $q = "SELECT e.* FROM exams e 
                          JOIN exam_invigilators ei ON e.id=ei.exam_id 
                          WHERE ei.faculty_id=$fid 
                          ORDER BY e.exam_date ASC";
                    $res = mysqli_query($conn, $q);
                    while($e = mysqli_fetch_assoc($res)):
                    ?>
                    <tr>
                        <td><?= htmlspecialchars($e['subject']) ?></td>
                        <td><?= htmlspecialchars($e['course']) ?></td>
                        <td><?= date('M d, Y', strtotime($e['exam_date'])) ?></td>
                        <td><?= date('h:i A', strtotime($e['start_time'])) ?> - <?= date('h:i A', strtotime($e['end_time'])) ?></td>
                        <td>Hall A</td>
                    </tr>
                    <?php endwhile; ?>
                    <?php if(mysqli_num_rows($res) == 0): ?>
                    <tr><td colspan="5" style="text-align:center; padding:40px; color:var(--muted)">No upcoming exam duties found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>

    <script>
        document.getElementById('profileTrigger').onclick = function(e) {
            e.stopPropagation();
            document.getElementById('profileDropdown').classList.toggle('show');
        };
        document.onclick = function() {
            document.getElementById('profileDropdown').classList.remove('show');
        };
    </script>
</body>
</html>
