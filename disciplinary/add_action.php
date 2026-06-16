<?php
ob_start();
session_start();
if (!isset($_SESSION['admin'])) {
    header("Location: ../index.php");
    exit;
}
include '../db.php';

$msg = '';
if (isset($_POST['add_action'])) {
    $sid = (int)$_POST['student_id'];
    $type = mysqli_real_escape_string($conn, $_POST['type']);
    $reason = mysqli_real_escape_string($conn, $_POST['reason']);
    
    if($sid > 0 && !empty($type)) {
        $res = mysqli_query($conn, "INSERT INTO disciplinary_actions (student_id, action_type, reason, status) VALUES ($sid, '$type', '$reason', 'Active')");
        if($res) {
            // Update Hall Ticket status to Hold for these actions
            mysqli_query($conn, "DELETE FROM hall_tickets WHERE student_id = $sid"); // Clear any existing
            
            header("Location: manage.php?toast=added");
            exit;
        } else {
            $msg = "Error adding action.";
        }
    }
}

// Get Students List
$active_course = $_SESSION['active_course'] ?? 'All';
$course_cond = ($active_course !== 'All' && $active_course !== 'Both') ? "WHERE course = '" . mysqli_real_escape_string($conn, $active_course) . "'" : "";
$students_q = mysqli_query($conn, "SELECT id, name, student_id as roll_no, course FROM students $course_cond ORDER BY name ASC");

// Handle pre-selected student from URL
$pre_sid = isset($_GET['sid']) ? (int)$_GET['sid'] : 0;
$pre_student_text = "Choose a student...";
if($pre_sid) {
    mysqli_data_seek($students_q, 0);
    while($s = mysqli_fetch_assoc($students_q)) {
        if($s['id'] == $pre_sid) {
            $pre_student_text = htmlspecialchars($s['name']) . " (" . $s['roll_no'] . ") - " . $s['course'];
            break;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log Disciplinary Action – Nova Crest University</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <style>
        *, *::before, *::after { margin:0; padding:0; box-sizing:border-box; }
        :root {
            --deep: #0d0620; --purple1: #6c2fc7; --purple2: #9b4dff; --purple3: #c084fc;
            --glass-bg: rgba(80, 30, 160, 0.18); --glass-border: rgba(180, 120, 255, 0.22);
            --text: #f0e6ff; --muted: rgba(220, 190, 255, 0.60); --sidebar-w: 250px;
        }
        html, body { height:100vh; font-family:'Outfit',sans-serif; background:var(--deep); color:var(--text); overflow:hidden; }
        
        /* Custom Scrollbar for the page and dropdowns */
        ::-webkit-scrollbar { width:6px; height:6px; }
        ::-webkit-scrollbar-track { background:rgba(0,0,0,0.1); }
        ::-webkit-scrollbar-thumb { background:rgba(139,92,246,0.3); border-radius:10px; border:1px solid transparent; background-clip:content-box; }
        ::-webkit-scrollbar-thumb:hover { background:rgba(139,92,246,0.5); }

        .blob-wrap { position:fixed; inset:0; pointer-events:none; z-index:0; }
        .blob { position:absolute; border-radius:50%; filter:blur(100px); opacity:0.4; animation:drift 14s infinite alternate; }
        .blob-1 { width:500px; height:500px; background:radial-gradient(circle, var(--purple1), transparent); top:-100px; right:-100px; }
        .blob-2 { width:400px; height:400px; background:radial-gradient(circle, #3b0082, transparent); bottom:-100px; left:-100px; }
        @keyframes drift { to { transform: translate(30px,-20px) scale(1.05); } }

        .layout { display:flex; height:100vh; position:relative; z-index:2; }
        .main { flex:1; padding:40px; overflow-y:auto; display:flex; flex-direction:column; align-items:center; }

        .form-card { width:100%; max-width:600px; background:rgba(255,255,255,0.03); backdrop-filter:blur(30px) saturate(1.8); -webkit-backdrop-filter:blur(30px) saturate(1.8); border:1px solid rgba(255,255,255,0.1); border-radius:32px; padding:45px; box-shadow:0 15px 45px rgba(0,0,0,0.4); animation: fadeUp 0.6s cubic-bezier(0.2,1,0.3,1); position:relative; }
        .form-card::before { content:''; position:absolute; inset:0; background:linear-gradient(135deg, rgba(139,92,246,0.05), transparent); pointer-events:none; border-radius:inherit; }
        
        @keyframes fadeUp { from { opacity:0; transform:translateY(25px); } to { opacity:1; transform:translateY(0); } }
        
        .back-btn { width: 44px; height: 44px; border-radius: 12px; background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.15); color: #fff; display: flex; align-items: center; justify-content: center; text-decoration: none; transition: 0.3s cubic-bezier(0.4, 0, 0.2, 1); backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px); font-size: 16px; margin-bottom:32px; align-self:flex-start; }
        .back-btn:hover { background: rgba(255,255,255,0.15); transform: translateX(-4px); box-shadow: 0 4px 12px rgba(0,0,0,0.15); border-color: rgba(255,255,255,0.3); color: #fff; }

        .header { margin-bottom:35px; text-align:center; position:relative; z-index:1; }
        .header i { font-size:45px; margin-bottom:18px; display:inline-block; filter: drop-shadow(0 0 15px rgba(139,92,246,0.5)); background:linear-gradient(135deg, var(--purple2), var(--purple3)); -webkit-background-clip:text; -webkit-text-fill-color:transparent; }
        .header h1 { font-size:26px; font-weight:700; margin-bottom:8px; letter-spacing:-0.02em; }
        .header p { color:var(--muted); font-size:14px; opacity:0.8; }

        .form-group { margin-bottom:24px; position:relative; z-index:1; }
        .form-group label { display:block; font-size:11px; font-weight:700; color:var(--muted); margin-bottom:10px; margin-left:2px; text-transform:uppercase; letter-spacing:1px; opacity:0.8; }
        
        .form-control { width:100%; background:rgba(255,255,255,0.03); border:1px solid rgba(255,255,255,0.08); border-radius:14px; padding:14px 18px; color:#fff; font-family:'Outfit'; font-size:14.5px; transition:all 0.4s; backdrop-filter:blur(10px); }
        .form-control:focus { outline:none; border-color:rgba(192,132,252,0.4); background:rgba(255,255,255,0.06); box-shadow:0 0 20px rgba(139,92,246,0.1); }
        
        /* Custom Custom Dropdown */
        .glass-select { position:relative; width:100%; }
        .select-trigger { width:100%; background:rgba(255,255,255,0.03); border:1px solid rgba(255,255,255,0.08); border-radius:14px; padding:14px 18px; color:#fff; font-size:14.5px; cursor:pointer; display:flex; justify-content:space-between; align-items:center; transition:0.3s; backdrop-filter:blur(10px); }
        .select-trigger:hover { background:rgba(255,255,255,0.06); border-color:rgba(255,255,255,0.15); }
        .select-trigger.active { border-color:rgba(192,132,252,0.4); box-shadow:0 0 20px rgba(139,92,246,0.1); }
        .select-trigger i { font-size:12px; transition:0.3s; color:var(--muted); }
        .select-trigger.active i { transform:rotate(180deg); color:#fff; }

        .select-options { position:absolute; top:calc(100% + 12px); left:0; width:100%; background:rgba(20,10,35,0.85); backdrop-filter:blur(30px) saturate(1.8); -webkit-backdrop-filter:blur(30px) saturate(1.8); border:1px solid rgba(255,255,255,0.12); border-radius:18px; z-index:9999; display:none; max-height:280px; overflow-y:auto; padding:8px; box-shadow:0 25px 60px rgba(0,0,0,0.7); }
        .select-options.show { display:block; animation: selectFade 0.35s cubic-bezier(0.2,1,0.3,1); }
        @keyframes selectFade { from { opacity:0; transform:translateY(-10px); } to { opacity:1; transform:translateY(0); } }

        .select-option { padding:10px 14px; border-radius:12px; color:rgba(255,255,255,0.8); cursor:pointer; font-size:14px; transition:0.2s; margin-bottom:2px; }
        .select-option:hover { background:rgba(139,92,246,0.15); color:#fff; }
        .select-option.selected { background:var(--purple1); color:#fff; }
        
        textarea.form-control { height:130px; resize:none; line-height:1.6; }
        
        .btn-submit { width:100%; padding:16px; border-radius:14px; background:linear-gradient(135deg, var(--purple1), var(--purple2)); border:none; color:#fff; font-size:15.5px; font-weight:700; cursor:pointer; transition:all 0.4s; margin-top:15px; position:relative; z-index:1; box-shadow:0 8px 30px rgba(139,92,246,0.3); letter-spacing:0.5px; text-transform:uppercase; }
        .btn-submit:hover { transform:translateY(-3px); box-shadow:0 12px 40px rgba(139,92,246,0.5); filter: brightness(1.1); }
        .btn-submit:active { transform:translateY(-1px); }
    </style>
</head>
<body>
    <div class="blob-wrap"><div class="blob blob-1"></div><div class="blob blob-2"></div></div>
    
    <div class="layout">
        <main class="main">
            <a href="manage.php" class="back-btn"><i class="fas fa-arrow-left"></i></a>
            
            <div class="form-card">
                <div class="header">
                    <i class="fas fa-gavel"></i>
                    <h1>Log Conduct Action</h1>
                    <p>Issue a warning or record a disciplinary resolution</p>
                </div>
                
                <form method="POST" id="actionForm">
                    <div class="form-group">
                        <label>Select Student</label>
                        <div class="glass-select" id="studentSelect">
                            <input type="hidden" name="student_id" value="<?= $pre_sid ?>" required>
                            <div class="select-trigger <?= $pre_sid ? 'has-val' : '' ?>">
                                <span><?= $pre_student_text ?></span>
                                <i class="fas fa-chevron-down"></i>
                            </div>
                            <div class="select-options">
                                <?php mysqli_data_seek($students_q, 0); while($s = mysqli_fetch_assoc($students_q)): ?>
                                    <div class="select-option <?= ($s['id'] == $pre_sid) ? 'selected' : '' ?>" data-value="<?= $s['id'] ?>">
                                        <?= htmlspecialchars($s['name']) ?> (<?= $s['roll_no'] ?>) - <?= $s['course'] ?>
                                    </div>
                                <?php endwhile; ?>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Action Type</label>
                        <div class="glass-select" id="typeSelect">
                            <input type="hidden" name="type" required>
                            <div class="select-trigger">
                                <span>Select severity...</span>
                                <i class="fas fa-chevron-down"></i>
                            </div>
                            <div class="select-options">
                                <div class="select-option" data-value="Warning">Warning</div>
                                <div class="select-option" data-value="Suspension">Suspension</div>
                                <div class="select-option" data-value="Termination">Termination</div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Reason / Incident Description</label>
                        <textarea name="reason" class="form-control" placeholder="Describe the incident or reason for action..." required></textarea>
                    </div>
                    
                    <button type="submit" name="add_action" class="btn-submit">Record Action</button>
                    
                    <?php if($msg): ?>
                        <div style="margin-top:15px; text-align:center; color:#ff6b9d; font-size:13px;"><?= $msg ?></div>
                    <?php endif; ?>
                </form>
            </div>
        </main>
    </div>

    <script>
    document.querySelectorAll('.glass-select').forEach(select => {
        const trigger = select.querySelector('.select-trigger');
        const options = select.querySelector('.select-options');
        const hiddenInput = select.querySelector('input[type="hidden"]');
        const optionItems = select.querySelectorAll('.select-option');

        trigger.addEventListener('click', (e) => {
            e.stopPropagation();
            document.querySelectorAll('.select-options').forEach(opt => {
                if(opt !== options) opt.classList.remove('show');
            });
            document.querySelectorAll('.select-trigger').forEach(trig => {
                if(trig !== trigger) trig.classList.remove('active');
            });
            options.classList.toggle('show');
            trigger.classList.toggle('active');
        });

        optionItems.forEach(item => {
            item.addEventListener('click', () => {
                const val = item.getAttribute('data-value');
                const text = item.textContent.trim();
                
                hiddenInput.value = val;
                trigger.querySelector('span').textContent = text;
                
                optionItems.forEach(i => i.classList.remove('selected'));
                item.classList.add('selected');
                
                options.classList.remove('show');
                trigger.classList.remove('active');
            });
        });
    });

    // Close on outside click
    document.addEventListener('click', () => {
        document.querySelectorAll('.select-options').forEach(opt => opt.classList.remove('show'));
        document.querySelectorAll('.select-trigger').forEach(trig => trig.classList.remove('active'));
    });
    </script>
</body>
</html>


