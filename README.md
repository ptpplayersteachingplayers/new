# PTP Soccer Camps Shop Listing - Complete PHP Implementation

A comprehensive PHP implementation of a WooCommerce-integrated shop listing for PTP Soccer Camps, featuring ZIP code-based filtering, state tabs, and mobile-responsive design.

## Features

- **WooCommerce Store API Integration**: Seamlessly integrates with WooCommerce's REST API
- **ZIP Code to Market Mapping**: Automatically filters camps based on ZIP code proximity
- **State-Based Filtering**: Quick filtering by state (PA, NJ, DE, MD, NY)
- **Advanced Search & Filtering**: Filter by season, market, focus, and more
- **Mobile-Responsive Design**: Optimized for all device sizes
- **AJAX Loading**: Dynamic product loading without page refreshes
- **Accessibility**: ARIA labels and keyboard navigation support
- **Customizable**: Easy to extend and modify

## Installation

1. **Upload Files**: Place `ptp-shop-listing.php` in your WordPress theme directory or as a plugin
2. **Include in Theme**: Add the following to your theme's `functions.php`:

```php
require_once get_template_directory() . '/ptp-shop-listing.php';
```

3. **Enqueue Scripts**: The class automatically handles script enqueuing

## Basic Usage

### Simple Implementation

```php
// In your page template or shortcode
$ptp_shop = new PTP_Shop_Listing();
echo $ptp_shop->render();
```

### Shortcode Usage

```php
// Add to functions.php
function ptp_shop_shortcode($atts) {
    $atts = shortcode_atts([
        'zip' => '',
        'state' => 'ALL',
        'season' => 'winter-clinics,summer',
        'market' => '',
        'focus' => ''
    ], $atts);
    
    // Set URL parameters
    $_GET = array_merge($_GET, $atts);
    
    $ptp_shop = new PTP_Shop_Listing();
    return $ptp_shop->render();
}
add_shortcode('ptp_shop', 'ptp_shop_shortcode');
```

Then use in content: `[ptp_shop zip="19087" state="PA"]`

## Configuration

### ZIP Code Mapping

The system includes pre-configured ZIP code to market mappings:

```php
private $zip_to_market = [
    // PA — Main Line
    '19003' => ['main-line'], '19010' => ['main-line'], '19041' => ['main-line'],
    '19087' => ['main-line'], '19333' => ['main-line'], '19085' => ['main-line'],
    // Add more mappings as needed
];
```

### State to Market Mapping

```php
private $state_to_markets = [
    'ALL' => [],
    'PA' => ['main-line', 'media', 'west-chester', 'doylestown', 'newtown-square'],
    'NJ' => ['princeton', 'short-hills', 'ridgewood', 'summit', 'chatham', 'montclair'],
    'DE' => ['hockessin', 'wilmington', 'greenville'],
    'MD' => [],
    'NY' => ['scarsdale', 'rye', 'garden-city', 'white-plains', 'manhasset', 'port-washington']
];
```

## Customization

### Extending the Class

```php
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
    }
    
    private function get_market_options() {
        $options = parent::get_market_options();
        $options['boston'] = 'Boston, MA';
        $options['washington-dc'] = 'Washington, DC';
        return $options;
    }
}
```

### Custom Styling

Override CSS variables for easy theming:

```css
#ptpRevolveShopV2 {
    --y: #FF6B35; /* Custom yellow */
    --ink: #2C3E50; /* Custom dark blue */
    --muted: #7F8C8D; /* Custom muted color */
    --bg: #fff; /* Background */
    --b: #e5e7eb; /* Border color */
    --r: 14px; /* Border radius */
    --shadow: 0 8px 24px rgba(0,0,0,.06); /* Box shadow */
}
```

## WooCommerce Integration

### Required Product Meta Fields

The system expects these custom product meta fields:

- `pa_date_range`: Camp date range (e.g., "June 15-19, 2024")
- `pa_time_range`: Camp time range (e.g., "9:00 AM - 3:00 PM")
- `pa_ages`: Age range (e.g., "8-12 years")
- `pa_venue_name`: Venue name (e.g., "Mill Road Park")

### Adding Custom Fields

```php
// Add to functions.php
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
    
    // Add more fields...
    
    echo '</div>';
}
add_action('woocommerce_product_options_general_product_data', 'ptp_add_custom_fields');
```

## API Endpoints

The system provides several AJAX endpoints:

- `ptp_load_products`: Load products with filtering
- `ptp_get_categories`: Get category mappings
- `ptp_get_tags`: Get tag mappings

### AJAX Parameters

**Load Products:**
- `categories`: Comma-separated category IDs
- `tagIds`: Comma-separated tag IDs
- `page`: Page number
- `perPage`: Items per page
- `sort`: JSON-encoded sort object
- `zip`: ZIP code
- `radius`: Search radius (direct/near)
- `state`: State filter

## URL Parameters

The system supports these URL parameters:

- `zip`: ZIP code for location-based filtering
- `radius`: Search radius (direct/near)
- `season`: Comma-separated seasons (winter-clinics,summer)
- `market`: Comma-separated markets
- `focus`: Comma-separated focus areas
- `state`: State filter (ALL, PA, NJ, DE, MD, NY)
- `sort`: Sort order (menu_order, date-desc, price-asc, price-desc, title-asc)

Example: `?zip=19087&radius=near&season=summer&market=princeton&focus=girls&state=NJ&sort=price-asc`

## Mobile Features

- **Responsive Grid**: Adapts from 1 column (mobile) to 3 columns (desktop)
- **Mobile Filter Drawer**: Slide-out filter panel on mobile devices
- **Touch Optimizations**: Optimized for touch interactions
- **ZIP Modal**: Prompts for ZIP code on first visit

## Accessibility

- **ARIA Labels**: Proper labeling for screen readers
- **Keyboard Navigation**: Full keyboard support
- **Focus Management**: Proper focus handling
- **Live Regions**: Dynamic content updates announced to screen readers

## Performance

- **AJAX Loading**: Products load dynamically without page refreshes
- **Caching**: Built-in transient caching for API responses
- **Lazy Loading**: Skeleton loading states
- **Optimized Queries**: Efficient WooCommerce API usage

## Browser Support

- Chrome 60+
- Firefox 55+
- Safari 12+
- Edge 79+
- Mobile browsers (iOS Safari, Chrome Mobile)

## Troubleshooting

### Common Issues

1. **Products Not Loading**: Check WooCommerce Store API is enabled
2. **ZIP Filtering Not Working**: Verify ZIP mappings are correct
3. **Mobile Issues**: Ensure viewport meta tag is present
4. **AJAX Errors**: Check nonce verification and user permissions

### Debug Mode

Enable WordPress debug mode to see detailed error messages:

```php
define('WP_DEBUG', true);
define('WP_DEBUG_LOG', true);
```

## Changelog

### Version 1.0.0
- Initial release
- WooCommerce Store API integration
- ZIP code to market mapping
- State-based filtering
- Mobile-responsive design
- AJAX product loading
- Accessibility features

## License

This code is provided as-is for educational and development purposes. Please ensure compliance with your WordPress and WooCommerce licenses.

## Support

For issues and questions:
1. Check the troubleshooting section
2. Review the WooCommerce Store API documentation
3. Verify WordPress and WooCommerce compatibility
4. Test with default theme to isolate conflicts

## Contributing

To contribute improvements:
1. Test thoroughly across different devices
2. Maintain accessibility standards
3. Follow WordPress coding standards
4. Update documentation as needed