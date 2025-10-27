<?php
/**
 * PTP Shop Listing - Usage Example
 * 
 * This file shows how to use the PTP Shop Listing class in your WordPress theme or plugin.
 */

// Example 1: Basic usage in a WordPress page template
function ptp_shop_page_template() {
    // Include the main class file
    require_once 'ptp-shop-listing.php';
    
    // Create instance and render
    $ptp_shop = new PTP_Shop_Listing();
    echo $ptp_shop->render();
}

// Example 2: Using as a shortcode
function ptp_shop_shortcode($atts) {
    $atts = shortcode_atts([
        'zip' => '',
        'state' => 'ALL',
        'season' => 'winter-clinics,summer',
        'market' => '',
        'focus' => ''
    ], $atts);
    
    // Set URL parameters based on shortcode attributes
    $_GET['zip'] = $atts['zip'];
    $_GET['state'] = $atts['state'];
    $_GET['season'] = $atts['season'];
    $_GET['market'] = $atts['market'];
    $_GET['focus'] = $atts['focus'];
    
    require_once 'ptp-shop-listing.php';
    $ptp_shop = new PTP_Shop_Listing();
    return $ptp_shop->render();
}
add_shortcode('ptp_shop', 'ptp_shop_shortcode');

// Example 3: Using in a custom page template
function custom_ptp_page() {
    ?>
    <!DOCTYPE html>
    <html <?php language_attributes(); ?>>
    <head>
        <meta charset="<?php bloginfo('charset'); ?>">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>PTP Soccer Camps - Find a Camp</title>
        <?php wp_head(); ?>
    </head>
    <body <?php body_class(); ?>>
        <div class="site">
            <header class="site-header">
                <h1>PTP Soccer Camps</h1>
            </header>
            
            <main class="site-main">
                <?php
                require_once 'ptp-shop-listing.php';
                $ptp_shop = new PTP_Shop_Listing();
                echo $ptp_shop->render();
                ?>
            </main>
            
            <footer class="site-footer">
                <p>&copy; <?php echo date('Y'); ?> PTP Soccer Camps</p>
            </footer>
        </div>
        <?php wp_footer(); ?>
    </body>
    </html>
    <?php
}

// Example 4: Customizing the configuration
class Custom_PTP_Shop_Listing extends PTP_Shop_Listing {
    
    public function __construct() {
        parent::__construct();
        
        // Add custom market tags
        $this->market_tags = array_merge($this->market_tags, [
            'boston', 'washington-dc', 'atlanta'
        ]);
        
        // Add custom ZIP mappings
        $this->zip_to_market['02101'] = ['boston'];
        $this->zip_to_market['20001'] = ['washington-dc'];
        $this->zip_to_market['30301'] = ['atlanta'];
        
        // Add custom state mappings
        $this->state_to_markets['MA'] = ['boston'];
        $this->state_to_markets['DC'] = ['washington-dc'];
        $this->state_to_markets['GA'] = ['atlanta'];
    }
    
    private function get_market_options() {
        $options = parent::get_market_options();
        $options['boston'] = 'Boston, MA';
        $options['washington-dc'] = 'Washington, DC';
        $options['atlanta'] = 'Atlanta, GA';
        return $options;
    }
}

// Example 5: Integration with WooCommerce hooks
function ptp_woocommerce_integration() {
    // Add custom product meta fields
    add_action('woocommerce_product_options_general_product_data', 'ptp_add_custom_fields');
    add_action('woocommerce_process_product_meta', 'ptp_save_custom_fields');
    
    // Customize product queries
    add_action('woocommerce_product_query', 'ptp_modify_product_query');
}

function ptp_add_custom_fields() {
    global $post;
    
    echo '<div class="options_group">';
    
    woocommerce_wp_text_input([
        'id' => 'pa_date_range',
        'label' => 'Date Range',
        'placeholder' => 'e.g., June 15-19, 2024',
        'desc_tip' => true,
        'description' => 'Enter the camp date range'
    ]);
    
    woocommerce_wp_text_input([
        'id' => 'pa_time_range',
        'label' => 'Time Range',
        'placeholder' => 'e.g., 9:00 AM - 3:00 PM',
        'desc_tip' => true,
        'description' => 'Enter the camp time range'
    ]);
    
    woocommerce_wp_text_input([
        'id' => 'pa_ages',
        'label' => 'Ages',
        'placeholder' => 'e.g., 8-12 years',
        'desc_tip' => true,
        'description' => 'Enter the age range for this camp'
    ]);
    
    woocommerce_wp_text_input([
        'id' => 'pa_venue_name',
        'label' => 'Venue Name',
        'placeholder' => 'e.g., Mill Road Park',
        'desc_tip' => true,
        'description' => 'Enter the venue name'
    ]);
    
    echo '</div>';
}

function ptp_save_custom_fields($post_id) {
    $fields = ['pa_date_range', 'pa_time_range', 'pa_ages', 'pa_venue_name'];
    
    foreach ($fields as $field) {
        $value = $_POST[$field] ?? '';
        update_post_meta($post_id, $field, sanitize_text_field($value));
    }
}

function ptp_modify_product_query($q) {
    // Add custom query modifications if needed
    // This is where you could add custom filtering logic
}

// Example 6: Styling customization
function ptp_custom_styles() {
    ?>
    <style>
        /* Override default PTP styles */
        #ptpRevolveShopV2 {
            --y: #FF6B35; /* Custom yellow */
            --ink: #2C3E50; /* Custom dark blue */
            --muted: #7F8C8D; /* Custom muted color */
        }
        
        /* Custom card styling */
        #ptpRevolveShopV2 .card {
            border-radius: 16px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        
        /* Custom button styling */
        #ptpRevolveShopV2 .btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
        }
        
        /* Custom state tab styling */
        #ptpRevolveShopV2 .stab[aria-pressed="true"] {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
    </style>
    <?php
}
add_action('wp_head', 'ptp_custom_styles');

// Example 7: Adding custom JavaScript functionality
function ptp_custom_scripts() {
    ?>
    <script>
    jQuery(document).ready(function($) {
        // Add custom analytics tracking
        $('#ptpRevolveShopV2').on('click', '.card a', function() {
            // Track product clicks
            if (typeof gtag !== 'undefined') {
                gtag('event', 'product_click', {
                    'event_category': 'PTP Shop',
                    'event_label': $(this).closest('.card').find('.title').text()
                });
            }
        });
        
        // Add custom ZIP validation
        $('#zipInput, #zipModalInput').on('input', function() {
            const zip = $(this).val();
            if (zip.length === 5 && /^\d{5}$/.test(zip)) {
                // Auto-search when valid ZIP is entered
                setTimeout(() => {
                    if ($(this).val() === zip) {
                        $('#zipSearch').click();
                    }
                }, 1000);
            }
        });
        
        // Add custom loading states
        $(document).on('ptp:loading:start', function() {
            $('#ptpRevolveShopV2 .grid').addClass('loading');
        });
        
        $(document).on('ptp:loading:end', function() {
            $('#ptpRevolveShopV2 .grid').removeClass('loading');
        });
    });
    </script>
    <?php
}
add_action('wp_footer', 'ptp_custom_scripts');

// Example 8: Database integration for caching
function ptp_cache_products($zip, $filters) {
    $cache_key = 'ptp_products_' . md5($zip . serialize($filters));
    $cached = get_transient($cache_key);
    
    if ($cached !== false) {
        return $cached;
    }
    
    // Fetch products from API
    $products = ptp_fetch_products_from_api($zip, $filters);
    
    // Cache for 1 hour
    set_transient($cache_key, $products, HOUR_IN_SECONDS);
    
    return $products;
}

function ptp_fetch_products_from_api($zip, $filters) {
    // Implementation would go here
    return [];
}

// Example 9: Error handling and fallbacks
function ptp_safe_render() {
    try {
        require_once 'ptp-shop-listing.php';
        $ptp_shop = new PTP_Shop_Listing();
        return $ptp_shop->render();
    } catch (Exception $e) {
        error_log('PTP Shop Listing Error: ' . $e->getMessage());
        return '<div class="ptp-error">Sorry, there was an error loading the camp listings. Please try again later.</div>';
    }
}

// Example 10: Mobile optimization
function ptp_mobile_optimizations() {
    ?>
    <script>
    // Detect mobile and adjust behavior
    if (window.innerWidth < 768) {
        // Auto-open ZIP modal on mobile
        setTimeout(() => {
            if (!localStorage.getItem('ptp_zip')) {
                document.querySelector('#zipAsk').classList.add('on');
            }
        }, 2000);
    }
    
    // Optimize touch interactions
    document.addEventListener('touchstart', function() {}, {passive: true});
    </script>
    <?php
}
add_action('wp_footer', 'ptp_mobile_optimizations');
?>