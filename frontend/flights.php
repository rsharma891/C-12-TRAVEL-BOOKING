<?php
$pageTitle = 'Flights';
require_once 'includes/header.php';
?>

<section class="hero hero-compact hero-flights">
    <h1><i class="fas fa-plane"></i> Book Flights</h1>
    <p>Domestic &amp; international flights at prices that won't break the bank.</p>
</section>

<section class="search-section">
    <div class="search-card">
        <form class="search-form cols-4" onsubmit="event.preventDefault(); loadFlights();">
            <div class="form-group ac-wrapper">
                <label><i class="fas fa-plane-departure"></i> From</label>
                <input type="text" id="flight-source" placeholder="e.g. Delhi" autocomplete="off">
                <ul class="ac-dropdown" id="ac-flight-source"></ul>
            </div>
            <div class="form-group ac-wrapper">
                <label><i class="fas fa-plane-arrival"></i> To</label>
                <input type="text" id="flight-destination" placeholder="e.g. Mumbai" autocomplete="off">
                <ul class="ac-dropdown" id="ac-flight-destination"></ul>
            </div>
            <div class="form-group">
                <label><i class="fas fa-calendar-days"></i> Departure Date</label>
                <input type="date" id="flight-date" value="<?php echo date('Y-m-d'); ?>">
            </div>
            <div class="form-group">
                <label><i class="fas fa-couch"></i> Cabin Class</label>
                <select id="flight-class">
                    <option value="">All Classes</option>
                    <option value="Economy">Economy</option>
                    <option value="Premium Economy">Premium Economy</option>
                    <option value="Business">Business</option>
                    <option value="First Class">First Class</option>
                </select>
            </div>
            <button type="submit" class="btn btn-accent" style="align-self:flex-end;padding:0.75rem 2rem;">
                <i class="fas fa-search"></i> Search Flights
            </button>
        </form>
    </div>
</section>

<section class="results-section" style="padding:0 2rem 3rem;">
    <div id="flights-container">
        <div class="be-loading"><i class="fas fa-spinner"></i><p style="color:var(--text-muted);margin-top:1rem;">Loading flights…</p></div>
    </div>
</section>

<style>
.ac-wrapper { position: relative; }
.ac-dropdown {
    display: none;
    position: absolute;
    top: 100%;
    left: 0;
    right: 0;
    z-index: 9999;
    list-style: none;
    margin: 4px 0 0;
    padding: 4px 0;
    background: var(--card-bg, #1e2235);
    border: 1px solid rgba(255,255,255,0.1);
    border-radius: 12px;
    box-shadow: 0 8px 32px rgba(0,0,0,0.35);
    max-height: 260px;
    overflow-y: auto;
}
.ac-dropdown.ac-open { display: block; }
.ac-dropdown li {
    padding: 10px 16px;
    cursor: pointer;
    font-size: 0.92rem;
    color: var(--text, #e2e8f0);
    display: flex;
    align-items: center;
    gap: 8px;
    transition: background 0.15s;
}
.ac-dropdown li:hover, .ac-dropdown li.ac-active {
    background: rgba(99,102,241,0.18);
    color: var(--accent, #818cf8);
}
.ac-dropdown li i { color: var(--accent, #818cf8); font-size: 0.8rem; }
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    attachAC('flight-source',      'ac-flight-source',      'flight', 'source');
    attachAC('flight-destination', 'ac-flight-destination', 'flight', 'destination');
    loadFlights();
});

async function loadFlights() {
    var src = document.getElementById('flight-source').value.trim();
    var dst = document.getElementById('flight-destination').value.trim();
    var cls = document.getElementById('flight-class').value;
    var url = '/travelmate1/api/search.php?type=flight';
    if (src) url += '&source='      + encodeURIComponent(src);
    if (dst) url += '&destination=' + encodeURIComponent(dst);
    if (cls) url += '&seat_type='   + encodeURIComponent(cls);

    var box = document.getElementById('flights-container');
    box.innerHTML = '<div class="be-loading"><i class="fas fa-spinner"></i><p style="color:var(--text-muted);margin-top:1rem;">Searching flights…</p></div>';

    try {
        var r = await fetch(url);
        var d = await r.json();
        if (!d.success || !d.data || !d.data.length) {
            box.innerHTML = '<div class="be-no-results"><i class="fas fa-plane-slash"></i><p>No flights found. Try different airports or dates.</p>' +
                '<button class="btn btn-accent" onclick="clearFlightSearch()" style="margin-top:1rem;">Show All</button></div>';
            return;
        }
        var html = '<div class="be-results-wrap">' +
            '<div class="be-results-header"><i class="fas fa-plane"></i> Available Flights (' + d.data.length + ')</div>' +
            '<div class="be-list-header">' +
                '<span>Flight Details</span><span>Route</span><span>Timing</span>' +
                '<span>Class</span><span>Seats</span><span>Fare</span>' +
                '<span style="text-align:center">Passengers &amp; Book</span>' +
            '</div>';
        d.data.forEach(function(f) {
            /* Use airline as subtitle when no seat_type */
            if (!f.seat_type && f.airline) f.seat_type = f.airline;
            html += window.beCompactRow(f, 'flight', { icon:'fa-plane', numField:'flight_number' });
        });
        html += '</div>';
        box.innerHTML = html;
    } catch(e) {
        box.innerHTML = '<div class="be-no-results"><i class="fas fa-exclamation-triangle"></i><p>' + e.message + '</p>' +
            '<button class="btn btn-accent" onclick="loadFlights()" style="margin-top:1rem;">Retry</button></div>';
    }
}

function clearFlightSearch() {
    ['flight-source','flight-destination','flight-class'].forEach(function(id){ document.getElementById(id).value=''; });
    loadFlights();
}

/* ── Autocomplete helper ── */
function attachAC(inputId, listId, type, field) {
    var input = document.getElementById(inputId);
    var list  = document.getElementById(listId);
    if (!input || !list) return;
    var activeIdx = -1;
    var debounce;
    input.addEventListener('input', function() {
        clearTimeout(debounce);
        var q = this.value.trim();
        if (q.length === 0) { closeAC(list); return; }
        debounce = setTimeout(function() { fetchAC(q, type, field, list, input); }, 200);
    });
    input.addEventListener('keydown', function(e) {
        var items = list.querySelectorAll('li');
        if (e.key === 'ArrowDown') { e.preventDefault(); activeIdx = Math.min(activeIdx+1, items.length-1); highlightAC(items, activeIdx); }
        else if (e.key === 'ArrowUp') { e.preventDefault(); activeIdx = Math.max(activeIdx-1, -1); highlightAC(items, activeIdx); }
        else if (e.key === 'Enter' && activeIdx >= 0 && items[activeIdx]) { input.value = items[activeIdx].dataset.val; closeAC(list); activeIdx = -1; }
        else if (e.key === 'Escape') { closeAC(list); }
    });
    document.addEventListener('click', function(e) {
        if (!input.contains(e.target) && !list.contains(e.target)) closeAC(list);
    });
}
async function fetchAC(q, type, field, list, input) {
    try {
        var r = await fetch('/travelmate1/api/autocomplete.php?type=' + encodeURIComponent(type) +
            '&field=' + encodeURIComponent(field) + '&q=' + encodeURIComponent(q));
        var d = await r.json();
        renderAC(d.data || [], list, input);
    } catch(e) { closeAC(list); }
}
function renderAC(items, list, input) {
    if (!items.length) { closeAC(list); return; }
    list.innerHTML = items.map(function(v) {
        return '<li data-val="' + escapeHtml(v) + '"><i class="fas fa-location-dot"></i>' + escapeHtml(v) + '</li>';
    }).join('');
    list.querySelectorAll('li').forEach(function(li) {
        li.addEventListener('mousedown', function(e) { e.preventDefault(); input.value = this.dataset.val; closeAC(list); });
    });
    list.classList.add('ac-open');
}
function closeAC(list) { list.classList.remove('ac-open'); list.innerHTML = ''; }
function highlightAC(items, idx) { items.forEach(function(li, i) { li.classList.toggle('ac-active', i === idx); }); }
function escapeHtml(s) { return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }
</script>

<?php require_once 'includes/footer.php'; ?>
