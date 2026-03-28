# SPW Converter

A WordPress plugin to scan your database for legacy InmoTech shortcodes and convert them to modern HTML5 data-attribute format with configurable mappings and optional AI-assisted suggestions.

## Features

- **Database Scanner** - Scans posts, pages, widgets, and options for legacy shortcodes
- **Visual Workflow** - Step-by-step guided process from scan to conversion
- **Configurable Mappings** - Map each shortcode to a target HTML template class
- **Parameter Conversion** - Automatically converts shortcode parameters to data attributes
- **Live Preview** - See exactly what will change before applying
- **Batch Processing** - Handles large databases efficiently
- **Automatic Backups** - Creates backups before any conversion for easy rollback
- **Rollback Support** - One-click restore of any conversion job
- **AI Integration** (Optional) - Get intelligent mapping suggestions via OpenRouter API

## Conversion Example

### Listing Shortcode (with parameters)
```
[2020puertobanus filter="type=2,3,4 location=72 features=163 perpage=12 listing_type=resale ownfirst=1 order=list_price_asc"]

↓ Converts to ↓

<div class="rs-listing-template-01"
     data-rs-location="72"
     data-rs-property-type="2,3,4"
     data-rs-features="163"
     data-rs-limit="12"
     data-rs-own-first="true"
     data-rs-listing-type="resale"
     data-rs-sort="list_price"></div>
```

### Search Shortcode (simple replacement)
```
[horizontal_search]

↓ Converts to ↓

<div class="rs-search-template-01"></div>
```

## Supported Shortcodes

### Listing Shortcodes (27 styles)
`2020manilva`, `2020ibiza`, `2020estepona`, `2020sotogrande`, `2020elviria`, `2020madrid`, `2020marbella`, `2020extra`, `2020costablanca`, `2020puertobanus`, `2020homepro`, `2020cordoba`, `2020inmolink`, `2020quintestate`, `2020alicante`, `2020malaga`, `2020almeria`, `2020agentpro`, `2020cdsproperty`, `2020valencia`, `2020barcelona`, `footer_prop`, `ft_prop_style1`, `ft_prop_style2`, `ft_prop_style3`, `property_slider_style01`, `property_slider_style02`, `property_slider_style03`

### Search Shortcodes (11 styles)
`horizontal_search`, `inmotech_search`, `tab_search`, `one_line_search`, `valencia_search`, `agentpro_search`, `inmolink_search`, `homepro_search`, `vertical_search`, `vertical_expand_search`, `kyero_search`

## Target Templates

### Listing Templates (13 options)
| Template | Description |
|----------|-------------|
| `rs-listing-template-01` | Location-first cards |
| `rs-listing-template-02` | Price on image overlay |
| `rs-listing-template-03` | Tag + icon specs |
| `rs-listing-template-04` | Airbnb style |
| `rs-listing-template-05` | Hover overlay |
| `rs-listing-template-06` | Gradient overlay |
| `rs-listing-template-07` | Dark overlay badges |
| `rs-listing-template-08` | Minimal card |
| `rs-listing-template-09` | Modern with accent |
| `rs-listing-template-10` | Compact list-style |
| `rs-listing-template-11` | Full-featured + tags |
| `rs-listing-template-12` | Magazine layout |
| `rs-listing-template-13` | Additional style |

### Search Templates (6 options)
| Template | Description |
|----------|-------------|
| `rs-search-template-01` | Compact 2-row horizontal |
| `rs-search-template-02` | Single-row search bar |
| `rs-search-template-03` | Tab-based with listing type tabs |
| `rs-search-template-04` | Dark horizontal bar |
| `rs-search-template-05` | Vertical card/sidebar |
| `rs-search-template-06` | Minimal single row |

## Parameter Mapping

| Old Parameter | New Data Attribute | Transform |
|---------------|-------------------|-----------|
| `ref_no` | `data-rs-ref` | Direct |
| `ownfirst` | `data-rs-own-first` | 1→"true" |
| `shortlist` | `data-rs-standalone` | 1→present |
| `location` | `data-rs-location` | Direct |
| `type` | `data-rs-property-type` | Direct |
| `features` | `data-rs-features` | Direct |
| `list_price_min` | `data-rs-price-min` | Direct |
| `list_price_max` | `data-rs-price-max` | Direct |
| `order` | `data-rs-sort` | Direct |
| `listing_type` | `data-rs-listing-type` | Direct |
| `perpage` | `data-rs-limit` | Direct |
| `tag` | `data-rs-tag` | Direct |

## Installation

1. Download the plugin zip file
2. Go to WordPress Admin → Plugins → Add New → Upload Plugin
3. Upload the zip file and click "Install Now"
4. Activate the plugin

Or manually:
1. Extract the plugin folder to `/wp-content/plugins/spw-converter/`
2. Activate through the WordPress Plugins menu

## Usage

### Step 1: Scan Database
1. Go to **SPW Converter → Scanner**
2. Select what to scan (Posts, Post Meta, Options)
3. Click **Run Scan**
4. Review the detected shortcodes

### Step 2: Configure Mappings
1. Go to **SPW Converter → Mappings**
2. For each detected shortcode, select a target template from the dropdown
3. Click **Save Mappings**

### Step 3: Preview & Convert
1. Go to **SPW Converter → Preview**
2. Review the before/after comparison for each shortcode
3. Select the items you want to convert
4. Click **Convert Selected**

### Step 4: Verify & Rollback (if needed)
1. Check your site to verify the conversions look correct
2. If needed, go to **SPW Converter → History**
3. Click **Rollback** on any job to restore original content

## AI Integration (Optional)

The plugin can use AI to suggest template mappings automatically:

1. Go to **SPW Converter → Settings**
2. Enable **AI Suggestions**
3. Enter your [OpenRouter API key](https://openrouter.ai/keys)
4. Select your preferred AI model
5. Save settings

AI will then suggest mappings based on shortcode names and patterns.

## Requirements

- WordPress 5.8 or higher
- PHP 7.4 or higher
- MySQL 5.6 or higher

## File Structure

```
spw-converter/
├── spw-converter.php           # Main plugin file
├── uninstall.php               # Clean uninstall handler
├── includes/
│   ├── class-spw-converter.php # Main orchestrator
│   ├── class-spw-activator.php # Activation handler
│   ├── class-spw-deactivator.php
│   ├── Admin/
│   │   ├── class-spw-admin.php
│   │   ├── class-spw-admin-menu.php
│   │   └── class-spw-admin-ajax.php
│   ├── Database/
│   │   ├── class-spw-database-scanner.php
│   │   ├── class-spw-backup-manager.php
│   │   └── class-spw-migration-repo.php
│   ├── Parser/
│   │   ├── class-spw-shortcode-parser.php
│   │   └── class-spw-parameter-extractor.php
│   ├── Converter/
│   │   ├── class-spw-conversion-engine.php
│   │   ├── class-spw-output-generator.php
│   │   └── class-spw-batch-processor.php
│   ├── Mapping/
│   │   ├── class-spw-mapping-config.php
│   │   └── class-spw-mapping-exporter.php
│   ├── AI/
│   │   ├── class-spw-ai-client.php
│   │   └── class-spw-ai-suggestion-engine.php
│   └── Utils/
│       ├── class-spw-logger.php
│       ├── class-spw-security.php
│       └── class-spw-multisite.php
├── assets/
│   ├── css/spw-admin.css
│   └── js/
│       ├── spw-admin.js
│       ├── spw-scanner.js
│       └── spw-preview.js
└── templates/admin/
    ├── dashboard.php
    ├── scanner.php
    ├── preview.php
    ├── mappings.php
    ├── history.php
    └── settings.php
```

## Database Tables

The plugin creates these custom tables:

- `{prefix}spw_shortcode_mappings` - Shortcode to template mappings
- `{prefix}spw_parameter_mappings` - Parameter transformation rules
- `{prefix}spw_conversion_history` - Conversion job history for rollback
- `{prefix}spw_backups` - Backup metadata
- `{prefix}spw_ai_suggestions` - AI suggestion log

## Security

- All AJAX endpoints verify nonces
- Capability checks (`manage_options`) on all operations
- SQL queries use prepared statements
- API keys are encrypted at rest
- Input sanitization on all user data

## Changelog

### 1.2.4
- Fixed WordPress admin table (widefat) header styling
- Improved CSS consistency across all admin pages

### 1.2.3
- Fixed card h2 title styling with proper font-size and icon alignment

### 1.2.2
- Fixed dashboard step indicator logic when conversions exist
- Fixed "Shortcodes Found" stat showing "--" after conversion
- Added "All converted" state display

### 1.2.1
- Fixed settings not saving (AI enabled, API key, model)
- Fixed field name mismatches in settings handler

### 1.2.0
- Fixed conversion error handling and response parsing
- Added auto-redirect to History after successful conversion
- Clear scan cache after conversion to prevent stale data
- Enhanced error messages for already-converted items

### 1.1.0
- Complete UI/UX overhaul with modern design
- Added step-by-step workflow navigation
- Added "Next Step" CTAs on each page
- Made AI integration optional
- Enhanced preview page with selection and bottom action bar

### 1.0.0
- Initial release
- Database scanner for posts, postmeta, and options
- Shortcode parser with parameter extraction
- Configurable shortcode-to-template mappings
- Batch conversion with WP Cron
- Automatic backup and rollback
- OpenRouter AI integration

## License

GPL-2.0+ - See [LICENSE](http://www.gnu.org/licenses/gpl-2.0.txt)

## Credits

Developed for converting legacy InmoTech real estate shortcodes to modern HTML5 format.
