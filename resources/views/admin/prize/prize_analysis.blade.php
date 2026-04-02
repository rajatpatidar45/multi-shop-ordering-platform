<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Standard vs Premium — Availability & Balance</title>
    <script src="https://cdn.plot.ly/plotly-2.35.2.min.js"></script>
    <style>
        :root { --bg:#0f172a; --fg:#e5e7eb; --muted:#94a3b8; --card:#111827; }
        body { margin:0; font-family: ui-sans-serif, system-ui, -apple-system, Segoe UI, Roboto, "Helvetica Neue", Arial; background:var(--bg); color:var(--fg); }
        header { padding:16px 20px; border-bottom:1px solid #1f2937; display:flex; gap:12px; align-items:center; flex-wrap:wrap;}
        header h1 { font-size:18px; margin:0; font-weight:600; letter-spacing:.2px; }
        .controls { display:flex; gap:12px; flex-wrap:wrap; align-items:center; }
        .ctrl { background:var(--card); padding:10px 12px; border-radius:12px; border:1px solid #1f2937; display:flex; gap:8px; align-items:center;}
        .ctrl label { font-size:12px; color:var(--muted); }
        .ctrl input[type='number'], .ctrl select { background:#0b1220; color:var(--fg); border:1px solid #1f2937; border-radius:8px; padding:6px 8px; }
        .ctrl input[type='range'] { width:160px; }
        .btn { background:#0b1220; border:1px solid #1f2937; color:var(--fg); padding:10px 14px; border-radius:12px; cursor:pointer; font-weight:600; }
        .btn.primary { background:linear-gradient(135deg, #22d3ee, #3b82f6); color:white; border:none; }
        #plot { width:100%; height:90vh; }
        .hint { font-size:12px; color:var(--muted); }
        .pill { padding:2px 8px; border-radius:999px; border:1px solid #1f2937; color:var(--muted); font-size:12px; }
        footer { padding:8px 20px 16px; color:var(--muted); font-size:12px; }
        .back-arrow {
            text-decoration: none;
            color: var(--fg);
            font-size: 18px;
            font-weight: bold;
            margin-right: 12px;
        }
        .back-arrow:hover {
            color: #3b82f6; /* Optional hover color */
        }
    </style>
</head>
<body>
<header>
    <a href="javascript:history.back()" class="back-arrow" aria-label="Go Back">
        &#8592; <!-- Unicode for left arrow -->
    </a>
    <h1>3D Availability & Balance (Premium vs Standard)</h1>
    <div class="controls">
        <div class="ctrl">
            <label for="sizeScale">Point size</label>
            <input id="sizeScale" type="range" min="4" max="22" step="1" value="10" />
            <span id="sizeScaleVal" class="pill">10</span>
        </div>
        <div class="ctrl">
            <label for="shopFilter">Shop</label>
            <select id="shopFilter"><option value="ALL">ALL</option></select>
            <label for="subFilter">Subcampaign</label>
            <select id="subFilter"><option value="ALL">ALL</option></select>
            <label for="catFilter">Category</label>
            <select id="catFilter"><option value="ALL">ALL</option></select>
        </div>
        <div class="ctrl hint">
            <div><b>Logic</b>: if Standard ≥ 5 & Premium ≥ 5 ⇒ <span style="color:#22c55e">GREEN</span> (skip ratio). Else clip to 5 and check Premium Share vs target.</div>
        </div>
        <button id="downloadBtn" class="btn">Download PNG</button>
    </div>
</header>

<div id="plot"></div>

<footer>
    <span class="hint">Green = OK, Red = Imbalanced (after clip), Amber diamond = Zero (availability issue). Premium Share target = p / (p + s).</span>
</footer>

<script>
    // ===== Injected from Blade =====
    // Full payload with data + name mappings
    const PAYLOAD = @json($payload);

    // Config (override-able from Blade; defaults provided if missing)
    const P_TARGET       = typeof PAYLOAD.p_target === 'number'       ? PAYLOAD.p_target       : 0.40; // Premium share target
    const TOLERANCE      = typeof PAYLOAD.tol === 'number'            ? PAYLOAD.tol            : 0.10; // +/- tolerance
    const CLIP_THRESHOLD = typeof PAYLOAD.clip_threshold === 'number' ? PAYLOAD.clip_threshold : 5;    // availability threshold & clip cap

    // ===== Elements =====
    const el = {
        plot: document.getElementById('plot'),
        dl: document.getElementById('downloadBtn'),
        sizeScale: document.getElementById('sizeScale'),
        sizeScaleVal: document.getElementById('sizeScaleVal'),
        shopFilter: document.getElementById('shopFilter'),
        subFilter: document.getElementById('subFilter'),
        catFilter: document.getElementById('catFilter')
    };

    // ===== State =====
    let cache = []; // normalized rows
    const mappings = {
        shops:        PAYLOAD.shops || {},
        subcampaings: PAYLOAD.subcampaings || {},
        categories:   PAYLOAD.categories || {}
    };

    // ===== Helpers =====
    function num(v){ const n=Number(v); return Number.isFinite(n)?n:null; }
    function total(r){ return (r.standard ?? 0) + (r.premium ?? 0); }
    function label(map, id){ const v = map?.[String(id)]; return (typeof v === 'string' ? v.trim() : String(id)); }
    const labelShop = id => label(mappings.shops, id);
    const labelSub  = id => label(mappings.subcampaings, id);
    const labelCat  = id => label(mappings.categories, id);

    // Availability-first + clipping status (>= 5 rule)
    function status(r, tol){
        const s = Number(r.standard||0);
        const p = Number(r.premium||0);

        if (s === 0 || p === 0) {
            return { type: 'zero', share: null, s, p, sClip: Math.min(s, CLIP_THRESHOLD), pClip: Math.min(p, CLIP_THRESHOLD) };
        }

        if (s >= CLIP_THRESHOLD && p >= CLIP_THRESHOLD) {
            // Availability satisfied; don't check ratio
            return { type: 'ok', share: p/(s+p), s, p, sClip: CLIP_THRESHOLD, pClip: CLIP_THRESHOLD, reason: 'availability_ok' };
        }

        // Clip then check premium share
        const sC = Math.min(s, CLIP_THRESHOLD);
        const pC = Math.min(p, CLIP_THRESHOLD);
        const sum = sC + pC;
        const share = sum > 0 ? pC / sum : null;
        const inTol = share != null && Math.abs(share - P_TARGET) <= tol;
        return { type: inTol ? 'ok' : 'imbalance', share, s, p, sClip: sC, pClip: pC, reason: 'clipped_ratio_check' };
    }

    function uniqueSortedKeys(obj){ return Object.keys(obj||{}).map(Number).sort((a,b)=>a-b); }
    function toOptions(ids, labeller){
        return ['<option value="ALL">ALL</option>']
            .concat(ids.map(id => `<option value="${id}">${labeller(id)}</option>`))
            .join('');
    }

    function populateFilters(){
        const shopIds = uniqueSortedKeys(mappings.shops);
        const subIds  = uniqueSortedKeys(mappings.subcampaings);
        const catIds  = uniqueSortedKeys(mappings.categories);

        el.shopFilter.innerHTML = toOptions(shopIds, labelShop);
        el.subFilter.innerHTML  = toOptions(subIds,  labelSub);
        el.catFilter.innerHTML  = toOptions(catIds,  labelCat);
    }

    function currentFilters(){
        return {
            shop: el.shopFilter.value === 'ALL' ? null : el.shopFilter.value,
            sub:  el.subFilter.value  === 'ALL' ? null : el.subFilter.value,
            cat:  el.catFilter.value  === 'ALL' ? null : el.catFilter.value
        };
    }

    function applyFilters(rows, f){
        return rows.filter(r =>
            (f.shop==null || String(r.shop_id)===f.shop) &&
            (f.sub ==null || String(r.sub_campaign_id)===f.sub) &&
            (f.cat ==null || String(r.category_id)===f.cat)
        );
    }

    // ===== Load rows =====
    (function init(){
        const rows = Array.isArray(PAYLOAD.data) ? PAYLOAD.data : [];
        cache = rows.map(r => ({
            shop_id: num(r.shop_id),
            sub_campaign_id: num(r.sub_campaign_id),
            category_id: num(r.category_id),
            standard: num(r.standard),
            premium: num(r.premium)
        })).filter(r => r.shop_id!=null && r.sub_campaign_id!=null && r.category_id!=null);

        populateFilters();
        draw();
    })();

    // ===== Draw plot =====
    function draw(){
        const f = currentFilters();
        const rows = applyFilters(cache, f);

        const okRows   = [];
        const badRows  = [];
        const zeroRows = [];

        for (const r of rows){
            const st = status(r, TOLERANCE);
            const base = {
                x: labelShop(r.shop_id),
                y: labelSub(r.sub_campaign_id),
                z: labelCat(r.category_id),
                size: Math.max(6, (total(r) || 0) * Number(el.sizeScale.value) / 10),
                hover:
                    `Shop: ${labelShop(r.shop_id)}<br>` +
                    `Subcampaign: ${labelSub(r.sub_campaign_id)}<br>` +
                    `Category: ${labelCat(r.category_id)}<br>` +
                    `Standard: ${st.s} | Premium: ${st.p}<br>` +
                    (st.type === 'zero'
                        ? `<b>Zero detected</b>`
                        : `Clipped to (≤ ${CLIP_THRESHOLD}): S=${st.sClip}, P=${st.pClip}<br>` +
                        `Premium Share: ${(st.share!=null? st.share.toFixed(3) : '—')} (Target ${P_TARGET}, ±${TOLERANCE})<br>` +
                        `Status: ${st.type}`)
            };

            if (st.type === 'zero') zeroRows.push(base);
            else if (st.type === 'ok') okRows.push(base);
            else badRows.push(base);
        }

        // Build traces
        const traceOK = {
            name: 'OK',
            type: 'scatter3d',
            mode: 'markers',
            x: okRows.map(d=>d.x), y: okRows.map(d=>d.y), z: okRows.map(d=>d.z),
            text: okRows.map(d=>d.hover),
            hovertemplate: '%{text}<extra></extra>',
            marker: { size: okRows.map(d=>d.size), color: '#22c55e', opacity: 0.95, symbol: 'circle' }
        };

        const traceBAD = {
            name: 'Imbalanced',
            type: 'scatter3d',
            mode: 'markers',
            x: badRows.map(d=>d.x), y: badRows.map(d=>d.y), z: badRows.map(d=>d.z),
            text: badRows.map(d=>d.hover),
            hovertemplate: '%{text}<extra></extra>',
            marker: { size: badRows.map(d=>d.size), color: '#ef4444', opacity: 1.0, symbol: 'x', line: {width:2, color:'#f87171'} }
        };

        const traceZERO = {
            name: 'Zero (availability)',
            type: 'scatter3d',
            mode: 'markers',
            x: zeroRows.map(d=>d.x), y: zeroRows.map(d=>d.y), z: zeroRows.map(d=>d.z),
            text: zeroRows.map(d=>d.hover),
            hovertemplate: '%{text}<extra></extra>',
            marker: { size: zeroRows.map(d=>d.size), color: '#f59e0b', opacity: 1.0, symbol: 'diamond', line: {width:2, color:'#fbbf24'} }
        };

        // Force axes to list ALL names from mappings
        const shopCatArray = uniqueSortedKeys(mappings.shops).map(labelShop);
        const subCatArray  = uniqueSortedKeys(mappings.subcampaings).map(labelSub);
        const catCatArray  = uniqueSortedKeys(mappings.categories).map(labelCat);

        const layout = {
            paper_bgcolor: 'rgba(0,0,0,0)',
            plot_bgcolor: 'rgba(0,0,0,0)',
            scene: {
                xaxis: { title: 'Shop', type: 'category', categoryorder: 'array', categoryarray: shopCatArray, gridcolor:'#1f2937', zerolinecolor:'#1f2937', color:'#e5e7eb' },
                yaxis: { title: 'Subcampaign', type: 'category', categoryorder: 'array', categoryarray: subCatArray,  gridcolor:'#1f2937', zerolinecolor:'#1f2937', color:'#e5e7eb' },
                zaxis: { title: 'Category', type: 'category', categoryorder: 'array', categoryarray: catCatArray,  gridcolor:'#1f2937', zerolinecolor:'#1f2937', color:'#e5e7eb' },
                bgcolor: '#0b1220'
            },
            margin: { l:0, r:0, t:10, b:0 },
            showlegend: true,
            legend: { x: 0.02, y: 0.98, font: { color: '#e5e7eb' } }
        };

        Plotly.newPlot(el.plot, [traceOK, traceBAD, traceZERO], layout, {
            responsive: true,
            displaylogo: false,
            modeBarButtonsToRemove: ['toImage']
        });
    }

    // ===== Events =====
    el.sizeScale.addEventListener('input', () => { el.sizeScaleVal.textContent = el.sizeScale.value; draw(); });
    el.shopFilter.addEventListener('change', draw);
    el.subFilter.addEventListener('change', draw);
    el.catFilter.addEventListener('change', draw);
    el.dl.addEventListener('click', () => Plotly.downloadImage(el.plot, {format:'png', filename:'availability_balance_3d'}));
</script>
</body>
</html>
