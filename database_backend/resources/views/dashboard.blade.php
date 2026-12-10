<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CampusCycle — MSU-IIT Smart Bicycle Parking & Safety Monitor</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <style>
        #campusMap { height: 430px; width: 100%; border-radius: 0.75rem; z-index: 1; }
    </style>
</head>
<body class="bg-slate-100 text-slate-800 min-h-screen">

    <!-- Navbar -->
    <header class="bg-slate-900 text-white shadow">
        <div class="max-w-7xl mx-auto px-4 py-4 flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-xl font-bold tracking-tight">CampusCycle <span class="text-emerald-400">MSU-IIT</span></h1>
                <p class="text-xs text-slate-400">Embedded IoT Bicycle Parking & Anti-Theft Monitoring</p>
            </div>
            <div class="flex items-center gap-3">
                <span class="inline-flex items-center gap-2 text-xs bg-slate-800 px-3 py-1.5 rounded-full border border-slate-700">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                    Live Sync (2s)
                </span>
                <nav class="flex gap-1 bg-slate-800 p-1 rounded-lg text-sm">
                    <button onclick="switchTab('map')" id="tab-btn-map" class="px-3 py-1.5 rounded-md bg-emerald-600 text-white font-medium">Campus Map</button>
                    <button onclick="switchTab('registry')" id="tab-btn-registry" class="px-3 py-1.5 rounded-md text-slate-300 hover:text-white">Digital Registry</button>
                    <button onclick="switchTab('logs')" id="tab-btn-logs" class="px-3 py-1.5 rounded-md text-slate-300 hover:text-white">Admin Reports & Logs</button>
                </nav>
            </div>
        </div>
    </header>

    <main class="max-w-7xl mx-auto px-4 py-6 space-y-6">

        <!-- Live Security Alert Banner -->
        <div id="alert-banner" class="hidden bg-red-600 text-white rounded-xl p-4 shadow-lg flex flex-wrap items-center justify-between gap-4">
            <div>
                <p class="font-bold text-base">SECURITY ALERT: Unauthorized Bicycle Movement Detected!</p>
                <p id="alert-banner-details" class="text-sm text-red-100 mt-0.5"></p>
            </div>
            <button onclick="resolveActiveAlert()" class="bg-white text-red-700 hover:bg-red-50 font-semibold text-sm px-4 py-2 rounded-lg shadow">
                Resolve Alert
            </button>
        </div>

        <!-- TAB 1: LIVE CAMPUS MAP & RACK MONITOR -->
        <section id="tab-map" class="space-y-6">
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <div class="bg-white p-4 rounded-xl shadow-sm border border-slate-200">
                    <p class="text-xs uppercase text-slate-500 font-semibold">Total Slots</p>
                    <p id="kpi-total" class="text-2xl font-bold mt-1">-</p>
                </div>
                <div class="bg-white p-4 rounded-xl shadow-sm border border-slate-200">
                    <p class="text-xs uppercase text-emerald-600 font-semibold">Vacant</p>
                    <p id="kpi-vacant" class="text-2xl font-bold text-emerald-600 mt-1">-</p>
                </div>
                <div class="bg-white p-4 rounded-xl shadow-sm border border-slate-200">
                    <p class="text-xs uppercase text-blue-600 font-semibold">Occupied (Armed)</p>
                    <p id="kpi-occupied" class="text-2xl font-bold text-blue-600 mt-1">-</p>
                </div>
                <div class="bg-white p-4 rounded-xl shadow-sm border border-slate-200">
                    <p class="text-xs uppercase text-red-600 font-semibold">Active Alerts</p>
                    <p id="kpi-alert" class="text-2xl font-bold text-red-600 mt-1">-</p>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <div class="lg:col-span-2 bg-white p-4 rounded-xl shadow-sm border border-slate-200">
                    <div class="flex items-center justify-between mb-3">
                        <h2 class="font-semibold text-slate-800">MSU-IIT Live Rack Availability Map</h2>
                        <div class="flex gap-3 text-xs">
                            <span class="flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span> Vacant</span>
                            <span class="flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-blue-500"></span> Occupied</span>
                            <span class="flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-red-600"></span> Alert</span>
                        </div>
                    </div>
                    <div id="campusMap"></div>
                </div>

                <div class="bg-white p-4 rounded-xl shadow-sm border border-slate-200 flex flex-col">
                    <h2 class="font-semibold text-slate-800 mb-3">Rack Slot Status</h2>
                    <div id="slot-cards" class="space-y-3 overflow-y-auto">
                        <p class="text-sm text-slate-400">Loading slots...</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- TAB 2: DIGITAL REGISTRY & ADMIN BICYCLE CRUD -->
        <section id="tab-registry" class="hidden grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="bg-white p-5 rounded-xl shadow-sm border border-slate-200">
                <h2 class="font-semibold text-slate-800 mb-1">Digital Registry Onboarding</h2>
                <p class="text-xs text-slate-500 mb-3">Pair an MSU-IIT School ID with a bicycle RFID tag.</p>

                <!-- Tap-to-Register Status Box -->
                <div class="mb-4 p-3 rounded-lg bg-slate-50 border border-slate-200 flex items-center justify-between gap-2">
                    <div>
                        <p class="text-xs font-semibold text-slate-700">ESP32 Tap-to-Register</p>
                        <p id="tap-scan-status" class="text-xs text-slate-500">Tap any card on empty RACK-A1 to auto-fill UID</p>
                    </div>
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-ping"></span>
                </div>

                <div id="reg-feedback" class="hidden mb-4 p-3 rounded-lg text-sm"></div>

                <form id="registry-form" onsubmit="submitRegistry(event)" class="space-y-3">
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">MSU-IIT School ID</label>
                        <input type="text" id="reg-school-id" placeholder="e.g. 2024-0123" required class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Full Name</label>
                        <input type="text" id="reg-name" placeholder="e.g. Juan Dela Cruz" required class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">MSU-IIT Email</label>
                        <input type="email" id="reg-email" placeholder="e.g. juan.delacruz@g.msuiit.edu.ph" required class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">RFID Tag UID <span class="text-emerald-600">(Auto-fills on tap)</span></label>
                        <input type="text" id="reg-rfid" placeholder="Tap card on ESP32 or type UID" required class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm uppercase font-mono focus:outline-none focus:ring-2 focus:ring-emerald-500">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">Bike Model</label>
                            <input type="text" id="reg-model" placeholder="Giant ATX" required class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">Color</label>
                            <input type="text" id="reg-color" placeholder="Blue" required class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
                        </div>
                    </div>
                    <button type="submit" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-semibold py-2.5 rounded-lg text-sm transition">
                        Register Cyclist & Bicycle
                    </button>
                </form>
            </div>

            <!-- Registered Bicycles CRUD Table -->
            <div class="lg:col-span-2 bg-white p-5 rounded-xl shadow-sm border border-slate-200 overflow-x-auto">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="font-semibold text-slate-800">Admin Registry Management (CRUD)</h2>
                    <button onclick="fetchBicycles()" class="text-xs text-emerald-600 hover:underline">Refresh</button>
                </div>
                <table class="w-full text-sm text-left">
                    <thead class="text-xs uppercase bg-slate-50 text-slate-500 border-b">
                        <tr>
                            <th class="py-2.5 px-3">School ID</th>
                            <th class="py-2.5 px-3">Owner</th>
                            <th class="py-2.5 px-3">RFID UID</th>
                            <th class="py-2.5 px-3">Bicycle</th>
                            <th class="py-2.5 px-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="bicycles-tbody" class="divide-y divide-slate-100"></tbody>
                </table>
            </div>
        </section>

        <!-- TAB 3: ADMIN STATUS REPORTS & LOGS -->
        <section id="tab-logs" class="hidden space-y-6">
            <!-- Admin Report Summary + CSV Export -->
            <div class="bg-white p-5 rounded-xl shadow-sm border border-slate-200 flex flex-wrap items-center justify-between gap-4">
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-6 flex-1">
                    <div>
                        <p class="text-xs uppercase text-slate-500 font-semibold">Utilization Rate</p>
                        <p id="rep-utilization" class="text-xl font-bold text-blue-600 mt-0.5">0%</p>
                    </div>
                    <div>
                        <p class="text-xs uppercase text-slate-500 font-semibold">Registered Bikes</p>
                        <p id="rep-bikes" class="text-xl font-bold text-slate-800 mt-0.5">0</p>
                    </div>
                    <div>
                        <p class="text-xs uppercase text-slate-500 font-semibold">Logged Trips</p>
                        <p id="rep-trips" class="text-xl font-bold text-emerald-600 mt-0.5">0</p>
                    </div>
                    <div>
                        <p class="text-xs uppercase text-slate-500 font-semibold">Total Alerts</p>
                        <p id="rep-alerts" class="text-xl font-bold text-red-600 mt-0.5">0</p>
                    </div>
                </div>
                <button onclick="exportCsvReport()" class="bg-slate-900 hover:bg-slate-800 text-white text-sm font-medium px-4 py-2.5 rounded-lg shadow">
                    Export CSV Status Report
                </button>
            </div>

            <!-- Parking Logs -->
            <div class="bg-white p-5 rounded-xl shadow-sm border border-slate-200 overflow-x-auto">
                <h2 class="font-semibold text-slate-800 mb-3">Recent Parking Activity Logs</h2>
                <table class="w-full text-sm text-left">
                    <thead class="text-xs uppercase bg-slate-50 text-slate-500 border-b">
                        <tr>
                            <th class="py-2.5 px-3">Slot</th>
                            <th class="py-2.5 px-3">Cyclist</th>
                            <th class="py-2.5 px-3">RFID UID</th>
                            <th class="py-2.5 px-3">Time In</th>
                            <th class="py-2.5 px-3">Time Out</th>
                            <th class="py-2.5 px-3">Status</th>
                        </tr>
                    </thead>
                    <tbody id="logs-tbody" class="divide-y divide-slate-100"></tbody>
                </table>
            </div>

            <!-- Alert History -->
            <div class="bg-white p-5 rounded-xl shadow-sm border border-slate-200 overflow-x-auto">
                <h2 class="font-semibold text-slate-800 mb-3">Security Alert Logs</h2>
                <table class="w-full text-sm text-left">
                    <thead class="text-xs uppercase bg-slate-50 text-slate-500 border-b">
                        <tr>
                            <th class="py-2.5 px-3">Slot</th>
                            <th class="py-2.5 px-3">Type</th>
                            <th class="py-2.5 px-3">Owner / Bike</th>
                            <th class="py-2.5 px-3">Detected At</th>
                            <th class="py-2.5 px-3">Status</th>
                            <th class="py-2.5 px-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody id="alerts-tbody" class="divide-y divide-slate-100"></tbody>
                </table>
            </div>
        </section>

    </main>

    <!-- Edit Bicycle Modal -->
    <div id="edit-modal" class="hidden fixed inset-0 bg-black/50 flex items-center justify-center p-4 z-50">
        <div class="bg-white rounded-xl max-w-md w-full p-5 shadow-xl space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="font-semibold text-slate-800">Edit Registered Bicycle</h3>
                <button onclick="closeEditModal()" class="text-slate-400 hover:text-slate-600 text-lg">&times;</button>
            </div>
            <div id="edit-feedback" class="hidden p-2.5 rounded-lg text-xs"></div>
            <form onsubmit="submitEditBicycle(event)" class="space-y-3">
                <input type="hidden" id="edit-id">
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">RFID Tag UID</label>
                    <input type="text" id="edit-rfid" required class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm uppercase font-mono">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Bike Model</label>
                    <input type="text" id="edit-model" required class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Color</label>
                    <input type="text" id="edit-color" required class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm">
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" onclick="closeEditModal()" class="px-4 py-2 text-sm rounded-lg border border-slate-300 text-slate-700">Cancel</button>
                    <button type="submit" class="px-4 py-2 text-sm rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-semibold">Save Changes</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Exact campus placement matching CCS + your 2 orange scribbles (COE Bike Parking & CEBA/CASS Walkway)
        const RACK_COORDS = {
            'RACK-A1': { coords: [8.24140, 124.24470], label: 'CCS / ICT Building Rack A' },
            'RACK-A2': { coords: [8.24158, 124.24392], label: 'COE Bike Parking Rack' },
            'RACK-B1': { coords: [8.24078, 124.24324], label: 'CEBA / CASS Walkway Rack' }
        };

        let activeUnresolvedAlertId = null;
        let lastSeenScanTime = null;
        let cachedBicycles = [];
        let cachedLogs = [];
        let cachedAlerts = [];
        const markers = {};

        const map = L.map('campusMap').setView([8.24115, 124.24395], 18);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 20,
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(map);

        function esc(str) {
            return String(str ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;');
        }

        function formatTime(iso) {
            if (!iso) return '-';
            return new Date(iso).toLocaleString();
        }

        function switchTab(name) {
            ['map', 'registry', 'logs'].forEach(t => {
                document.getElementById('tab-' + t).classList.toggle('hidden', t !== name);
                const btn = document.getElementById('tab-btn-' + t);
                btn.className = (t === name)
                    ? 'px-3 py-1.5 rounded-md bg-emerald-600 text-white font-medium'
                    : 'px-3 py-1.5 rounded-md text-slate-300 hover:text-white';
            });
            if (name === 'map') {
                setTimeout(() => map.invalidateSize(), 60);
            } else if (name === 'registry') {
                fetchBicycles();
            } else if (name === 'logs') {
                fetchLogs();
                fetchAlerts();
                fetchBicycles();
            }
        }

        function statusColor(status) {
            if (status === 'occupied') return '#2563eb';
            if (status === 'alert') return '#dc2626';
            return '#10b981';
        }

        function statusBadge(status) {
            if (status === 'occupied') return '<span class="px-2 py-0.5 text-xs font-semibold rounded-full bg-blue-100 text-blue-700">OCCUPIED (ARMED)</span>';
            if (status === 'alert') return '<span class="px-2 py-0.5 text-xs font-semibold rounded-full bg-red-100 text-red-700 animate-pulse">ALERT</span>';
            return '<span class="px-2 py-0.5 text-xs font-semibold rounded-full bg-emerald-100 text-emerald-700">VACANT</span>';
        }

        async function fetchSlots() {
            try {
                const res = await fetch('/api/slots');
                const data = await res.json();

                document.getElementById('kpi-total').textContent = data.summary.total;
                document.getElementById('kpi-vacant').textContent = data.summary.vacant;
                document.getElementById('kpi-occupied').textContent = data.summary.occupied;
                document.getElementById('kpi-alert').textContent = data.summary.alert;

                const util = data.summary.total > 0
                    ? Math.round((data.summary.occupied / data.summary.total) * 100)
                    : 0;
                document.getElementById('rep-utilization').textContent = util + '%';

                const cardsEl = document.getElementById('slot-cards');
                cardsEl.innerHTML = data.slots.map(slot => {
                    const bike = slot.active_log?.bicycle;
                    const owner = bike?.user;
                    const rackInfo = RACK_COORDS[slot.slot_code];
                    const displayName = rackInfo ? rackInfo.label : slot.rack_name;
                    const coords = rackInfo ? rackInfo.coords : [8.24115, 124.24395];

                    const ownerHtml = owner
                        ? `<p class="text-xs text-slate-600 mt-1.5">Parked: <strong>${esc(owner.name)}</strong> (${esc(owner.school_id)})<br>UID: <code>${esc(bike.rfid_uid)}</code> — ${esc(bike.bike_model)}</p>`
                        : `<p class="text-xs text-slate-400 mt-1.5">No bicycle currently parked.</p>`;

                    const color = statusColor(slot.status);
                    const popupHtml = `<strong>${esc(slot.slot_code)}</strong><br>${esc(displayName)}<br>Status: <b>${esc(slot.status.toUpperCase())}</b>`
                        + (owner ? `<br>Rider: ${esc(owner.name)} (${esc(owner.school_id)})` : '');

                    if (!markers[slot.slot_code]) {
                        markers[slot.slot_code] = L.circleMarker(coords, {
                            radius: 12, color: '#ffffff', weight: 2, fillColor: color, fillOpacity: 0.9
                        }).addTo(map).bindPopup(popupHtml);
                    } else {
                        markers[slot.slot_code].setStyle({ fillColor: color }).setPopupContent(popupHtml);
                    }

                    return `
                        <div class="p-3 rounded-lg border border-slate-200 bg-slate-50">
                            <div class="flex items-center justify-between gap-2">
                                <div>
                                    <p class="font-semibold text-sm">${esc(slot.slot_code)}</p>
                                    <p class="text-xs text-slate-500">${esc(displayName)}</p>
                                </div>
                                ${statusBadge(slot.status)}
                            </div>
                            ${ownerHtml}
                        </div>
                    `;
                }).join('');
            } catch (err) {
                console.error('Slots poll error:', err);
            }
        }

        async function pollTapScan() {
            // Only listen actively when Digital Registry tab is visible
            if (document.getElementById('tab-registry').classList.contains('hidden')) return;
            try {
                const res = await fetch('/api/telemetry/last-scan');
                const data = await res.json();
                const scan = data.scan;
                if (scan && scan.scanned_at !== lastSeenScanTime) {
                    lastSeenScanTime = scan.scanned_at;
                    document.getElementById('reg-rfid').value = scan.rfid_uid;
                    const statusEl = document.getElementById('tap-scan-status');
                    statusEl.innerHTML = scan.already_registered
                        ? `<span class="text-amber-600 font-semibold">Scanned ${esc(scan.rfid_uid)} (already registered)</span>`
                        : `<span class="text-emerald-600 font-semibold">Card detected: ${esc(scan.rfid_uid)} — ready to register!</span>`;
                }
            } catch (err) {
                console.error('Scan poll error:', err);
            }
        }

        async function fetchAlerts() {
            try {
                const res = await fetch('/api/alerts/latest');
                const data = await res.json();
                cachedAlerts = data.alerts || [];
                document.getElementById('rep-alerts').textContent = cachedAlerts.length;

                const banner = document.getElementById('alert-banner');
                if (data.unresolved_count > 0 && data.latest_unresolved) {
                    const a = data.latest_unresolved;
                    activeUnresolvedAlertId = a.id;
                    const rider = a.bicycle?.user
                        ? `${a.bicycle.user.name} (${a.bicycle.user.school_id}) — ${a.bicycle.bike_model}`
                        : 'Unknown bicycle';
                    document.getElementById('alert-banner-details').textContent =
                        `Slot: ${a.slot?.slot_code ?? 'RACK-A1'} | Rider: ${rider} | ${formatTime(a.created_at)}`;
                    banner.classList.remove('hidden');
                } else {
                    activeUnresolvedAlertId = null;
                    banner.classList.add('hidden');
                }

                const tbody = document.getElementById('alerts-tbody');
                tbody.innerHTML = cachedAlerts.length ? cachedAlerts.map(a => {
                    const owner = a.bicycle?.user
                        ? `${esc(a.bicycle.user.name)} (${esc(a.bicycle.user.school_id)})`
                        : 'N/A';
                    const badge = a.resolved_at
                        ? '<span class="px-2 py-0.5 text-xs rounded-full bg-slate-100 text-slate-600">Resolved</span>'
                        : '<span class="px-2 py-0.5 text-xs rounded-full bg-red-100 text-red-700 font-semibold">ACTIVE</span>';
                    const action = a.resolved_at
                        ? '-'
                        : `<button onclick="resolveAlertById(${a.id})" class="text-xs bg-red-600 hover:bg-red-700 text-white px-2.5 py-1 rounded">Resolve</button>`;

                    return `
                        <tr>
                            <td class="py-2.5 px-3 font-medium">${esc(a.slot?.slot_code)}</td>
                            <td class="py-2.5 px-3">${esc(a.alert_type)}</td>
                            <td class="py-2.5 px-3">${owner}</td>
                            <td class="py-2.5 px-3 text-xs text-slate-500">${formatTime(a.created_at)}</td>
                            <td class="py-2.5 px-3">${badge}</td>
                            <td class="py-2.5 px-3 text-right">${action}</td>
                        </tr>
                    `;
                }).join('') : '<tr><td colspan="6" class="py-4 text-center text-slate-400">No security alerts recorded.</td></tr>';
            } catch (err) {
                console.error('Alerts poll error:', err);
            }
        }

        async function resolveAlertById(id) {
            const res = await fetch(`/api/alerts/${id}/resolve`, {
                method: 'POST',
                headers: { 'Accept': 'application/json' }
            });
            if (res.ok) {
                await Promise.all([fetchSlots(), fetchAlerts(), fetchLogs()]);
            }
        }

        function resolveActiveAlert() {
            if (activeUnresolvedAlertId) resolveAlertById(activeUnresolvedAlertId);
        }

        async function fetchBicycles() {
            try {
                const res = await fetch('/api/bicycles');
                const data = await res.json();
                cachedBicycles = data.bicycles || [];
                document.getElementById('rep-bikes').textContent = cachedBicycles.length;

                const tbody = document.getElementById('bicycles-tbody');
                tbody.innerHTML = cachedBicycles.length ? cachedBicycles.map(b => `
                    <tr>
                        <td class="py-2.5 px-3 font-medium">${esc(b.user?.school_id)}</td>
                        <td class="py-2.5 px-3">${esc(b.user?.name)}</td>
                        <td class="py-2.5 px-3"><code class="bg-slate-100 px-1.5 py-0.5 rounded">${esc(b.rfid_uid)}</code></td>
                        <td class="py-2.5 px-3">${esc(b.bike_model)} (${esc(b.color)})</td>
                        <td class="py-2.5 px-3 text-right space-x-2">
                            <button onclick="openEditModal(${b.id})" class="text-xs text-blue-600 hover:underline">Edit</button>
                            <button onclick="deleteBicycle(${b.id})" class="text-xs text-red-600 hover:underline">Delete</button>
                        </td>
                    </tr>
                `).join('') : '<tr><td colspan="5" class="py-4 text-center text-slate-400">No bicycles registered.</td></tr>';
            } catch (err) {
                console.error('Bicycles fetch error:', err);
            }
        }

        async function submitRegistry(e) {
            e.preventDefault();
            const feedback = document.getElementById('reg-feedback');
            feedback.classList.add('hidden');

            const payload = {
                school_id: document.getElementById('reg-school-id').value.trim(),
                name: document.getElementById('reg-name').value.trim(),
                email: document.getElementById('reg-email').value.trim(),
                rfid_uid: document.getElementById('reg-rfid').value.trim().toUpperCase(),
                bike_model: document.getElementById('reg-model').value.trim(),
                color: document.getElementById('reg-color').value.trim()
            };

            const res = await fetch('/api/registry', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify(payload)
            });

            const data = await res.json();
            feedback.classList.remove('hidden');

            if (res.ok) {
                feedback.className = 'mb-4 p-3 rounded-lg text-sm bg-emerald-50 text-emerald-800 border border-emerald-200';
                feedback.textContent = data.message || 'Registered successfully.';
                document.getElementById('registry-form').reset();
                fetchBicycles();
            } else {
                const errList = data.errors ? Object.values(data.errors).flat().join(' ') : (data.message || 'Validation error.');
                feedback.className = 'mb-4 p-3 rounded-lg text-sm bg-red-50 text-red-800 border border-red-200';
                feedback.textContent = `HTTP ${res.status}: ${errList}`;
            }
        }

        function openEditModal(id) {
            const bike = cachedBicycles.find(b => b.id === id);
            if (!bike) return;
            document.getElementById('edit-id').value = bike.id;
            document.getElementById('edit-rfid').value = bike.rfid_uid;
            document.getElementById('edit-model').value = bike.bike_model;
            document.getElementById('edit-color').value = bike.color;
            document.getElementById('edit-feedback').classList.add('hidden');
            document.getElementById('edit-modal').classList.remove('hidden');
        }

        function closeEditModal() {
            document.getElementById('edit-modal').classList.add('hidden');
        }

        async function submitEditBicycle(e) {
            e.preventDefault();
            const id = document.getElementById('edit-id').value;
            const feedback = document.getElementById('edit-feedback');
            const res = await fetch(`/api/bicycles/${id}`, {
                method: 'PUT',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify({
                    rfid_uid: document.getElementById('edit-rfid').value.trim().toUpperCase(),
                    bike_model: document.getElementById('edit-model').value.trim(),
                    color: document.getElementById('edit-color').value.trim()
                })
            });
            const data = await res.json();
            if (res.ok) {
                closeEditModal();
                fetchBicycles();
            } else {
                const errList = data.errors ? Object.values(data.errors).flat().join(' ') : (data.message || 'Update failed.');
                feedback.className = 'p-2.5 rounded-lg text-xs bg-red-50 text-red-700 border border-red-200';
                feedback.textContent = errList;
                feedback.classList.remove('hidden');
            }
        }

        async function deleteBicycle(id) {
            if (!confirm('Remove this registered bicycle?')) return;
            const res = await fetch(`/api/bicycles/${id}`, {
                method: 'DELETE',
                headers: { 'Accept': 'application/json' }
            });
            if (res.ok) fetchBicycles();
        }

        async function fetchLogs() {
            try {
                const res = await fetch('/api/logs');
                const data = await res.json();
                cachedLogs = data.logs || [];
                document.getElementById('rep-trips').textContent = cachedLogs.length;

                const tbody = document.getElementById('logs-tbody');
                tbody.innerHTML = cachedLogs.length ? cachedLogs.map(l => {
                    const active = !l.time_out;
                    const badge = active
                        ? '<span class="px-2 py-0.5 text-xs rounded-full bg-blue-100 text-blue-700 font-medium">Parked</span>'
                        : '<span class="px-2 py-0.5 text-xs rounded-full bg-slate-100 text-slate-600">Checked Out</span>';
                    return `
                        <tr>
                            <td class="py-2.5 px-3 font-medium">${esc(l.slot?.slot_code)}</td>
                            <td class="py-2.5 px-3">${esc(l.bicycle?.user?.name)} (${esc(l.bicycle?.user?.school_id)})</td>
                            <td class="py-2.5 px-3"><code>${esc(l.bicycle?.rfid_uid)}</code></td>
                            <td class="py-2.5 px-3 text-xs text-slate-500">${formatTime(l.time_in)}</td>
                            <td class="py-2.5 px-3 text-xs text-slate-500">${formatTime(l.time_out)}</td>
                            <td class="py-2.5 px-3">${badge}</td>
                        </tr>
                    `;
                }).join('') : '<tr><td colspan="6" class="py-4 text-center text-slate-400">No parking logs yet.</td></tr>';
            } catch (err) {
                console.error('Logs fetch error:', err);
            }
        }

        function exportCsvReport() {
            const rows = [['RecordType', 'Slot', 'SchoolID', 'Name', 'RFID_UID', 'Timestamp1', 'Timestamp2', 'Status']];
            cachedLogs.forEach(l => {
                rows.push([
                    'PARKING_LOG',
                    l.slot?.slot_code ?? '',
                    l.bicycle?.user?.school_id ?? '',
                    l.bicycle?.user?.name ?? '',
                    l.bicycle?.rfid_uid ?? '',
                    l.time_in ?? '',
                    l.time_out ?? '',
                    l.time_out ? 'Checked Out' : 'Parked'
                ]);
            });
            cachedAlerts.forEach(a => {
                rows.push([
                    'SECURITY_ALERT',
                    a.slot?.slot_code ?? '',
                    a.bicycle?.user?.school_id ?? '',
                    a.bicycle?.user?.name ?? '',
                    a.bicycle?.rfid_uid ?? '',
                    a.created_at ?? '',
                    a.resolved_at ?? '',
                    a.resolved_at ? 'Resolved' : 'ACTIVE'
                ]);
            });

            const csv = rows.map(r => r.map(v => `"${String(v).replace(/"/g, '""')}"`).join(',')).join('\n');
            const blob = new Blob([csv], { type: 'text/csv' });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = 'campuscycle-status-report.csv';
            a.click();
            URL.revokeObjectURL(url);
        }

        // Initial load + 2s polling
        fetchSlots();
        fetchAlerts();
        fetchBicycles();
        fetchLogs();

        setInterval(() => {
            fetchSlots();
            fetchAlerts();
            pollTapScan();
            if (!document.getElementById('tab-logs').classList.contains('hidden')) {
                fetchLogs();
            }
        }, 2000);
    </script>
</body>
</html>