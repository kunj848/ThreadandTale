<?php
$pageTitle = "Live Order Tracking — Thread & Tale Haute Couture";
$activeNav = 'track';
require_once __DIR__ . '/includes/header.php';
require_once dirname(__DIR__) . '/includes/tracking/CourierTrackingService.php';
$csrfToken = function_exists('tt_csrf_token') ? tt_csrf_token() : '';
$loggedUserEmail = !empty($headerUser['email']) ? (string)$headerUser['email'] : '';
$userRecentOrders = !empty($loggedUserEmail) ? CourierTrackingService::getRecentOrderRefsForUser($loggedUserEmail, 5) : [];
?>

<!-- Load Leaflet.js + OpenStreetMap ONLY on Track Order Page (CSP-compliant cdnjs) -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.css" crossorigin="anonymous" referrerpolicy="no-referrer">
<script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.js" crossorigin="anonymous" referrerpolicy="no-referrer" defer></script>

<style>
.track-shell {
    max-width: 1120px;
    margin: 0 auto;
    padding: 3rem 1.25rem 5.5rem;
}
.track-hero {
    text-align: center;
    max-width: 680px;
    margin: 0 auto 2.5rem;
}
.track-card {
    background: var(--lux-card-bg);
    border: 1px solid var(--lux-gold-border);
    border-radius: 26px;
    padding: 2.25rem;
    box-shadow: var(--lux-shadow-3d);
    backdrop-filter: blur(18px);
}
.track-form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr auto;
    gap: 1rem;
    align-items: end;
}
.track-input-group label {
    display: block;
    font-size: 0.74rem;
    font-weight: 700;
    letter-spacing: 0.12em;
    text-transform: uppercase;
    color: var(--lux-text-muted);
    margin-bottom: 0.45rem;
}
.track-input {
    width: 100%;
    height: 48px;
    padding: 0 1rem;
    border-radius: 14px;
    border: 1.5px solid var(--lux-gold-border);
    background: rgba(255, 255, 255, 0.05);
    color: var(--lux-text);
    font-size: 0.94rem;
    outline: none;
    transition: border-color 0.2s ease, box-shadow 0.2s ease;
}
[data-theme="light"] .track-input {
    background: #FFFFFF;
    color: #30251F;
}
.track-input:focus {
    border-color: #D6B77A;
    box-shadow: 0 0 0 3px rgba(214, 183, 122, 0.2);
}
.track-alert {
    margin-top: 1.25rem;
    padding: 0.95rem 1.2rem;
    border-radius: 14px;
    font-size: 0.9rem;
    font-weight: 600;
    display: none;
    align-items: center;
    gap: 10px;
}
.track-alert.is-error {
    display: flex;
    background: rgba(239, 68, 68, 0.14);
    border: 1px solid rgba(239, 68, 68, 0.45);
    color: #FCA5A5;
}
[data-theme="light"] .track-alert.is-error {
    color: #991B1B;
}

.track-summary-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1rem;
    margin-bottom: 1.75rem;
}
.track-meta-box {
    padding: 1rem 1.15rem;
    border-radius: 16px;
    background: rgba(214, 183, 122, 0.08);
    border: 1px solid var(--lux-gold-border);
}
.track-meta-label {
    font-size: 0.72rem;
    text-transform: uppercase;
    letter-spacing: 0.1em;
    color: var(--lux-text-muted);
    margin-bottom: 4px;
    font-weight: 700;
}
.track-meta-val {
    font-size: 0.98rem;
    font-weight: 700;
    color: var(--lux-text);
    word-break: break-word;
}

#trackingMap {
    width: 100%;
    height: 360px;
    border-radius: 20px;
    border: 1px solid var(--lux-gold-border);
    overflow: hidden;
    background: #1E1815;
    z-index: 1;
}
.track-map-notice {
    margin-top: 0.85rem;
    padding: 0.85rem 1rem;
    border-radius: 12px;
    background: rgba(214, 183, 122, 0.1);
    border: 1px solid var(--lux-gold-border);
    font-size: 0.84rem;
    color: var(--lux-text-soft);
    display: flex;
    align-items: center;
    gap: 10px;
}

.track-steps-bar {
    display: grid;
    grid-template-columns: repeat(9, 1fr);
    gap: 0.5rem;
    margin: 2rem 0;
}
.track-step-node {
    text-align: center;
    position: relative;
}
.track-step-dot {
    width: 30px;
    height: 30px;
    margin: 0 auto 6px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.75rem;
    font-weight: 800;
    border: 1.5px solid var(--lux-gold-border);
    background: rgba(255, 255, 255, 0.04);
    color: var(--lux-text-muted);
}
.track-step-node.is-done .track-step-dot {
    background: #10B981;
    border-color: #10B981;
    color: #FFFFFF;
}
.track-step-node.is-current .track-step-dot {
    background: linear-gradient(135deg, #F0DEC0 0%, #D6B77A 100%);
    border-color: #D6B77A;
    color: #171513;
    box-shadow: 0 0 18px rgba(214, 183, 122, 0.55);
}
.track-step-label {
    font-size: 0.7rem;
    font-weight: 600;
    color: var(--lux-text-muted);
    line-height: 1.25;
}
.track-step-node.is-done .track-step-label,
.track-step-node.is-current .track-step-label {
    color: var(--lux-text);
    font-weight: 700;
}

.track-timeline-list {
    display: flex;
    flex-direction: column;
    gap: 1rem;
    margin-top: 1.5rem;
}
.track-event-row {
    display: flex;
    gap: 1rem;
    align-items: flex-start;
    padding: 1rem 1.2rem;
    border-radius: 16px;
    border: 1px solid var(--lux-gold-border);
    background: rgba(255, 255, 255, 0.03);
}
[data-theme="light"] .track-event-row {
    background: #FFFFFF;
}

@media (max-width: 860px) {
    .track-form-grid {
        grid-template-columns: 1fr;
    }
    .track-steps-bar {
        grid-template-columns: repeat(3, 1fr);
        gap: 1rem;
    }
}
@media (max-width: 576px) {
    .track-card {
        padding: 1.35rem;
    }
    #trackingMap {
        height: 280px;
    }
}
</style>

<main class="track-shell">
    <div class="track-hero">
        <div class="lux-eyebrow">VERIFIED LOGISTICS &amp; DISPATCH</div>
        <h1 class="lux-title">Track Your <em>Order</em></h1>
        <p class="lux-subtitle">
            Enter your Order Reference Number and Registered Email Address to view verified shipment updates, courier hub details, and delivery timeline.
        </p>
    </div>

    <!-- Search Card -->
    <div class="track-card">
        <form id="trackingLookupForm" onsubmit="submitTrackingLookup(event)" novalidate>
            <input type="hidden" id="trackingCsrfToken" value="<?= e($csrfToken) ?>">
            <div class="track-form-grid">
                <div class="track-input-group">
                    <label for="trackOrderRef">Order Reference Number</label>
                    <input type="text" id="trackOrderRef" class="track-input" required placeholder="e.g. TT-2026-00125 or ORD-20261128-..." autocomplete="off">
                </div>
                <div class="track-input-group">
                    <label for="trackOrderEmail">Registered Email Address</label>
                    <input type="email" id="trackOrderEmail" class="track-input" required value="<?= e($loggedUserEmail) ?>" placeholder="customer@example.com" autocomplete="email">
                </div>
                <button type="submit" id="trackSubmitBtn" class="lux-btn-gold" style="height: 48px; padding: 0 26px;">
                    <i class="fas fa-search-location"></i> <span>Track My Order</span>
                </button>
            </div>
        </form>

        <?php if (!empty($userRecentOrders)): ?>
            <div style="margin-top: 1.15rem; padding-top: 1rem; border-top: 1px solid var(--lux-gold-border); display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                <span style="font-size: 0.76rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.08em; color: var(--lux-text-muted);">Your Recent Orders:</span>
                <?php foreach ($userRecentOrders as $ro): ?>
                    <button type="button" class="lux-btn-outline" style="padding: 5px 12px; font-size: 0.78rem;" onclick="quickTrackOrder('<?= e($ro['order_number']) ?>')">
                        #<?= e($ro['order_number']) ?>
                    </button>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div id="trackErrorBox" class="track-alert" role="alert">
            <i class="fas fa-exclamation-triangle"></i>
            <span id="trackErrorMsg"></span>
        </div>

        <!-- Loading Skeleton (Shown ONLY during active lookup) -->
        <div id="trackLoadingSkeleton" style="display: none; margin-top: 2rem;">
            <div class="lux-skeleton-line" style="height: 24px; width: 45%; margin: 0 0 1rem;"></div>
            <div class="lux-skeleton-media" style="height: 240px; aspect-ratio: auto; border-radius: 18px;"></div>
            <div class="lux-skeleton-line" style="margin: 1rem 0 0.5rem;"></div>
            <div class="lux-skeleton-line short" style="margin: 0;"></div>
        </div>
    </div>

    <!-- Results Card -->
    <div id="trackResultSection" class="track-card" style="display: none; margin-top: 2rem;">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; margin-bottom: 1.5rem; padding-bottom: 1rem; border-bottom: 1px solid var(--lux-gold-border);">
            <div>
                <div style="font-size: 0.74rem; text-transform: uppercase; letter-spacing: 0.14em; color: #D6B77A; font-weight: 700;">SHIPMENT DOSSIER</div>
                <h2 id="resOrderRef" style="font-family: 'Playfair Display', serif; font-size: 1.8rem; margin: 2px 0 0; color: var(--lux-text);"></h2>
            </div>
            <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                <span id="resStatusBadge" class="tt-badge tt-badge-trending" style="font-size: 0.78rem; padding: 7px 14px;"></span>
                <button type="button" id="trackRefreshBtn" onclick="refreshTrackingLookup()" class="lux-btn-outline" style="padding: 8px 16px; font-size: 0.82rem;">
                    <i class="fas fa-sync-alt"></i> Refresh
                </button>
            </div>
        </div>

        <div class="track-summary-grid">
            <div class="track-meta-box">
                <div class="track-meta-label">Order Date</div>
                <div class="track-meta-val" id="resOrderDate">-</div>
            </div>
            <div class="track-meta-box">
                <div class="track-meta-label">Courier Partner</div>
                <div class="track-meta-val" id="resCourierName">-</div>
            </div>
            <div class="track-meta-box">
                <div class="track-meta-label">AWB Number</div>
                <div class="track-meta-val" id="resAwbNumber">-</div>
            </div>
            <div class="track-meta-box">
                <div class="track-meta-label">Last Verified Location</div>
                <div class="track-meta-val" id="resLastLocation">-</div>
            </div>
            <div class="track-meta-box">
                <div class="track-meta-label">Estimated Delivery</div>
                <div class="track-meta-val" id="resEta">-</div>
            </div>
            <div class="track-meta-box">
                <div class="track-meta-label">Last Updated</div>
                <div class="track-meta-val" id="resLastUpdated">-</div>
            </div>
        </div>

        <div id="resCourierLinkWrap" style="display: none; margin-bottom: 1.5rem;">
            <a id="resCourierLink" href="#" target="_blank" rel="noopener" class="lux-btn-outline" style="font-size: 0.85rem; padding: 9px 20px;">
                <i class="fas fa-external-link-alt"></i> Open Courier Tracking Portal
            </a>
        </div>

        <!-- Leaflet + OpenStreetMap Map -->
        <div id="trackingMap"></div>
        <div id="trackMapNotice" class="track-map-notice">
            <i class="fas fa-map-marker-alt" style="color: #D6B77A;"></i>
            <span id="trackMapNoticeText">Map initializes when location data is available.</span>
        </div>

        <!-- 9-Stage Shipment Progress Bar -->
        <div id="trackStepsBar" class="track-steps-bar"></div>

        <!-- Chronological Event Timeline -->
        <h3 style="font-family: 'Playfair Display', serif; font-size: 1.35rem; margin: 1.5rem 0 0.5rem; color: var(--lux-text);">
            Shipment Scan History
        </h3>
        <div id="trackTimelineList" class="track-timeline-list"></div>
    </div>
</main>

<script>
let ttLeafletMap = null;
let ttRefreshCooldown = 0;
let ttLastQuery = { order_reference: '', email: '' };

const STEP_LABELS = {
    'ORDER_PLACED': 'Order Placed',
    'CONFIRMED': 'Confirmed',
    'PACKED': 'Packed',
    'SHIPPED': 'Shipped',
    'PICKED_UP': 'Picked Up',
    'IN_TRANSIT': 'In Transit',
    'ARRIVED_AT_HUB': 'At Hub',
    'OUT_FOR_DELIVERY': 'Out for Delivery',
    'DELIVERED': 'Delivered'
};

function showTrackError(msg) {
    const box = document.getElementById('trackErrorBox');
    const txt = document.getElementById('trackErrorMsg');
    if (box && txt) {
        txt.textContent = msg;
        box.classList.add('is-error');
    }
}

function hideTrackError() {
    const box = document.getElementById('trackErrorBox');
    if (box) box.classList.remove('is-error');
}

async function submitTrackingLookup(e) {
    e.preventDefault();
    hideTrackError();

    const orderRef = (document.getElementById('trackOrderRef').value || '').trim();
    const email = (document.getElementById('trackOrderEmail').value || '').trim();
    const csrf = document.getElementById('trackingCsrfToken').value;

    if (!orderRef || !email) {
        showTrackError('Please enter both your Order Reference Number and Registered Email Address.');
        return;
    }
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
        showTrackError('Please enter a valid registered email address.');
        return;
    }

    ttLastQuery = { order_reference: orderRef, email: email };
    await performLookup(orderRef, email, csrf);
}

async function refreshTrackingLookup() {
    if (ttRefreshCooldown > 0 || !ttLastQuery.order_reference) return;
    const btn = document.getElementById('trackRefreshBtn');
    const csrf = document.getElementById('trackingCsrfToken').value;
    ttRefreshCooldown = 15;
    if (btn) btn.disabled = true;
    await performLookup(ttLastQuery.order_reference, ttLastQuery.email, csrf);
    const timer = setInterval(() => {
        ttRefreshCooldown--;
        if (ttRefreshCooldown <= 0) {
            clearInterval(timer);
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-sync-alt"></i> Refresh';
            }
        } else if (btn) {
            btn.innerHTML = `<i class="fas fa-hourglass-half"></i> Wait ${ttRefreshCooldown}s`;
        }
    }, 1000);
}

async function performLookup(orderRef, email, csrf) {
    const submitBtn = document.getElementById('trackSubmitBtn');
    const skel = document.getElementById('trackLoadingSkeleton');
    const resSec = document.getElementById('trackResultSection');

    if (submitBtn) submitBtn.disabled = true;
    if (skel) skel.style.display = 'block';

    try {
        const apiUrl = (window.BASE_URL ? window.BASE_URL.replace(/\/+$/, '') : '') + '/api/tracking/lookup.php';
        const res = await fetch(apiUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': csrf
            },
            credentials: 'same-origin',
            body: JSON.stringify({
                order_reference: orderRef,
                email: email,
                csrf_token: csrf
            })
        });
        const data = await res.json();
        if (!data.success || !data.tracking) {
            if (resSec) resSec.style.display = 'none';
            showTrackError(data.message || 'Unable to verify order tracking details.');
            return;
        }
        renderTrackingData(data.tracking);
    } catch (err) {
        if (resSec) resSec.style.display = 'none';
        showTrackError('Network error while checking order status. Please try again.');
    } finally {
        if (submitBtn) submitBtn.disabled = false;
        if (skel) skel.style.display = 'none';
    }
}

function renderTrackingData(t) {
    const resSec = document.getElementById('trackResultSection');
    if (resSec) resSec.style.display = 'block';

    document.getElementById('resOrderRef').textContent = '#' + (t.order_reference || '');
    document.getElementById('resStatusBadge').textContent = t.shipment_status_label || 'Order Confirmed';
    document.getElementById('resOrderDate').textContent = t.order_date || '-';
    document.getElementById('resCourierName').textContent = t.courier_name || 'Courier Pending Assignment';
    document.getElementById('resAwbNumber').textContent = t.awb_number || 'Not Assigned Yet';
    document.getElementById('resLastLocation').textContent = t.last_location || (t.destination_city || 'Atelier Dispatch');
    document.getElementById('resEta').textContent = t.estimated_delivery_date || 'Estimated delivery not available yet.';
    document.getElementById('resLastUpdated').textContent = t.last_synced_at_ist || t.order_date || '-';

    const linkWrap = document.getElementById('resCourierLinkWrap');
    const linkEl = document.getElementById('resCourierLink');
    if (t.tracking_url) {
        linkEl.href = t.tracking_url;
        linkWrap.style.display = 'block';
    } else {
        linkWrap.style.display = 'none';
    }

    renderProgressSteps(t.timeline_steps || Object.keys(STEP_LABELS), t.shipment_status, t.events || []);
    renderTimelineEvents(t.events || []);
    renderLeafletMap(t);
}

function renderProgressSteps(steps, currentStatus, events) {
    const bar = document.getElementById('trackStepsBar');
    if (!bar) return;
    const seenStatuses = new Set(events.map(e => e.status));
    const currentIdx = steps.indexOf(currentStatus);

    bar.innerHTML = steps.map((stepKey, idx) => {
        let cls = '';
        if (stepKey === currentStatus) cls = 'is-current';
        else if (currentIdx > idx || seenStatuses.has(stepKey)) cls = 'is-done';
        const icon = cls === 'is-done' ? '<i class="fas fa-check"></i>' : (idx + 1);
        return `
            <div class="track-step-node ${cls}">
                <div class="track-step-dot">${icon}</div>
                <div class="track-step-label">${STEP_LABELS[stepKey] || stepKey}</div>
            </div>
        `;
    }).join('');
}

function renderTimelineEvents(events) {
    const list = document.getElementById('trackTimelineList');
    if (!list) return;
    if (!events.length) {
        list.innerHTML = '<div style="color: var(--lux-text-muted); padding: 1rem;">No courier scan events recorded yet.</div>';
        return;
    }

    const reversed = [...events].reverse();
    list.innerHTML = reversed.map(ev => {
        const badge = ev.verified
            ? '<span style="font-size:0.7rem;color:#10B981;font-weight:700;"><i class="fas fa-check-circle"></i> Verified</span>'
            : '<span style="font-size:0.7rem;color:#D6B77A;font-weight:700;"><i class="fas fa-user-shield"></i> Admin Updated (Manual Mode)</span>';
        return `
            <div class="track-event-row">
                <div style="width:12px;height:12px;border-radius:50%;background:#D6B77A;margin-top:6px;flex-shrink:0;"></div>
                <div style="flex:1;">
                    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:6px;">
                        <strong style="color:var(--lux-text);font-size:0.98rem;">${escapeHtml(ev.label || 'Status Update')}</strong>
                        ${badge}
                    </div>
                    <div style="font-size:0.84rem;color:var(--lux-text-soft);margin-top:3px;">${escapeHtml(ev.description || '')}</div>
                    <div style="font-size:0.78rem;color:var(--lux-text-muted);margin-top:5px;">
                        ${ev.location_name ? `<i class="fas fa-map-pin" style="color:#D6B77A;"></i> ${escapeHtml(ev.location_name)} &bull; ` : ''}
                        <i class="far fa-clock"></i> ${escapeHtml(ev.event_timestamp_ist || ev.event_timestamp || '')}
                    </div>
                </div>
            </div>
        `;
    }).join('');
}

function quickTrackOrder(orderRef) {
    const refInput = document.getElementById('trackOrderRef');
    const emailInput = document.getElementById('trackOrderEmail');
    if (refInput) refInput.value = orderRef;
    if (refInput && emailInput && emailInput.value) {
        const csrf = document.getElementById('trackingCsrfToken').value;
        ttLastQuery = { order_reference: orderRef, email: emailInput.value.trim() };
        performLookup(orderRef, emailInput.value.trim(), csrf);
    }
}

async function renderLeafletMap(t) {
    const mapEl = document.getElementById('trackingMap');
    const noticeEl = document.getElementById('trackMapNoticeText');
    if (!mapEl) return;

    if (typeof L === 'undefined') {
        noticeEl.textContent = 'Map library could not load. Showing verified hub/city details below.';
        return;
    }

    if (ttLeafletMap) {
        ttLeafletMap.remove();
        ttLeafletMap = null;
    }

    const hasExactCoords = typeof t.last_location_lat === 'number' && typeof t.last_location_lng === 'number';
    if (hasExactCoords) {
        ttLeafletMap = L.map('trackingMap').setView([t.last_location_lat, t.last_location_lng], 11);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 18,
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(ttLeafletMap);

        const popupHtml = `<strong>${escapeHtml(t.last_location || 'Courier Hub')}</strong><br>Status: ${escapeHtml(t.shipment_status_label)}<br>Updated: ${escapeHtml(t.last_synced_at_ist || t.order_date)}`;
        L.marker([t.last_location_lat, t.last_location_lng]).addTo(ttLeafletMap).bindPopup(popupHtml).openPopup();
        noticeEl.textContent = `Showing verified scan coordinates for ${t.last_location || 'Courier Hub'}.`;
    } else {
        const cityTxt = (t.last_location || t.destination_city || '').trim();
        let hubLat = 21.7645; // Bhavnagar / Gujarat Atelier fallback
        let hubLng = 72.1519;
        let zoom = 5;
        let resolved = false;

        if (cityTxt) {
            try {
                const geoRes = await fetch('https://nominatim.openstreetmap.org/search?format=json&limit=1&q=' + encodeURIComponent(cityTxt + ', ' + (t.destination_state || 'India')));
                const geoData = await geoRes.json();
                if (Array.isArray(geoData) && geoData[0] && geoData[0].lat && geoData[0].lon) {
                    hubLat = parseFloat(geoData[0].lat);
                    hubLng = parseFloat(geoData[0].lon);
                    zoom = 10;
                    resolved = true;
                }
            } catch (e) {}
        }

        ttLeafletMap = L.map('trackingMap').setView([hubLat, hubLng], zoom);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 18,
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(ttLeafletMap);

        if (resolved && cityTxt) {
            const popupHtml = `<strong>${escapeHtml(cityTxt)}</strong><br><em>Approximate City/Hub Location (Not exact parcel GPS)</em><br>Status: ${escapeHtml(t.shipment_status_label)}`;
            L.circleMarker([hubLat, hubLng], { radius: 9, color: '#D6B77A', fillColor: '#30251F', fillOpacity: 0.9, weight: 3 })
                .addTo(ttLeafletMap).bindPopup(popupHtml).openPopup();
            noticeEl.textContent = `Approximate City/Hub Location: ${cityTxt} (Not exact parcel GPS coordinates; no simulated vehicle movement).`;
        } else {
            noticeEl.textContent = `Verified Hub / City: ${cityTxt || 'Atelier Dispatch'}. Exact GPS coordinates are not provided yet.`;
        }
    }
    setTimeout(() => { if (ttLeafletMap) ttLeafletMap.invalidateSize(); }, 200);
}

function escapeHtml(str) {
    return String(str || '').replace(/[&<>"']/g, s => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[s]));
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
