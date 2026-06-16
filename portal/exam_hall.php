<?php
include 'header.php';
$relPath = '../';

$exam_id = (int)($_GET['id'] ?? 0);
if (!$exam_id) { header("Location: exams.php"); exit; }

// Fetch exam and hall info
$exam_q = mysqli_query($conn, "
    SELECT e.*, h.hall_name, h.rows_count, h.cols_count 
    FROM exams e
    JOIN exam_halls h ON e.hall_id = h.id 
    WHERE e.id = $exam_id
");
$exam = mysqli_fetch_assoc($exam_q);

if (!$exam) { header("Location: exams.php"); exit; }

$rows_count = (int)$exam['rows_count'];
$cols_count = (int)$exam['cols_count'];
$row_labels = ['A','B','C','D','E','F','G','H','I','J','K','L','M','N','O','P'];

// Fetch all seating for this exam
$seating_raw = mysqli_query($conn, "
    SELECT es.seat_row, es.seat_col, s.student_id, s.name, s.email, s.course, s.profile_image
    FROM exam_seating es 
    JOIN students s ON es.student_id = s.student_id
    WHERE es.exam_id = $exam_id
");

$js_seats = [];
$total_seated = 0;
while ($row = mysqli_fetch_assoc($seating_raw)) {
    $total_seated++;
    $lbl = ($row_labels[$row['seat_row']-1] ?? $row['seat_row']) . $row['seat_col'];
    $js_seats[] = [
        'seatId'     => $lbl, 
        'row'        => (int)$row['seat_row'], 
        'col'        => (int)$row['seat_col'],
        'studentName'=> $row['name'], 
        'rollNo'     => $row['student_id'],
        'course'     => $row['course'], 
        'email'      => $row['email'],
        'profileImg' => $row['profile_image'] ? '../uploads/students/'.$row['profile_image'] : '',
        'isOccupied' => true,
    ];
}

// Add empty seats to js_seats
$seated_lookup = [];
foreach($js_seats as $s) $seated_lookup[$s['row']][$s['col']] = true;

for($r=1; $r<=$rows_count; $r++) {
    for($c=1; $c<=$cols_count; $c++) {
        if(!isset($seated_lookup[$r][$c])) {
            $lbl = ($row_labels[$r-1] ?? $r) . $c;
            $js_seats[] = [
                'seatId'=>$lbl, 'row'=>$r, 'col'=>$c,
                'studentName'=>'', 'rollNo'=>'', 'course'=>'', 'email'=>'', 'profileImg'=>'',
                'isOccupied'=>false,
            ];
        }
    }
}

// Fetch invigilators
$invig_res = mysqli_query($conn, "
    SELECT f.* FROM exam_invigilators ei 
    JOIN faculty f ON ei.faculty_id = f.id 
    WHERE ei.exam_id = $exam_id
");
$js_invig = [];
while ($iv = mysqli_fetch_assoc($invig_res)) {
    $js_invig[] = [
        'name'=>$iv['name'], 'department'=>$iv['department'],
        'profileImg'=>!empty($iv['profile_image'])? '../uploads/faculty/'.$iv['profile_image'] : '',
    ];
}

$total_seats = $rows_count * $cols_count;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>3D Hall View — <?= htmlspecialchars($exam['subject']) ?> | Nova Crest</title>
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
.topbar-left{display:flex;align-items:center;gap:16px;}
.back-btn{display:flex;align-items:center;justify-content:center;width:38px;height:38px;border-radius:12px;background:rgba(255,255,255,0.05);border:1px solid rgba(255,255,255,0.1);color:#fff;text-decoration:none;font-size:14px;transition:0.2s;}
.back-btn:hover{background:rgba(255,255,255,0.1); transform: translateX(-4px);}
.page-title h2{font-size:17px;font-weight:700;color:#fff;}
.page-title p{font-size:11px;color:rgba(255,255,255,0.5);margin-top:2px;}

.ctrl-btn{display:inline-flex;align-items:center;gap:7px;padding:8px 15px;border-radius:10px;font-family:'Inter';font-size:12px;font-weight:600;cursor:pointer;border:1px solid rgba(255,255,255,0.08);background:rgba(255,255,255,0.03);color:rgba(255,255,255,0.6);transition:0.2s;}
.ctrl-btn:hover{background:rgba(255,255,255,0.08);color:#fff;}
.ctrl-btn.active{background:rgba(255,255,255,0.12);color:#fff;border-color:rgba(255,255,255,0.2);}

.canvas-wrapper{flex:1;position:relative;overflow:hidden;}
#threeCanvas{display:block;width:100%;height:100%;}

/* Legend */
.legend-bar{position:absolute;bottom:30px;left:24px;display:flex;flex-direction:column;gap:8px;background:rgba(12,14,18,0.6);backdrop-filter:blur(32px);border:1px solid rgba(255,255,255,0.1);border-radius:16px;padding:14px 18px;z-index:10;}
.legend-item{display:flex;align-items:center;gap:10px;font-size:11px;color:rgba(255,255,255,0.6);font-weight:600;}
.ld{width:12px;height:12px;border-radius:3px;flex-shrink:0;}
.ld-mine{background:#a78bfa;box-shadow:0 0 10px rgba(167,139,250,0.5);}
.ld-occ{background:#ffffff; opacity: 0.3;}
.ld-emp{background:#2a2c31;border:1px solid rgba(255,255,255,0.12);}

/* Tooltip */
#tooltip3d{display:none;position:fixed;z-index:9999;min-width:260px;background:rgba(12,14,18,0.95);backdrop-filter:blur(32px);border:1px solid rgba(255,255,255,0.1);border-radius:18px;overflow:hidden;box-shadow:0 20px 60px rgba(0,0,0,0.6);pointer-events:none;animation:tipIn 0.2s ease;}
#tooltip3d.show{display:block;}
@keyframes tipIn{from{opacity:0;transform:scale(0.95) translateY(10px);}to{opacity:1;transform:scale(1) translateY(0);}}
.tip-header{padding:16px 20px;border-bottom:1px solid rgba(255,255,255,0.05);display:flex;align-items:center;gap:14px;}
.tip-avatar{width:42px;height:42px;border-radius:10px;object-fit:cover;border:1px solid rgba(255,255,255,0.1);}
.tip-avatar-init{width:42px;height:42px;border-radius:10px;background:rgba(255,255,255,0.07);display:flex;align-items:center;justify-content:center;font-size:14px;font-weight:700;}
.tip-name{font-size:14px;font-weight:700;color:#fff;}
.tip-body{padding:12px 20px;}
.tip-row{font-size:12px;color:rgba(255,255,255,0.5);margin-bottom:6px;display:flex;align-items:center;gap:8px;}

/* My Seat Indicator */
.my-seat-banner{position:absolute;top:24px;left:50%;transform:translateX(-50%);background:rgba(167,139,250,0.2);backdrop-filter:blur(20px);border:1px solid rgba(167,139,250,0.4);border-radius:50px;padding:8px 24px;display:flex;align-items:center;gap:10px;z-index:10;animation:pulse 2s infinite;}
@keyframes pulse{0%{box-shadow:0 0 0 0 rgba(167,139,250,0.4);}70%{box-shadow:0 0 0 15px rgba(167,139,250,0);}100%{box-shadow:0 0 0 0 rgba(167,139,250,0);}}
.my-seat-banner span{font-size:13px;font-weight:700;color:#fff;letter-spacing:0.5px;}

/* Loader */
#loadOverlay{position:absolute;inset:0;z-index:99;display:flex;flex-direction:column;align-items:center;justify-content:center;background:#0d0f12;gap:14px;transition:opacity 0.5s;}
#loadOverlay.hidden{opacity:0;pointer-events:none;}
.loader-ring{width:32px;height:32px;border:2px solid rgba(255,255,255,0.1);border-top-color:#fff;border-radius:50%;animation:spin 1s linear infinite;}
@keyframes spin{to{transform:rotate(360deg);}}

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
      <div class="topbar-left">
        <a href="exams.php" class="back-btn"><i class="fas fa-arrow-left"></i></a>
        <div class="page-title">
          <h2>3D Exam Hall — <?= htmlspecialchars($exam['hall_name']) ?></h2>
          <p><?= htmlspecialchars($exam['subject']) ?> &nbsp;·&nbsp; Semester <?= $student_semester ?> &nbsp;·&nbsp; <?= $total_seated ?> Seated</p>
        </div>
      </div>
      <div class="topbar-right">
        <button id="btnFocus" class="ctrl-btn active"><i class="fas fa-user"></i> Focus My Seat</button>
        <button id="btnReset" class="ctrl-btn"><i class="fas fa-crosshairs"></i> Reset View</button>
      </div>
    </div>

    <div class="canvas-wrapper">
      <div id="loadOverlay">
        <div class="loader-ring"></div>
        <div class="load-text">Entering Examination Hall...</div>
      </div>
      
      <div id="mySeatBanner" class="my-seat-banner" style="display:none;">
        <i class="fas fa-location-dot" style="color:#a78bfa;"></i>
        <span>YOUR SEAT: <strong id="mySeatLabel">--</strong></span>
      </div>

      <canvas id="threeCanvas"></canvas>

      <div class="legend-bar">
        <div class="legend-item"><div class="ld ld-mine"></div> Your Seat</div>
        <div class="legend-item"><div class="ld ld-occ"></div> Occupied</div>
        <div class="legend-item"><div class="ld ld-emp"></div> Empty</div>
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
// DATA
const HALL = {
    rows:       <?= $rows_count ?>,
    cols:       <?= $cols_count ?>,
    totalSeats: <?= $total_seats ?>,
    occupied:   <?= $total_seated ?>,
    hallName:   <?= json_encode($exam['hall_name']) ?>,
    examName:   <?= json_encode($exam['subject']) ?>,
    seats:      <?= json_encode($js_seats) ?>,
    invigilators: <?= json_encode($js_invig) ?>,
};
const studentCode = <?= json_encode($student_code) ?>;

// CORE ENGINE
const canvas   = document.getElementById('threeCanvas');
const wrapper  = canvas.parentElement;
const renderer = new THREE.WebGLRenderer({ canvas, antialias: true, powerPreference: 'high-performance' });
renderer.setPixelRatio(Math.min(devicePixelRatio, 2));
renderer.shadowMap.enabled = true;
renderer.shadowMap.type = THREE.PCFSoftShadowMap;
renderer.toneMapping = THREE.ACESFilmicToneMapping;
renderer.toneMappingExposure = 1.1;
renderer.setClearColor(0x0d0f12, 1);

const scene = new THREE.Scene();
scene.fog = new THREE.FogExp2(0x0d0f12, 0.015);

const camera = new THREE.PerspectiveCamera(45, 1, 0.1, 500);

// Simple Orbit Controls Implementation
class SimpleOrbit {
    constructor(camera, domEl) {
        this.camera = camera; this.domEl = domEl;
        this.target = new THREE.Vector3();
        this.spherical = new THREE.Spherical();
        this.dampingFactor = 0.1;
        this._sphericalDelta = new THREE.Spherical();
        this._scale = 1;
        this._rotateStart = new THREE.Vector2();
        this._state = 0;
        this.minDist = 3; this.maxDist = 70;
        this.maxPolarAngle = Math.PI / 2.1;
        this._bindEvents();
    }
    _bindEvents() {
        const d = this.domEl;
        d.addEventListener('pointerdown', e => { this._state = 1; this._rotateStart.set(e.clientX, e.clientY); });
        d.addEventListener('pointermove', e => {
            if (this._state === 1) {
                const dx = e.clientX - this._rotateStart.x;
                const dy = e.clientY - this._rotateStart.y;
                this._sphericalDelta.theta -= 2 * Math.PI * dx / d.clientWidth * 0.7;
                this._sphericalDelta.phi   -= 2 * Math.PI * dy / d.clientHeight * 0.7;
                this._rotateStart.set(e.clientX, e.clientY);
            }
        });
        d.addEventListener('pointerup', () => { this._state = 0; });
        d.addEventListener('wheel', e => { e.preventDefault(); this._scale *= (e.deltaY < 0 ? 0.9 : 1.1); }, { passive: false });
    }
    update() {
        const pos = this.camera.position.clone().sub(this.target);
        this.spherical.setFromVector3(pos);
        this.spherical.theta += this._sphericalDelta.theta * this.dampingFactor;
        this.spherical.phi   += this._sphericalDelta.phi   * this.dampingFactor;
        this.spherical.phi   = Math.max(0.05, Math.min(this.maxPolarAngle, this.spherical.phi));
        this.spherical.radius *= 1 + (this._scale - 1) * this.dampingFactor;
        this.spherical.radius = Math.max(this.minDist, Math.min(this.maxDist, this.spherical.radius));
        this._sphericalDelta.theta *= (1 - this.dampingFactor);
        this._sphericalDelta.phi *= (1 - this.dampingFactor);
        this._scale = 1 + (this._scale - 1) * (1 - this.dampingFactor);
        const newPos = new THREE.Vector3().setFromSpherical(this.spherical).add(this.target);
        this.camera.position.copy(newPos);
        this.camera.lookAt(this.target);
    }
}
const controls = new SimpleOrbit(camera, canvas);

function updateSize() {
    const w = wrapper.clientWidth;
    const h = wrapper.clientHeight;
    renderer.setSize(w, h, false);
    camera.aspect = w / h;
    camera.updateProjectionMatrix();
}
updateSize();
window.addEventListener('resize', updateSize);

// LIGHTING
scene.add(new THREE.AmbientLight(0xffffff, 0.4));
const sun = new THREE.DirectionalLight(0xffffff, 0.6);
sun.position.set(20, 30, 20);
sun.castShadow = true;
sun.shadow.mapSize.set(1024, 1024);
scene.add(sun);

// ASSETS
const GAP_X = 1.6, GAP_Z = 2.0;
const ROOM_H = 3.8;
const roomW = (HALL.cols + 1) * GAP_X;
const roomD = (HALL.rows + 2) * GAP_Z;
const cx = (HALL.cols - 1) * GAP_X / 2;
const cz = (HALL.rows - 1) * GAP_Z / 2;

// Floor
const floorGeom = new THREE.PlaneGeometry(roomW + 20, roomD + 20);
const floorMat = new THREE.MeshStandardMaterial({ color: 0x121417, roughness: 0.2 });
const floor = new THREE.Mesh(floorGeom, floorMat);
floor.rotation.x = -Math.PI / 2;
floor.receiveShadow = true;
scene.add(floor);

// Walls (simplified)
const wallMat = new THREE.MeshStandardMaterial({ color: 0x16181d });
const buildWall = (w,h,d,x,y,z) => {
    const m = new THREE.Mesh(new THREE.BoxGeometry(w,h,d), wallMat);
    m.position.set(x,y,z);
    scene.add(m);
};
buildWall(roomW, ROOM_H, 0.2, cx, ROOM_H/2, -GAP_Z); // front
buildWall(roomW, ROOM_H, 0.2, cx, ROOM_H/2, (HALL.rows)*GAP_Z); // back
buildWall(0.2, ROOM_H, roomD, -GAP_X, ROOM_H/2, cz); // left
buildWall(0.2, ROOM_H, roomD, (HALL.cols)*GAP_X, ROOM_H/2, cz); // right

// Blackboard
const boardGeom = new THREE.BoxGeometry(4, 1.8, 0.05);
const boardMat = new THREE.MeshStandardMaterial({ color: 0x0d3321, roughness: 0.9 });
const board = new THREE.Mesh(boardGeom, boardMat);
board.position.set(cx, 1.8, -GAP_Z + 0.1);
scene.add(board);

// DESK BUILDER
const seatMeshes = [];
function createDesk(seat) {
    const isMine = seat.rollNo === studentCode;
    const isOcc = seat.isOccupied;
    
    const g = new THREE.Group();
    const px = (seat.col - 1) * GAP_X;
    const pz = (seat.row - 1) * GAP_Z;
    
    // Top
    const topMat = new THREE.MeshStandardMaterial({ 
        color: isMine ? 0x8b5cf6 : (isOcc ? 0xb8a07a : 0x2a2c31),
        emissive: isMine ? 0x8b5cf6 : 0x000000,
        emissiveIntensity: isMine ? 0.2 : 0,
        roughness: 0.5 
    });
    const top = new THREE.Mesh(new THREE.BoxGeometry(0.8, 0.04, 0.5), topMat);
    top.position.set(0, 0.76, 0);
    top.castShadow = true;
    top.receiveShadow = true;
    top.userData = { ...seat, isMine };
    g.add(top);
    seatMeshes.push(top);

    // Legs
    const legMat = new THREE.MeshStandardMaterial({ color: 0x555555, metalness: 0.8 });
    for(let x of [-0.35, 0.35]) {
        for(let z of [-0.2, 0.2]) {
            const leg = new THREE.Mesh(new THREE.CylinderGeometry(0.02, 0.02, 0.74), legMat);
            leg.position.set(x, 0.37, z);
            g.add(leg);
        }
    }

    // Chair
    const chairSeat = new THREE.Mesh(new THREE.BoxGeometry(0.45, 0.04, 0.45), new THREE.MeshStandardMaterial({ color: 0x222222 }));
    chairSeat.position.set(0, 0.45, 0.45);
    g.add(chairSeat);
    
    const chairBack = new THREE.Mesh(new THREE.BoxGeometry(0.45, 0.5, 0.04), new THREE.MeshStandardMaterial({ color: 0x1a1a1a }));
    chairBack.position.set(0, 0.7, 0.65);
    g.add(chairBack);

    // Human (Student)
    if (isOcc) {
        const person = new THREE.Group();
        const body = new THREE.Mesh(new THREE.BoxGeometry(0.3, 0.5, 0.2), new THREE.MeshStandardMaterial({ color: isMine ? 0xffffff : 0xcccccc }));
        body.position.set(0, 0.75, 0.45);
        person.add(body);
        const head = new THREE.Mesh(new THREE.BoxGeometry(0.2, 0.2, 0.2), new THREE.MeshStandardMaterial({ color: 0xd4a574 }));
        head.position.set(0, 1.1, 0.45);
        person.add(head);
        
        person.traverse(o => { if(o.isMesh) { o.castShadow = true; o.userData = { ...seat, isMine }; seatMeshes.push(o); } });
        g.add(person);
    }

    g.position.set(px, 0, pz);
    scene.add(g);
    return { px, pz, isMine };
}

let myPos = null;
HALL.seats.forEach(s => {
    const res = createDesk(s);
    if (res.isMine) {
        myPos = { x: res.px, z: res.pz, label: s.seatId };
        document.getElementById('mySeatBanner').style.display = 'flex';
        document.getElementById('mySeatLabel').innerText = s.seatId;
    }
});

// CAMERA ANIMATION
function animCam(targetPos, targetLook, duration = 1200) {
    const startPos = camera.position.clone();
    const startLook = controls.target.clone();
    const startTime = performance.now();
    
    function step(now) {
        const t = Math.min((now - startTime) / duration, 1);
        const ease = t < 0.5 ? 2*t*t : -1+(4-2*t)*t;
        
        camera.position.lerpVectors(startPos, targetPos, ease);
        controls.target.lerpVectors(startLook, targetLook, ease);
        if (t < 1) requestAnimationFrame(step);
    }
    requestAnimationFrame(step);
}

const DEFAULT_CAM = new THREE.Vector3(cx, 12, cz + 15);
const DEFAULT_LOOK = new THREE.Vector3(cx, 0, cz);

camera.position.copy(DEFAULT_CAM);
controls.target.copy(DEFAULT_LOOK);

window.onload = () => {
    document.getElementById('loadOverlay').classList.add('hidden');
    if (myPos) {
        setTimeout(() => {
            animCam(new THREE.Vector3(myPos.x, 3, myPos.z + 4), new THREE.Vector3(myPos.x, 0.8, myPos.z));
        }, 800);
    }
};

document.getElementById('btnFocus').onclick = () => {
    if (myPos) animCam(new THREE.Vector3(myPos.x, 3, myPos.z + 4), new THREE.Vector3(myPos.x, 0.8, myPos.z));
};
document.getElementById('btnReset').onclick = () => {
    animCam(DEFAULT_CAM, DEFAULT_LOOK);
};

// RAYCASTER
const raycaster = new THREE.Raycaster();
const mouse = new THREE.Vector2();
const tip = document.getElementById('tooltip3d');

canvas.addEventListener('mousemove', (e) => {
    const rect = canvas.getBoundingClientRect();
    mouse.x = ((e.clientX - rect.left) / rect.width) * 2 - 1;
    mouse.y = -((e.clientY - rect.top) / rect.height) * 2 + 1;
    
    raycaster.setFromCamera(mouse, camera);
    const intersects = raycaster.intersectObjects(seatMeshes);
    
    if (intersects.length > 0) {
        const data = intersects[0].object.userData;
        if (data.seatId) {
            tip.classList.add('show');
            tip.style.left = e.clientX + 15 + 'px';
            tip.style.top = e.clientY + 15 + 'px';
            
            let html = `
                <div class="tip-header">
                    ${data.profileImg ? `<img src="${data.profileImg}" class="tip-avatar">` : `<div class="tip-avatar-init">${data.studentName ? data.studentName[0] : '?'}</div>`}
                    <div>
                        <div class="tip-name">${data.isMine ? 'YOU' : (data.studentName || 'Empty Seat')}</div>
                        <div style="font-size:10px; color:rgba(255,255,255,0.4)">Seat ${data.seatId}</div>
                    </div>
                </div>
                <div class="tip-body">
                    <div class="tip-row"><i class="fas fa-id-card"></i> ${data.rollNo || '--'}</div>
                    <div class="tip-row"><i class="fas fa-graduation-cap"></i> ${data.course || '--'}</div>
                </div>
            `;
            document.getElementById('tip3Head').innerHTML = '';
            document.getElementById('tip3Body').innerHTML = html;
        }
    } else {
        tip.classList.remove('show');
    }
});

// Loop
function loop() {
    controls.update();
    renderer.render(scene, camera);
    requestAnimationFrame(loop);
}
loop();
</script>
</body>
</html>
