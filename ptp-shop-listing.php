<?php
/**
 * PTP Soccer Camps Shop Listing - Complete PHP Implementation
 * 
 * Features:
 * - WooCommerce Store API integration
 * - ZIP code to market mapping
 * - State-based filtering
 * - AJAX product loading
 * - Mobile-responsive design
 * - Search and filtering
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class PTP_Shop_Listing {
    
    private $api_base;
    private $category_slugs = ['winter-clinics', 'summer'];
    private $market_tags = [
        'main-line', 'media', 'west-chester', 'doylestown', 'newtown-square',
        'princeton', 'short-hills', 'ridgewood', 'summit', 'chatham', 'montclair',
        'hockessin', 'wilmington', 'greenville', 'scarsdale', 'rye', 'garden-city',
        'white-plains', 'manhasset', 'port-washington'
    ];
    private $focus_tags = [
        'girls', 'elite', 'goalkeeper', 'pro-guest', 'one-day', 'indoor', 'outdoor'
    ];
    
    // State to markets mapping
    private $state_to_markets = [
        'ALL' => [],
        'PA' => ['main-line', 'media', 'west-chester', 'doylestown', 'newtown-square'],
        'NJ' => ['princeton', 'short-hills', 'ridgewood', 'summit', 'chatham', 'montclair'],
        'DE' => ['hockessin', 'wilmington', 'greenville'],
        'MD' => [],
        'NY' => ['scarsdale', 'rye', 'garden-city', 'white-plains', 'manhasset', 'port-washington']
    ];
    
    // ZIP to market mapping
    private $zip_to_market = [
        // PA — Main Line
        '19003' => ['main-line'], '19010' => ['main-line'], '19041' => ['main-line'],
        '19087' => ['main-line'], '19333' => ['main-line'], '19085' => ['main-line'],
        // PA — West Chester & Doylestown & Media & Newtown Sq
        '19380' => ['west-chester'], '19382' => ['west-chester'], '19383' => ['west-chester'],
        '18901' => ['doylestown'], '18902' => ['doylestown'],
        '19063' => ['media'], '19073' => ['newtown-square'],
        // DE — Hockessin / Wilmington / Greenville
        '19707' => ['hockessin'], '19803' => ['wilmington'], '19807' => ['greenville', 'wilmington'],
        // NJ — Short Hills / Summit / Chatham / Montclair / Ridgewood / Princeton
        '07078' => ['short-hills'], '07901' => ['summit'], '07928' => ['chatham'],
        '07042' => ['montclair'], '07043' => ['montclair'], '07450' => ['ridgewood'], '07451' => ['ridgewood'],
        '08540' => ['princeton'], '08542' => ['princeton'], '08544' => ['princeton'],
        // NY — Scarsdale / Rye / White Plains / Garden City / Manhasset / Port Washington
        '10583' => ['scarsdale'], '10580' => ['rye'], '10601' => ['white-plains'],
        '10605' => ['white-plains'], '11530' => ['garden-city'], '11030' => ['manhasset'],
        '11050' => ['port-washington']
    ];
    
    public function __construct() {
        $this->api_base = home_url('/wp-json/wc/store/v1');
        add_action('wp_enqueue_scripts', [$this, 'enqueue_scripts']);
        add_action('wp_ajax_ptp_load_products', [$this, 'ajax_load_products']);
        add_action('wp_ajax_nopriv_ptp_load_products', [$this, 'ajax_load_products']);
        add_action('wp_ajax_ptp_get_categories', [$this, 'ajax_get_categories']);
        add_action('wp_ajax_nopriv_ptp_get_categories', [$this, 'ajax_get_categories']);
        add_action('wp_ajax_ptp_get_tags', [$this, 'ajax_get_tags']);
        add_action('wp_ajax_nopriv_ptp_get_tags', [$this, 'ajax_get_tags']);
    }
    
    public function enqueue_scripts() {
        wp_enqueue_script('jquery');
        wp_localize_script('jquery', 'ptp_ajax', [
            'ajax_url' => admin_url('admin-ajax.php'),
            'api_base' => $this->api_base,
            'nonce' => wp_create_nonce('ptp_nonce')
        ]);
    }
    
    public function render() {
        $zip = sanitize_text_field($_GET['zip'] ?? '');
        $radius = sanitize_text_field($_GET['radius'] ?? 'near');
        $seasons = array_filter(explode(',', sanitize_text_field($_GET['season'] ?? '')));
        $markets = array_filter(explode(',', sanitize_text_field($_GET['market'] ?? '')));
        $focus = array_filter(explode(',', sanitize_text_field($_GET['focus'] ?? '')));
        $state = sanitize_text_field($_GET['state'] ?? 'ALL');
        $sort = sanitize_text_field($_GET['sort'] ?? 'menu_order');
        
        // Set defaults
        if (empty($seasons)) {
            $seasons = $this->category_slugs;
        }
        
        ob_start();
        ?>
        <!-- ✅ PTP — Revolve‑Style Shop + ZIP Prompt + State Tabs (Woo Store API) -->
        <section id="ptpRevolveShopV2" class="alignfull" aria-label="PTP Soccer Camps — Find a Camp Near You">
            <style>
                /* ===== Tokens ===== */
                #ptpRevolveShopV2{--y:#FCB900;--ink:#0e0f11;--muted:#6b7280;--bg:#fff;--b:#e5e7eb;--r:14px;--shadow:0 8px 24px rgba(0,0,0,.06);--max:1180px;--pad:clamp(12px,3.6vw,28px)}
                #ptpRevolveShopV2,*{box-sizing:border-box;font-family:Inter,system-ui,-apple-system,"Segoe UI",Roboto,Helvetica,Arial,sans-serif}
                #ptpRevolveShopV2{width:100vw;margin-left:calc(50% - 50vw);margin-right:calc(50% - 50vw);background:#fff;color:var(--ink)}

                /* ===== Top bar (ZIP + Sort) ===== */
                #ptpRevolveShopV2 .wrap{max-width:var(--max);margin:0 auto;padding:var(--pad)}
                #ptpRevolveShopV2 .top{display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:8px}
                #ptpRevolveShopV2 h1{flex:1;font-weight:800;letter-spacing:-.02em;font-size:clamp(22px,3.6vw,34px);margin:0}
                #ptpRevolveShopV2 .controls{display:flex;gap:10px;align-items:center;flex-wrap:wrap}

                #ptpRevolveShopV2 .zipbox{display:flex;gap:8px;align-items:center;border:1px solid var(--b);border-radius:999px;padding:6px 8px;background:#fff}
                #ptpRevolveShopV2 .zipbox input{border:none;outline:none;font-size:14px;width:120px}
                #ptpRevolveShopV2 .zipbox select{border:none;outline:none;background:#fff;font-size:14px}
                #ptpRevolveShopV2 .btn{appearance:none;border:none;border-radius:999px;background:#0e0f11;color:#fff;padding:10px 14px;font-weight:800;cursor:pointer}
                #ptpRevolveShopV2 .btn.secondary{background:#fff;color:#0e0f11;border:1px solid var(--b)}

                #ptpRevolveShopV2 .sort{border:1px solid var(--b);border-radius:999px;padding:6px 10px;background:#fff}
                #ptpRevolveShopV2 .lede{color:var(--muted);margin:4px 0 14px}

                /* ===== State Tabs (PTP style) ===== */
                #ptpRevolveShopV2 .state-tabs{display:flex;gap:10px;flex-wrap:wrap;margin:6px 0 14px;overflow:auto;padding-bottom:4px;scroll-snap-type:x proximity}
                #ptpRevolveShopV2 .stab{scroll-snap-align:start;appearance:none;border:1px solid var(--b);background:#fff;border-radius:999px;padding:8px 12px;font-weight:800;cursor:pointer;white-space:nowrap}
                #ptpRevolveShopV2 .stab[aria-pressed="true"]{background:var(--ink);color:#fff;border-color:var(--ink)}

                /* ===== Layout: Sidebar + Grid ===== */
                #ptpRevolveShopV2 .layout{display:grid;grid-template-columns:1fr;gap:18px}
                @media(min-width:980px){#ptpRevolveShopV2 .layout{grid-template-columns:260px 1fr}}

                /* Sidebar */
                #ptpRevolveShopV2 .sidebar{border:1px solid var(--b);border-radius:var(--r);padding:14px;position:sticky;top:10px;height:max-content}
                #ptpRevolveShopV2 .sidehdr{display:flex;align-items:center;justify-content:space-between;margin-bottom:6px}
                #ptpRevolveShopV2 .sidehdr strong{font-size:16px}
                #ptpRevolveShopV2 details{border-top:1px solid var(--b)}
                #ptpRevolveShopV2 details:first-of-type{border-top:none}
                #ptpRevolveShopV2 summary{cursor:pointer;padding:12px 2px;font-weight:800;list-style:none}
                #ptpRevolveShopV2 .facet{display:grid;gap:8px;padding:0 2px 14px}
                #ptpRevolveShopV2 label{display:flex;align-items:center;gap:8px;font-size:14px}

                /* Mobile filter button (drawer) */
                #ptpRevolveShopV2 .filter-open{display:flex;gap:8px;align-items:center}
                @media(min-width:980px){#ptpRevolveShopV2 .filter-open{display:none}}
                #ptpRevolveShopV2 .drawer{position:fixed;inset:0;background:rgba(0,0,0,.4);display:none;z-index:60}
                #ptpRevolveShopV2 .drawer.on{display:block}
                #ptpRevolveShopV2 .drawer .panel{position:absolute;left:0;top:0;bottom:0;width:min(88vw,380px);background:#fff;border-right:1px solid var(--b);padding:16px;overflow:auto}

                /* Grid */
                #ptpRevolveShopV2 .grid{display:grid;grid-template-columns:1fr;gap:14px}
                @media(min-width:600px){#ptpRevolveShopV2 .grid{grid-template-columns:repeat(2,1fr)}}
                @media(min-width:980px){#ptpRevolveShopV2 .grid{grid-template-columns:repeat(3,1fr)}}

                /* Card */
                #ptpRevolveShopV2 .card{border:1px solid var(--b);border-radius:12px;overflow:hidden;background:#fff;transition:transform .12s ease, box-shadow .12s ease}
                #ptpRevolveShopV2 .card:hover{transform:translateY(-2px);box-shadow:0 6px 16px rgba(0,0,0,.06)}
                #ptpRevolveShopV2 .media{position:relative;aspect-ratio:3/4;background:#111}
                #ptpRevolveShopV2 .media img{width:100%;height:100%;object-fit:cover;display:block}
                #ptpRevolveShopV2 .badge{position:absolute;top:10px;left:10px;background:var(--y);color:#111;font-weight:800;padding:6px 10px;border-radius:999px;font-size:12px}
                #ptpRevolveShopV2 .body{padding:12px}
                #ptpRevolveShopV2 .title{font-weight:800;line-height:1.35}
                #ptpRevolveShopV2 .meta{font-size:13px;color:var(--muted);margin-top:2px}
                #ptpRevolveShopV2 .price{font-weight:800;margin-top:6px}
                #ptpRevolveShopV2 .cta{margin-top:10px;display:inline-flex;align-items:center;justify-content:center;border-radius:12px;border:2px solid #111;background:#111;color:#fff;font-weight:800;padding:10px 12px;text-decoration:none}

                /* Chips row (active filters) */
                #ptpRevolveShopV2 .chips{display:flex;gap:8px;flex-wrap:wrap;margin:10px 0}
                #ptpRevolveShopV2 .chip{border:1px solid var(--b);border-radius:999px;padding:6px 10px;background:#fff}

                /* Load more */
                #ptpRevolveShopV2 .load{margin:18px 0 0;display:flex;justify-content:center}
                #ptpRevolveShopV2 .load button{appearance:none;border:1px solid var(--b);background:#fff;padding:12px 16px;border-radius:12px;font-weight:800;cursor:pointer}

                /* Skeleton */
                #ptpRevolveShopV2 .skeleton{animation:pulse 1.2s infinite ease-in-out;background:linear-gradient(90deg,#eee,#f7f7f7,#eee);background-size:200% 100%}
                @keyframes pulse{0%{background-position:200% 0}100%{background-position:-200% 0}}
                #ptpRevolveShopV2 .card.skel .media{background:#eee}
                #ptpRevolveShopV2 .card.skel .body>*{height:14px;border-radius:6px}

                /* ===== ZIP Ask Modal ===== */
                #ptpRevolveShopV2 .zipmodal{position:fixed;inset:0;background:rgba(0,0,0,.55);display:none;z-index:80}
                #ptpRevolveShopV2 .zipmodal.on{display:block}
                #ptpRevolveShopV2 .zipmodal .panel{position:absolute;left:50%;top:50%;transform:translate(-50%,-50%);background:#fff;border:1px solid var(--b);border-radius:16px;box-shadow:var(--shadow);width:min(92vw,520px);padding:18px}
                #ptpRevolveShopV2 .zipmodal h3{margin:0 0 6px;font-size:clamp(18px,3vw,22px);font-weight:800}
                #ptpRevolveShopV2 .zipmodal p{margin:0 0 12px;color:var(--muted)}
                #ptpRevolveShopV2 .zipmodal .row{display:flex;gap:10px;align-items:center;margin-bottom:12px}
                #ptpRevolveShopV2 .zipmodal input{flex:1;border:1px solid var(--b);border-radius:999px;padding:10px 12px;font-size:14px}
                #ptpRevolveShopV2 .zipmodal select{border:1px solid var(--b);border-radius:999px;padding:10px 12px;font-size:14px}
                #ptpRevolveShopV2 .zipmodal .actions{display:flex;gap:10px;justify-content:flex-end}
                #ptpRevolveShopV2 .zipmodal .btn{appearance:none;border:none;border-radius:999px;background:#0e0f11;color:#fff;padding:10px 14px;font-weight:800;cursor:pointer}
                #ptpRevolveShopV2 .zipmodal .btn.secondary{background:#fff;color:#0e0f11;border:1px solid var(--b)}
            </style>

            <div class="wrap">
                <div class="top">
                    <h1>Find a PTP Camp Near You</h1>
                    <div class="controls">
                        <button class="btn secondary filter-open" type="button" aria-controls="ptpFilterDrawer">Filters</button>
                        <div class="zipbox" role="search">
                            <input id="zipInput" inputmode="numeric" pattern="\d{5}" maxlength="5" placeholder="ZIP code" aria-label="Enter ZIP code" value="<?php echo esc_attr($zip); ?>">
                            <select id="radiusSelect" aria-label="Select radius">
                                <option value="direct" <?php selected($radius, 'direct'); ?>>Exact area</option>
                                <option value="near" <?php selected($radius, 'near'); ?>>Nearby</option>
                            </select>
                            <button class="btn" id="zipSearch" type="button">Search</button>
                        </div>
                        <select id="sortSelect" class="sort" aria-label="Sort products">
                            <option value="menu_order" <?php selected($sort, 'menu_order'); ?>>Featured</option>
                            <option value="date-desc" <?php selected($sort, 'date-desc'); ?>>Newest</option>
                            <option value="price-asc" <?php selected($sort, 'price-asc'); ?>>Price: Low to High</option>
                            <option value="price-desc" <?php selected($sort, 'price-desc'); ?>>Price: High to Low</option>
                            <option value="title-asc" <?php selected($sort, 'title-asc'); ?>>A–Z</option>
                        </select>
                    </div>
                </div>
                <p class="lede">Use your ZIP to see Winter Clinics and Summer Camps closest to you. You can also refine by season, market, and focus.</p>

                <!-- State tabs -->
                <div class="state-tabs" role="tablist" aria-label="Filter by state">
                    <button class="stab" data-state="ALL" aria-pressed="<?php echo $state === 'ALL' ? 'true' : 'false'; ?>">All</button>
                    <button class="stab" data-state="PA" aria-pressed="<?php echo $state === 'PA' ? 'true' : 'false'; ?>">PA</button>
                    <button class="stab" data-state="NJ" aria-pressed="<?php echo $state === 'NJ' ? 'true' : 'false'; ?>">NJ</button>
                    <button class="stab" data-state="DE" aria-pressed="<?php echo $state === 'DE' ? 'true' : 'false'; ?>">DE</button>
                    <button class="stab" data-state="MD" aria-pressed="<?php echo $state === 'MD' ? 'true' : 'false'; ?>">MD</button>
                    <button class="stab" data-state="NY" aria-pressed="<?php echo $state === 'NY' ? 'true' : 'false'; ?>">NY</button>
                </div>

                <!-- Active chips -->
                <div class="chips" aria-live="polite">
                    <?php $this->render_chips($zip, $state, $seasons, $markets, $focus); ?>
                </div>

                <div class="layout">
                    <!-- Sidebar faceting -->
                    <aside class="sidebar" aria-label="Filters">
                        <div class="sidehdr"><strong>Filters</strong><button class="btn secondary" id="clearAll" type="button">Clear</button></div>
                        <details open>
                            <summary>Season</summary>
                            <div class="facet" data-facet="season">
                                <label><input type="checkbox" value="winter-clinics" <?php checked(in_array('winter-clinics', $seasons)); ?>> Winter Clinics</label>
                                <label><input type="checkbox" value="summer" <?php checked(in_array('summer', $seasons)); ?>> Summer Camps</label>
                            </div>
                        </details>
                        <details open>
                            <summary>Market</summary>
                            <div class="facet" data-facet="market">
                                <?php foreach ($this->get_market_options() as $value => $label): ?>
                                    <label><input type="checkbox" value="<?php echo esc_attr($value); ?>" <?php checked(in_array($value, $markets)); ?>> <?php echo esc_html($label); ?></label>
                                <?php endforeach; ?>
                            </div>
                        </details>
                        <details open>
                            <summary>Focus</summary>
                            <div class="facet" data-facet="focus">
                                <?php foreach ($this->get_focus_options() as $value => $label): ?>
                                    <label><input type="checkbox" value="<?php echo esc_attr($value); ?>" <?php checked(in_array($value, $focus)); ?>> <?php echo esc_html($label); ?></label>
                                <?php endforeach; ?>
                            </div>
                        </details>
                    </aside>

                    <main>
                        <div class="grid" aria-live="polite" aria-busy="true">
                            <?php $this->render_products($zip, $radius, $seasons, $markets, $focus, $state, $sort); ?>
                        </div>
                        <div class="load"><button type="button" id="loadMore" hidden>Show more</button></div>
                    </main>
                </div>
            </div>

            <!-- ZIP Ask Modal -->
            <div class="zipmodal" id="zipAsk" aria-hidden="true">
                <div class="panel" role="dialog" aria-label="Enter ZIP to find nearby camps">
                    <h3>What's your ZIP code?</h3>
                    <p>We'll show PTP camps near you first. You can change this anytime.</p>
                    <div class="row">
                        <input id="zipModalInput" inputmode="numeric" pattern="\d{5}" maxlength="5" placeholder="e.g., 19087" aria-label="Enter ZIP code">
                        <select id="zipModalRadius" aria-label="Select radius">
                            <option value="direct">Exact area</option>
                            <option value="near" selected>Nearby</option>
                        </select>
                    </div>
                    <div class="actions">
                        <button class="btn" id="zipSaveBtn" type="button">Save ZIP</button>
                        <button class="btn secondary" id="zipSkip" type="button">Skip</button>
                    </div>
                </div>
            </div>

            <!-- Drawer for mobile filters -->
            <div class="drawer" id="ptpFilterDrawer" aria-hidden="true">
                <div class="panel" role="dialog" aria-label="Filters">
                    <!-- Sidebar content will be cloned here on mobile open -->
                </div>
            </div>

            <script>
                (function(){
                    const root = document.getElementById('ptpRevolveShopV2');
                    if(!root) return;

                    // ======= CONFIG =======
                    const CATEGORY_SLUGS = <?php echo json_encode($this->category_slugs); ?>;
                    const MARKET_TAGS = <?php echo json_encode($this->market_tags); ?>;
                    const FOCUS_TAGS = <?php echo json_encode($this->focus_tags); ?>;
                    const STATE_TO_MARKETS = <?php echo json_encode($this->state_to_markets); ?>;
                    const ZIP_TO_MARKET = <?php echo json_encode($this->zip_to_market); ?>;

                    const ui = {
                        grid: root.querySelector('.grid'),
                        chips: root.querySelector('.chips'),
                        loadBtn: root.querySelector('#loadMore'),
                        sort: root.querySelector('#sortSelect'),
                        zipInput: root.querySelector('#zipInput'),
                        radius: root.querySelector('#radiusSelect'),
                        zipBtn: root.querySelector('#zipSearch'),
                        sidebar: root.querySelector('.sidebar'),
                        drawer: root.querySelector('#ptpFilterDrawer'),
                        filterOpen: root.querySelector('.filter-open'),
                        clearAll: root.querySelector('#clearAll'),
                        stateTabs: root.querySelectorAll('.state-tabs .stab'),
                        zipModal: root.querySelector('#zipAsk'),
                        zipModalInput: root.querySelector('#zipModalInput'),
                        zipModalRadius: root.querySelector('#zipModalRadius'),
                        zipSave: root.querySelector('#zipSaveBtn'),
                        zipSkip: root.querySelector('#zipSkip')
                    };

                    const state = {
                        catBySlug: {},
                        tagBySlug: {},
                        selectedCats: new Set(<?php echo json_encode($seasons); ?>),
                        selectedTagIds: new Set(),
                        activeZip: '<?php echo esc_js($zip); ?>',
                        activeState: '<?php echo esc_js($state); ?>',
                        page: 1,
                        perPage: 12,
                        hasMore: true,
                        loading: false,
                        sort: {orderby:'<?php echo esc_js($sort); ?>', order:'asc'}
                    };

                    init();

                    async function init(){
                        await Promise.all([resolveCategories(CATEGORY_SLUGS), resolveTags([...MARKET_TAGS, ...FOCUS_TAGS])]);
                        hydrateSidebarFromURL();
                        buildChips();
                        wireEvents();

                        if(!state.activeZip){
                            openZipModal();
                        }

                        loadProducts({reset:true});
                    }

                    function wireEvents(){
                        // Sorting
                        ui.sort.addEventListener('change',()=>{ state.sort = parseSort(ui.sort.value); state.page=1; loadProducts({reset:true}); });
                        // ZIP search
                        ui.zipBtn.addEventListener('click',()=>{ doZipSearch(); });
                        ui.radius.addEventListener('change',()=>{ if(state.activeZip){ applyZipToFilters(state.activeZip, ui.radius.value); updateURL(); loadProducts({reset:true}); } });
                        // Facets
                        root.querySelectorAll('.facet[data-facet="season"] input').forEach(cb=> cb.addEventListener('change',()=>{ 
                            state.selectedCats = getCheckedValues('.facet[data-facet="season"] input'); updateURL(); loadProducts({reset:true});
                        }));
                        root.querySelectorAll('.facet[data-facet="market"] input, .facet[data-facet="focus"] input').forEach(cb=> cb.addEventListener('change',()=>{ 
                            rebuildTagSelectionFromFacets(); updateURL(); loadProducts({reset:true});
                        }));
                        // Clear
                        ui.clearAll.addEventListener('click',()=>{ clearAllFilters(); updateURL(); loadProducts({reset:true}); });
                        // Drawer
                        ui.filterOpen.addEventListener('click',openDrawer);
                        ui.drawer.addEventListener('click',(e)=>{ if(e.target===ui.drawer) closeDrawer(); });
                        ui.loadBtn.onclick = ()=>{ if(state.hasMore){ state.page++; loadProducts(); } };
                        // State tabs
                        ui.stateTabs.forEach(btn=>{ btn.addEventListener('click',()=>{ applyState(btn.dataset.state || 'ALL'); }); });
                        // ZIP modal actions
                        ui.zipSave.addEventListener('click', saveZipFromModal);
                        ui.zipSkip.addEventListener('click', closeZipModal);
                    }

                    function openDrawer(){ const panel = ui.drawer.querySelector('.panel'); panel.innerHTML = ''; panel.appendChild(ui.sidebar.cloneNode(true)); ui.drawer.classList.add('on'); ui.drawer.setAttribute('aria-hidden','false'); }
                    function closeDrawer(){ ui.drawer.classList.remove('on'); ui.drawer.setAttribute('aria-hidden','true'); }

                    function doZipSearch(){
                        const z = (ui.zipInput.value||'').trim(); if(!/^\d{5}$/.test(z)) { alert('Enter a 5‑digit ZIP'); return; }
                        state.activeZip = z; localStorage.setItem('ptp_zip', z); localStorage.setItem('ptp_zip_mode', ui.radius.value);
                        applyZipToFilters(z, ui.radius.value); updateURL(); loadProducts({reset:true});
                    }

                    function getCheckedValues(sel){ const set = new Set(); root.querySelectorAll(sel).forEach(cb=>{ if(cb.checked) set.add(cb.value); }); return set; }

                    function rebuildTagSelectionFromFacets(){
                        state.selectedTagIds.clear();
                        // Markets
                        root.querySelectorAll('.facet[data-facet="market"] input:checked').forEach(cb=>{ const t = state.tagBySlug[cb.value]; if(t) state.selectedTagIds.add(t.id); });
                        // Focus
                        root.querySelectorAll('.facet[data-facet="focus"] input:checked').forEach(cb=>{ const t = state.tagBySlug[cb.value]; if(t) state.selectedTagIds.add(t.id); });
                        buildChips();
                    }

                    function clearAllFilters(){
                        state.selectedCats = new Set(['winter-clinics','summer']);
                        state.selectedTagIds.clear();
                        state.activeZip = '';
                        ui.zipInput.value = '';
                        root.querySelectorAll('.facet input').forEach(cb=> cb.checked = true);
                        buildChips();
                    }

                    function buildChips(){
                        const chips = [];
                        // Season chips
                        CATEGORY_SLUGS.forEach(s=>{ if(state.selectedCats.has(s)) chips.push(`<span class="chip">${labelForSeason(s)}</span>`); });
                        // State chip
                        if(state.activeState && state.activeState!=='ALL') chips.unshift(`<span class="chip">State ${state.activeState}</span>`);
                        // Tag chips
                        state.selectedTagIds.forEach(id=>{ const t = Object.values(state.tagBySlug).find(x=> x.id===id); if(t) chips.push(`<span class="chip">${escapeHtml(t.name)}</span>`); });
                        if(state.activeZip) chips.unshift(`<span class="chip">ZIP ${escapeHtml(state.activeZip)}</span>`);
                        ui.chips.innerHTML = chips.join('');
                    }

                    function hydrateSidebarFromURL(){
                        // This is handled by PHP on initial load
                    }

                    function updateURL(){
                        const params = new URLSearchParams();
                        if(state.activeZip) { params.set('zip', state.activeZip); params.set('radius', ui.radius.value); }
                        const seasons = [...state.selectedCats]; if(seasons.length && seasons.length < CATEGORY_SLUGS.length) params.set('season', seasons.join(','));
                        const tagSlugs = [...state.selectedTagIds].map(id=> idToSlug(id));
                        const markets = tagSlugs.filter(s=> MARKET_TAGS.includes(s)); if(markets.length) params.set('market', markets.join(','));
                        const focus   = tagSlugs.filter(s=> FOCUS_TAGS.includes(s)); if(focus.length) params.set('focus', focus.join(','));
                        if(state.activeState && state.activeState!=='ALL') params.set('state', state.activeState);
                        const v = ui.sort.value; if(v && v!=='menu_order') params.set('sort', v);
                        const url = location.pathname + (params.toString()?('?'+params.toString()):'');
                        history.replaceState(null,'',url);
                        buildChips();
                    }

                    function idToSlug(id){ const t = Object.values(state.tagBySlug).find(x=> x.id===id); return t? t.slug: '' }
                    function labelForSeason(slug){ return slug==='winter-clinics'?'Winter Clinics': slug==='summer'?'Summer Camps': slug }
                    function parseSort(v){ if(v==='price-asc') return {orderby:'price',order:'asc'}; if(v==='price-desc') return {orderby:'price',order:'desc'}; if(v==='date-desc') return {orderby:'date',order:'desc'}; if(v==='title-asc') return {orderby:'title',order:'asc'}; return {orderby:'menu_order',order:'asc'}; }

                    function applyZipToFilters(zip, mode){
                        const markets = new Set(ZIP_TO_MARKET[zip]||[]);
                        if(mode==='near'){
                            if(markets.size===0){ ['main-line','west-chester','media','princeton','wilmington','hockessin'].forEach(m=> markets.add(m)); }
                        }
                        root.querySelectorAll('.facet[data-facet="market"] input').forEach(cb=> cb.checked = markets.has(cb.value));
                        rebuildTagSelectionFromFacets();
                    }

                    function applyState(code){
                        state.activeState = code;
                        ui.stateTabs.forEach(b=> b.setAttribute('aria-pressed', String(b.dataset.state===code)));
                        if(code==='ALL'){
                            // Clear market facet (no tag filter ⇒ show all)
                            root.querySelectorAll('.facet[data-facet="market"] input').forEach(cb=> cb.checked = false);
                            state.selectedTagIds.clear();
                        } else {
                            const markets = new Set(STATE_TO_MARKETS[code]||[]);
                            root.querySelectorAll('.facet[data-facet="market"] input').forEach(cb=> cb.checked = markets.has(cb.value));
                        }
                        rebuildTagSelectionFromFacets();
                        updateURL();
                        loadProducts({reset:true});
                    }

                    // ===== Data =====
                    async function resolveCategories(slugs){
                        try {
                            const response = await fetch(ptp_ajax.ajax_url + '?action=ptp_get_categories&nonce=' + ptp_ajax.nonce);
                            const data = await response.json();
                            if(data.success) {
                                state.catBySlug = data.data;
                            }
                        } catch(e) {
                            console.error('Failed to load categories:', e);
                        }
                    }

                    async function resolveTags(slugs){
                        try {
                            const response = await fetch(ptp_ajax.ajax_url + '?action=ptp_get_tags&nonce=' + ptp_ajax.nonce + '&slugs=' + encodeURIComponent(slugs.join(',')));
                            const data = await response.json();
                            if(data.success) {
                                data.data.forEach(t=> state.tagBySlug[t.slug] = t);
                            }
                        } catch(e) {
                            console.error('Failed to load tags:', e);
                        }
                    }

                    async function loadProducts({reset=false}={}){
                        if(state.loading) return; state.loading = true;
                        if(reset){ state.page=1; state.hasMore=true; showSkeletons(); }
                        
                        const catIds = [...state.selectedCats].flatMap(s => state.catBySlug[s] || []).filter(Boolean);
                        const tagIds = [...state.selectedTagIds];
                        
                        try{
                            const response = await fetch(ptp_ajax.ajax_url + '?action=ptp_load_products&nonce=' + ptp_ajax.nonce, {
                                method: 'POST',
                                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                                body: new URLSearchParams({
                                    categories: catIds.join(','),
                                    tagIds: tagIds.join(','),
                                    page: state.page,
                                    perPage: state.perPage,
                                    sort: JSON.stringify(state.sort),
                                    zip: state.activeZip,
                                    radius: ui.radius.value,
                                    state: state.activeState
                                })
                            });
                            const data = await response.json();
                            
                            if(data.success) {
                                const rows = data.data.products || [];
                                if(reset) ui.grid.innerHTML='';
                                renderProducts(rows);
                                state.hasMore = rows.length === state.perPage;
                                ui.loadBtn.hidden = !state.hasMore;
                            }
                        } finally{
                            ui.grid.removeAttribute('aria-busy'); state.loading=false;
                        }
                    }

                    function showSkeletons(n=6){ ui.grid.setAttribute('aria-busy','true'); ui.grid.innerHTML=''; for(let i=0;i<n;i++){ ui.grid.appendChild(skelCard()); } }
                    function skelCard(){ const el = document.createElement('article'); el.className='card skel'; el.innerHTML = `<div class="media skeleton"></div><div class="body"><div class="skeleton" style="width:70%;height:14px"></div><div class="skeleton" style="width:40%;height:14px;margin-top:8px"></div></div>`; return el; }

                    function renderProducts(rows){ rows.forEach(p=> ui.grid.appendChild(productCard(p))); }
                    function productCard(p){
                        const img = (p.images && p.images[0]) ? p.images[0].src : '';
                        const alt = (p.images && p.images[0]) ? (p.images[0].alt || p.name) : p.name;
                        const stock = p.stock_status; const low = p.low_stock_remaining; const badge = low!=null && low<=5 ? 'Almost full' : (stock==='outofstock'?'Sold out': null);
                        const card = document.createElement('article'); card.className='card';
                        card.innerHTML = `
                          <a class="media" href="${p.permalink}" aria-label="Open ${escapeHtml(p.name)}">
                            ${img?`<img src="${img}" alt="${escapeHtml(alt)}">`:''}
                            ${badge?`<span class="badge">${badge}</span>`:''}
                          </a>
                          <div class="body">
                            <div class="title">${escapeHtml(p.name)}</div>
                            <div class="meta">${escapeHtml(metaLine(p))}</div>
                            <div class="price">${p.price_html||''}</div>
                            <a class="cta" href="${p.permalink}">View & Register</a>
                          </div>`;
                        return card;
                    }
                    function metaLine(p){ const attrs = (p.attributes||[]); const get = (slug)=>{ const a = attrs.find(x=> x.slug===slug || x.name?.toLowerCase()===slug.replace('pa_','').replaceAll('-',' ')); return a && a.terms && a.terms[0] ? a.terms[0].name : '' }; const date = get('pa_date_range') || get('date range'); const time = get('pa_time_range') || get('time range'); const ages = get('pa_ages') || get('ages'); const venue= get('pa_venue_name') || get('venue name'); return [date,time,ages,venue].filter(Boolean).join(' • '); }

                    function escapeHtml(s){ return String(s||'').replace(/[&<>"']/g, m=> ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;','\'':'&#39;'}[m])); }

                    function openZipModal(){ ui.zipModal.classList.add('on'); ui.zipModal.setAttribute('aria-hidden','false'); }
                    function closeZipModal(){ ui.zipModal.classList.remove('on'); ui.zipModal.setAttribute('aria-hidden','true'); }
                    function saveZipFromModal(){ const z = (ui.zipModalInput.value||'').trim(); const m = ui.zipModalRadius.value || 'near'; if(!/^\d{5}$/.test(z)){ alert('Enter a 5‑digit ZIP'); return; } state.activeZip = z; ui.zipInput.value = z; ui.radius.value = m; localStorage.setItem('ptp_zip', z); localStorage.setItem('ptp_zip_mode', m); applyZipToFilters(z, m); updateURL(); loadProducts({reset:true}); closeZipModal(); }
                })();
            </script>
        </section>
        <!-- /PTP — Revolve‑Style Shop + ZIP Prompt + State Tabs -->
        <?php
        return ob_get_clean();
    }
    
    private function get_market_options() {
        return [
            'main-line' => 'Main Line, PA',
            'west-chester' => 'West Chester, PA',
            'doylestown' => 'Doylestown, PA',
            'media' => 'Media, PA',
            'newtown-square' => 'Newtown Square, PA',
            'princeton' => 'Princeton, NJ',
            'short-hills' => 'Short Hills, NJ',
            'ridgewood' => 'Ridgewood, NJ',
            'summit' => 'Summit, NJ',
            'chatham' => 'Chatham, NJ',
            'montclair' => 'Montclair, NJ',
            'hockessin' => 'Hockessin, DE',
            'wilmington' => 'Wilmington, DE',
            'greenville' => 'Greenville, DE',
            'scarsdale' => 'Scarsdale, NY',
            'rye' => 'Rye, NY',
            'garden-city' => 'Garden City, NY',
            'white-plains' => 'White Plains, NY',
            'manhasset' => 'Manhasset, NY',
            'port-washington' => 'Port Washington, NY'
        ];
    }
    
    private function get_focus_options() {
        return [
            'girls' => 'Girls',
            'elite' => 'Elite',
            'goalkeeper' => 'Goalkeeper',
            'pro-guest' => 'Pro Guest',
            'one-day' => 'One‑Day',
            'indoor' => 'Indoor',
            'outdoor' => 'Outdoor'
        ];
    }
    
    private function render_chips($zip, $state, $seasons, $markets, $focus) {
        $chips = [];
        
        if ($zip) {
            $chips[] = '<span class="chip">ZIP ' . esc_html($zip) . '</span>';
        }
        
        if ($state && $state !== 'ALL') {
            $chips[] = '<span class="chip">State ' . esc_html($state) . '</span>';
        }
        
        foreach ($seasons as $season) {
            $label = $season === 'winter-clinics' ? 'Winter Clinics' : 'Summer Camps';
            $chips[] = '<span class="chip">' . esc_html($label) . '</span>';
        }
        
        $market_options = $this->get_market_options();
        foreach ($markets as $market) {
            if (isset($market_options[$market])) {
                $chips[] = '<span class="chip">' . esc_html($market_options[$market]) . '</span>';
            }
        }
        
        $focus_options = $this->get_focus_options();
        foreach ($focus as $focus_item) {
            if (isset($focus_options[$focus_item])) {
                $chips[] = '<span class="chip">' . esc_html($focus_options[$focus_item]) . '</span>';
            }
        }
        
        echo implode('', $chips);
    }
    
    private function render_products($zip, $radius, $seasons, $markets, $focus, $state, $sort) {
        $products = $this->get_products($zip, $radius, $seasons, $markets, $focus, $state, $sort, 1, 12);
        
        if (empty($products)) {
            echo '<div class="no-products">No camps found matching your criteria.</div>';
            return;
        }
        
        foreach ($products as $product) {
            $this->render_product_card($product);
        }
    }
    
    private function render_product_card($product) {
        $img = '';
        $alt = $product['name'];
        if (!empty($product['images']) && !empty($product['images'][0])) {
            $img = $product['images'][0]['src'];
            $alt = $product['images'][0]['alt'] ?: $product['name'];
        }
        
        $stock = $product['stock_status'] ?? 'instock';
        $low_stock = $product['low_stock_remaining'] ?? null;
        $badge = '';
        if ($low_stock !== null && $low_stock <= 5) {
            $badge = '<span class="badge">Almost full</span>';
        } elseif ($stock === 'outofstock') {
            $badge = '<span class="badge">Sold out</span>';
        }
        
        $meta = $this->get_product_meta($product);
        ?>
        <article class="card">
            <a class="media" href="<?php echo esc_url($product['permalink']); ?>" aria-label="Open <?php echo esc_attr($product['name']); ?>">
                <?php if ($img): ?>
                    <img src="<?php echo esc_url($img); ?>" alt="<?php echo esc_attr($alt); ?>">
                <?php endif; ?>
                <?php echo $badge; ?>
            </a>
            <div class="body">
                <div class="title"><?php echo esc_html($product['name']); ?></div>
                <div class="meta"><?php echo esc_html($meta); ?></div>
                <div class="price"><?php echo $product['price_html'] ?? ''; ?></div>
                <a class="cta" href="<?php echo esc_url($product['permalink']); ?>">View & Register</a>
            </div>
        </article>
        <?php
    }
    
    private function get_product_meta($product) {
        $attrs = $product['attributes'] ?? [];
        $meta_parts = [];
        
        $get_attr = function($slug) use ($attrs) {
            foreach ($attrs as $attr) {
                if (($attr['slug'] === $slug || 
                     strtolower($attr['name'] ?? '') === str_replace(['pa_', '-'], ['', ' '], $slug)) && 
                    !empty($attr['terms'])) {
                    return $attr['terms'][0]['name'];
                }
            }
            return '';
        };
        
        $date = $get_attr('pa_date_range') ?: $get_attr('date range');
        $time = $get_attr('pa_time_range') ?: $get_attr('time range');
        $ages = $get_attr('pa_ages') ?: $get_attr('ages');
        $venue = $get_attr('pa_venue_name') ?: $get_attr('venue name');
        
        return implode(' • ', array_filter([$date, $time, $ages, $venue]));
    }
    
    private function get_products($zip, $radius, $seasons, $markets, $focus, $state, $sort, $page = 1, $per_page = 12) {
        // This would integrate with WooCommerce API
        // For now, return empty array - implement based on your WooCommerce setup
        return [];
    }
    
    // AJAX handlers
    public function ajax_load_products() {
        check_ajax_referer('ptp_nonce', 'nonce');
        
        $categories = array_filter(explode(',', sanitize_text_field($_POST['categories'] ?? '')));
        $tag_ids = array_filter(explode(',', sanitize_text_field($_POST['tagIds'] ?? '')));
        $page = max(1, intval($_POST['page'] ?? 1));
        $per_page = max(1, intval($_POST['perPage'] ?? 12));
        $sort = json_decode(sanitize_text_field($_POST['sort'] ?? '{}'), true);
        $zip = sanitize_text_field($_POST['zip'] ?? '');
        $radius = sanitize_text_field($_POST['radius'] ?? 'near');
        $state = sanitize_text_field($_POST['state'] ?? 'ALL');
        
        $products = $this->get_products_via_api($categories, $tag_ids, $page, $per_page, $sort, $zip, $radius, $state);
        
        wp_send_json_success([
            'products' => $products,
            'has_more' => count($products) === $per_page
        ]);
    }
    
    public function ajax_get_categories() {
        check_ajax_referer('ptp_nonce', 'nonce');
        
        $categories = $this->get_categories_via_api();
        wp_send_json_success($categories);
    }
    
    public function ajax_get_tags() {
        check_ajax_referer('ptp_nonce', 'nonce');
        
        $slugs = array_filter(explode(',', sanitize_text_field($_GET['slugs'] ?? '')));
        $tags = $this->get_tags_via_api($slugs);
        wp_send_json_success($tags);
    }
    
    private function get_products_via_api($categories, $tag_ids, $page, $per_page, $sort, $zip, $radius, $state) {
        $url = $this->api_base . '/products';
        $params = [
            'per_page' => $per_page,
            'page' => $page,
            'orderby' => $sort['orderby'] ?? 'menu_order',
            'order' => $sort['order'] ?? 'asc',
            'catalog_visibility' => 'visible'
        ];
        
        if (!empty($categories)) {
            $params['category'] = implode(',', $categories);
        }
        
        if (!empty($tag_ids)) {
            $params['tag'] = implode(',', $tag_ids);
        }
        
        $url .= '?' . http_build_query($params);
        
        $response = wp_remote_get($url);
        if (is_wp_error($response)) {
            return [];
        }
        
        $body = wp_remote_retrieve_body($response);
        return json_decode($body, true) ?: [];
    }
    
    private function get_categories_via_api() {
        $url = $this->api_base . '/products/categories?per_page=100';
        
        $response = wp_remote_get($url);
        if (is_wp_error($response)) {
            return [];
        }
        
        $body = wp_remote_retrieve_body($response);
        $categories = json_decode($body, true) ?: [];
        
        // Build category mapping
        $by_parent = [];
        foreach ($categories as $cat) {
            $by_parent[$cat['parent']][] = $cat;
        }
        
        $gather_descendants = function($parent_id) use ($by_parent, &$gather_descendants) {
            $out = [$parent_id];
            $stack = [$parent_id];
            while (!empty($stack)) {
                $id = array_pop($stack);
                $kids = $by_parent[$id] ?? [];
                foreach ($kids as $k) {
                    if (!in_array($k['id'], $out)) {
                        $out[] = $k['id'];
                        $stack[] = $k['id'];
                    }
                }
            }
            return $out;
        };
        
        $result = [];
        foreach ($this->category_slugs as $slug) {
            $parent = array_filter($categories, function($c) use ($slug) {
                return $c['slug'] === $slug;
            });
            if (!empty($parent)) {
                $parent = reset($parent);
                $result[$slug] = $gather_descendants($parent['id']);
            } else {
                $result[$slug] = [];
            }
        }
        
        return $result;
    }
    
    private function get_tags_via_api($slugs) {
        if (empty($slugs)) {
            return [];
        }
        
        $url = $this->api_base . '/products/tags?per_page=100&slug=' . implode(',', $slugs);
        
        $response = wp_remote_get($url);
        if (is_wp_error($response)) {
            return [];
        }
        
        $body = wp_remote_retrieve_body($response);
        return json_decode($body, true) ?: [];
    }
}

// Initialize the class
$ptp_shop_listing = new PTP_Shop_Listing();

// Usage: echo $ptp_shop_listing->render();
?>