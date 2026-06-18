@extends('layouts.app')
@section('title','Dashboard')
@section('content')

{{-- ═══ PAGE: OVERVIEW ═══ --}}
<div id="page-overview" class="page-section active" style="padding:18px">
  <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-4">
    <div class="kpi-card bg-white rounded-xl p-5 card-glow-red border border-red-100">
      <div class="flex items-start justify-between mb-3">
        <div><p class="section-title mb-1"><span class="section-dot bg-red-500"></span>Total Attacks</p><div id="stat-total" class="text-4xl font-extrabold" style="color:#1a202c">0</div></div>
        <div class="w-11 h-11 rounded-xl bg-red-500/10 flex items-center justify-center"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#ef4444" stroke-width="1.8"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg></div>
      </div><p class="text-xs" style="color:#94a3b8">All time recorded threats</p>
    </div>
    <div class="kpi-card bg-white rounded-xl p-5 card-glow-orange border border-orange-100">
      <div class="flex items-start justify-between mb-3">
        <div><p class="section-title mb-1"><span class="section-dot bg-orange-500"></span>Last 24 Hours</p><div id="stat-24h" class="text-4xl font-extrabold" style="color:#1a202c">0</div></div>
        <div class="w-11 h-11 rounded-xl bg-orange-500/10 flex items-center justify-center"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#f97316" stroke-width="1.8"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg></div>
      </div><p class="text-xs" style="color:#94a3b8">Attacks in the past day</p>
    </div>
    <div class="kpi-card bg-white rounded-xl p-5 card-glow-blue border border-indigo-100">
      <div class="flex items-start justify-between mb-3">
        <div><p class="section-title mb-1"><span class="section-dot bg-indigo-400"></span>Countries</p><div id="stat-countries" class="text-4xl font-extrabold" style="color:#1a202c">0</div></div>
        <div class="w-11 h-11 rounded-xl bg-indigo-500/10 flex items-center justify-center"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#818cf8" stroke-width="1.8"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 014 10 15.3 15.3 0 01-4 10 15.3 15.3 0 01-4-10 15.3 15.3 0 014-10z"/></svg></div>
      </div><p class="text-xs" style="color:#94a3b8">Unique source nations</p>
    </div>
    <div class="kpi-card bg-white rounded-xl p-5 card-glow-yellow border border-red-100">
      <div class="flex items-start justify-between mb-3">
        <div><p class="section-title mb-1"><span class="section-dot bg-red-400"></span>Critical Alerts</p><div id="stat-critical" class="text-4xl font-extrabold text-red-400">0</div></div>
        <div class="w-11 h-11 rounded-xl bg-red-500/10 flex items-center justify-center"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#ef4444" stroke-width="1.8"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg></div>
      </div><p class="text-xs" style="color:#94a3b8">Highest severity events</p>
    </div>
  </div>

  <div class="flex gap-4 mb-4" style="height:380px">
    <div class="bg-white rounded-xl border border-gray-200 overflow-hidden flex flex-col" style="flex:0 0 60%">
      <div class="flex items-center justify-between px-4 py-2.5 border-b border-gray-100 flex-shrink-0">
        <div class="flex items-center gap-2"><span class="section-dot bg-red-500"></span><span class="section-title">Global Threat Map</span></div>
        <div class="flex items-center gap-2">
          <span style="font-size:.65rem;color:#94a3b8">Auto-refresh 15s</span>
          <button class="tb-btn" style="padding:5px 12px;font-size:.7rem" onclick="generateAttack()"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 5v14M5 12h14"/></svg> Generate</button>
        </div>
      </div>
      <div id="map" style="flex:1"></div>
    </div>
    <div class="bg-white rounded-xl border border-gray-200 flex flex-col flex-1">
      <div class="flex items-center gap-2 px-4 py-2.5 border-b border-gray-100 flex-shrink-0"><span class="section-dot bg-indigo-400"></span><span class="section-title">Top Attack Origins</span></div>
      <div id="top-countries-list" class="flex-1 px-4 py-3 space-y-3 overflow-y-auto"></div>
    </div>
  </div>

  <div class="flex gap-4 mb-4" style="height:320px">
    <div class="bg-white rounded-xl border border-gray-200 flex flex-col" style="flex:0 0 50%">
      <div class="flex items-center gap-2 px-4 py-2.5 border-b border-gray-100 flex-shrink-0"><span class="section-dot bg-purple-400"></span><span class="section-title">Attacks by Source (Cowrie vs Mailoney)</span></div>
      <div class="p-3 flex-1 relative"><canvas id="type-chart"></canvas></div>
    </div>
    <div class="bg-white rounded-xl border border-gray-200 flex flex-col flex-1">
      <div class="flex items-center justify-between px-4 py-2.5 border-b border-gray-100 flex-shrink-0">
        <div class="flex items-center gap-2"><span class="pulse-dot inline-block w-2 h-2 rounded-full bg-red-500"></span><span class="section-title">Live Feed</span></div>
        <span style="font-size:.65rem;color:#94a3b8">Auto-refresh 10s</span>
      </div>
      <div style="flex:1;overflow-y:auto">
        <table style="font-size:.72rem">
          <thead><tr style="background:#f8fafc;color:#64748b;text-transform:uppercase;letter-spacing:.05em;border-bottom:1px solid #e2e8f0">
            <th class="px-3 py-2 text-left">Time</th><th class="px-3 py-2 text-left">IP</th><th class="px-3 py-2 text-left">Country</th><th class="px-3 py-2 text-left">Type</th><th class="px-3 py-2 text-left">Sev.</th><th class="px-3 py-2 text-left">Port</th>
          </tr></thead>
          <tbody id="live-feed-rows"></tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="bg-white rounded-xl border border-gray-200" style="height:200px">
    <div class="flex items-center gap-2 px-4 py-2.5 border-b border-gray-100"><span class="section-dot bg-cyan-400"></span><span class="section-title">Attack Frequency — Last 24h</span></div>
    <div class="p-3" style="height:155px;position:relative"><canvas id="hour-chart"></canvas></div>
  </div>
</div>

{{-- ═══ PAGE: LIVE ALERTS ═══ --}}
<div id="page-alerts" class="page-section flex-page" style="padding:18px;gap:14px">
  <div class="flex items-center gap-3 flex-shrink-0">
    <select id="filter-type" class="tb-select" onchange="loadAlerts()"><option value="">All Types</option><option value="ssh_bruteforce">SSH Bruteforce</option><option value="sql_injection">SQL Injection</option><option value="port_scan">Port Scan</option><option value="http_flood">HTTP Flood</option><option value="xss">XSS</option></select>
    <select id="filter-sev" class="tb-select" onchange="loadAlerts()"><option value="">All Severities</option><option value="critical">Critical</option><option value="high">High</option><option value="medium">Medium</option><option value="low">Low</option></select>
    <select id="filter-country" class="tb-select" onchange="loadAlerts()"><option value="">All Countries</option></select>
    <button class="tb-btn-ghost" onclick="loadAlerts()"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 1 1-.08-4.36"/></svg> Refresh</button>
    <div style="margin-left:auto;display:flex;align-items:center;gap:6px"><span class="pulse-dot inline-block w-2 h-2 rounded-full bg-red-500"></span><span style="font-size:.7rem;color:#64748b">Live — refreshes every 10s</span></div>
  </div>
  <div class="bg-white rounded-xl border border-gray-200 flex-1 overflow-hidden flex flex-col">
    <table style="font-size:.75rem">
      <thead><tr style="background:#f8fafc;color:#64748b;text-transform:uppercase;letter-spacing:.05em;font-size:.65rem;border-bottom:1px solid #e2e8f0">
        <th class="px-4 py-3 text-left">Time</th><th class="px-4 py-3 text-left">IP Address</th><th class="px-4 py-3 text-left">Country</th><th class="px-4 py-3 text-left">City</th><th class="px-4 py-3 text-left">Attack Type</th><th class="px-4 py-3 text-left">Severity</th><th class="px-4 py-3 text-left">Port</th><th class="px-4 py-3 text-left">Action</th>
      </tr></thead>
    </table>
    <div style="flex:1;overflow-y:auto"><table style="font-size:.75rem"><tbody id="alerts-body"></tbody></table></div>
  </div>
</div>

{{-- ═══ PAGE: ATTACK MAP ═══ --}}
<div id="page-map" class="page-section flex-page" style="height:100%">
  <div style="padding:12px 18px;display:flex;align-items:center;gap:10px;flex-shrink:0;border-bottom:1px solid #e2e8f0;background:#fff">
    <div style="display:flex;align-items:center;gap:16px;font-size:.72rem;color:#64748b">
      <span><span style="display:inline-block;width:10px;height:10px;border-radius:50%;background:#ef4444;margin-right:5px"></span>Critical</span>
      <span><span style="display:inline-block;width:10px;height:10px;border-radius:50%;background:#f97316;margin-right:5px"></span>High</span>
      <span><span style="display:inline-block;width:10px;height:10px;border-radius:50%;background:#eab308;margin-right:5px"></span>Medium</span>
      <span><span style="display:inline-block;width:10px;height:10px;border-radius:50%;background:#22c55e;margin-right:5px"></span>Low</span>
    </div>
    <div style="margin-left:auto;font-size:.7rem;color:#475569">Click a marker for attack details</div>
  </div>
  <div id="map-fullscreen" style="flex:1"></div>
</div>

{{-- ═══ PAGE: BLOCKED IPs ═══ --}}
<div id="page-blocked" class="page-section flex-page" style="padding:18px;gap:14px">
  <div class="flex items-center gap-3 flex-shrink-0">
    <div class="flex items-center gap-2 px-3 py-1.5 rounded-lg" style="background:rgba(239,68,68,.1);border:1px solid rgba(239,68,68,.25)">
      <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="#ef4444" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="4.93" y1="4.93" x2="19.07" y2="19.07"/></svg>
      <span id="blocked-count" style="color:#ef4444;font-size:.78rem;font-weight:700">0 IPs Blocked</span>
    </div>
    <span style="font-size:.7rem;color:#475569">Auto-blocked based on critical &amp; high severity attacks</span>
  </div>
  <div class="bg-white rounded-xl border border-gray-200 flex-1 overflow-hidden flex flex-col">
    <table style="font-size:.75rem">
      <thead><tr style="background:#f8fafc;color:#64748b;text-transform:uppercase;letter-spacing:.05em;font-size:.65rem;border-bottom:1px solid #e2e8f0">
        <th class="px-4 py-3 text-left">#</th><th class="px-4 py-3 text-left">IP Address</th><th class="px-4 py-3 text-left">Country</th><th class="px-4 py-3 text-left">Reason</th><th class="px-4 py-3 text-left">Severity</th><th class="px-4 py-3 text-left">Blocked At</th><th class="px-4 py-3 text-left">Status</th>
      </tr></thead>
    </table>
    <div style="flex:1;overflow-y:auto"><table style="font-size:.75rem"><tbody id="blocked-body"></tbody></table></div>
  </div>
</div>

{{-- ═══ PAGE: EVENT LOG ═══ --}}
<div id="page-eventlog" class="page-section flex-page" style="padding:18px;gap:14px">
  <div class="flex items-center gap-3 flex-shrink-0">
    <input id="log-search" type="text" placeholder="Search IP, country, type..." style="background:#fff;border:1px solid #e2e8f0;border-radius:8px;padding:7px 12px;color:#1a202c;font-size:.78rem;outline:none;width:240px" onkeyup="filterLog()" />
    <select id="log-sev" class="tb-select" onchange="filterLog()"><option value="">All Severities</option><option value="critical">Critical</option><option value="high">High</option><option value="medium">Medium</option><option value="low">Low</option></select>
    <span id="log-count" style="font-size:.72rem;color:#64748b;margin-left:auto"></span>
  </div>
  <div class="bg-white rounded-xl border border-gray-200 flex-1 overflow-hidden flex flex-col">
    <table style="font-size:.75rem">
      <thead><tr style="background:#f8fafc;color:#64748b;text-transform:uppercase;letter-spacing:.05em;font-size:.65rem;border-bottom:1px solid #e2e8f0">
        <th class="px-4 py-3 text-left">Timestamp</th><th class="px-4 py-3 text-left">IP Address</th><th class="px-4 py-3 text-left">Location</th><th class="px-4 py-3 text-left">Attack Type</th><th class="px-4 py-3 text-left">Severity</th><th class="px-4 py-3 text-left">Port</th><th class="px-4 py-3 text-left">Coordinates</th>
      </tr></thead>
    </table>
    <div style="flex:1;overflow-y:auto"><table style="font-size:.75rem"><tbody id="log-body"></tbody></table></div>
  </div>
</div>

{{-- ═══ PAGE: SYSTEM LOGS ═══ --}}
<div id="page-syslogs" class="page-section flex-page" style="padding:18px;gap:14px">
  <div class="flex items-center gap-3 flex-shrink-0" style="flex-wrap:wrap">
    <div style="display:flex;align-items:center;gap:8px;background:#0d1117;border:1px solid rgba(99,102,241,.35);border-radius:8px;padding:6px 12px">
      <span style="display:inline-block;width:8px;height:8px;border-radius:50%;background:#22c55e;animation:pulse-dot 1.5s ease-in-out infinite"></span>
      <span style="font-family:'JetBrains Mono',monospace;font-size:.7rem;color:#22c55e;letter-spacing:.08em">LIVE LOG STREAM</span>
    </div>
    <input id="syslog-search" type="text" placeholder="Filter IP, country, type..." style="background:#fff;border:1px solid #e2e8f0;border-radius:8px;padding:6px 12px;color:#1a202c;font-size:.78rem;outline:none;width:220px" oninput="renderSysLogs()"/>
    <select id="syslog-sev" class="tb-select" onchange="renderSysLogs()"><option value="">All Severities</option><option value="critical">Critical</option><option value="high">High</option><option value="medium">Medium</option><option value="low">Low</option></select>
    <select id="syslog-type" class="tb-select" onchange="renderSysLogs()"><option value="">All Types</option><option value="ssh_bruteforce">SSH Bruteforce</option><option value="sql_injection">SQL Injection</option><option value="port_scan">Port Scan</option><option value="http_flood">HTTP Flood</option><option value="xss">XSS</option></select>
    <button class="tb-btn-ghost" onclick="loadSysLogs()"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 1 1-.08-4.36"/></svg> Refresh</button>
    <label style="display:flex;align-items:center;gap:6px;font-size:.75rem;color:#64748b;cursor:pointer;margin-left:auto"><input type="checkbox" id="syslog-autoscroll" checked style="accent-color:#6366f1"/> Auto-scroll</label>
    <button class="tb-btn-ghost" onclick="clearSysLogs()" style="border-color:rgba(239,68,68,.3);color:#ef4444"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/></svg> Clear</button>
    <span id="syslog-count" style="font-size:.72rem;color:#64748b"></span>
  </div>
  <div style="display:flex;gap:10px;flex-shrink:0">
    <div style="background:#0d1117;border:1px solid rgba(239,68,68,.25);border-radius:8px;padding:8px 14px;display:flex;align-items:center;gap:8px"><span style="font-size:.65rem;color:#64748b;text-transform:uppercase;letter-spacing:.1em">CRITICAL</span><span id="sl-crit" style="font-family:'JetBrains Mono',monospace;font-size:.9rem;font-weight:700;color:#ef4444">0</span></div>
    <div style="background:#0d1117;border:1px solid rgba(249,115,22,.25);border-radius:8px;padding:8px 14px;display:flex;align-items:center;gap:8px"><span style="font-size:.65rem;color:#64748b;text-transform:uppercase;letter-spacing:.1em">HIGH</span><span id="sl-high" style="font-family:'JetBrains Mono',monospace;font-size:.9rem;font-weight:700;color:#f97316">0</span></div>
    <div style="background:#0d1117;border:1px solid rgba(234,179,8,.25);border-radius:8px;padding:8px 14px;display:flex;align-items:center;gap:8px"><span style="font-size:.65rem;color:#64748b;text-transform:uppercase;letter-spacing:.1em">MEDIUM</span><span id="sl-med" style="font-family:'JetBrains Mono',monospace;font-size:.9rem;font-weight:700;color:#eab308">0</span></div>
    <div style="background:#0d1117;border:1px solid rgba(34,197,94,.25);border-radius:8px;padding:8px 14px;display:flex;align-items:center;gap:8px"><span style="font-size:.65rem;color:#64748b;text-transform:uppercase;letter-spacing:.1em">LOW / INFO</span><span id="sl-low" style="font-family:'JetBrains Mono',monospace;font-size:.9rem;font-weight:700;color:#22c55e">0</span></div>
    <div style="background:#0d1117;border:1px solid rgba(99,102,241,.25);border-radius:8px;padding:8px 14px;display:flex;align-items:center;gap:8px;margin-left:auto"><span style="font-size:.65rem;color:#64748b;text-transform:uppercase;letter-spacing:.1em">TOTAL EVENTS</span><span id="sl-total" style="font-family:'JetBrains Mono',monospace;font-size:.9rem;font-weight:700;color:#818cf8">0</span></div>
  </div>
  <div style="flex:1;background:#0d1117;border-radius:12px;border:1px solid rgba(99,102,241,.2);overflow:hidden;display:flex;flex-direction:column;min-height:0">
    <div style="background:#161b22;padding:10px 16px;display:flex;align-items:center;gap:8px;border-bottom:1px solid rgba(255,255,255,.06);flex-shrink:0">
      <span style="width:11px;height:11px;border-radius:50%;background:#ef4444;display:inline-block"></span>
      <span style="width:11px;height:11px;border-radius:50%;background:#eab308;display:inline-block"></span>
      <span style="width:11px;height:11px;border-radius:50%;background:#22c55e;display:inline-block"></span>
      <span style="font-family:'JetBrains Mono',monospace;font-size:.72rem;color:#6b7a99;margin-left:10px">threatboard@ips ~ /var/log/threats/attack.log</span>
      <span style="margin-left:auto;font-family:'JetBrains Mono',monospace;font-size:.65rem;color:#475569" id="syslog-ts">Last update: —</span>
    </div>
    <div id="syslog-terminal" style="flex:1;overflow-y:auto;padding:12px 0;font-family:'JetBrains Mono',monospace;font-size:.72rem;line-height:1.75;scroll-behavior:smooth">
      <div style="padding:6px 20px;color:#475569">Initializing log stream... Connecting to attack database...</div>
    </div>
  </div>
</div>

{{-- ═══ PAGE: RULES ENGINE ═══ --}}
<div id="page-rules" class="page-section flex-page" style="padding:18px;gap:14px">
  <div class="flex items-center gap-3 flex-shrink-0">
    <span style="font-size:.78rem;color:#64748b">Active IPS Detection Rules</span>
    <span id="rules-enabled" class="badge badge-low" style="margin-left:auto">— enabled</span>
    <span id="rules-disabled" class="badge badge-critical">— disabled</span>
  </div>
  <div class="bg-white rounded-xl border border-gray-200 flex-1 overflow-y-auto">
    <table style="font-size:.75rem;width:100%">
      <thead style="position:sticky;top:0;z-index:2"><tr style="background:#f8fafc;color:#64748b;text-transform:uppercase;letter-spacing:.05em;font-size:.65rem;border-bottom:1px solid #e2e8f0">
        <th class="px-4 py-3 text-left">Rule ID</th><th class="px-4 py-3 text-left">Name</th><th class="px-4 py-3 text-left">Category</th><th class="px-4 py-3 text-left">Protocol</th><th class="px-4 py-3 text-left">Port</th><th class="px-4 py-3 text-left">Action</th><th class="px-4 py-3 text-left">Hits</th><th class="px-4 py-3 text-left">Status</th>
      </tr></thead>
      <tbody id="rules-body"></tbody>
    </table>
  </div>
</div>

{{-- ═══ PAGE: REPORTS ═══ --}}
<div id="page-reports" class="page-section" style="padding:18px;height:100%;overflow-y:auto">
  <div class="grid grid-cols-2 gap-4 mb-4">
    <div class="bg-white rounded-xl border border-gray-200" style="height:280px">
      <div class="flex items-center gap-2 px-4 py-3 border-b border-gray-100"><span class="section-dot bg-purple-400"></span><span class="section-title">Attacks by Source (Cowrie vs Mailoney)</span></div>
      <div class="p-4" style="height:230px;position:relative"><canvas id="report-type-chart"></canvas></div>
    </div>
    <div class="bg-white rounded-xl border border-gray-200" style="height:280px">
      <div class="flex items-center gap-2 px-4 py-3 border-b border-gray-100"><span class="section-dot bg-yellow-400"></span><span class="section-title">Severity Distribution</span></div>
      <div class="p-4" style="height:230px;position:relative"><canvas id="sev-chart"></canvas></div>
    </div>
  </div>
  <div class="bg-white rounded-xl border border-gray-200" style="height:240px">
    <div class="flex items-center gap-2 px-4 py-3 border-b border-gray-100"><span class="section-dot bg-cyan-400"></span><span class="section-title">Attack Frequency — Last 24h</span></div>
    <div class="p-4" style="height:190px;position:relative"><canvas id="report-hour-chart"></canvas></div>
  </div>
</div>

{{-- ═══ PAGE: SETTINGS ═══ --}}
<div id="page-settings" class="page-section" style="padding:18px;height:100%;overflow-y:auto">
  <div class="max-w-2xl space-y-4">
    <div class="bg-white rounded-xl border border-gray-200 p-5">
      <div class="flex items-center gap-2 mb-4"><span class="section-dot bg-indigo-400"></span><span class="section-title">System Information</span></div>
      <div class="space-y-3" style="font-size:.8rem">
        @php $user = auth()->user(); @endphp
        <div class="flex justify-between py-2 border-b border-gray-100"><span style="color:#64748b">Logged in as</span><span style="color:#1a202c;font-weight:600">{{ $user->name }}</span></div>
        <div class="flex justify-between py-2 border-b border-gray-100"><span style="color:#64748b">Email</span><span style="font-family:'JetBrains Mono',monospace;color:#6366f1">{{ $user->email }}</span></div>
        <div class="flex justify-between py-2 border-b border-gray-100"><span style="color:#64748b">Role</span><span class="badge badge-critical">Administrator</span></div>
        <div class="flex justify-between py-2 border-b border-gray-100"><span style="color:#64748b">Laravel Version</span><span style="color:#16a34a;font-family:'JetBrains Mono',monospace">{{ app()->version() }}</span></div>
        <div class="flex justify-between py-2 border-b border-gray-100"><span style="color:#64748b">Database</span><span style="color:#1a202c">SQLite</span></div>
        <div class="flex justify-between py-2"><span style="color:#64748b">Server Time</span><span id="srv-time" style="font-family:'JetBrains Mono',monospace;color:#1a202c"></span></div>
      </div>
    </div>
    <div class="bg-white rounded-xl border border-gray-200 p-5">
      <div class="flex items-center gap-2 mb-4"><span class="section-dot bg-red-400"></span><span class="section-title">Monitoring Configuration</span></div>
      <div class="space-y-3" style="font-size:.8rem;color:#64748b">
        <div class="flex justify-between items-center py-2 border-b border-gray-100"><span>Map auto-refresh interval</span><span style="color:#1a202c">15 seconds</span></div>
        <div class="flex justify-between items-center py-2 border-b border-gray-100"><span>Live feed refresh interval</span><span style="color:#1a202c">10 seconds</span></div>
        <div class="flex justify-between items-center py-2 border-b border-gray-100"><span>Auto-block threshold</span><span style="color:#1a202c">High + Critical</span></div>
        <div class="flex justify-between items-center py-2"><span>Max login attempts</span><span style="color:#1a202c">5 / minute</span></div>
      </div>
    </div>
    <div class="bg-white rounded-xl border border-gray-200 p-5">
      <div class="flex items-center gap-2 mb-4"><span class="section-dot bg-red-500"></span><span class="section-title">Danger Zone</span></div>
      <form method="POST" action="/logout" style="display:inline">@csrf
        <button type="submit" class="tb-btn">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
          Sign Out
        </button>
      </form>
    </div>
  </div>
</div>

@endsection
@section('scripts')
<script>
// ── Utilities ──
const S=id=>document.getElementById(id);
const flag=code=>code?String.fromCodePoint(...[...code.toUpperCase()].map(c=>0x1F1E6-65+c.charCodeAt(0))):'🌐';
const fmtType=t=>({ssh_bruteforce:'SSH Brute',sql_injection:'SQL Inject',port_scan:'Port Scan',http_flood:'HTTP Flood',xss:'XSS'}[t]||t);
const sevBadge=s=>`<span class="badge badge-${s}">${s}</span>`;
const typBadge=t=>`<span class="type-badge">${fmtType(t)}</span>`;
const fmtTime=ts=>{if(!ts)return'—';const d=new Date(ts.replace(' ','T'));return d.toLocaleTimeString('en-GB',{hour:'2-digit',minute:'2-digit',second:'2-digit'})};
const fmtDT=ts=>{if(!ts)return'—';return ts.replace('T',' ').substring(0,19)};
const sCol={critical:'#ef4444',high:'#f97316',medium:'#eab308',low:'#22c55e'};
function animC(el,t){const s=performance.now(),f=parseInt(el.textContent)||0;(function step(ts){const p=Math.min((ts-s)/1400,1),e=1-Math.pow(1-p,3);el.textContent=Math.round(f+(t-f)*e).toLocaleString();if(p<1)requestAnimationFrame(step)})(s)}

// ── Server time for settings ──
setInterval(()=>{const el=S('srv-time');if(el)el.textContent=new Date().toLocaleString('en-GB')},1000);

// ── Main Map (overview) ──
const map=L.map('map',{zoomControl:true,attributionControl:false}).setView([20,0],2);
L.tileLayer('https://{s}.basemaps.cartocdn.com/dark_all/{z}/{x}/{y}{r}.png',{maxZoom:18,subdomains:'abcd'}).addTo(map);
window._map=map;
let mapMarkers=[];
function refreshMap(){
  fetch('/api/attacks').then(r=>r.json()).then(attacks=>{
    mapMarkers.forEach(m=>map.removeLayer(m));mapMarkers=[];
    attacks.forEach(a=>{
      const c=sCol[a.severity]||'#888';
      const m=L.circleMarker([a.latitude,a.longitude],{radius:a.severity==='critical'?8:a.severity==='high'?6:5,fillColor:c,color:c,weight:1,opacity:.85,fillOpacity:.55});
      m.bindPopup(`<div style="font-family:'Inter',sans-serif;font-size:12px;min-width:190px"><div style="font-weight:700;color:#ef4444;margin-bottom:8px">⚠ Attack Detected</div><div style="display:grid;grid-template-columns:70px 1fr;gap:4px 8px;color:#cbd5e1"><span style="color:#64748b">IP</span><span style="font-family:'JetBrains Mono',monospace">${a.ip}</span><span style="color:#64748b">Country</span><span>${flag(a.country_code)} ${a.country}</span><span style="color:#64748b">Type</span><span style="color:#818cf8">${fmtType(a.type)}</span><span style="color:#64748b">Severity</span><span style="color:${c};font-weight:600;text-transform:uppercase">${a.severity}</span><span style="color:#64748b">Port</span><span style="font-family:'JetBrains Mono',monospace">${a.port}</span></div></div>`);
      m.addTo(map);mapMarkers.push(m);
    });
  }).catch(console.error);
}
refreshMap();setInterval(refreshMap,15000);

// ── Full Map (map page) ──
const map2=L.map('map-fullscreen',{zoomControl:true,attributionControl:false}).setView([20,0],2);
L.tileLayer('https://{s}.basemaps.cartocdn.com/dark_all/{z}/{x}/{y}{r}.png',{maxZoom:18,subdomains:'abcd'}).addTo(map2);
window._map2=map2;
let mapMarkers2=[];
function refreshMap2(){
  fetch('/api/attacks').then(r=>r.json()).then(attacks=>{
    mapMarkers2.forEach(m=>map2.removeLayer(m));mapMarkers2=[];
    attacks.forEach(a=>{
      const c=sCol[a.severity]||'#888';
      const m=L.circleMarker([a.latitude,a.longitude],{radius:a.severity==='critical'?9:a.severity==='high'?7:5,fillColor:c,color:c,weight:1,opacity:.9,fillOpacity:.6});
      m.bindPopup(`<div style="font-family:'Inter',sans-serif;font-size:12px;min-width:190px"><div style="font-weight:700;color:#ef4444;margin-bottom:8px">⚠ Attack Detected</div><div style="display:grid;grid-template-columns:70px 1fr;gap:4px 8px;color:#cbd5e1"><span style="color:#64748b">IP</span><span style="font-family:'JetBrains Mono',monospace">${a.ip}</span><span style="color:#64748b">Country</span><span>${flag(a.country_code)} ${a.country}</span><span style="color:#64748b">Type</span><span style="color:#818cf8">${fmtType(a.type)}</span><span style="color:#64748b">Severity</span><span style="color:${c};font-weight:600;text-transform:uppercase">${a.severity}</span><span style="color:#64748b">Port</span><span style="font-family:'JetBrains Mono',monospace">${a.port}</span><span style="color:#64748b">Time</span><span>${fmtDT(a.timestamp)}</span></div></div>`);
      m.addTo(map2);mapMarkers2.push(m);
    });
  }).catch(console.error);
}
refreshMap2();setInterval(refreshMap2,15000);

// ── Stats ──
let _allAttacks=[];
async function loadStats(){
  try{
    const [statsRes,atkRes]=await Promise.all([fetch('/api/stats'),fetch('/api/attacks')]);
    const stats=await statsRes.json();_allAttacks=await atkRes.json();
    animC(S('stat-total'),stats.total);
    animC(S('stat-24h'),stats.last_24h);
    const uniq=new Set(_allAttacks.map(a=>a.country_code)).size;
    animC(S('stat-countries'),uniq);
    const crit=_allAttacks.filter(a=>a.severity==='critical').length;
    animC(S('stat-critical'),crit);
    const badge=S('sb-alert-count');if(badge)badge.textContent=stats.last_24h;
    const list=S('top-countries-list');list.innerHTML='';
    const mx=stats.top_countries[0]?.count||1;
    stats.top_countries.forEach(c=>{const p=Math.round(c.count/mx*100);list.innerHTML+=`<div class="flex flex-col gap-1"><div class="flex items-center justify-between"><div class="flex items-center gap-2"><span class="text-base">${flag(c.country_code)}</span><span style="font-size:.82rem;font-weight:600;color:#e2e8f0">${c.country}</span></div><span style="font-family:'JetBrains Mono',monospace;font-size:.8rem;font-weight:700">${c.count}</span></div><div style="width:100%;height:5px;background:rgba(255,255,255,.05);border-radius:3px;overflow:hidden"><div class="progress-bar-inner" style="width:${p}%;height:100%;background:linear-gradient(90deg,#ef4444,#f97316)"></div></div></div>`;});
    // Populate country filter dropdown dynamically
    const sel=S('filter-country');if(sel){const cur=sel.value;sel.innerHTML='<option value="">All Countries</option>';(stats.countries_list||[]).forEach(c=>{sel.innerHTML+=`<option value="${c.country}"${c.country===cur?' selected':''}>${c.country}</option>`;});}
    buildTypeChart(stats.by_source);buildHourChart(stats.by_hour);
    buildReportCharts(stats.by_source,stats.by_hour,_allAttacks);
    loadBlocked(_allAttacks);
    loadLog(_allAttacks);
  }catch(e){console.error(e)}
}
loadStats();

// ── Charts ──
let tChart=null,hChart=null,rtChart=null,svChart=null,rhChart=null;
function buildTypeChart(bySource){
  const sourceLabels=Object.keys(bySource||{});
  const sourceValues=Object.values(bySource||{});
  if(tChart)tChart.destroy();
  const ctx=S('type-chart').getContext('2d');
  tChart=new Chart(ctx,{type:'bar',data:{labels:sourceLabels,datasets:[{data:sourceValues,backgroundColor:['#ef444422','#818cf822'],borderColor:['#ef4444','#818cf8'],borderWidth:1.5,borderRadius:5}]},options:{indexAxis:'y',responsive:true,maintainAspectRatio:false,plugins:{legend:{display:false},tooltip:{backgroundColor:'#fff',borderColor:'#e2e8f0',borderWidth:1,titleColor:'#1a202c',bodyColor:'#64748b',padding:8}},scales:{x:{grid:{color:'rgba(0,0,0,.05)'},ticks:{color:'#64748b',font:{size:10}},border:{color:'rgba(0,0,0,.08)'}},y:{grid:{display:false},ticks:{color:'#374151',font:{size:11}},border:{color:'rgba(0,0,0,.08)'}}}}})
}
function buildHourChart(d){
  if(hChart)hChart.destroy();
  const ctx=S('hour-chart').getContext('2d');
  const g=ctx.createLinearGradient(0,0,0,150);g.addColorStop(0,'rgba(239,68,68,.4)');g.addColorStop(1,'rgba(239,68,68,0)');
  hChart=new Chart(ctx,{type:'line',data:{labels:d.map(x=>x.hour+':00'),datasets:[{data:d.map(x=>x.count),fill:true,backgroundColor:g,borderColor:'#ef4444',borderWidth:2,pointRadius:2,pointHoverRadius:5,tension:.4}]},options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{display:false},tooltip:{backgroundColor:'#fff',borderColor:'#e2e8f0',borderWidth:1,titleColor:'#1a202c',bodyColor:'#64748b',padding:8}},scales:{x:{grid:{color:'rgba(0,0,0,.05)'},ticks:{color:'#64748b',maxTicksLimit:12,font:{size:9}},border:{color:'rgba(0,0,0,.08)'}},y:{grid:{color:'rgba(0,0,0,.05)'},ticks:{color:'#64748b',font:{size:10}},border:{color:'rgba(0,0,0,.08)'}}}}});
}
function buildReportCharts(bySource,byHour,all){
  const sourceLabels=Object.keys(bySource||{});
  const sourceValues=Object.values(bySource||{});
  if(rtChart)rtChart.destroy();
  const c1=S('report-type-chart').getContext('2d');
  rtChart=new Chart(c1,{type:'doughnut',data:{labels:sourceLabels,datasets:[{data:sourceValues,backgroundColor:['#ef4444bb','#818cf8bb'],borderColor:'#fff',borderWidth:2}]},options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{position:'right',labels:{color:'#374151',font:{size:11},padding:12}},tooltip:{backgroundColor:'#fff',borderColor:'#e2e8f0',borderWidth:1,titleColor:'#1a202c',bodyColor:'#64748b',padding:8}}}});
  if(svChart)svChart.destroy();
  const sevs={critical:0,high:0,medium:0,low:0};all.forEach(a=>{if(sevs[a.severity]!==undefined)sevs[a.severity]++});
  const c2=S('sev-chart').getContext('2d');
  svChart=new Chart(c2,{type:'doughnut',data:{labels:['Critical','High','Medium','Low'],datasets:[{data:Object.values(sevs),backgroundColor:['#ef4444bb','#f97316bb','#eab308bb','#22c55ebb'],borderColor:'#fff',borderWidth:2}]},options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{position:'right',labels:{color:'#374151',font:{size:11},padding:12}},tooltip:{backgroundColor:'#fff',borderColor:'#e2e8f0',borderWidth:1,titleColor:'#1a202c',bodyColor:'#64748b',padding:8}}}});
  if(rhChart)rhChart.destroy();
  const g=S('report-hour-chart').getContext('2d');
  const gr=g.createLinearGradient(0,0,0,150);gr.addColorStop(0,'rgba(239,68,68,.25)');gr.addColorStop(1,'rgba(239,68,68,0)');
  rhChart=new Chart(g,{type:'line',data:{labels:byHour.map(x=>x.hour+':00'),datasets:[{data:byHour.map(x=>x.count),fill:true,backgroundColor:gr,borderColor:'#ef4444',borderWidth:2,pointRadius:2,tension:.4}]},options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{display:false},tooltip:{backgroundColor:'#fff',borderColor:'#e2e8f0',borderWidth:1,titleColor:'#1a202c',bodyColor:'#64748b',padding:8}},scales:{x:{grid:{color:'rgba(0,0,0,.05)'},ticks:{color:'#64748b',maxTicksLimit:12,font:{size:9}},border:{color:'rgba(0,0,0,.08)'}},y:{grid:{color:'rgba(0,0,0,.05)'},ticks:{color:'#64748b',font:{size:10}},border:{color:'rgba(0,0,0,.08)'}}}}})
}

// ── Live Feed ──
let lastIds=new Set();
function refreshLiveFeed(){
  fetch('/api/live').then(r=>r.json()).then(attacks=>{
    const newIds=new Set(attacks.map(a=>a.id));
    S('live-feed-rows').innerHTML=attacks.map(a=>`<tr class="${!lastIds.has(a.id)?'flash-new':''} border-b border-gray-100"><td class="px-3 py-2 font-mono text-slate-500 whitespace-nowrap">${fmtTime(a.timestamp)}</td><td class="px-3 py-2 font-mono text-red-500 whitespace-nowrap" style="font-family:'JetBrains Mono',monospace">${a.ip}</td><td class="px-3 py-2 text-gray-700 whitespace-nowrap">${flag(a.country_code)} ${a.country}</td><td class="px-3 py-2">${typBadge(a.type)}</td><td class="px-3 py-2">${sevBadge(a.severity)}</td><td class="px-3 py-2 font-mono text-slate-500">${a.port}</td></tr>`).join('');
    lastIds=newIds;
  }).catch(console.error);
}
refreshLiveFeed();setInterval(refreshLiveFeed,10000);

// ── Live Alerts page ──
let alertsData=[];
function loadAlerts(){
  const t=S('filter-type').value,sv=S('filter-sev').value,co=S('filter-country').value;
  let url='/api/attacks?';if(t)url+='type='+t+'&';if(sv)url+='severity='+sv+'&';if(co)url+='country='+encodeURIComponent(co);
  fetch(url).then(r=>r.json()).then(data=>{
    alertsData=data;
    S('alerts-body').innerHTML=data.map((a,i)=>`<tr class="border-b border-gray-100"><td class="px-4 py-2.5 font-mono text-slate-500 whitespace-nowrap">${fmtDT(a.timestamp)}</td><td class="px-4 py-2.5 whitespace-nowrap" style="font-family:'JetBrains Mono',monospace;color:#ef4444">${a.ip}</td><td class="px-4 py-2.5 text-gray-700 whitespace-nowrap">${flag(a.country_code)} ${a.country}</td><td class="px-4 py-2.5 text-gray-500 whitespace-nowrap">${a.city}</td><td class="px-4 py-2.5">${typBadge(a.type)}</td><td class="px-4 py-2.5">${sevBadge(a.severity)}</td><td class="px-4 py-2.5 font-mono text-slate-500">${a.port}</td><td class="px-4 py-2.5"><span style="font-size:.65rem;padding:2px 8px;border-radius:99px;background:rgba(239,68,68,.1);color:#ef4444;border:1px solid rgba(239,68,68,.25)">BLOCKED</span></td></tr>`).join('');
  }).catch(console.error);
}
loadAlerts();setInterval(loadAlerts,10000);

// ── Blocked IPs ──
function loadBlocked(all){
  const blocked=all.filter(a=>a.severity==='critical'||a.severity==='high');
  S('blocked-count').textContent=blocked.length+' IPs Blocked';
  S('blocked-body').innerHTML=blocked.map((a,i)=>`<tr class="border-b border-gray-100"><td class="px-4 py-2.5 text-slate-400 font-mono">${i+1}</td><td class="px-4 py-2.5" style="font-family:'JetBrains Mono',monospace;color:#ef4444">${a.ip}</td><td class="px-4 py-2.5 text-gray-700">${flag(a.country_code)} ${a.country}</td><td class="px-4 py-2.5">${typBadge(a.type)}</td><td class="px-4 py-2.5">${sevBadge(a.severity)}</td><td class="px-4 py-2.5 font-mono text-slate-500">${fmtDT(a.timestamp)}</td><td class="px-4 py-2.5"><span style="font-size:.65rem;padding:2px 8px;border-radius:99px;background:rgba(239,68,68,.12);color:#ef4444;border:1px solid rgba(239,68,68,.3);font-weight:700">● BLOCKED</span></td></tr>`).join('');
}

// ── Event Log ──
let logData=[];
function loadLog(all){logData=all;renderLog();}
function filterLog(){renderLog();}
function renderLog(){
  const q=(S('log-search').value||'').toLowerCase(),sv=S('log-sev').value;
  const f=logData.filter(a=>{
    if(sv&&a.severity!==sv)return false;
    if(q&&!a.ip.includes(q)&&!a.country.toLowerCase().includes(q)&&!a.type.includes(q))return false;
    return true;
  });
  S('log-count').textContent=f.length+' events';
  S('log-body').innerHTML=f.map(a=>`<tr class="border-b border-gray-100"><td class="px-4 py-2.5 font-mono text-slate-500 whitespace-nowrap">${fmtDT(a.timestamp)}</td><td class="px-4 py-2.5 whitespace-nowrap" style="font-family:'JetBrains Mono',monospace;color:#ef4444">${a.ip}</td><td class="px-4 py-2.5 text-gray-700 whitespace-nowrap">${flag(a.country_code)} ${a.country}, ${a.city}</td><td class="px-4 py-2.5">${typBadge(a.type)}</td><td class="px-4 py-2.5">${sevBadge(a.severity)}</td><td class="px-4 py-2.5 font-mono text-slate-500">${a.port}</td><td class="px-4 py-2.5 font-mono text-slate-400" style="font-size:.68rem">${a.latitude.toFixed(2)}, ${a.longitude.toFixed(2)}</td></tr>`).join('');
}

// ── Rules Engine ── (fully dynamic from /api/rules)
const actionColor={BLOCK:'#ef4444',DROP:'#7c3aed',ALERT:'#f97316','RATE-LIMIT':'#eab308',LOG:'#64748b'};
function loadRules(){
  fetch('/api/rules').then(r=>r.json()).then(data=>{
    const el=S('rules-enabled');if(el)el.textContent=data.enabled+' enabled';
    const el2=S('rules-disabled');if(el2)el2.textContent=data.disabled+' disabled';
    S('rules-body').innerHTML=(data.rules||[]).map(r=>`<tr class="border-b border-gray-100" style="${!r.enabled?'opacity:.45':''}"><td class="px-4 py-3 font-mono text-slate-500" style="font-size:.7rem">${r.id}</td><td class="px-4 py-3 text-gray-800 font-medium" style="font-size:.78rem">${r.name}</td><td class="px-4 py-3 text-gray-500" style="font-size:.72rem">${r.cat}</td><td class="px-4 py-3 text-gray-500 font-mono" style="font-size:.72rem">${r.proto}</td><td class="px-4 py-3 text-gray-500 font-mono" style="font-size:.72rem">${r.port}</td><td class="px-4 py-3"><span style="font-size:.65rem;padding:2px 8px;border-radius:99px;font-weight:700;background:${actionColor[r.action]}18;color:${actionColor[r.action]};border:1px solid ${actionColor[r.action]}55">${r.action}</span></td><td class="px-4 py-3 font-mono text-gray-700" style="font-size:.72rem">${r.hits.toLocaleString()}</td><td class="px-4 py-3"><span class="${r.enabled?'badge badge-low':'badge'}" style="${!r.enabled?'background:rgba(100,116,139,.08);color:#64748b;border:1px solid rgba(100,116,139,.25)':''}">${r.enabled?'ENABLED':'DISABLED'}</span></td></tr>`).join('');
  }).catch(console.error);
}
loadRules();setInterval(loadRules,60000);

// ── Generate Attack ──
function generateAttack(){
  fetch('/api/generate',{method:'POST',headers:{'X-CSRF-TOKEN':'{{ csrf_token() }}','Accept':'application/json'}})
    .then(r=>r.json()).then(a=>{
      const c=sCol[a.severity]||'#888';
      const flash=L.circleMarker([a.latitude,a.longitude],{radius:14,fillColor:c,color:'#fff',weight:2,opacity:1,fillOpacity:.9}).addTo(map);
      map.flyTo([a.latitude,a.longitude],4,{duration:1.2});
      setTimeout(()=>{map.removeLayer(flash);refreshMap()},3000);
      refreshLiveFeed();loadStats();loadSysLogs();
    }).catch(console.error);
}

// ── System Logs ──
let _syslogData = [];
let _syslogCleared = false;

const SL_COL = {
  critical: {fg:'#ef4444', bg:'rgba(239,68,68,.07)', border:'rgba(239,68,68,.18)', code:'CRIT'},
  high:     {fg:'#f97316', bg:'rgba(249,115,22,.07)', border:'rgba(249,115,22,.18)', code:'HIGH'},
  medium:   {fg:'#eab308', bg:'rgba(234,179,8,.07)',  border:'rgba(234,179,8,.18)',  code:'WARN'},
  low:      {fg:'#22c55e', bg:'rgba(34,197,94,.07)',  border:'rgba(34,197,94,.18)',  code:'INFO'},
};

function loadSysLogs(){
  fetch('/api/logs?limit=200').then(r=>r.json()).then(data=>{
    _syslogData = data;
    // Update sidebar badge
    const badge = S('sb-log-count');
    if(badge) badge.textContent = data.length;
    // Update timestamps
    const tsEl = S('syslog-ts');
    if(tsEl) tsEl.textContent = 'Last update: ' + new Date().toLocaleTimeString('en-GB');
    if(!_syslogCleared) renderSysLogs();
  }).catch(console.error);
}

function clearSysLogs(){
  _syslogCleared = true;
  const terminal = S('syslog-terminal');
  if(terminal) terminal.innerHTML = '<div style="padding:6px 20px;color:#475569">Log cleared. Waiting for new events...</div>';
  S('syslog-count').textContent = '';
  ['sl-crit','sl-high','sl-med','sl-low','sl-total'].forEach(id=>{const el=S(id);if(el)el.textContent='0';});
}

function renderSysLogs(){
  _syslogCleared = false;
  const q = (S('syslog-search').value||'').toLowerCase();
  const sv = S('syslog-sev').value;
  const tp = S('syslog-type').value;

  const filtered = _syslogData.filter(log=>{
    if(sv && log.severity !== sv) return false;
    if(tp && log.type !== tp) return false;
    if(q){
      const hay = (log.ip+log.country+log.city+log.type+log.type_label).toLowerCase();
      if(!hay.includes(q)) return false;
    }
    return true;
  });

  // Update severity counters
  const counts = {critical:0,high:0,medium:0,low:0};
  filtered.forEach(l=>{ if(counts[l.severity]!==undefined) counts[l.severity]++; });
  const elMap = {critical:'sl-crit',high:'sl-high',medium:'sl-med',low:'sl-low'};
  Object.entries(elMap).forEach(([sev,id])=>{ const el=S(id);if(el)el.textContent=counts[sev]; });
  const totEl = S('sl-total'); if(totEl) totEl.textContent = filtered.length;
  const cntEl = S('syslog-count'); if(cntEl) cntEl.textContent = filtered.length + ' entries';

  const terminal = S('syslog-terminal');
  if(!terminal) return;

  if(filtered.length === 0){
    terminal.innerHTML = '<div style="padding:6px 20px;color:#475569">No log entries match the current filter.</div>';
    return;
  }

  let html = '';
  filtered.forEach((log, idx)=>{
    const col = SL_COL[log.severity] || SL_COL.low;
    const ts = log.timestamp ? log.timestamp.replace('T',' ').substring(0,19) : '—';
    const lineId = `slog-${log.id}`;
    const isOdd = idx % 2 === 0;
    const rowBg = isOdd ? 'rgba(255,255,255,.015)' : 'transparent';

    // Each attack = one group with separator
    html += `
<div class="syslog-entry" id="${lineId}" style="padding:4px 0;border-bottom:1px solid rgba(255,255,255,.04);background:${rowBg}">
  <div style="display:flex;align-items:center;gap:0;padding:2px 20px">
    <span style="color:#475569;min-width:135px">${ts}</span>
    <span style="min-width:38px;padding:0 6px;border-radius:4px;font-weight:700;font-size:.68rem;text-align:center;background:${col.bg};color:${col.fg};border:1px solid ${col.border};letter-spacing:.05em">${col.code}</span>
    <span style="margin:0 10px;color:${col.fg}">[DETECT]</span>
    <span style="color:#c9d1d9">${log.type_label} <span style="color:#64748b">detected from</span> <span style="color:#58a6ff;font-weight:600">${log.ip}</span> <span style="color:#64748b">(${log.country}, ${log.city})</span></span>
    <span style="margin-left:auto;color:#30363d;font-size:.65rem">ID#${log.id}</span>
  </div>
  <div style="padding:2px 20px 2px 213px;color:#6b7a99">
    <span style="color:#3b82f6">[GEO] </span><span style="color:#8b949e">${log.country} [${log.country_code}]</span>
    <span style="color:#30363d"> · </span>
    <span style="color:#3b82f6">[PORT]</span> <span style="color:#8b949e">:${log.port}</span>
    <span style="color:#30363d"> · </span>
    <span style="color:#3b82f6">[ACTION]</span> <span style="color:${col.fg};font-weight:600">${log.action}</span>
    <span style="color:#30363d"> · </span>
    <span style="color:#3b82f6">[RULE]</span> <span style="color:#8b949e">→ ${log.action} applied to <span style="color:#58a6ff">${log.ip}</span>:${log.port}</span>
  </div>
</div>`;
  });

  terminal.innerHTML = html;

  // Auto-scroll to bottom if enabled
  if(S('syslog-autoscroll') && S('syslog-autoscroll').checked){
    terminal.scrollTop = terminal.scrollHeight;
  }
}

loadSysLogs();
setInterval(loadSysLogs, 15000);
</script>
@endsection
