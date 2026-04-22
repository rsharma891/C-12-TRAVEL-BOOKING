<?php
$pageTitle = 'Cabs';
require_once 'includes/header.php';
?>

<section class="hero hero-compact hero-cabs">
    <h1><i class="fas fa-taxi"></i> Book a Cab</h1>
    <p>Quick, safe, and affordable rides — available 24/7 for any distance.</p>
</section>

<section class="search-section">
    <div class="search-card">
        <form class="search-form cols-2" onsubmit="event.preventDefault(); loadCabs();">
            <div class="form-group ac-wrapper">
                <label><i class="fas fa-search"></i> Search Cabs</label>
                <input type="text" id="cab-search" placeholder="Search by cab name or driver" autocomplete="off">
                <ul class="ac-dropdown" id="ac-cab-search"></ul>
            </div>
            <div class="form-group">
                <label><i class="fas fa-calendar-days"></i> Booking Date</label>
                <input type="date" id="cab-date" value="<?php echo date('Y-m-d'); ?>">
            </div>
            <button type="submit" class="btn btn-accent" style="align-self:flex-end;padding:0.75rem 2rem;white-space:nowrap;">
                <i class="fas fa-search"></i> Find Cabs
            </button>
        </form>
    </div>
</section>

<section class="results-section" style="padding:0 2rem 3rem;">
    <div id="cabs-container">
        <div class="be-loading"><i class="fas fa-spinner"></i><p style="color:var(--text-muted);margin-top:1rem;">Loading cabs…</p></div>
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
    attachCabAC('cab-search', 'ac-cab-search');
    loadCabs();
});

async function loadCabs() {
    var q   = document.getElementById('cab-search').value.trim();
    var url = '/travelmate1/api/search.php?type=cab';
    if (q) url += '&q=' + encodeURIComponent(q);

    var box = document.getElementById('cabs-container');
    box.innerHTML = '<div class="be-loading"><i class="fas fa-spinner"></i><p style="color:var(--text-muted);margin-top:1rem;">Searching cabs…</p></div>';

    try {
        var r = await fetch(url);
        var d = await r.json();
        if (!d.success || !d.data || !d.data.length) {
            box.innerHTML = '<div class="be-no-results"><i class="fas fa-taxi"></i><p>No cabs available right now. Please try again later.</p></div>';
            return;
        }
        var html = '<div style="margin-bottom:1rem;color:var(--text-muted);font-size:0.9rem;">' +
            '<i class="fas fa-taxi" style="color:var(--accent);margin-right:6px;"></i>' +
            'Found <strong style="color:var(--text);">' + d.data.length + '</strong> cabs available</div>' +
            '<div class="be-cards-grid">';
        d.data.forEach(function(c) {
            html += window.beCard(c, 'cab', { icon:'fa-taxi' });
        });
        html += '</div>';
        box.innerHTML = html;
    } catch(e) {
        box.innerHTML = '<div class="be-no-results"><i class="fas fa-exclamation-triangle"></i><p>' + e.message + '</p>' +
            '<button class="btn btn-accent" onclick="loadCabs()" style="margin-top:1rem;">Retry</button></div>';
    }
}
/* ── Cab Autocomplete helper ── */
function attachCabAC(inputId, listId) {
    var input = document.getElementById(inputId);
    var list  = document.getElementById(listId);
    if (!input || !list) return;
    var activeIdx = -1;
    var debounce;
    input.addEventListener('input', function() {
        clearTimeout(debounce);
        var q = this.value.trim();
        if (q.length === 0) { closeAC(list); return; }
        debounce = setTimeout(function() { fetchCabAC(q, list, input); }, 200);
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
async function fetchCabAC(q, list, input) {
    try {
        var r = await fetch('/travelmate1/api/search.php?type=cab&q=' + encodeURIComponent(q));
        var d = await r.json();
        var names = (d.data || []).map(function(c) { return c.name; }).filter(Boolean);
        renderAC(names, list, input, 'fa-taxi');
    } catch(e) { closeAC(list); }
}
function renderAC(items, list, input, icon) {
    icon = icon || 'fa-location-dot';
    if (!items.length) { closeAC(list); return; }
    list.innerHTML = items.map(function(v) {
        return '<li data-val="' + escapeHtml(v) + '"><i class="fas ' + icon + '"></i>' + escapeHtml(v) + '</li>';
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
