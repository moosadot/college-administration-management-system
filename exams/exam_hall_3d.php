<?php
ob_start();
session_start();
if (!isset($_SESSION['admin']) && !isset($_SESSION['faculty']) && !isset($_SESSION['student_id'])) { header("Location: ../index.php"); exit; }
$isAdmin = isset($_SESSION['admin']);
$isFaculty = isset($_SESSION['faculty']);
$isStudent = isset($_SESSION['student_id']);
$studentId = $_SESSION['student_id'] ?? '';
include '../db.php';

$exam_id = (int)($_GET['id'] ?? 0);
if (!$exam_id) { header("Location: view_exams.php"); exit; }

$exam = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT e.*,h.hall_name,h.rows_count,h.cols_count FROM exams e
     JOIN exam_halls h ON e.hall_id=h.id WHERE e.id=$exam_id"));
if (!$exam) { header("Location: view_exams.php"); exit; }

$rows_count = (int)$exam['rows_count'];
$cols_count = (int)$exam['cols_count'];

$seating_raw = mysqli_query($conn,
    "SELECT es.seat_row,es.seat_col,s.student_id,s.name,s.email,s.course,s.profile_image
     FROM exam_seating es JOIN students s ON es.student_id=s.student_id
     WHERE es.exam_id=$exam_id");
$seats = [];
while ($row = mysqli_fetch_assoc($seating_raw))
    $seats[$row['seat_row']][$row['seat_col']] = $row;

$invig_res = mysqli_query($conn,
    "SELECT f.* FROM exam_invigilators ei JOIN faculty f ON ei.faculty_id=f.id WHERE ei.exam_id=$exam_id");
$invig_list = [];
while ($iv = mysqli_fetch_assoc($invig_res)) $invig_list[] = $iv;

$total_seats  = $rows_count * $cols_count;
$total_seated = 0;
$row_labels   = ['A','B','C','D','E','F','G','H','I','J','K','L'];

$js_seats = [];
for ($r = 1; $r <= $rows_count; $r++) {
    for ($c = 1; $c <= $cols_count; $c++) {
        $s   = $seats[$r][$c] ?? null;
        $lbl = ($row_labels[$r-1] ?? $r) . $c;
        if ($s) {
            $total_seated++;
            $js_seats[] = [
                'seatId'     => $lbl, 'row' => $r, 'col' => $c,
                'studentName'=> $s['name'], 'rollNo' => $s['student_id'],
                'course'     => $s['course'], 'email' => $s['email'],
                'profileImg' => $s['profile_image'] ? '../uploads/students/'.$s['profile_image'] : '',
                'isOccupied' => true,
            ];
        } else {
            $js_seats[] = [
                'seatId'=>$lbl,'row'=>$r,'col'=>$c,
                'studentName'=>'','rollNo'=>'','course'=>'','email'=>'','profileImg'=>'',
                'isOccupied'=>false,
            ];
        }
    }
}

$js_invig = array_map(fn($iv) => [
    'name'=>$iv['name'],'department'=>$iv['department'],
    'email'=>$iv['email'],'phone'=>$iv['contact']??'',
    'profileImg'=>!empty($iv['profile_image'])? '../uploads/faculty/'.$iv['profile_image'] : '',
], $invig_list);

// Check if current student has a seat
$mySeatId = '';
if ($isStudent) {
    $myRes = mysqli_query($conn, "SELECT seat_row, seat_col FROM exam_seating WHERE exam_id=$exam_id AND student_id='$studentId'");
    if ($myData = mysqli_fetch_assoc($myRes)) {
        $mySeatId = ($row_labels[$myData['seat_row']-1] ?? $myData['seat_row']) . $myData['seat_col'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>3D Hall — <?= htmlspecialchars($exam['subject']) ?> | Nova Crest</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<style>
*,*::before,*::after{margin:0;padding:0;box-sizing:border-box;}
html,body{height:100%;font-family:'Inter',sans-serif;background:#0d0f12;color:#fff;overflow:hidden;}

.liquid-bg{position:fixed;inset:0;z-index:0;overflow:hidden;pointer-events:none;}
.liquid-blob{position:absolute;border-radius:50%;filter:blur(100px);opacity:0.5;animation:liquidFlow 25s infinite alternate cubic-bezier(0.4,0,0.2,1);}
.blob-1{width:55vw;height:55vw;background:#2f3542;top:-10vw;left:-10vw;}
.blob-2{width:45vw;height:45vw;background:#57606f;bottom:-10vw;right:-5vw;animation-delay:-5s;}
.blob-3{width:45vw;height:45vw;background:#1e222b;top:40vh;left:30vw;animation-delay:-10s;}
@keyframes liquidFlow{0%{transform:translate(0,0) scale(1) rotate(0deg);}50%{transform:translate(5vw,10vh) scale(1.1) rotate(45deg);}100%{transform:translate(-5vw,-5vh) scale(0.9) rotate(90deg);}}

.layout{display:flex;height:100vh;position:relative;z-index:2;}
.main{flex:1;display:flex;flex-direction:column;overflow:hidden;position:relative;}

/* Topbar */
.topbar{display:flex;align-items:center;justify-content:space-between;padding:14px 24px;gap:12px;background:rgba(13,15,18,0.7);backdrop-filter:blur(30px);border-bottom:1px solid rgba(255,255,255,0.06);flex-shrink:0;}
#topbarInner{display:flex;align-items:center;justify-content:space-between;flex:1;gap:12px;overflow:hidden;max-width:2000px;opacity:1;transition:opacity 0.35s ease, max-width 0.35s ease;}
#topbarInner.hide-anim{opacity:0;max-width:0;pointer-events:none;}
.info-panel{position:absolute;top:20px;right:20px;width:230px;display:flex;flex-direction:column;gap:14px;z-index:10;transition:opacity 0.35s ease,transform 0.35s ease;}
.info-panel.hidden{opacity:0;transform:translateX(20px);pointer-events:none;}
.exam-info-bar{position:absolute;bottom:20px;left:50%;transform:translateX(-50%);display:flex;align-items:center;gap:10px;background:rgba(12,14,18,0.6);backdrop-filter:blur(32px);border:1px solid rgba(255,255,255,0.07);border-top:1px solid rgba(255,255,255,0.12);border-radius:50px;padding:10px 24px;z-index:10;white-space:nowrap;transition:opacity 0.35s ease;}
.exam-info-bar.hidden{opacity:0;pointer-events:none;}
.topbar-left{display:flex;align-items:center;gap:16px;}
.back-btn{display:flex;align-items:center;justify-content:center;width:38px;height:38px;border-radius:50%;background:rgba(255,255,255,0.04);border:1px solid rgba(255,255,255,0.1);color:#fff;text-decoration:none;font-size:13px;transition:0.2s;}
.back-btn:hover{background:rgba(255,255,255,0.1);}
.page-title h2{font-size:17px;font-weight:700;color:#fff;}
.page-title p{font-size:11px;color:rgba(255,255,255,0.5);margin-top:2px;}
.topbar-right{display:flex;align-items:center;gap:8px;flex-wrap:wrap;}

.ctrl-btn{display:inline-flex;align-items:center;gap:7px;padding:8px 15px;border-radius:10px;font-family:'Inter';font-size:12px;font-weight:600;cursor:pointer;border:1px solid rgba(255,255,255,0.08);background:rgba(255,255,255,0.03);color:rgba(255,255,255,0.6);transition:0.2s;white-space:nowrap;}
.ctrl-btn:hover{background:rgba(255,255,255,0.08);color:#fff;}
.ctrl-btn.active{background:rgba(255,255,255,0.12);color:#fff;border-color:rgba(255,255,255,0.2);}
.ctrl-btn i{font-size:12px;}

.canvas-wrapper{flex:1;position:relative;overflow:hidden;}
#threeCanvas{display:block;width:100%;height:100%;}

/* Tooltip */
#tooltip3d{display:none;position:fixed;z-index:9999;min-width:270px;max-width:310px;background:rgba(12,14,18,0.92);backdrop-filter:blur(32px);border:1px solid rgba(255,255,255,0.1);border-radius:20px;overflow:hidden;box-shadow:0 20px 60px rgba(0,0,0,0.6);pointer-events:none;animation:tipIn 0.18s cubic-bezier(0.175,0.885,0.32,1.275);}
#tooltip3d.show{display:block;}
@keyframes tipIn{from{opacity:0;transform:scale(0.93) translateY(8px);}to{opacity:1;transform:scale(1) translateY(0);}}
.tip-header{padding:18px 20px;border-bottom:1px solid rgba(255,255,255,0.05);display:flex;align-items:center;gap:14px;}
.tip-avatar{width:46px;height:46px;border-radius:12px;flex-shrink:0;object-fit:cover;border:1px solid rgba(255,255,255,0.1);}
.tip-avatar-init{width:46px;height:46px;border-radius:12px;flex-shrink:0;background:rgba(255,255,255,0.07);border:1px solid rgba(255,255,255,0.1);display:flex;align-items:center;justify-content:center;font-size:16px;font-weight:800;color:#fff;}
.tip-seat-badge{display:inline-block;font-size:9px;font-weight:800;padding:3px 8px;border-radius:6px;margin-bottom:5px;letter-spacing:1px;text-transform:uppercase;background:rgba(255,255,255,0.08);color:rgba(255,255,255,0.7);border:1px solid rgba(255,255,255,0.1);}
.tip-seat-badge.occ{background:rgba(255,255,255,0.12);color:#fff;}
.tip-name{font-size:15px;font-weight:700;color:#fff;line-height:1.2;}
.tip-body{padding:14px 20px;}
.tip-row{display:flex;align-items:center;gap:10px;font-size:12px;color:rgba(255,255,255,0.55);margin-bottom:8px;}
.tip-row:last-child{margin-bottom:0;}
.tip-row i{font-size:11px;width:14px;text-align:center;}
.tip-empty{font-size:12px;color:rgba(255,255,255,0.35);font-style:italic;padding:4px 0;}

/* Info Panel */


.info-card{background:rgba(12,14,18,0.55);backdrop-filter:blur(32px);border:1px solid rgba(255,255,255,0.07);border-top:1px solid rgba(255,255,255,0.12);border-radius:20px;overflow:hidden;box-shadow:0 8px 24px rgba(0,0,0,0.3);}
.info-card-hdr{padding:12px 18px;border-bottom:1px solid rgba(255,255,255,0.05);font-size:10px;font-weight:700;color:rgba(255,255,255,0.45);text-transform:uppercase;letter-spacing:1.2px;display:flex;align-items:center;gap:8px;}
.stats-row{display:grid;grid-template-columns:1fr 1fr;}
.stat-item{padding:18px 14px;text-align:center;border-right:1px solid rgba(255,255,255,0.05);}
.stat-item:last-child{border-right:none;}
.stat-val{font-size:26px;font-weight:800;line-height:1;color:#fff;}
.stat-lbl{font-size:9px;color:rgba(255,255,255,0.4);margin-top:6px;text-transform:uppercase;letter-spacing:1px;font-weight:700;}
.invig-item{display:flex;align-items:center;gap:10px;padding:10px 18px;border-bottom:1px solid rgba(255,255,255,0.04);}
.invig-item:last-child{border-bottom:none;}
.invig-av{width:32px;height:32px;border-radius:10px;flex-shrink:0;border:1px solid rgba(255,255,255,0.08);display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:700;color:#fff;background:rgba(255,255,255,0.05);object-fit:cover;}
.invig-name{font-size:11px;font-weight:700;color:#fff;line-height:1.2;}
.invig-dept{font-size:10px;color:rgba(255,255,255,0.4);}
.exam-det-row{display:flex;align-items:center;gap:10px;padding:8px 18px;font-size:12px;color:rgba(255,255,255,0.55);border-bottom:1px solid rgba(255,255,255,0.04);}
.exam-det-row:last-child{border-bottom:none;}
.exam-det-row i{font-size:11px;width:14px;text-align:center;opacity:0.5;}

/* Legend */
.legend-bar{position:absolute;bottom:80px;left:20px;display:flex;flex-direction:column;gap:7px;background:rgba(12,14,18,0.55);backdrop-filter:blur(32px);border:1px solid rgba(255,255,255,0.07);border-top:1px solid rgba(255,255,255,0.12);border-radius:16px;padding:14px 18px;z-index:10;}
.legend-item{display:flex;align-items:center;gap:9px;font-size:10px;color:rgba(255,255,255,0.5);font-weight:600;}
.ld{width:10px;height:10px;border-radius:3px;flex-shrink:0;}
.ld-occ{background:#e0e0e0;}
.ld-emp{background:#2a2c31;border:1px solid rgba(255,255,255,0.12);}
.ld-hov{background:#ffffff;box-shadow:0 0 8px rgba(255,255,255,0.6);}
.legend-tip{font-size:9px;color:rgba(255,255,255,0.25);margin-top:4px;padding-top:7px;border-top:1px solid rgba(255,255,255,0.05);}

/* Bottom bar */

.eib-chip{display:flex;align-items:center;gap:7px;font-size:11px;color:rgba(255,255,255,0.5);}
.eib-chip strong{color:#fff;font-weight:700;}
.eib-sep{width:1px;height:14px;background:rgba(255,255,255,0.08);}

/* Loader */
#loadOverlay{position:absolute;inset:0;z-index:99;display:flex;flex-direction:column;align-items:center;justify-content:center;background:#0d0f12;gap:14px;transition:opacity 0.5s;}
#loadOverlay.hidden{opacity:0;pointer-events:none;}
.loader-ring{width:36px;height:36px;border:3px solid rgba(255,255,255,0.08);border-top-color:#fff;border-radius:50%;animation:spin 1s linear infinite;}
@keyframes spin{to{transform:rotate(360deg);}}
.load-text{font-size:13px;color:rgba(255,255,255,0.5);font-weight:600;}
.my-seat-label{position:absolute;z-index:5;pointer-events:none;background:rgba(167,139,250,0.85);backdrop-filter:blur(8px);border:1px solid rgba(255,255,255,0.2);padding:6px 14px;border-radius:30px;font-size:10px;font-weight:800;letter-spacing:1px;color:#fff;text-transform:uppercase;box-shadow:0 8px 20px rgba(167,139,250,0.4);display:none;align-items:center;gap:6px;}
.my-seat-label i{font-size:11px;}
.my-seat-label.show{display:flex;}
</style>
</head>
<body>
<div class="liquid-bg">
    <div class="liquid-blob blob-1"></div>
    <div class="liquid-blob blob-2"></div>
    <div class="liquid-blob blob-3"></div>
</div>

<div class="layout">
  <main class="main">
    <div class="topbar">
      <div id="topbarInner" style="display:flex;align-items:center;justify-content:space-between;flex:1;gap:12px;">
        <div class="topbar-left">
          <a href="exam_hall.php?id=<?= $exam_id ?>" class="back-btn"><i class="fas fa-arrow-left"></i></a>
          <div class="page-title">
            <h2>🎓 3D Hall — <?= htmlspecialchars($exam['subject']) ?></h2>
            <p><?= htmlspecialchars($exam['hall_name']) ?> &nbsp;·&nbsp; <?= $total_seated ?>/<?= $total_seats ?> Seated</p>
          </div>
        </div>
        <div class="topbar-right">
          <button id="btn3dView" class="ctrl-btn active" onclick="set3DView()"><i class="fas fa-cube"></i> 3D View</button>
          <?php if($isStudent && $mySeatId): ?>
          <button id="btnMySeat" class="ctrl-btn" onclick="focusMySeat()"><i class="fas fa-user-circle"></i> Focus My Seat</button>
          <?php endif; ?>
          <button id="btnReset" class="ctrl-btn" onclick="resetCamera()"><i class="fas fa-crosshairs"></i> Reset</button>
          <button id="btnFullscreen" class="ctrl-btn" onclick="toggleFS()"><i class="fas fa-expand"></i> Fullscreen</button>
        </div>
      </div>
      <button id="btnToggleInfo" class="ctrl-btn" onclick="toggleInfo()" style="flex-shrink:0;"><i class="fas fa-eye-slash"></i> Hide Info</button>
    </div>

    <div class="canvas-wrapper">
      <div id="loadOverlay">
        <div class="loader-ring"></div>
        <div class="load-text">Building Classroom…</div>
      </div>
      <canvas id="threeCanvas"></canvas>
      <div id="mySeatLabel" class="my-seat-label"><i class="fas fa-map-marker-alt"></i> YOUR SEAT: <span id="mySeatIdLabel"></span></div>

      <!-- Info Panel -->
      <div class="info-panel" id="infoPanel">
        <div class="info-card">
          <div class="info-card-hdr"><i class="fas fa-chart-bar"></i> Hall Statistics</div>
          <div class="stats-row">
            <div class="stat-item"><div class="stat-val"><?= $total_seats ?></div><div class="stat-lbl">Total</div></div>
            <div class="stat-item"><div class="stat-val"><?= $total_seated ?></div><div class="stat-lbl">Occupied</div></div>
          </div>
          <div class="stats-row" style="border-top:1px solid rgba(255,255,255,0.04);">
            <div class="stat-item"><div class="stat-val"><?= $total_seats-$total_seated ?></div><div class="stat-lbl">Empty</div></div>
            <div class="stat-item"><div class="stat-val" style="font-size:16px;"><?= $rows_count ?>×<?= $cols_count ?></div><div class="stat-lbl">Layout</div></div>
          </div>
        </div>

        <?php if(!empty($invig_list)): ?>
        <div class="info-card">
          <div class="info-card-hdr"><i class="fas fa-user-tie"></i> Invigilators</div>
          <?php foreach($invig_list as $iv):
            $init = implode('',array_map(fn($w)=>strtoupper($w[0]),array_slice(explode(' ',$iv['name']),0,2)));
          ?>
          <div class="invig-item">
            <?php if(!empty($iv['profile_image'])): ?>
              <img class="invig-av" src="../uploads/faculty/<?= htmlspecialchars($iv['profile_image']) ?>" alt="">
            <?php else: ?>
              <div class="invig-av"><?= $init ?></div>
            <?php endif; ?>
            <div>
              <div class="invig-name"><?= htmlspecialchars($iv['name']) ?></div>
              <div class="invig-dept"><?= htmlspecialchars($iv['department']) ?></div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <div class="info-card">
          <div class="info-card-hdr"><i class="fas fa-info-circle"></i> Exam Details</div>
          <div class="exam-det-row"><i class="fas fa-book"></i><?= htmlspecialchars($exam['subject']) ?></div>
          <div class="exam-det-row"><i class="fas fa-graduation-cap"></i><?= htmlspecialchars($exam['course']) ?></div>
          <div class="exam-det-row"><i class="fas fa-calendar"></i><?= date('d M Y',strtotime($exam['exam_date'])) ?></div>
          <div class="exam-det-row"><i class="fas fa-clock"></i><?= substr($exam['start_time'],0,5) ?> – <?= substr($exam['end_time'],0,5) ?></div>
          <div class="exam-det-row"><i class="fas fa-building"></i><?= htmlspecialchars($exam['hall_name']) ?></div>
        </div>
      </div>



      <!-- Bottom bar -->
      <div class="exam-info-bar">
        <div class="eib-chip"><i class="fas fa-university"></i><strong>Nova Crest University</strong></div>
        <div class="eib-sep"></div>
        <div class="eib-chip"><i class="fas fa-door-open"></i><strong><?= htmlspecialchars($exam['hall_name']) ?></strong></div>
        <div class="eib-sep"></div>
        <div class="eib-chip"><i class="fas fa-book"></i><strong><?= htmlspecialchars($exam['subject']) ?></strong></div>
        <div class="eib-sep"></div>
        <div class="eib-chip"><i class="fas fa-calendar"></i><strong><?= date('d M Y',strtotime($exam['exam_date'])) ?></strong></div>
        <div class="eib-sep"></div>
        <div class="eib-chip"><i class="fas fa-clock"></i><strong><?= substr($exam['start_time'],0,5) ?> – <?= substr($exam['end_time'],0,5) ?></strong></div>
      </div>
    </div>
  </main>
</div>

<div id="tooltip3d">
  <div id="tip3Head" class="tip-header"></div>
  <div id="tip3Body" class="tip-body"></div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js"></script>
<script>
// ─── DATA FROM PHP ─────────────────────────────────────────────────────────
const HALL = {
    rows:       <?= $rows_count ?>,
    cols:       <?= $cols_count ?>,
    totalSeats: <?= $total_seats ?>,
    occupied:   <?= $total_seated ?>,
    hallName:   <?= json_encode($exam['hall_name']) ?>,
    examName:   <?= json_encode($exam['subject']) ?>,
    seats:      <?= json_encode(array_values($js_seats)) ?>,
    invigilators: <?= json_encode($js_invig) ?>,
    mySeatId:   '<?= $mySeatId ?>',
};

// ─── SCENE SETUP ────────────────────────────────────────────────────────────
const canvas   = document.getElementById('threeCanvas');
const wrapper  = canvas.parentElement;
const renderer = new THREE.WebGLRenderer({ canvas, antialias: true, powerPreference: 'high-performance' });
renderer.setPixelRatio(Math.min(devicePixelRatio, 2));
renderer.shadowMap.enabled  = true;
renderer.shadowMap.type     = THREE.PCFSoftShadowMap;
renderer.toneMapping        = THREE.ACESFilmicToneMapping;
renderer.toneMappingExposure = 1.15;
renderer.setClearColor(0x0d0f12, 1);

const scene  = new THREE.Scene();
scene.fog    = new THREE.FogExp2(0x0d0f12, 0.012);

const camera = new THREE.PerspectiveCamera(44, 1, 0.1, 300);

// ─── ORBIT CONTROLS (inline, no import needed for r128) ─────────────────────
// We use the CDN build which doesn't include OrbitControls as a module,
// so we implement a lightweight version using pointer events
class SimpleOrbit {
    constructor(camera, domEl) {
        this.camera = camera; this.domEl = domEl;
        this.target = new THREE.Vector3();
        this.spherical = new THREE.Spherical();
        this.dampingFactor = 0.08;
        this._sphericalDelta = new THREE.Spherical();
        this._panOffset = new THREE.Vector3();
        this._scale = 1;
        this._pointers = [];
        this._pointerPositions = {};
        this._rotateStart = new THREE.Vector2();
        this._panStart = new THREE.Vector2();
        this._dollyStart = new THREE.Vector2();
        this._state = 0; // 0=none,1=rotate,2=dolly,3=pan
        this.minDist = 2; this.maxDist = 60;
        this.maxPolarAngle = Math.PI / 2.0;
        this.enableRotate = true;
        this._bindEvents();
    }
    _bindEvents() {
        const d = this.domEl;
        d.addEventListener('contextmenu', e => e.preventDefault());
        d.addEventListener('wheel', e => { e.preventDefault(); const s = e.deltaY < 0 ? 0.92 : 1.08; this._scale *= s; }, { passive: false });
        d.addEventListener('pointerdown', e => {
            this._pointers.push(e); this._pointerPositions[e.pointerId] = new THREE.Vector2(e.clientX, e.clientY);
            if (this._pointers.length === 1) {
                if (e.button === 2) { this._state = 3; this._panStart.set(e.clientX, e.clientY); }
                else { this._state = 1; this._rotateStart.set(e.clientX, e.clientY); }
            } else if (this._pointers.length === 2) {
                this._state = 2;
                const dx = this._pointers[0].clientX - this._pointers[1].clientX;
                const dy = this._pointers[0].clientY - this._pointers[1].clientY;
                this._dollyStart.set(0, Math.sqrt(dx*dx+dy*dy));
            }
        });
        d.addEventListener('pointermove', e => {
            this._pointerPositions[e.pointerId] = new THREE.Vector2(e.clientX, e.clientY);
            if (this._state === 1 && this.enableRotate) {
                const dx = e.clientX - this._rotateStart.x;
                const dy = e.clientY - this._rotateStart.y;
                const el = this.domEl;
                this._sphericalDelta.theta -= 2 * Math.PI * dx / el.clientWidth * 0.8;
                this._sphericalDelta.phi   -= 2 * Math.PI * dy / el.clientHeight * 0.8;
                this._rotateStart.set(e.clientX, e.clientY);
            } else if (this._state === 3) {
                const dx = e.clientX - this._panStart.x;
                const dy = e.clientY - this._panStart.y;
                this._doPan(dx, dy);
                this._panStart.set(e.clientX, e.clientY);
            }
        });
        d.addEventListener('pointerup', e => {
            this._pointers = this._pointers.filter(p => p.pointerId !== e.pointerId);
            delete this._pointerPositions[e.pointerId];
            if (this._pointers.length === 0) this._state = 0;
        });
    }
    _doPan(dx, dy) {
        const el = this.domEl;
        const dist = this.camera.position.distanceTo(this.target);
        const f = dist / (el.clientHeight * 0.5);
        const right = new THREE.Vector3(); right.setFromMatrixColumn(this.camera.matrix, 0);
        const up = new THREE.Vector3(); up.setFromMatrixColumn(this.camera.matrix, 1);
        this._panOffset.addScaledVector(right, -dx * f);
        this._panOffset.addScaledVector(up,    dy * f);
    }
    update() {
        const pos = this.camera.position.clone().sub(this.target);
        this.spherical.setFromVector3(pos);
        this.spherical.theta += this._sphericalDelta.theta * this.dampingFactor;
        this.spherical.phi   += this._sphericalDelta.phi   * this.dampingFactor;
        this.spherical.phi   = Math.max(0.05, Math.min(this.maxPolarAngle, this.spherical.phi));
        this.spherical.radius *= 1 + (this._scale - 1) * this.dampingFactor;
        this.spherical.radius  = Math.max(this.minDist, Math.min(this.maxDist, this.spherical.radius));
        this._sphericalDelta.theta *= (1 - this.dampingFactor);
        this._sphericalDelta.phi   *= (1 - this.dampingFactor);
        this._scale = 1 + (this._scale - 1) * (1 - this.dampingFactor);
        this.target.add(this._panOffset.clone().multiplyScalar(this.dampingFactor));
        this._panOffset.multiplyScalar(1 - this.dampingFactor);
        const newPos = new THREE.Vector3().setFromSpherical(this.spherical).add(this.target);
        this.camera.position.copy(newPos);
        this.camera.lookAt(this.target);
    }
}

const controls = new SimpleOrbit(camera, renderer.domElement);

function updateSize() {
    const w = wrapper.clientWidth || innerWidth;
    const h = wrapper.clientHeight || innerHeight;
    renderer.setSize(w, h, false);
    camera.aspect = w / h;
    camera.updateProjectionMatrix();
}
updateSize();
window.addEventListener('resize', updateSize);

// ─── DIMENSIONS ─────────────────────────────────────────────────────────────
const ROWS = HALL.rows, COLS = HALL.cols;
const GAP_X = 1.55, GAP_Z = 1.9;
const DESK_W = 0.78, DESK_D = 0.52, DESK_H = 0.03;
const LEG_H  = 0.74;
const ROOM_PAD_X = 3.2, ROOM_PAD_Z = 5.0;
const roomW = (COLS - 1) * GAP_X + ROOM_PAD_X;
const roomD = (ROWS - 1) * GAP_Z + ROOM_PAD_Z;
const ROOM_H = 3.6;
const cx = (COLS - 1) * GAP_X / 2;
const cz = (ROWS - 1) * GAP_Z / 2;
const FRONT_Z = cz - roomD / 2; // front wall z (blackboard side)

// Camera presets
const CAM_3D  = { pos: new THREE.Vector3(cx, roomD * 0.38, cz + roomD * 0.75), tgt: new THREE.Vector3(cx, 1.0, cz - roomD * 0.05) };
const CAM_TOP = { pos: new THREE.Vector3(cx, Math.max(roomW, roomD) * 0.9 + 4, cz), tgt: new THREE.Vector3(cx, 0, cz) };

function animCam(cam) {
    const sp = camera.position.clone(), st = controls.target.clone();
    const dur = 850, t0 = performance.now();
    const ease = t => t < 0.5 ? 2*t*t : -1+(4-2*t)*t;
    (function step(now) {
        const t = ease(Math.min((now - t0) / dur, 1));
        camera.position.lerpVectors(sp, cam.pos, t);
        controls.target.lerpVectors(st, cam.tgt, t);
        camera.lookAt(controls.target);
        if (t < 1) requestAnimationFrame(step);
    })(t0);
}
camera.position.copy(CAM_3D.pos);
controls.target.copy(CAM_3D.tgt);
camera.lookAt(controls.target);

window.__set3DView   = () => { animCam(CAM_3D);  controls.maxPolarAngle = Math.PI/2.0;  controls.enableRotate = true; };
window.__setTopView  = () => { animCam(CAM_TOP); controls.maxPolarAngle = Math.PI*0.01; controls.enableRotate = false; };
window.__resetCamera = () => animCam(CAM_3D);

// ─── MATERIALS ───────────────────────────────────────────────────────────────
const MAT = {
    floor:      new THREE.MeshStandardMaterial({ color: 0x121417, roughness: 0.15, metalness: 0.0 }),
    floorLine:  new THREE.MeshStandardMaterial({ color: 0x1a1c20, roughness: 0.9 }),
    wall:       new THREE.MeshStandardMaterial({ color: 0x16181d, roughness: 0.85 }),
    wallFront:  new THREE.MeshStandardMaterial({ color: 0x181a1f, roughness: 0.85 }),
    ceiling:    new THREE.MeshStandardMaterial({ color: 0xd8dae0, roughness: 0.95 }),
    deskOcc:    () => new THREE.MeshStandardMaterial({ color: 0xb8a07a, roughness: 0.25, metalness: 0.05 }),
    deskEmp:    () => new THREE.MeshStandardMaterial({ color: 0x4a3c2c, roughness: 0.4,  metalness: 0.05 }),
    deskFaculty:new THREE.MeshStandardMaterial({ color: 0x6b5230, roughness: 0.3, metalness: 0.1 }),
    legMetal:   new THREE.MeshStandardMaterial({ color: 0x5a5c62, metalness: 0.85, roughness: 0.15 }),
    chairSeat:  new THREE.MeshStandardMaterial({ color: 0x2a2c32, roughness: 0.5 }),
    chairBack:  new THREE.MeshStandardMaterial({ color: 0x222428, roughness: 0.6 }),
    chairLeg:   new THREE.MeshStandardMaterial({ color: 0x5a5c62, metalness: 0.8, roughness: 0.2 }),
    bodyOcc:    new THREE.MeshStandardMaterial({ color: 0xe0ddd5, roughness: 0.6 }),
    bodyEmp:    null,
    skinTone:   new THREE.MeshStandardMaterial({ color: 0xd4a574, roughness: 0.7 }),
    hair:       new THREE.MeshStandardMaterial({ color: 0x1a1208, roughness: 0.8 }),
    shirt:      new THREE.MeshStandardMaterial({ color: 0xffffff, roughness: 0.6 }),
    paper:      new THREE.MeshStandardMaterial({ color: 0xf5f0e8, roughness: 0.9 }),
    pen:        new THREE.MeshStandardMaterial({ color: 0x222428, metalness: 0.5, roughness: 0.3 }),
    board:      null, // set below with canvas texture
    boardFrame: new THREE.MeshStandardMaterial({ color: 0x3d2a15, roughness: 0.7 }),
    blackboard: new THREE.MeshStandardMaterial({ color: 0x0d3321, roughness: 0.9 }),
    window:     new THREE.MeshStandardMaterial({ color: 0x4a8ab5, transparent: true, opacity: 0.3, roughness: 0.1 }),
    windowFrame:new THREE.MeshStandardMaterial({ color: 0x2a2c32, roughness: 0.6 }),
    door:       new THREE.MeshStandardMaterial({ color: 0x3d2a15, roughness: 0.5 }),
};

// ─── LIGHTING ────────────────────────────────────────────────────────────────
scene.add(new THREE.AmbientLight(0xffffff, 0.35));

const sun = new THREE.DirectionalLight(0xfff5e0, 0.6);
sun.position.set(cx - 8, 14, cz + 6);
sun.castShadow = true;
sun.shadow.mapSize.set(2048, 2048);
sun.shadow.camera.near = 0.1; sun.shadow.camera.far = 80;
sun.shadow.camera.left = -roomW; sun.shadow.camera.right = roomW;
sun.shadow.camera.top  =  roomD; sun.shadow.camera.bottom = -roomD;
scene.add(sun);

// Ceiling light panels
const panelMat = new THREE.MeshStandardMaterial({ color: 0xffffff, emissive: 0xffffff, emissiveIntensity: 1.4, roughness: 1 });
const lightPositions = [];
for (let pr = 0; pr < 3; pr++) {
    const lz = FRONT_Z + roomD * (0.2 + pr * 0.3);
    for (let pc = 0; pc < 2; pc++) {
        const lx = cx - roomW * 0.2 + pc * roomW * 0.4;
        const panel = new THREE.Mesh(new THREE.BoxGeometry(roomW * 0.35, 0.04, 0.35), panelMat);
        panel.position.set(lx, ROOM_H - 0.03, lz);
        scene.add(panel);
        const pl = new THREE.PointLight(0xfff8e8, 0.9, roomD * 0.7);
        pl.position.set(lx, ROOM_H - 0.15, lz);
        scene.add(pl);
        lightPositions.push({ x: lx, z: lz });
    }
}

// ─── ROOM GEOMETRY ──────────────────────────────────────────────────────────
function box(w,h,d,x,y,z,mat,shadow=true) {
    const m = new THREE.Mesh(new THREE.BoxGeometry(w,h,d), mat);
    m.position.set(x,y,z);
    if(shadow){m.castShadow=true;m.receiveShadow=true;}
    scene.add(m); return m;
}

// Floor with tile pattern
const floorTex = (() => {
    const c = document.createElement('canvas'); c.width = 256; c.height = 256;
    const ctx = c.getContext('2d');
    ctx.fillStyle = '#121417'; ctx.fillRect(0,0,256,256);
    ctx.strokeStyle = '#1c1e23'; ctx.lineWidth = 1.5;
    for (let i = 0; i <= 256; i += 64) { ctx.beginPath(); ctx.moveTo(i,0); ctx.lineTo(i,256); ctx.stroke(); ctx.beginPath(); ctx.moveTo(0,i); ctx.lineTo(256,i); ctx.stroke(); }
    return new THREE.CanvasTexture(c);
})();
floorTex.wrapS = floorTex.wrapT = THREE.RepeatWrapping;
floorTex.repeat.set(Math.ceil(roomW/2), Math.ceil(roomD/2));
const floorMat = new THREE.MeshStandardMaterial({ map: floorTex, roughness: 0.12, metalness: 0.02 });
const floor = new THREE.Mesh(new THREE.PlaneGeometry(roomW+6, roomD+6), floorMat);
floor.rotation.x = -Math.PI/2; floor.receiveShadow = true; scene.add(floor);

// Walls
box(roomW+0.4, ROOM_H, 0.18, cx, ROOM_H/2, FRONT_Z,           MAT.wallFront, false); // front
box(roomW+0.4, ROOM_H, 0.18, cx, ROOM_H/2, FRONT_Z+roomD,     MAT.wall,      false); // back
box(0.18, ROOM_H, roomD+0.4, cx-roomW/2, ROOM_H/2, cz,        MAT.wall,      false); // left
box(0.18, ROOM_H, roomD+0.4, cx+roomW/2, ROOM_H/2, cz,        MAT.wall,      false); // right

// Ceiling
box(roomW+0.4, 0.14, roomD+0.4, cx, ROOM_H+0.07, cz, MAT.ceiling, false);

// Skirting boards
box(roomW+0.4, 0.12, 0.04, cx, 0.06, FRONT_Z+0.01,       new THREE.MeshStandardMaterial({color:0x2a2c30}), false);
box(roomW+0.4, 0.12, 0.04, cx, 0.06, FRONT_Z+roomD-0.01, new THREE.MeshStandardMaterial({color:0x2a2c30}), false);

// Windows removed

// Door on back wall
box(0.04, 2.1, 0.95, cx-roomW/2+0.04, 1.05, FRONT_Z+roomD-0.05, MAT.door, false);
// Door frame
box(0.1, 2.2, 0.06, cx-roomW/2+0.04, 1.1, FRONT_Z+roomD-0.01, MAT.windowFrame, false);

// ─── BLACKBOARD ──────────────────────────────────────────────────────────────
const boardW = Math.min(roomW * 0.6, 4.2), boardH = 1.5;
const boardCanvas = document.createElement('canvas');
boardCanvas.width = 512; boardCanvas.height = 180;
const bctx = boardCanvas.getContext('2d');
bctx.fillStyle = '#0d3321'; bctx.fillRect(0,0,512,180);
// Subject name only — clean board
bctx.fillStyle='rgba(255,255,255,0.92)';bctx.font='bold 44px sans-serif';bctx.textAlign='center';
bctx.fillText(HALL.examName.substring(0,20),256,100);
MAT.board = new THREE.MeshStandardMaterial({ map: new THREE.CanvasTexture(boardCanvas), roughness: 0.9 });

// Board frame
box(boardW+0.12, boardH+0.12, 0.04, cx, ROOM_H*0.52, FRONT_Z+0.1, MAT.boardFrame);
// Board surface
const boardMesh = new THREE.Mesh(new THREE.BoxGeometry(boardW, boardH, 0.03), MAT.board);
boardMesh.position.set(cx, ROOM_H*0.52, FRONT_Z+0.12);
boardMesh.castShadow = true; scene.add(boardMesh);

// Board tray
box(boardW+0.1, 0.06, 0.12, cx, ROOM_H*0.52-boardH/2-0.02, FRONT_Z+0.15, MAT.boardFrame);

// ─── CLOCK above blackboard ──────────────────────────────────────────────────
const clockCanvas = document.createElement('canvas');
clockCanvas.width = 128; clockCanvas.height = 128;
const clk = clockCanvas.getContext('2d');
// Clock face
clk.fillStyle = '#f5f0e8'; clk.beginPath(); clk.arc(64,64,60,0,Math.PI*2); clk.fill();
clk.strokeStyle = '#2a2218'; clk.lineWidth = 4; clk.beginPath(); clk.arc(64,64,60,0,Math.PI*2); clk.stroke();
// Hour markers
for(let i=0;i<12;i++){
    const a=i/12*Math.PI*2-Math.PI/2;
    clk.strokeStyle='#2a2218'; clk.lineWidth=(i%3===0)?4:2;
    const r1=(i%3===0)?44:48; const r2=56;
    clk.beginPath(); clk.moveTo(64+r1*Math.cos(a),64+r1*Math.sin(a)); clk.lineTo(64+r2*Math.cos(a),64+r2*Math.sin(a)); clk.stroke();
}
// Hour hand (pointing ~10)
clk.strokeStyle='#1a1208'; clk.lineWidth=6; clk.lineCap='round';
clk.beginPath(); clk.moveTo(64,64); clk.lineTo(64+30*Math.cos(-Math.PI*0.6),64+30*Math.sin(-Math.PI*0.6)); clk.stroke();
// Minute hand (pointing ~2)
clk.strokeStyle='#1a1208'; clk.lineWidth=4;
clk.beginPath(); clk.moveTo(64,64); clk.lineTo(64+42*Math.cos(-Math.PI*0.1),64+42*Math.sin(-Math.PI*0.1)); clk.stroke();
// Centre dot
clk.fillStyle='#1a1208'; clk.beginPath(); clk.arc(64,64,5,0,Math.PI*2); clk.fill();
// Clock face — use PlaneGeometry so texture shows correctly on wall
const clockMat = new THREE.MeshStandardMaterial({ map: new THREE.CanvasTexture(clockCanvas), roughness:0.8, side: THREE.FrontSide });
const clockMesh = new THREE.Mesh(new THREE.CircleGeometry(0.24, 32), clockMat);
clockMesh.position.set(cx, ROOM_H*0.52 + boardH/2 + 0.40, FRONT_Z + 0.14);
scene.add(clockMesh);
// Clock body (slight depth box behind face)
const clockBodyMat = new THREE.MeshStandardMaterial({color:0xf0ede5, roughness:0.7});
const clockBody = new THREE.Mesh(new THREE.CylinderGeometry(0.25,0.25,0.06,32), clockBodyMat);
clockBody.rotation.x = Math.PI/2;
clockBody.position.set(cx, ROOM_H*0.52 + boardH/2 + 0.40, FRONT_Z + 0.11);
scene.add(clockBody);
// Clock rim
const rimMat = new THREE.MeshStandardMaterial({color:0x2a2218, roughness:0.4, metalness:0.5});
const rimMesh = new THREE.Mesh(new THREE.TorusGeometry(0.25,0.03,8,32), rimMat);
rimMesh.position.set(cx, ROOM_H*0.52 + boardH/2 + 0.40, FRONT_Z + 0.14);
scene.add(rimMesh);

// ─── FACULTY TABLE ───────────────────────────────────────────────────────────
const FT = { x: cx, z: FRONT_Z + 1.8, w: 1.6, d: 0.65, h: LEG_H };
// Table top
const ftTop = new THREE.Mesh(new THREE.BoxGeometry(FT.w, 0.04, FT.d), MAT.deskFaculty);
ftTop.position.set(FT.x, FT.h+0.02, FT.z); ftTop.castShadow = true; ftTop.receiveShadow = true;
scene.add(ftTop);
// Legs
[[FT.w/2-0.07, FT.d/2-0.07],[-(FT.w/2-0.07), FT.d/2-0.07],[FT.w/2-0.07,-(FT.d/2-0.07)],[-(FT.w/2-0.07),-(FT.d/2-0.07)]].forEach(([dx,dz])=>{
    const leg = new THREE.Mesh(new THREE.CylinderGeometry(0.022,0.022,FT.h), MAT.legMetal);
    leg.position.set(FT.x+dx, FT.h/2, FT.z+dz); scene.add(leg);
});
// Items on faculty table: laptop stand
box(0.28, 0.015, 0.22, FT.x-0.3, FT.h+0.05, FT.z, new THREE.MeshStandardMaterial({color:0x888a8e,metalness:0.8,roughness:0.2}));
box(0.25, 0.18, 0.015, FT.x-0.3, FT.h+0.12, FT.z-0.08, new THREE.MeshStandardMaterial({color:0x555760,metalness:0.8,roughness:0.2}));
// Papers
box(0.22, 0.004, 0.28, FT.x+0.3, FT.h+0.025, FT.z, MAT.paper);
box(0.18, 0.004, 0.24, FT.x+0.3, FT.h+0.03, FT.z+0.02, MAT.paper);

// Faculty chairs — one per invigilator, placed behind faculty table
const fcz = FT.z + FT.d/2 + 0.5;
const numFacultyChairs = Math.max(HALL.invigilators.length, 1);
const fchairSpacing = Math.min(2.2, roomW * 0.8 / Math.max(numFacultyChairs, 1));
const fchairStartX = cx - fchairSpacing * (numFacultyChairs - 1) / 2;
for (let fi = 0; fi < numFacultyChairs; fi++) {
    const fx = numFacultyChairs === 1 ? cx : fchairStartX + fi * fchairSpacing;
    box(0.52, 0.04, 0.5,  fx, 0.5,  fcz,        MAT.chairSeat, false);
    box(0.5,  0.6,  0.06, fx, 0.82, fcz + 0.26, MAT.chairBack, false);
    [[-0.22,0.22],[0.22,0.22],[-0.22,-0.22],[0.22,-0.22]].forEach(([dx,dz])=>{
        const l = new THREE.Mesh(new THREE.CylinderGeometry(0.018,0.018,0.48), MAT.chairLeg);
        l.position.set(fx+dx, 0.24, fcz+dz); scene.add(l);
    });
}

// ─── INVIGILATOR FIGURE at faculty table ────────────────────────────────────
function buildInvigilator(px, pz) {
    const g = new THREE.Group();
    // Suit jacket (dark)
    const jacket = new THREE.Mesh(new THREE.BoxGeometry(0.32, 0.40, 0.20),
        new THREE.MeshStandardMaterial({color:0x1a1c24, roughness:0.6}));
    jacket.position.set(0, 0.90, 0); g.add(jacket);
    // White shirt front strip
    const shirt = new THREE.Mesh(new THREE.BoxGeometry(0.10, 0.36, 0.025),
        new THREE.MeshStandardMaterial({color:0xf0eeea, roughness:0.7}));
    shirt.position.set(0, 0.90, -0.105); g.add(shirt);
    // Tie
    const tie = new THREE.Mesh(new THREE.BoxGeometry(0.04, 0.28, 0.022),
        new THREE.MeshStandardMaterial({color:0x8b0000, roughness:0.5}));
    tie.position.set(0, 0.84, -0.108); g.add(tie);
    // Head
    const head = new THREE.Mesh(new THREE.BoxGeometry(0.24, 0.24, 0.22),
        new THREE.MeshStandardMaterial({color:0xc8956c, roughness:0.7}));
    head.position.set(0, 1.18, 0); g.add(head);
    // Hair (short, dark)
    const hair = new THREE.Mesh(new THREE.BoxGeometry(0.25, 0.07, 0.23),
        new THREE.MeshStandardMaterial({color:0x0a0806, roughness:0.9}));
    hair.position.set(0, 1.29, 0); g.add(hair);
    // Neck
    const neck = new THREE.Mesh(new THREE.CylinderGeometry(0.06,0.07,0.09),
        new THREE.MeshStandardMaterial({color:0xc8956c, roughness:0.7}));
    neck.position.set(0, 1.07, 0); g.add(neck);
    // Arms (standing straight, slightly out)
    [[-1,0.3],[ 1,-0.3]].forEach(([side, rz])=>{
        const upper = new THREE.Mesh(new THREE.BoxGeometry(0.10,0.26,0.10),
            new THREE.MeshStandardMaterial({color:0x1a1c24, roughness:0.6}));
        upper.position.set(side*0.22, 0.84, 0); upper.rotation.z = rz; g.add(upper);
        const lower = new THREE.Mesh(new THREE.BoxGeometry(0.09,0.22,0.09),
            new THREE.MeshStandardMaterial({color:0xc8956c, roughness:0.7}));
        lower.position.set(side*0.26, 0.62, 0); lower.rotation.z = rz*0.5; g.add(lower);
    });
    // Trousers
    [[-0.09],[0.09]].forEach(([dx])=>{
        const thigh = new THREE.Mesh(new THREE.BoxGeometry(0.13,0.36,0.14),
            new THREE.MeshStandardMaterial({color:0x1e2028, roughness:0.6}));
        thigh.position.set(dx, 0.54, 0); g.add(thigh);
        const shin = new THREE.Mesh(new THREE.BoxGeometry(0.11,0.36,0.12),
            new THREE.MeshStandardMaterial({color:0x1e2028, roughness:0.6}));
        shin.position.set(dx, 0.18, 0); g.add(shin);
        const shoe = new THREE.Mesh(new THREE.BoxGeometry(0.11,0.07,0.18),
            new THREE.MeshStandardMaterial({color:0x0a0806, roughness:0.4}));
        shoe.position.set(dx, 0.035, -0.02); g.add(shoe);
    });
    g.position.set(px, 0, pz);
    // Face toward students (toward +Z)
    g.rotation.y = Math.PI;
    g.traverse(o => { if(o.isMesh){ o.castShadow=true; o.receiveShadow=true; } });
    scene.add(g);
    return g;
}

// ─── PLACE ALL INVIGILATORS dynamically ─────────────────────────────────────
const invigMeshes = [];
const numInvigs = HALL.invigilators.length;

if (numInvigs > 0) {
    const spacing = Math.min(2.4, roomW * 0.75 / Math.max(numInvigs, 1));
    const totalSpread = spacing * (numInvigs - 1);
    const startX = cx - totalSpread / 2;

    HALL.invigilators.forEach((inv, idx) => {
        const ix = numInvigs === 1 ? cx : startX + idx * spacing;
        // Place BETWEEN blackboard and faculty table, facing students (+Z)
        const iz = FRONT_Z + 1.2;
        const fig = buildInvigilator(ix, iz);
        fig.traverse(o => {
            if (o.isMesh) {
                o.userData = { isInvig: true, ...inv };
                invigMeshes.push(o);
            }
        });
    });
}

// ─── STUDENT FIGURE BUILDER ──────────────────────────────────────────────────
// Students sit BEHIND the desk (chair is at +Z from desk center)
// They face toward -Z (toward the blackboard / front wall)
function buildStudent(px, pz) {
    const g = new THREE.Group();

    // Torso — centered, full height, no clipping
    const torso = new THREE.Mesh(new THREE.BoxGeometry(0.30, 0.42, 0.22),
        new THREE.MeshStandardMaterial({color:0xffffff, roughness:0.6}));
    torso.position.set(0, 0.70, 0); g.add(torso);

    // Neck
    const neck = new THREE.Mesh(new THREE.CylinderGeometry(0.055,0.065,0.09),
        new THREE.MeshStandardMaterial({color:0xd4a574, roughness:0.7}));
    neck.position.set(0, 0.935, 0); g.add(neck);

    // Head
    const head = new THREE.Mesh(new THREE.BoxGeometry(0.23,0.23,0.21),
        new THREE.MeshStandardMaterial({color:0xd4a574, roughness:0.7}));
    head.position.set(0, 1.07, 0); g.add(head);

    // Hair
    const hair = new THREE.Mesh(new THREE.BoxGeometry(0.24,0.10,0.22),
        new THREE.MeshStandardMaterial({color:0x110e09, roughness:0.9}));
    hair.position.set(0, 1.17, 0); g.add(hair);

    // Left upper arm
    const lUp = new THREE.Mesh(new THREE.BoxGeometry(0.10,0.24,0.10),
        new THREE.MeshStandardMaterial({color:0xffffff, roughness:0.6}));
    lUp.position.set(-0.21, 0.72, 0); lUp.rotation.z = 0.25; g.add(lUp);
    // Left forearm — reaches forward onto desk
    const lFore = new THREE.Mesh(new THREE.BoxGeometry(0.09,0.20,0.09),
        new THREE.MeshStandardMaterial({color:0xd4a574, roughness:0.7}));
    lFore.position.set(-0.30, 0.59, -0.18); lFore.rotation.x = 0.9; lFore.rotation.z = 0.15; g.add(lFore);

    // Right upper arm
    const rUp = new THREE.Mesh(new THREE.BoxGeometry(0.10,0.24,0.10),
        new THREE.MeshStandardMaterial({color:0xffffff, roughness:0.6}));
    rUp.position.set(0.21, 0.72, 0); rUp.rotation.z = -0.25; g.add(rUp);
    // Right forearm — writing pose
    const rFore = new THREE.Mesh(new THREE.BoxGeometry(0.09,0.20,0.09),
        new THREE.MeshStandardMaterial({color:0xd4a574, roughness:0.7}));
    rFore.position.set(0.30, 0.59, -0.18); rFore.rotation.x = 0.9; rFore.rotation.z = -0.15; g.add(rFore);

    // Pen in right hand
    const pen = new THREE.Mesh(new THREE.CylinderGeometry(0.006,0.006,0.20),
        new THREE.MeshStandardMaterial({color:0x111214, metalness:0.5}));
    pen.position.set(0.34, 0.50, -0.26); pen.rotation.x = 0.7; pen.rotation.z = -0.2; g.add(pen);

    // Thighs (horizontal, going forward = -Z since student faces -Z)
    [[-0.09],[0.09]].forEach(([dx])=>{
        const thigh = new THREE.Mesh(new THREE.BoxGeometry(0.13,0.11,0.30),
            new THREE.MeshStandardMaterial({color:0x2a2c3a, roughness:0.6}));
        thigh.position.set(dx, 0.475, -0.12); g.add(thigh);
        // Shins going straight down
        const shin = new THREE.Mesh(new THREE.BoxGeometry(0.11,0.30,0.11),
            new THREE.MeshStandardMaterial({color:0x1e2028, roughness:0.6}));
        shin.position.set(dx, 0.28, 0.10); g.add(shin);
        const shoe = new THREE.Mesh(new THREE.BoxGeometry(0.10,0.07,0.18),
            new THREE.MeshStandardMaterial({color:0x0a0806, roughness:0.4}));
        shoe.position.set(dx, 0.12, 0.16); g.add(shoe);
    });

    // Student faces toward -Z (front wall / blackboard)
    g.position.set(px, 0, pz);
    g.rotation.y = 0; // already faces -Z naturally
    g.traverse(o => { if(o.isMesh){ o.castShadow=true; o.receiveShadow=true; } });
    return g;
}

// ─── DESK & CHAIR BUILDER ───────────────────────────────────────────────────
function buildDeskChair(px, pz, seat) {
    const isOcc = seat.isOccupied;
    const isMe  = isOcc && HALL.mySeatId === seat.seatId;
    const deskMat = isMe ? new THREE.MeshStandardMaterial({ color: 0x9370db, roughness: 0.1, emissive: 0x9370db, emissiveIntensity: 0.4 }) : (isOcc ? MAT.deskOcc() : MAT.deskEmp());
    const group = new THREE.Group();

    // Desk top
    const deskTop = new THREE.Mesh(new THREE.BoxGeometry(DESK_W, DESK_H, DESK_D), deskMat);
    deskTop.position.set(0, LEG_H + DESK_H/2, 0);
    deskTop.castShadow = true; deskTop.receiveShadow = true;
    deskTop.userData = { ...seat };
    group.add(deskTop);

    // Desk edge strip (slightly darker)
    const edgeMat = new THREE.MeshStandardMaterial({ color: isOcc ? 0x8a7258 : 0x352a1e, roughness: 0.5 });
    const edge = new THREE.Mesh(new THREE.BoxGeometry(DESK_W, 0.018, 0.012), edgeMat);
    edge.position.set(0, LEG_H + DESK_H/2, DESK_D/2);
    group.add(edge);

    // 4 Legs
    [[DESK_W/2-0.05, DESK_D/2-0.05],[-(DESK_W/2-0.05), DESK_D/2-0.05],
     [DESK_W/2-0.05,-(DESK_D/2-0.05)],[-(DESK_W/2-0.05),-(DESK_D/2-0.05)]].forEach(([dx,dz])=>{
        const leg = new THREE.Mesh(new THREE.CylinderGeometry(0.018,0.018,LEG_H), MAT.legMetal);
        leg.position.set(dx, LEG_H/2, dz); group.add(leg);
    });
    // Cross brace
    const brace = new THREE.Mesh(new THREE.BoxGeometry(DESK_W-0.15, 0.012, 0.015), MAT.legMetal);
    brace.position.set(0, 0.25, 0); group.add(brace);

    // Seat label on desk surface (canvas texture)
    const lc = document.createElement('canvas'); lc.width=128; lc.height=64;
    const lctx = lc.getContext('2d');
    lctx.fillStyle = isOcc ? 'rgba(200,180,130,0.0)' : 'rgba(255,255,255,0.0)';
    lctx.fillRect(0,0,128,64);
    lctx.fillStyle = isOcc ? 'rgba(30,20,10,0.75)' : 'rgba(255,255,255,0.18)';
    lctx.font = 'bold 34px sans-serif'; lctx.textAlign = 'center';
    lctx.fillText(seat.seatId, 64, 44);
    const labelMat = new THREE.MeshStandardMaterial({ map: new THREE.CanvasTexture(lc), transparent:true, roughness:1, depthWrite:false });
    const label = new THREE.Mesh(new THREE.PlaneGeometry(0.3, 0.15), labelMat);
    label.rotation.x = -Math.PI/2;
    label.position.set(0.15, LEG_H + DESK_H + 0.002, -0.12);
    group.add(label);

    // Paper + pen on occupied desks
    if (isOcc) {
        const paper = new THREE.Mesh(new THREE.BoxGeometry(0.26, 0.004, 0.20), MAT.paper);
        paper.position.set(-0.06, LEG_H + DESK_H + 0.004, -0.05); group.add(paper);
        const pen = new THREE.Mesh(new THREE.CylinderGeometry(0.006,0.006,0.22), MAT.pen);
        pen.rotation.z = Math.PI/2; pen.rotation.y = 0.3;
        pen.position.set(0.14, LEG_H + DESK_H + 0.012, -0.05); group.add(pen);
    }

    // Chair — sits BEHIND desk (+Z), backrest further back (+Z), student faces -Z (blackboard)
    const czOff = DESK_D/2 + 0.40;   // chair centre behind desk
    const chairSeat = new THREE.Mesh(new THREE.BoxGeometry(0.44, 0.035, 0.42), MAT.chairSeat);
    chairSeat.position.set(0, 0.46, czOff);
    chairSeat.castShadow = true; group.add(chairSeat);

    // Chair backrest further behind seat (+Z direction)
    const backrest = new THREE.Mesh(new THREE.BoxGeometry(0.42, 0.54, 0.05), MAT.chairBack);
    backrest.position.set(0, 0.75, czOff + 0.20); group.add(backrest);

    // Chair backrest supports
    [[-0.15],[0.15]].forEach(([dx])=>{
        const sp = new THREE.Mesh(new THREE.CylinderGeometry(0.015,0.015,0.30), MAT.chairLeg);
        sp.position.set(dx, 0.62, czOff + 0.19); group.add(sp);
    });

    // Chair 4 legs
    [[-0.17,0.17],[0.17,0.17],[-0.17,-0.17],[0.17,-0.17]].forEach(([dx,dz])=>{
        const cl = new THREE.Mesh(new THREE.CylinderGeometry(0.016,0.016,0.44), MAT.chairLeg);
        cl.position.set(dx, 0.22, czOff+dz); group.add(cl);
    });

    group.position.set(px, 0, pz);
    group.traverse(o => { if(o.isMesh) { o.castShadow = true; o.receiveShadow = true; } });
    scene.add(group);
    return { deskTop, group };
}

// ─── PLACE ALL DESKS + STUDENTS ──────────────────────────────────────────────
const seatMeshes = [];

// Calculate layout offset so desks start after faculty table area
const startZ = FRONT_Z + ROOM_PAD_Z * 0.52;

HALL.seats.forEach(seat => {
    const r = seat.row - 1, c = seat.col - 1;
    const px = c * GAP_X;
    const pz = startZ + r * GAP_Z;

    const { deskTop } = buildDeskChair(px, pz, seat);
    deskTop.userData = { ...seat, _origColor: deskTop.material.color.getHex() };
    if (HALL.mySeatId === seat.seatId) window.__mySeatMesh = deskTop;
    seatMeshes.push(deskTop);

    if (seat.isOccupied) {
        // Place student on chair which is at DESK_D/2+0.38 behind desk center, facing -Z (blackboard)
        const student = buildStudent(px, pz + DESK_D/2 + 0.38);
        student.traverse(o => { if(o.isMesh) { o.userData = { ...seat, _origColor: null }; seatMeshes.push(o); } });
        scene.add(student);
    }
});

// ─── RAYCASTER + TOOLTIP ────────────────────────────────────────────────────
const raycaster = new THREE.Raycaster();
const mouse     = new THREE.Vector2();
const tip3d     = document.getElementById('tooltip3d');
let hoveredDesk = null;

function clearHover() {
    if (hoveredDesk) {
        hoveredDesk.material.emissive.setHex(0x000000);
        hoveredDesk.material.emissiveIntensity = 0;
        hoveredDesk = null;
    }
    tip3d.classList.remove('show');
}

canvas.addEventListener('mousemove', e => {
    const rect = canvas.getBoundingClientRect();
    mouse.x =  ((e.clientX - rect.left) / rect.width)  * 2 - 1;
    mouse.y = -((e.clientY - rect.top)  / rect.height) * 2 + 1;
    raycaster.setFromCamera(mouse, camera);

    // Check invigilators first
    const invHits = raycaster.intersectObjects(invigMeshes);
    if (invHits.length) {
        const inv = invHits[0].object.userData;
        if (hoveredDesk) { hoveredDesk.material.emissive.setHex(0x000000); hoveredDesk.material.emissiveIntensity = 0; hoveredDesk = null; }
        showInvigTip(e, inv);
        return;
    }

    // Check seats
    const hits = raycaster.intersectObjects(seatMeshes);
    let hitData = hits.length ? hits[0].object.userData : null;

    if (!hitData || !hitData.seatId) { clearHover(); return; }

    const deskMesh = seatMeshes.find(m =>
        m.userData.seatId === hitData.seatId &&
        m.geometry && m.geometry.type === 'BoxGeometry' &&
        m.geometry.parameters &&
        Math.abs(m.geometry.parameters.width - DESK_W) < 0.01
    );

    if (deskMesh && deskMesh !== hoveredDesk) {
        if (hoveredDesk) { hoveredDesk.material.emissive.setHex(0x000000); hoveredDesk.material.emissiveIntensity = 0; }
        hoveredDesk = deskMesh;
        hoveredDesk.material.emissive.setHex(0xffffff);
        hoveredDesk.material.emissiveIntensity = 0.45;
        showTip(e, hitData);
    } else if (deskMesh === hoveredDesk) {
        moveTip(e);
    }
});

canvas.addEventListener('mouseleave', clearHover);

function showTip(e, d) {
    if (d.isOccupied) {
        const initials = (d.studentName||'?').split(' ').map(w=>w[0]).join('').substring(0,2).toUpperCase();
        const av = d.profileImg
            ? `<img src="${d.profileImg}" alt="" style="width:64px;height:64px;border-radius:14px;object-fit:cover;border:2px solid rgba(255,255,255,0.15);flex-shrink:0;">`
            : `<div style="width:64px;height:64px;border-radius:14px;background:rgba(255,255,255,0.08);border:2px solid rgba(255,255,255,0.12);display:flex;align-items:center;justify-content:center;font-size:22px;font-weight:800;color:#fff;flex-shrink:0;">${initials}</div>`;
        document.getElementById('tip3Head').innerHTML = `
            <div style="display:flex;align-items:center;gap:14px;">
                ${av}
                <div>
                    <div style="font-size:9px;font-weight:800;letter-spacing:1.2px;text-transform:uppercase;color:rgba(255,255,255,0.45);margin-bottom:5px;">
                        <span style="background:rgba(255,255,255,0.1);border:1px solid rgba(255,255,255,0.15);border-radius:6px;padding:2px 8px;">Seat ${d.seatId}</span>
                    </div>
                    <div style="font-size:16px;font-weight:700;color:#fff;line-height:1.2;">${d.studentName}</div>
                    <div style="font-size:11px;color:rgba(255,255,255,0.45);margin-top:3px;">${d.rollNo}</div>
                </div>
            </div>`;
        document.getElementById('tip3Body').innerHTML = `
            <div style="display:flex;flex-direction:column;gap:8px;">
                <div style="display:flex;align-items:center;gap:10px;font-size:12px;color:rgba(255,255,255,0.55);">
                    <i class="fas fa-graduation-cap" style="width:14px;text-align:center;opacity:0.6;"></i>
                    <span>${d.course}</span>
                </div>
                <div style="display:flex;align-items:center;gap:10px;font-size:12px;color:rgba(255,255,255,0.55);">
                    <i class="fas fa-envelope" style="width:14px;text-align:center;opacity:0.6;"></i>
                    <span style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:200px;">${d.email}</span>
                </div>
            </div>`;
    } else {
        document.getElementById('tip3Head').innerHTML = `
            <div style="display:flex;align-items:center;gap:14px;">
                <div style="width:64px;height:64px;border-radius:14px;background:rgba(255,255,255,0.03);border:2px dashed rgba(255,255,255,0.1);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                    <i class="fas fa-chair" style="color:rgba(255,255,255,0.2);font-size:22px;"></i>
                </div>
                <div>
                    <div style="font-size:9px;font-weight:800;letter-spacing:1.2px;text-transform:uppercase;color:rgba(255,255,255,0.35);margin-bottom:5px;">
                        <span style="background:rgba(255,255,255,0.05);border:1px solid rgba(255,255,255,0.08);border-radius:6px;padding:2px 8px;">Seat ${d.seatId}</span>
                    </div>
                    <div style="font-size:15px;font-weight:600;color:rgba(255,255,255,0.5);">Empty Seat</div>
                </div>
            </div>`;
        document.getElementById('tip3Body').innerHTML = `
            <div style="font-size:12px;color:rgba(255,255,255,0.3);font-style:italic;">This seat is currently unassigned.</div>`;
    }
    tip3d.classList.add('show');
    moveTip(e);
}
function showInvigTip(e, inv) {
    const initials = (inv.name||'?').split(' ').map(w=>w[0]).join('').substring(0,2).toUpperCase();
    const av = inv.profileImg
        ? `<img src="${inv.profileImg}" alt="" style="width:64px;height:64px;border-radius:14px;object-fit:cover;border:2px solid rgba(255,255,255,0.15);flex-shrink:0;">`
        : `<div style="width:64px;height:64px;border-radius:14px;background:rgba(251,191,36,0.12);border:2px solid rgba(251,191,36,0.25);display:flex;align-items:center;justify-content:center;font-size:22px;font-weight:800;color:#fbbf24;flex-shrink:0;">${initials}</div>`;
    document.getElementById('tip3Head').innerHTML = `
        <div style="display:flex;align-items:center;gap:14px;">
            ${av}
            <div>
                <div style="font-size:9px;font-weight:800;letter-spacing:1.2px;text-transform:uppercase;margin-bottom:5px;">
                    <span style="background:rgba(251,191,36,0.12);border:1px solid rgba(251,191,36,0.25);border-radius:6px;padding:2px 8px;color:#fbbf24;">Invigilator</span>
                </div>
                <div style="font-size:16px;font-weight:700;color:#fff;line-height:1.2;">${inv.name}</div>
                <div style="font-size:11px;color:rgba(255,255,255,0.45);margin-top:3px;">${inv.department}</div>
            </div>
        </div>`;
    document.getElementById('tip3Body').innerHTML = `
        <div style="display:flex;flex-direction:column;gap:8px;">
            <div style="display:flex;align-items:center;gap:10px;font-size:12px;color:rgba(255,255,255,0.55);">
                <i class="fas fa-envelope" style="width:14px;text-align:center;opacity:0.6;"></i>
                <span style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:200px;">${inv.email||'—'}</span>
            </div>
            <div style="display:flex;align-items:center;gap:10px;font-size:12px;color:rgba(255,255,255,0.55);">
                <i class="fas fa-phone" style="width:14px;text-align:center;opacity:0.6;"></i>
                <span>${inv.phone||'—'}</span>
            </div>
        </div>`;
    tip3d.classList.add('show');
    moveTip(e);
}

function moveTip(e) {
    const tw = tip3d.offsetWidth || 280, th = tip3d.offsetHeight || 120;
    let x = e.clientX + 22, y = e.clientY - th / 2;
    if (x + tw > innerWidth - 16) x = e.clientX - tw - 16;
    y = Math.max(12, Math.min(y, innerHeight - th - 12));
    tip3d.style.left = x + 'px'; tip3d.style.top = y + 'px';
}

// ─── RENDER LOOP ────────────────────────────────────────────────────────────
function animate() { 
    requestAnimationFrame(animate); 
    controls.update(); 
    
    // Update "YOUR SEAT" label position
    if (HALL.mySeatId && window.__mySeatMesh) {
        const mesh = window.__mySeatMesh;
        const vector = new THREE.Vector3();
        mesh.getWorldPosition(vector);
        vector.y += 0.85; // Float above desk
        vector.project(camera);
        
        const label = document.getElementById('mySeatLabel');
        const x = (vector.x * 0.5 + 0.5) * canvas.clientWidth;
        const y = (vector.y * -0.5 + 0.5) * canvas.clientHeight;
        
        if (vector.z < 1) { // Only show if in front of camera
            label.style.transform = `translate(-50%, -100%) translate(${x}px, ${y}px)`;
            label.classList.add('show');
            document.getElementById('mySeatIdLabel').textContent = HALL.mySeatId;
        } else {
            label.classList.remove('show');
        }
    }
    
    renderer.render(scene, camera); 
}
animate();

setTimeout(() => {
    document.getElementById('loadOverlay').classList.add('hidden');
    <?php if ($isStudent && $mySeatId): ?>
    setTimeout(focusMySeat, 800);
    <?php endif; ?>
}, 200);
</script>

<script>
function set3DView()  { window.__set3DView();  document.getElementById('btn3dView').classList.add('active'); if(document.getElementById('btnMySeat')) document.getElementById('btnMySeat').classList.remove('active'); }
function resetCamera(){ window.__resetCamera(); if(document.getElementById('btnMySeat')) document.getElementById('btnMySeat').classList.remove('active'); }
function toggleFS()   { if(!document.fullscreenElement) document.documentElement.requestFullscreen(); else document.exitFullscreen(); }

function focusMySeat() {
    if (!HALL.mySeatId) return;
    const seat = HALL.seats.find(s => s.seatId === HALL.mySeatId);
    if (!seat) return;
    
    const px = (seat.col - 1) * GAP_X;
    const pz = startZ + (seat.row - 1) * GAP_Z;
    
    // Position camera behind and above the seat, looking at desk
    const camPos = new THREE.Vector3(px, 1.8, pz + 2.2);
    const tgtPos = new THREE.Vector3(px, 0.6, pz);
    
    animCam({ pos: camPos, tgt: tgtPos });
    
    if(document.getElementById('btnMySeat')) document.getElementById('btnMySeat').classList.add('active');
    document.getElementById('btn3dView').classList.remove('active');
}

function toggleInfo() {
    const panel    = document.getElementById('infoPanel');
    const bottomBar= document.querySelector('.exam-info-bar');
    const topInner = document.getElementById('topbarInner');
    const btn      = document.getElementById('btnToggleInfo');
    const isHiding = !panel.classList.contains('hidden');
    panel.classList.toggle('hidden', isHiding);
    if (bottomBar) bottomBar.classList.toggle('hidden', isHiding);
    if (topInner)  topInner.classList.toggle('hide-anim', isHiding);
    btn.innerHTML = isHiding
        ? '<i class="fas fa-eye"></i> Show'
        : '<i class="fas fa-eye-slash"></i> Hide Info';
}
</script>
</body>
</html>