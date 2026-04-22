<?php
$pageTitle = 'Trains';
require_once 'includes/header.php';
?>

<section class="hero hero-compact hero-trains">
    <h1><i class="fas fa-train"></i> Book Train Tickets</h1>
    <p>Search and book train tickets across India — fast, reliable, and comfortable.</p>
</section>

<section class="search-section">
    <div class="search-card">
        <form class="search-form cols-4" onsubmit="event.preventDefault(); loadTrains();">
            <div class="form-group ac-wrapper">
                <label><i class="fas fa-circle-dot"></i> From Station</label>
                <input type="text" id="train-source" placeholder="e.g. Delhi" autocomplete="off">
                <ul class="ac-dropdown" id="ac-train-source"></ul>
            </div>
            <div class="form-group ac-wrapper">
                <label><i class="fas fa-location-dot"></i> To Station</label>
                <input type="text" id="train-destination" placeholder="e.g. Mumbai" autocomplete="off">
                <ul class="ac-dropdown" id="ac-train-destination"></ul>
            </div>
            <div class="form-group">
                <label><i class="fas fa-calendar-days"></i> Journey Date</label>
                <input type="date" id="train-date" value="<?php echo date('Y-m-d'); ?>">
            </div>
            <div class="form-group">
                <label><i class="fas fa-couch"></i> Class</label>
                <select id="train-class">
                    <option value="">All Classes</option>
                    <option value="AC 1 Tier">AC 1 Tier</option>
                    <option value="AC 2 Tier">AC 2 Tier</option>
                    <option value="AC 3 Tier">AC 3 Tier</option>
                    <option value="Sleeper">Sleeper</option>
                    <option value="General">General</option>
                </select>
            </div>
            <button type="submit" class="btn btn-accent" style="align-self:flex-end;padding:0.75rem 2rem;">
                <i class="fas fa-search"></i> Search Trains
            </button>
        </form>
    </div>
</section>

<section class="results-section" style="padding:0 2rem 3rem;">
    <div id="trains-container">
        <div class="be-loading"><i class="fas fa-spinner"></i>
            <p style="color:var(--text-muted);margin-top:1rem;">Loading trains…</p>
        </div>
    </div>
</section>

<style>
    .ac-wrapper {
        position: relative;
    }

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
        border: 1px solid rgba(255, 255, 255, 0.1);
        border-radius: 12px;
        box-shadow: 0 8px 32px rgba(0, 0, 0, 0.35);
        max-height: 260px;
        overflow-y: auto;
    }

    .ac-dropdown.ac-open {
        display: block;
    }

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

    .ac-dropdown li:hover,
    .ac-dropdown li.ac-active {
        background: rgba(99, 102, 241, 0.18);
        color: var(--accent, #818cf8);
    }

    .ac-dropdown li i {
        color: var(--accent, #818cf8);
        font-size: 0.8rem;
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        attachAC('train-source', 'ac-train-source', 'train', 'source');
        attachAC('train-destination', 'ac-train-destination', 'train', 'destination');
        loadTrains();
    });

    async function loadTrains() {
        var src = document.getElementById('train-source').value.trim();
        var dst = document.getElementById('train-destination').value.trim();
        var cls = document.getElementById('train-class').value;
        var url = '/travelmate1/api/search.php?type=train';
        if (src) url += '&source=' + encodeURIComponent(src);
        if (dst) url += '&destination=' + encodeURIComponent(dst);
        if (cls) url += '&seat_type=' + encodeURIComponent(cls);

        var box = document.getElementById('trains-container');
        box.innerHTML = '<div class="be-loading"><i class="fas fa-spinner"></i><p style="color:var(--text-muted);margin-top:1rem;">Searching trains…</p></div>';

        try {
            var r = await fetch(url);
            var d = await r.json();
            if (!d.success || !d.data || !d.data.length) {
                box.innerHTML = '<div class="be-no-results"><i class="fas fa-train"></i><p>No trains found. Try different filters.</p>' +
                    '<button class="btn btn-accent" onclick="clearTrainSearch()" style="margin-top:1rem;">Show All</button></div>';
                return;
            }
            var html = '<div class="be-results-wrap">' +
                '<div class="be-results-header"><i class="fas fa-train"></i> Available Trains (' + d.data.length + ')</div>' +
                '<div class="be-list-header">' +
                '<span>Train Details</span><span>Route</span><span>Timing</span>' +
                '<span>Class</span><span>Seats</span><span>Fare</span>' +
                '<span style="text-align:center">Passengers &amp; Book</span>' +
                '</div>';
            d.data.forEach(function (t) {
                html += window.beCompactRow(t, 'train', { icon: 'fa-train', numField: 'train_number' });
            });
            html += '</div>';
            box.innerHTML = html;
        } catch (e) {
            box.innerHTML = '<div class="be-no-results"><i class="fas fa-exclamation-triangle"></i><p>' + e.message + '</p>' +
                '<button class="btn btn-accent" onclick="loadTrains()" style="margin-top:1rem;">Retry</button></div>';
        }
    }

    function clearTrainSearch() {
        document.getElementById('train-source').value = '';
        document.getElementById('train-destination').value = '';
        document.getElementById('train-class').value = '';
        loadTrains();
    }

    /* ── Autocomplete helper ── */
    function attachAC(inputId, listId, type, field) {
        var input = document.getElementById(inputId);
        var list = document.getElementById(listId);
        if (!input || !list) return;
        var activeIdx = -1;
        var debounce;

        input.addEventListener('input', function () {
            clearTimeout(debounce);
            var q = this.value.trim();
            if (q.length === 0) { closeAC(list); return; }
            debounce = setTimeout(function () { fetchAC(q, type, field, list, input); }, 200);
        });

        input.addEventListener('keydown', function (e) {
            var items = list.querySelectorAll('li');
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                activeIdx = Math.min(activeIdx + 1, items.length - 1);
                highlightAC(items, activeIdx);
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                activeIdx = Math.max(activeIdx - 1, -1);
                highlightAC(items, activeIdx);
            } else if (e.key === 'Enter' && activeIdx >= 0 && items[activeIdx]) {
                input.value = items[activeIdx].dataset.val;
                closeAC(list);
                activeIdx = -1;
            } else if (e.key === 'Escape') {
                closeAC(list);
            }
        });

        document.addEventListener('click', function (e) {
            if (!input.contains(e.target) && !list.contains(e.target)) closeAC(list);
        });
    }

    async function fetchAC(q, type, field, list, input) {
        try {
            var r = await fetch('/travelmate1/api/autocomplete.php?type=' + encodeURIComponent(type) +
                '&field=' + encodeURIComponent(field) + '&q=' + encodeURIComponent(q));
            var d = await r.json();
            renderAC(d.data || [], list, input);
        } catch (e) { closeAC(list); }
    }

    function renderAC(items, list, input) {
        if (!items.length) { closeAC(list); return; }
        list.innerHTML = items.map(function (v) {
            return '<li data-val="' + escapeHtml(v) + '"><i class="fas fa-location-dot"></i>' + escapeHtml(v) + '</li>';
        }).join('');
        list.querySelectorAll('li').forEach(function (li) {
            li.addEventListener('mousedown', function (e) {
                e.preventDefault();
                input.value = this.dataset.val;
                closeAC(list);
            });
        });
        list.classList.add('ac-open');
    }

    function closeAC(list) { list.classList.remove('ac-open'); list.innerHTML = ''; }
    function highlightAC(items, idx) {
        items.forEach(function (li, i) {
            li.classList.toggle('ac-active', i === idx);
        });
    }
    function escapeHtml(s) {
        return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }
</script>

<?php require_once 'includes/footer.php'; ?>