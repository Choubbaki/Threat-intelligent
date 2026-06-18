<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/><meta name="viewport" content="width=device-width,initial-scale=1.0"/>
<title>ThreatBoard — @yield('title','Dashboard')</title>
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"/>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet"/>
<style>
*{box-sizing:border-box;margin:0;padding:0}
html,body{height:100%;overflow:hidden}
body{font-family:'Inter',sans-serif;background:#f0f2f5;color:#1a202c;display:flex}
::-webkit-scrollbar{width:5px}::-webkit-scrollbar-track{background:#f0f2f5}::-webkit-scrollbar-thumb{background:#cbd5e1;border-radius:3px}

/* ── SIDEBAR ── */
#sidebar{width:220px;min-width:220px;height:100vh;background:#1d2535;border-right:1px solid rgba(0,0,0,0.15);display:flex;flex-direction:column;position:relative;z-index:100;overflow-y:auto;overflow-x:hidden;transition:width .25s ease}
#sidebar.collapsed{width:60px;min-width:60px}
#sidebar.collapsed .sb-logo-text,
#sidebar.collapsed .sb-section-label,
#sidebar.collapsed .sb-item span:not(.sb-badge),
#sidebar.collapsed .sb-user-info,
#sidebar.collapsed .sb-badge{display:none}
#sidebar.collapsed .sb-item{justify-content:center;padding:10px}
#sidebar.collapsed .sb-logo{justify-content:center;padding:16px 0}
#sidebar.collapsed .sb-user{justify-content:center;padding:12px 0}
#sidebar.collapsed .sb-avatar{margin:0}

.sb-logo{display:flex;align-items:center;gap:10px;padding:20px 16px 16px;border-bottom:1px solid rgba(255,255,255,0.08)}
.sb-logo-text{font-size:1rem;font-weight:800;color:#fff;letter-spacing:.02em;white-space:nowrap}
.sb-section-label{font-size:.6rem;font-weight:700;color:#6b7a99;letter-spacing:.15em;padding:16px 16px 6px;text-transform:uppercase}
.sb-item{display:flex;align-items:center;gap:10px;padding:9px 14px;margin:1px 8px;border-radius:9px;cursor:pointer;color:#8f9dc0;font-size:.8rem;font-weight:500;text-decoration:none;transition:all .15s;position:relative;white-space:nowrap}
.sb-item svg{width:17px;height:17px;flex-shrink:0}
.sb-item:hover{background:rgba(255,255,255,0.07);color:#e2e8f0}
.sb-item.active{background:rgba(239,68,68,0.18);color:#ef4444;font-weight:600}
.sb-item.active svg{color:#ef4444}
.sb-badge{margin-left:auto;background:#ef4444;color:#fff;font-size:.6rem;font-weight:700;padding:1px 6px;border-radius:99px;min-width:18px;text-align:center}
.sb-divider{height:1px;background:rgba(255,255,255,0.07);margin:10px 12px}
.sb-user{display:flex;align-items:center;gap:10px;padding:12px 14px;margin-top:auto;border-top:1px solid rgba(255,255,255,0.07)}
.sb-avatar{width:30px;height:30px;border-radius:50%;background:rgba(239,68,68,0.2);border:1px solid rgba(239,68,68,0.4);display:flex;align-items:center;justify-content:center;color:#ef4444;font-weight:700;font-size:.8rem;flex-shrink:0}
.sb-user-name{font-size:.75rem;font-weight:600;color:#e2e8f0;white-space:nowrap}
.sb-user-role{font-size:.65rem;color:#6b7a99;white-space:nowrap}
.sb-logout{background:transparent;border:none;color:#6b7a99;cursor:pointer;padding:4px;display:flex;margin-left:auto;transition:color .15s}
.sb-logout:hover{color:#ef4444}
.sb-collapse-btn{position:absolute;right:-10px;top:50%;transform:translateY(-50%);width:20px;height:20px;background:#fff;border:1px solid #e2e8f0;border-radius:50%;display:flex;align-items:center;justify-content:center;cursor:pointer;color:#94a3b8;z-index:101;transition:all .15s}
.sb-collapse-btn:hover{color:#ef4444;border-color:rgba(239,68,68,0.4)}

/* ── MAIN WRAPPER ── */
#main-wrapper{flex:1;display:flex;flex-direction:column;height:100vh;overflow:hidden;min-width:0}

/* ── TOP BAR ── */
#topbar{background:#ffffff;border-bottom:1px solid #e2e8f0;padding:0 20px;height:54px;display:flex;align-items:center;justify-content:space-between;flex-shrink:0;position:sticky;top:0;z-index:50;box-shadow:0 1px 4px rgba(0,0,0,0.06)}
.topbar-left{display:flex;align-items:center;gap:12px}
.page-title{font-size:.95rem;font-weight:700;color:#1a202c}
.page-subtitle{font-size:.7rem;color:#64748b}
.topbar-right{display:flex;align-items:center;gap:12px}

/* ── PAGE CONTENT ── */
#page-content{flex:1;overflow:hidden;position:relative}
.page-section{display:none;position:absolute;inset:0;overflow-y:auto;overflow-x:hidden}
.page-section.active{display:block}
.page-section.flex-page{display:none}
.page-section.flex-page.active{display:flex;flex-direction:column}

/* ── BADGES & MISC (shared) ── */
@keyframes pulse-dot{0%,100%{opacity:1;transform:scale(1)}50%{opacity:.5;transform:scale(1.4)}}
.pulse-dot{animation:pulse-dot 1.5s ease-in-out infinite}
@keyframes fadeSlideUp{from{opacity:0;transform:translateY(12px)}to{opacity:1;transform:translateY(0)}}
.kpi-card{animation:fadeSlideUp .5s ease forwards}
.kpi-card:nth-child(1){animation-delay:.05s}.kpi-card:nth-child(2){animation-delay:.15s}.kpi-card:nth-child(3){animation-delay:.25s}.kpi-card:nth-child(4){animation-delay:.35s}
@keyframes flashRow{0%{background:rgba(239,68,68,.3)}100%{background:transparent}}
.flash-new{animation:flashRow 1.5s ease forwards}
.badge{padding:2px 8px;border-radius:99px;font-size:.68rem;font-weight:600;text-transform:uppercase;letter-spacing:.05em}
.badge-critical{background:rgba(239,68,68,.15);color:#ef4444;border:1px solid rgba(239,68,68,.4)}
.badge-high{background:rgba(249,115,22,.15);color:#f97316;border:1px solid rgba(249,115,22,.4)}
.badge-medium{background:rgba(234,179,8,.15);color:#eab308;border:1px solid rgba(234,179,8,.4)}
.badge-low{background:rgba(34,197,94,.15);color:#22c55e;border:1px solid rgba(34,197,94,.4)}
.type-badge{background:rgba(99,102,241,.15);color:#818cf8;border:1px solid rgba(99,102,241,.3);padding:2px 8px;border-radius:99px;font-size:.68rem;font-weight:500}
.card-glow-red{box-shadow:0 0 0 1px rgba(239,68,68,.3),0 4px 24px rgba(239,68,68,.08)}
.card-glow-orange{box-shadow:0 0 0 1px rgba(249,115,22,.3),0 4px 24px rgba(249,115,22,.08)}
.card-glow-blue{box-shadow:0 0 0 1px rgba(99,102,241,.3),0 4px 24px rgba(99,102,241,.08)}
.card-glow-yellow{box-shadow:0 0 0 1px rgba(234,179,8,.3),0 4px 24px rgba(234,179,8,.08)}
.section-title{font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.12em;color:#64748b}
.section-dot{display:inline-block;width:6px;height:6px;border-radius:50%;margin-right:6px}
#map{height:100%;border-radius:0;z-index:1}
.leaflet-container{background:#e8ecf0!important}
.leaflet-popup-content-wrapper{background:#ffffff!important;border:1px solid #e2e8f0!important;color:#1a202c!important;border-radius:10px!important;box-shadow:0 4px 20px rgba(0,0,0,0.12)!important}
.leaflet-popup-tip{background:#ffffff!important}
table{border-collapse:collapse;width:100%}
thead th{position:sticky;top:0;z-index:2}
tbody tr{transition:background .15s}
tbody tr:hover{background:rgba(0,0,0,.03)!important}
.tb-btn{padding:8px 16px;background:linear-gradient(135deg,#ef4444,#b91c1c);border:none;border-radius:8px;color:#fff;font-weight:600;font-size:.8rem;cursor:pointer;transition:all .2s;display:inline-flex;align-items:center;gap:6px}
.tb-btn:hover{transform:translateY(-1px);box-shadow:0 6px 20px rgba(239,68,68,.35)}
.tb-btn-ghost{padding:7px 14px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;color:#64748b;font-size:.8rem;font-weight:500;cursor:pointer;transition:all .2s;display:inline-flex;align-items:center;gap:6px}
.tb-btn-ghost:hover{border-color:rgba(239,68,68,.4);color:#ef4444;background:#fff5f5}
.tb-select{background:#ffffff;border:1px solid #e2e8f0;border-radius:8px;color:#374151;font-size:.78rem;padding:7px 10px;outline:none;cursor:pointer}
.tb-select:focus{border-color:rgba(239,68,68,.5);box-shadow:0 0 0 3px rgba(239,68,68,.08)}
#generate-btn{background:linear-gradient(135deg,#ef4444,#b91c1c);transition:all .2s}
#generate-btn:hover{transform:translateY(-1px);box-shadow:0 8px 24px rgba(239,68,68,.35)}
#generate-btn:active{transform:translateY(1px)}
#generate-btn.loading{opacity:.7;cursor:not-allowed}
.progress-bar-inner{transition:width .8s ease}
</style>
</head>
<body>

@include('partials.sidebar')

<div id="main-wrapper">
  <!-- TOP BAR -->
  <div id="topbar">
    <div class="topbar-left">
      <button onclick="toggleSidebar()" id="sb-toggle" style="background:transparent;border:none;color:#64748b;cursor:pointer;padding:4px;display:flex;align-items:center" title="Toggle sidebar">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
      </button>
      <div>
        <div class="page-title" id="topbar-title">Overview</div>
        <div class="page-subtitle" id="topbar-sub">Real-time threat intelligence</div>
      </div>
    </div>
    <div class="topbar-right">
      <div class="flex items-center gap-2 px-3 py-1 rounded-full" style="background:#f0fdf4;border:1px solid rgba(34,197,94,.35)">
        <span class="pulse-dot inline-block w-2 h-2 rounded-full bg-green-500"></span>
        <span style="color:#16a34a;font-size:.7rem;font-weight:600;letter-spacing:.1em">MONITORING ACTIVE</span>
      </div>
      <div style="text-align:right">
        <div id="live-clock" style="font-family:'JetBrains Mono',monospace;color:#1a202c;font-weight:600;font-size:.85rem"></div>
        <div id="live-date" style="font-size:.65rem;color:#64748b"></div>
      </div>
    </div>
  </div>

  <!-- PAGE CONTENT -->
  <div id="page-content">
    @yield('content')
  </div>
</div>

<script>
// ── Clock ──
(function tick(){const n=new Date();document.getElementById('live-clock').textContent=n.toLocaleTimeString('en-GB',{hour12:false});document.getElementById('live-date').textContent=n.toLocaleDateString('en-GB',{weekday:'short',year:'numeric',month:'short',day:'numeric'});setTimeout(tick,1000)})();

// ── Sidebar collapse ──
function toggleSidebar(){document.getElementById('sidebar').classList.toggle('collapsed')}

// ── Page navigation ──
const PAGE_TITLES={overview:['Overview','Real-time threat intelligence'],alerts:['Live Alerts','Incoming threat events'],map:['Attack Map','Global threat visualization'],blocked:['Blocked IPs','Active threat mitigation'],eventlog:['Event Log','Full attack history'],rules:['Rules Engine','IPS detection rules'],reports:['Reports','Statistical analysis'],settings:['Settings','System configuration'],syslogs:['System Logs','Live attack log stream — IPS decisions & geo-analysis']};
function navTo(page,el){
  document.querySelectorAll('.sb-item').forEach(i=>i.classList.remove('active'));
  if(el)el.classList.add('active');
  document.querySelectorAll('.page-section').forEach(s=>s.classList.remove('active'));
  const sec=document.getElementById('page-'+page);
  if(sec)sec.classList.add('active');
  if(PAGE_TITLES[page]){document.getElementById('topbar-title').textContent=PAGE_TITLES[page][0];document.getElementById('topbar-sub').textContent=PAGE_TITLES[page][1]}
  setTimeout(()=>{if(window._map)window._map.invalidateSize();if(window._map2)window._map2.invalidateSize();},80);
}
</script>
@yield('scripts')
</body>
</html>
