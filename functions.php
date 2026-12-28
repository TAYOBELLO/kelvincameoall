<?php
/**
 * Kelvin Cameo Organization (RC: 1513032)
 * Theme Functions & Definitions
 *
 * @package Kelvin_Cameo
 * @version 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly
}

/**
 * Sets up theme defaults and registers support for various WordPress features.
 */
function kelvin_cameo_setup() {
    // Add default posts and comments RSS feed links to head.
    add_theme_support( 'automatic-feed-links' );

    // Let WordPress manage the document title.
    add_theme_support( 'title-tag' );

    // Enable support for Post Thumbnails on posts and pages.
    add_theme_support( 'post-thumbnails' );

    // Switch default core markup for search form, comment form, etc. to valid HTML5.
    add_theme_support(
        'html5',
        array(
            'search-form',
            'comment-form',
            'comment-list',
            'gallery',
            'caption',
            'style',
            'script',
        )
    );

    // Register navigation menus
    register_nav_menus(
        array(
            'primary' => __( 'Primary Header Menu', 'kelvin-cameo' ),
            'footer'  => __( 'Footer Sectors Menu', 'kelvin-cameo' ),
        )
    );
}
add_action( 'after_setup_theme', 'kelvin_cameo_setup' );

/**
 * Enqueue scripts and styles.
 */
function kelvin_cameo_scripts() {
    // Google Fonts
    wp_enqueue_style(
        'kelvin-cameo-fonts',
        'https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800;900&family=Playfair+Display:ital,wght@0,600;0,700;1,400&family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap',
        array(),
        null
    );

    // Master Conglomerate Stylesheet (Sky Blue Edition)
    $css_version = file_exists( get_template_directory() . '/css/styles.css' ) 
        ? filemtime( get_template_directory() . '/css/styles.css' ) 
        : '1.0.0';

    wp_enqueue_style(
        'kelvin-cameo-core-styles',
        get_template_directory_uri() . '/css/styles.css',
        array(),
        $css_version
    );

    // Root Theme Stylesheet
    wp_enqueue_style(
        'kelvin-cameo-theme-style',
        get_stylesheet_uri(),
        array( 'kelvin-cameo-core-styles' ),
        '1.0.0'
    );

    // Master Client-side JavaScript
    $js_version = file_exists( get_template_directory() . '/js/app.js' ) 
        ? filemtime( get_template_directory() . '/js/app.js' ) 
        : '1.0.0';

    wp_enqueue_script(
        'kelvin-cameo-app-js',
        get_template_directory_uri() . '/js/app.js',
        array(),
        $js_version,
        true
    );

    wp_localize_script(
        'kelvin-cameo-app-js',
        'kcData',
        array(
            'ajax_url'    => admin_url( 'admin-ajax.php' ),
            'nonce'       => wp_create_nonce( 'kc_booking_nonce' ),
            'home_url'    => home_url( '/' ),
            'energy_url'  => kc_url( 'energy' ),
            'estate_url'  => kc_url( 'real-estate' ),
            'agro_url'    => kc_url( 'agriculture' ),
            'resort_url'  => kc_url( 'hospitality' ),
            'about_url'   => kc_url( 'about' ),
            'contact_url' => kc_url( 'contact' ),
            'hotel_num'   => '+2348055558197',
        )
    );
}
add_action( 'wp_enqueue_scripts', 'kelvin_cameo_scripts' );

/**
 * Output JSON-LD Structured Data Schema for Search Engines (Rank Math & Yoast Friendly).
 */
function kelvin_cameo_seo_schema() {
    $site_url  = esc_url( home_url( '/' ) );
    $logo_url  = esc_url( get_template_directory_uri() . '/assets/logo.svg' );
    $phone_num = '+234 805 555 8197';
    $email_addr = 'kelvincameo73@gmail.com';

    // 1. Corporate Organization Schema (Every page)
    $org_schema = array(
        '@context'    => 'https://schema.org',
        '@type'       => 'Organization',
        '@id'         => $site_url . '#organization',
        'name'        => 'Kelvin Cameo Organization',
        'legalName'   => 'Kelvin Cameo Organization (RC: 1513032)',
        'url'         => $site_url,
        'logo'        => esc_url( get_template_directory_uri() . '/assets/logo-emblem.png' ),
        'email'       => $email_addr,
        'telephone'   => '+2348055558197',
        'description' => 'Diversified Nigerian corporate conglomerate operating in Petroleum Retail Stations, Real Estate Developments, Commercial Agriculture, and Premier Resort Hospitality.',
        'address'     => array(
            '@type'           => 'PostalAddress',
            'streetAddress'   => 'Opposite Suleiman Barau Technical College, Kwamba',
            'addressLocality' => 'Suleja',
            'postalCode'      => '910104',
            'addressRegion'   => 'Niger State',
            'addressCountry'  => 'NG',
        ),
        'sameAs'      => array(
            'https://instagram.com/kelvincameoresort_ng',
            'https://facebook.com/kelvincameoresort_ng',
            'https://www.tiktok.com/@kelvincameoresort_ng',
        ),
    );

    echo "\n<!-- Kelvin Cameo SEO Schema: Organization -->\n";
    echo '<script type="application/ld+json">' . wp_json_encode( $org_schema, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT ) . "</script>\n";

    // 2. WebSite & SiteNavigationElement Schema (Front Page for Google Sitelinks)
    if ( is_front_page() || is_home() ) {
        $website_schema = array(
            '@context'      => 'https://schema.org',
            '@type'         => 'WebSite',
            '@id'           => $site_url . '#website',
            'name'          => 'Kelvin Cameo Organization',
            'alternateName' => 'Kelvin Cameo',
            'url'           => $site_url,
            'hasPart'       => array(
                array(
                    '@type'       => 'WebPage',
                    '@id'         => esc_url( home_url( '/hospitality/' ) ),
                    'name'        => 'Resort Hotel & Suites',
                    'url'         => esc_url( home_url( '/hospitality/' ) ),
                    'description' => 'Luxury hotel lodging, suites from ₦25,000, 1,000-seat grand banquet hall, and pool.',
                ),
                array(
                    '@type'       => 'WebPage',
                    '@id'         => esc_url( home_url( '/energy/' ) ),
                    'name'        => 'Energy & Filling Stations',
                    'url'         => esc_url( home_url( '/energy/' ) ),
                    'description' => 'Certified digital fuel dispensing (10L = 10L), 50-tonne LPG cooking gas skids, and solar microgrids.',
                ),
                array(
                    '@type'       => 'WebPage',
                    '@id'         => esc_url( home_url( '/real-estate/' ) ),
                    'name'        => 'Real Estate & Infrastructure',
                    'url'         => esc_url( home_url( '/real-estate/' ) ),
                    'description' => 'Master-planned estates, verified C of O land plots, and commercial highway transit parcels.',
                ),
                array(
                    '@type'       => 'WebPage',
                    '@id'         => esc_url( home_url( '/agriculture/' ) ),
                    'name'        => 'Commercial Agriculture',
                    'url'         => esc_url( home_url( '/agriculture/' ) ),
                    'description' => '2,500+ hectares mechanized grain plantations, 50,000-layer poultry egg complex, and 10,000 MT silos.',
                ),
                array(
                    '@type'       => 'WebPage',
                    '@id'         => esc_url( home_url( '/about/' ) ),
                    'name'        => 'About Kelvin Cameo',
                    'url'         => esc_url( home_url( '/about/' ) ),
                    'description' => 'CAC statutory registration (RC: 1513032), corporate governance, and community impact foundation.',
                ),
                array(
                    '@type'       => 'WebPage',
                    '@id'         => esc_url( home_url( '/contact/' ) ),
                    'name'        => 'Contact & Headquarters',
                    'url'         => esc_url( home_url( '/contact/' ) ),
                    'description' => 'Executive headquarters in Suleja (Abuja Corridor), corporate line +234 805 555 8197, and desk.',
                ),
                array(
                    '@type'       => 'WebPage',
                    '@id'         => esc_url( home_url( '/reserve/' ) ),
                    'name'        => 'Room & Suite Reservation',
                    'url'         => esc_url( home_url( '/reserve/' ) ),
                    'description' => 'Instant room booking and tariff calculator for Kelvin Cameo Resort Hotel with verified Zenith Bank receipts.',
                ),
                array(
                    '@type'       => 'WebPage',
                    '@id'         => esc_url( home_url( '/reception/' ) ),
                    'name'        => 'Hotel Reception & Management',
                    'url'         => esc_url( home_url( '/reception/' ) ),
                    'description' => 'Front desk concierge, check-in operations, and amenities management for guests.',
                ),
            ),
        );

        $sitelinks_schema = array(
            '@context'        => 'https://schema.org',
            '@type'           => 'ItemList',
            'itemListElement' => array(
                array(
                    '@type'       => 'SiteNavigationElement',
                    'position'    => 1,
                    'name'        => 'Resort Hotel & Suites',
                    'description' => 'Luxury boutique hotel rooms, suites, and swimming pool along Abuja corridor.',
                    'url'         => esc_url( home_url( '/hospitality/' ) ),
                ),
                array(
                    '@type'       => 'SiteNavigationElement',
                    'position'    => 2,
                    'name'        => '1,000-Seat Grand Banquet Hall',
                    'description' => 'Niger State premier event auditorium for high-society weddings and AGMs.',
                    'url'         => esc_url( home_url( '/hospitality/#banquet' ) ),
                ),
                array(
                    '@type'       => 'SiteNavigationElement',
                    'position'    => 3,
                    'name'        => 'Energy & Petrol Stations',
                    'description' => 'Modern retail fuel stations, bulk diesel haulage, and clean LPG skid plants.',
                    'url'         => esc_url( home_url( '/energy/' ) ),
                ),
                array(
                    '@type'       => 'SiteNavigationElement',
                    'position'    => 4,
                    'name'        => 'Real Estate & Land Plots',
                    'description' => 'Master-planned estates, verified C of O land plots, and turnkey construction.',
                    'url'         => esc_url( home_url( '/real-estate/' ) ),
                ),
                array(
                    '@type'       => 'SiteNavigationElement',
                    'position'    => 5,
                    'name'        => 'Commercial Agriculture',
                    'description' => 'Mechanized farming, 50,000-layer poultry egg complex, and grain silos.',
                    'url'         => esc_url( home_url( '/agriculture/' ) ),
                ),
                array(
                    '@type'       => 'SiteNavigationElement',
                    'position'    => 6,
                    'name'        => 'About Kelvin Cameo (RC: 1513032)',
                    'description' => 'Corporate history, executive governance, and community CSR foundation.',
                    'url'         => esc_url( home_url( '/about/' ) ),
                ),
                array(
                    '@type'       => 'SiteNavigationElement',
                    'position'    => 7,
                    'name'        => 'Reserve a Room & Suite',
                    'description' => 'Online room tariffs from ₦25,000 with instant receipt confirmation.',
                    'url'         => esc_url( home_url( '/reserve/' ) ),
                ),
                array(
                    '@type'       => 'SiteNavigationElement',
                    'position'    => 8,
                    'name'        => 'Contact & Headquarters',
                    'description' => 'Executive reception, direct WhatsApp booking, and corporate RFPs.',
                    'url'         => esc_url( home_url( '/contact/' ) ),
                ),
            ),
        );

        echo "<!-- Kelvin Cameo SEO Schema: WebSite -->\n";
        echo '<script type="application/ld+json">' . wp_json_encode( $website_schema, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT ) . "</script>\n";

        echo "<!-- Kelvin Cameo SEO Schema: Sitelinks Navigation -->\n";
        echo '<script type="application/ld+json">' . wp_json_encode( $sitelinks_schema, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT ) . "</script>\n";
    }

    // 3. BreadcrumbList Schema (Inner Pages)
    if ( ! is_front_page() && ! is_home() ) {
        $page_title = get_the_title();
        $page_url   = get_permalink();

        $breadcrumbs_schema = array(
            '@context'        => 'https://schema.org',
            '@type'           => 'BreadcrumbList',
            'itemListElement' => array(
                array(
                    '@type'    => 'ListItem',
                    'position' => 1,
                    'name'     => 'Home',
                    'item'     => $site_url,
                ),
                array(
                    '@type'    => 'ListItem',
                    'position' => 2,
                    'name'     => $page_title,
                    'item'     => $page_url,
                ),
            ),
        );

        echo "<!-- Kelvin Cameo SEO Schema: BreadcrumbList -->\n";
        echo '<script type="application/ld+json">' . wp_json_encode( $breadcrumbs_schema, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT ) . "</script>\n";
    }

    // 4. Hospitality / Resort Hotel Schema (On Resort Page)
    if ( is_page( 'hospitality' ) || is_page_template( 'page-hospitality.php' ) ) {
        $resort_schema = array(
            '@context'        => 'https://schema.org',
            '@type'           => array( 'Hotel', 'Resort' ),
            '@id'             => esc_url( home_url( '/hospitality/#hotel' ) ),
            'name'            => 'Kelvin Cameo Resort Hotel',
            'alternateName'   => 'Kelvin Cameo Hotel & Suites',
            'description'     => 'Premier luxury resort hotel in Suleja along the Abuja Capital Corridor (opposite Suleiman Barau Technical College). Featuring boutique suites from ₦25,000, 1,000-seat grand banquet hall, crystal swimming pool, and fine dining.',
            'url'             => esc_url( home_url( '/hospitality/' ) ),
            'telephone'       => '+2348055558197',
            'email'           => $email_addr,
            'priceRange'      => '₦25,000 - ₦200,000',
            'currenciesAccepted' => 'NGN',
            'paymentAccepted' => 'Cash, Debit Card, Bank Transfer, Paystack',
            'checkinTime'     => '14:00',
            'checkoutTime'    => '12:00',
            'aggregateRating' => array(
                '@type'       => 'AggregateRating',
                'ratingValue' => '3.9',
                'reviewCount' => '144',
                'bestRating'  => '5',
                'worstRating' => '1',
            ),
            'address'         => array(
                '@type'           => 'PostalAddress',
                'streetAddress'   => 'Opposite Suleiman Barau Technical College, Kwamba',
                'addressLocality' => 'Suleja',
                'postalCode'      => '910104',
                'addressRegion'   => 'Niger State',
                'addressCountry'  => 'NG',
            ),
            'geo'             => array(
                '@type'     => 'GeoCoordinates',
                'latitude'  => 9.1802,
                'longitude' => 7.1785,
            ),
            'image'           => array(
                esc_url( get_template_directory_uri() . '/assets/photos/resort/exterior.jpg' ),
                esc_url( get_template_directory_uri() . '/assets/photos/swimming-pool-pergola.jpg' ),
                esc_url( get_template_directory_uri() . '/assets/photos/deluxe-room.jpg' ),
                esc_url( get_template_directory_uri() . '/assets/photos/executive-room.jpg' ),
                esc_url( get_template_directory_uri() . '/assets/photos/blissful-breeze-suite.jpg' ),
                esc_url( get_template_directory_uri() . '/assets/photos/resort/banquet-hall.jpg' ),
            ),
            'amenityFeature'  => array(
                array(
                    '@type' => 'LocationFeatureSpecification',
                    'name'  => 'Resort Swimming Pool & Pergola Lounge',
                    'value' => true,
                ),
                array(
                    '@type' => 'LocationFeatureSpecification',
                    'name'  => '1,000-Seat Grand Banquet Auditorium',
                    'value' => true,
                ),
                array(
                    '@type' => 'LocationFeatureSpecification',
                    'name'  => '24/7 Uninterrupted Electricity (Dual Standby Generators)',
                    'value' => true,
                ),
                array(
                    '@type' => 'LocationFeatureSpecification',
                    'name'  => 'Free High-Speed Wi-Fi',
                    'value' => true,
                ),
                array(
                    '@type' => 'LocationFeatureSpecification',
                    'name'  => 'Cameo Restaurant & Bar',
                    'value' => true,
                ),
                array(
                    '@type' => 'LocationFeatureSpecification',
                    'name'  => 'Billiards & Snooker Lounge',
                    'value' => true,
                ),
                array(
                    '@type' => 'LocationFeatureSpecification',
                    'name'  => '24-Hour Armed Perimeter Security',
                    'value' => true,
                ),
                array(
                    '@type' => 'LocationFeatureSpecification',
                    'name'  => 'Free Secured On-Site Parking (200+ Cars)',
                    'value' => true,
                ),
            ),
            'sameAs'          => array(
                'https://instagram.com/kelvincameoresort_ng',
                'https://facebook.com/kelvincameoresort_ng',
                'https://www.tiktok.com/@kelvincameoresort_ng',
                'https://www.booking.com/hotel/ng/kelvin-cameo-resort.html',
            ),
        );

        echo "<!-- Kelvin Cameo SEO Schema: Hotel -->\n";
        echo '<script type="application/ld+json">' . wp_json_encode( $resort_schema, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT ) . "</script>\n";

        // Hospitality FAQ Schema for AI Search Engines (ChatGPT, Perplexity, Gemini)
        $hotel_faq = array(
            '@context'   => 'https://schema.org',
            '@type'      => 'FAQPage',
            'mainEntity' => array(
                array(
                    '@type'          => 'Question',
                    'name'           => 'What are the room rates at Kelvin Cameo Resort Hotel?',
                    'acceptedAnswer' => array(
                        '@type' => 'Answer',
                        'text'  => 'Kelvin Cameo Resort Hotel room rates start from ₦23,000–₦25,000 for Deluxe Rooms (Oyus Branch), ₦30,000–₦35,000 for Executive Rooms, ₦35,000–₦40,000 for Sunset Rooms, ₦40,000–₦45,000 for Prestige Rooms, ₦45,000–₦50,000 for Love Night Rooms (Kwamba Branch), ₦55,000–₦60,000 for Golden Nest Rooms, ₦55,000–₦60,000 for Royal Treat Suite, ₦65,000–₦75,000 for Blissful Breeze Suite, ₦150,000–₦160,000 for Luxury Retreat Apartment, up to ₦170,000–₦180,000 for the Royal Retreat Presidential Apartment. Caution fees are 100% refundable at check-out.',
                    ),
                ),
                array(
                    '@type'          => 'Question',
                    'name'           => 'Does Kelvin Cameo Resort Hotel have a swimming pool?',
                    'acceptedAnswer' => array(
                        '@type' => 'Answer',
                        'text'  => 'Yes! Kelvin Cameo Resort features an outdoor swimming pool equipped with water fountain jets, an ivy pergola sun terrace, and a poolside bar & grill. Hotel guests swim free of charge, and visiting non-residents can obtain a day pass for ₦3,000.',
                    ),
                ),
                array(
                    '@type'          => 'Question',
                    'name'           => 'How large is the event hall at Kelvin Cameo Resort and what are the hire packages?',
                    'acceptedAnswer' => array(
                        '@type' => 'Answer',
                        'text'  => 'Kelvin Cameo Resort features a 1,000-seat grand banquet hall auditorium and a dedicated mini event hall. We offer four official booking packages: the Mini Hall at ₦250,000; the À La Carte / Space Only Package at ₦850,000; the Celebrations Full Package at ₦1,050,000 (all-inclusive production with chairs, tables, industrial cooling, bridal suite, and standby power); and the Grand Celebrations Package with Complimentary Apartment at ₦1,200,000.',
                    ),
                ),
                array(
                    '@type'          => 'Question',
                    'name'           => 'Where is Kelvin Cameo Resort Hotel located?',
                    'acceptedAnswer' => array(
                        '@type' => 'Answer',
                        'text'  => 'Kelvin Cameo Resort Hotel is located opposite Suleiman Barau Technical College, Kwamba, Suleja, 910104, Niger State, Nigeria, along the Abuja Capital Expressway Corridor.',
                    ),
                ),
                array(
                    '@type'          => 'Question',
                    'name'           => 'How do I book a room or event at Kelvin Cameo Resort?',
                    'acceptedAnswer' => array(
                        '@type' => 'Answer',
                        'text'  => 'Guests can book instantly online via secure Paystack checkout on our official website (kelvincameo.com/hospitality/), or contact our 24/7 front desk and WhatsApp concierge at +234 805 555 8197.',
                    ),
                ),
            ),
        );

        echo "<!-- Kelvin Cameo SEO Schema: Hospitality FAQ -->\n";
        echo '<script type="application/ld+json">' . wp_json_encode( $hotel_faq, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT ) . "</script>\n";
    }

    // 5. Homepage FAQ Schema
    if ( is_front_page() || is_home() ) {
        $faq_schema = array(
            '@context'   => 'https://schema.org',
            '@type'      => 'FAQPage',
            'mainEntity' => array(
                array(
                    '@type'          => 'Question',
                    'name'           => 'Where is Kelvin Cameo located?',
                    'acceptedAnswer' => array(
                        '@type' => 'Answer',
                        'text'  => 'Our corporate headquarters and flagship Kelvin Cameo Resort Hotel are located opposite Suleiman Barau Technical College, Kwamba, Suleja, Niger State, easily accessible along the Abuja-Kaduna highway corridor.',
                    ),
                ),
                array(
                    '@type'          => 'Question',
                    'name'           => 'How does Kelvin Cameo Energy ensure accurate fuel measurements?',
                    'acceptedAnswer' => array(
                        '@type' => 'Answer',
                        'text'  => 'All Cameo Petroleum retail dispensing pumps are digitally calibrated and tested daily to ensure 10 Liters paid is exactly 10 Liters dispensed without meter tampering.',
                    ),
                ),
                array(
                    '@type'          => 'Question',
                    'name'           => 'Can I reserve rooms or event halls online at Kelvin Cameo Resort?',
                    'acceptedAnswer' => array(
                        '@type' => 'Answer',
                        'text'  => 'Yes! You can reserve rooms directly via WhatsApp concierge (+234 805 555 8197) or instant Paystack secured checkout with immediate receipt and room guarantee.',
                    ),
                ),
                array(
                    '@type'          => 'Question',
                    'name'           => 'Are your real estate plots free from disputes?',
                    'acceptedAnswer' => array(
                        '@type' => 'Answer',
                        'text'  => 'Yes. Every Cameo Imperial property comes with verified government titles, surveyed coordinates, and our strict Zero-Omonile legal guarantee.',
                    ),
                ),
            ),
        );

        echo "<!-- Kelvin Cameo SEO Schema: FAQPage -->\n";
        echo '<script type="application/ld+json">' . wp_json_encode( $faq_schema, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT ) . "</script>\n";
    }

    // 6. Automobiles & CNG AutoDealer Schema (For AI Search Engines & LLMs)
    if ( is_page( 'automobiles' ) || is_page_template( 'page-automobiles.php' ) ) {
        $auto_schema = array(
            '@context'           => 'https://schema.org',
            '@type'              => 'AutoDealer',
            '@id'                => esc_url( home_url( '/automobiles/#dealer' ) ),
            'name'               => 'Kelvin Cameo Automobile Dealership & CNG Hub',
            'alternateName'      => 'Kelvin Cameo Auto & Clean Energy Mobility',
            'description'        => 'Certified car dealership, foreign-used (Tokunbo) luxury vehicles, commercial haulage buses, and licensed bi-fuel Compressed Natural Gas (CNG) conversion workshop in Suleja along the Abuja corridor.',
            'url'                => esc_url( home_url( '/automobiles/' ) ),
            'telephone'          => '+2348055558197',
            'email'              => $email_addr,
            'priceRange'         => '₦9,800,000 - ₦48,000,000',
            'currenciesAccepted' => 'NGN',
            'paymentAccepted'    => 'Bank Transfer, Cash, POS, Auto Financing, Trade-In Swap',
            'address'            => array(
                '@type'           => 'PostalAddress',
                'streetAddress'   => 'Opposite Suleiman Barau Technical College, Maje-Minna Road, Kwamba',
                'addressLocality' => 'Suleja',
                'postalCode'      => '910104',
                'addressRegion'   => 'Niger State',
                'addressCountry'  => 'NG',
            ),
            'hasOfferCatalog'    => array(
                '@type'           => 'OfferCatalog',
                'name'            => 'Available Car Inventory & CNG Vehicles',
                'itemListElement' => array(
                    array(
                        '@type'       => 'Offer',
                        'itemOffered' => array(
                            '@type'          => 'Car',
                            'name'           => 'Toyota Land Cruiser Prado TX',
                            'brand'          => array( '@type' => 'Brand', 'name' => 'Toyota' ),
                            'vehicleEngine'  => '2.7L VVT-i 4WD',
                            'fuelType'       => 'Petrol (CNG Bi-Fuel Ready)',
                            'vehicleSeatingCapacity' => 7,
                            'itemCondition'  => 'https://schema.org/UsedCondition',
                        ),
                        'price'         => '48000000',
                        'priceCurrency' => 'NGN',
                    ),
                    array(
                        '@type'       => 'Offer',
                        'itemOffered' => array(
                            '@type'          => 'Car',
                            'name'           => 'Toyota Highlander Limited AWD',
                            'brand'          => array( '@type' => 'Brand', 'name' => 'Toyota' ),
                            'vehicleEngine'  => '3.5L V6 Dual VVT-i',
                            'fuelType'       => 'Petrol + CNG Hybrid',
                            'vehicleSeatingCapacity' => 8,
                            'itemCondition'  => 'https://schema.org/UsedCondition',
                        ),
                        'price'         => '24500000',
                        'priceCurrency' => 'NGN',
                    ),
                    array(
                        '@type'       => 'Offer',
                        'itemOffered' => array(
                            '@type'          => 'Car',
                            'name'           => 'Toyota Sienna XLE Space Bus (CNG Bi-Fuel)',
                            'brand'          => array( '@type' => 'Brand', 'name' => 'Toyota' ),
                            'vehicleEngine'  => '3.5L V6',
                            'fuelType'       => 'Petrol + CNG Bi-Fuel',
                            'vehicleSeatingCapacity' => 8,
                            'itemCondition'  => 'https://schema.org/UsedCondition',
                        ),
                        'price'         => '14500000',
                        'priceCurrency' => 'NGN',
                    ),
                    array(
                        '@type'       => 'Offer',
                        'itemOffered' => array(
                            '@type'          => 'Car',
                            'name'           => 'Toyota RAV4 XLE AWD',
                            'brand'          => array( '@type' => 'Brand', 'name' => 'Toyota' ),
                            'vehicleEngine'  => '2.5L 4-Cylinder',
                            'fuelType'       => 'Petrol (CNG Ready)',
                            'vehicleSeatingCapacity' => 5,
                            'itemCondition'  => 'https://schema.org/UsedCondition',
                        ),
                        'price'         => '17000000',
                        'priceCurrency' => 'NGN',
                    ),
                    array(
                        '@type'       => 'Offer',
                        'itemOffered' => array(
                            '@type'          => 'Car',
                            'name'           => 'Mercedes-Benz C300 4MATIC Luxury Sport',
                            'brand'          => array( '@type' => 'Brand', 'name' => 'Mercedes-Benz' ),
                            'vehicleEngine'  => '2.0L Turbo 4-Cylinder',
                            'fuelType'       => 'Petrol',
                            'vehicleSeatingCapacity' => 5,
                            'itemCondition'  => 'https://schema.org/UsedCondition',
                        ),
                        'price'         => '22000000',
                        'priceCurrency' => 'NGN',
                    ),
                    array(
                        '@type'       => 'Offer',
                        'itemOffered' => array(
                            '@type'          => 'Car',
                            'name'           => 'Hyundai Elantra Limited (CNG Bi-Fuel)',
                            'brand'          => array( '@type' => 'Brand', 'name' => 'Hyundai' ),
                            'vehicleEngine'  => '1.8L 4-Cylinder',
                            'fuelType'       => 'Petrol + CNG Bi-Fuel',
                            'vehicleSeatingCapacity' => 5,
                            'itemCondition'  => 'https://schema.org/UsedCondition',
                        ),
                        'price'         => '9800000',
                        'priceCurrency' => 'NGN',
                    ),
                    array(
                        '@type'       => 'Offer',
                        'itemOffered' => array(
                            '@type'          => 'Car',
                            'name'           => 'Toyota Corolla LE (CNG Bi-Fuel)',
                            'brand'          => array( '@type' => 'Brand', 'name' => 'Toyota' ),
                            'vehicleEngine'  => '1.8L 4-Cylinder',
                            'fuelType'       => 'Petrol + CNG Bi-Fuel',
                            'vehicleSeatingCapacity' => 5,
                            'itemCondition'  => 'https://schema.org/UsedCondition',
                        ),
                        'price'         => '12800000',
                        'priceCurrency' => 'NGN',
                    ),
                    array(
                        '@type'       => 'Offer',
                        'itemOffered' => array(
                            '@type'          => 'Car',
                            'name'           => 'Toyota Camry Sport (CNG Bi-Fuel)',
                            'brand'          => array( '@type' => 'Brand', 'name' => 'Toyota' ),
                            'vehicleEngine'  => '2.5L Dynamic Force',
                            'fuelType'       => 'Petrol + CNG Bi-Fuel',
                            'vehicleSeatingCapacity' => 5,
                            'itemCondition'  => 'https://schema.org/UsedCondition',
                        ),
                        'price'         => '21500000',
                        'priceCurrency' => 'NGN',
                    ),
                    array(
                        '@type'       => 'Offer',
                        'itemOffered' => array(
                            '@type'          => 'Car',
                            'name'           => 'Lexus RX 350 AWD Luxury SUV',
                            'brand'          => array( '@type' => 'Brand', 'name' => 'Lexus' ),
                            'vehicleEngine'  => '3.5L V6 Dual VVT-i',
                            'fuelType'       => 'Petrol (CNG Ready)',
                            'vehicleSeatingCapacity' => 5,
                            'itemCondition'  => 'https://schema.org/UsedCondition',
                        ),
                        'price'         => '34000000',
                        'priceCurrency' => 'NGN',
                    ),
                    array(
                        '@type'       => 'Offer',
                        'itemOffered' => array(
                            '@type'          => 'Car',
                            'name'           => 'Toyota Hilux 4x4 Double Cabin (CNG)',
                            'brand'          => array( '@type' => 'Brand', 'name' => 'Toyota' ),
                            'vehicleEngine'  => '2.7L Petrol + CNG',
                            'fuelType'       => 'Petrol + CNG Bi-Fuel',
                            'vehicleSeatingCapacity' => 5,
                            'itemCondition'  => 'https://schema.org/UsedCondition',
                        ),
                        'price'         => '38500000',
                        'priceCurrency' => 'NGN',
                    ),
                    array(
                        '@type'       => 'Offer',
                        'itemOffered' => array(
                            '@type'          => 'Car',
                            'name'           => 'Toyota HiAce 16-Seater Commuter Bus (CNG)',
                            'brand'          => array( '@type' => 'Brand', 'name' => 'Toyota' ),
                            'vehicleEngine'  => '2.7L VVT-i Petrol + CNG',
                            'fuelType'       => 'Petrol + CNG Bi-Fuel',
                            'vehicleSeatingCapacity' => 16,
                            'itemCondition'  => 'https://schema.org/UsedCondition',
                        ),
                        'price'         => '26000000',
                        'priceCurrency' => 'NGN',
                    ),
                    array(
                        '@type'       => 'Offer',
                        'itemOffered' => array(
                            '@type'          => 'Car',
                            'name'           => 'Honda Accord EX-L (CNG Bi-Fuel)',
                            'brand'          => array( '@type' => 'Brand', 'name' => 'Honda' ),
                            'vehicleEngine'  => '2.4L Earth Dreams',
                            'fuelType'       => 'Petrol + CNG Bi-Fuel',
                            'vehicleSeatingCapacity' => 5,
                            'itemCondition'  => 'https://schema.org/UsedCondition',
                        ),
                        'price'         => '16500000',
                        'priceCurrency' => 'NGN',
                    ),
                ),
            ),
        );

        $auto_faq = array(
            '@context'   => 'https://schema.org',
            '@type'      => 'FAQPage',
            'mainEntity' => array(
                array(
                    '@type'          => 'Question',
                    'name'           => 'Can I buy cars or convert my existing car to CNG at Kelvin Cameo?',
                    'acceptedAnswer' => array(
                        '@type' => 'Answer',
                        'text'  => 'Yes! Kelvin Cameo operates a certified automobile dealership and clean CNG conversion hub in Suleja along the Abuja corridor. You can buy factory-fitted or professionally converted bi-fuel CNG cars (Toyota Corolla, Camry, Sienna, Hilux, HiAce, etc.) or bring your existing petrol car for certified CNG kit installation with lightweight composite cylinders.',
                    ),
                ),
                array(
                    '@type'          => 'Question',
                    'name'           => 'What happens if CNG runs out while driving?',
                    'acceptedAnswer' => array(
                        '@type' => 'Answer',
                        'text'  => 'All CNG cars sold or converted at Kelvin Cameo are 100% Bi-Fuel hybrids. The original petrol tank remains fully intact. If your CNG runs out, the engine switches automatically to petrol seamlessly without stalling, giving you absolute peace of mind for interstate and remote travel.',
                    ),
                ),
                array(
                    '@type'          => 'Question',
                    'name'           => 'How much money does CNG save compared to petrol in Nigeria?',
                    'acceptedAnswer' => array(
                        '@type' => 'Answer',
                        'text'  => 'CNG costs approximately ₦230 to ₦250 per Standard Cubic Meter (SCM) compared to petrol at over ₦1,000 per liter. Daily commuters and commercial transport operators along the Suleja-Abuja and Niger State routes report savings of 65% to 70%, often reducing monthly fuel bills from over ₦350,000 to under ₦90,000.',
                    ),
                ),
                array(
                    '@type'          => 'Question',
                    'name'           => 'Where is Kelvin Cameo automobile showroom located?',
                    'acceptedAnswer' => array(
                        '@type' => 'Answer',
                        'text'  => 'Kelvin Cameo Automobile Showroom & CNG Workshop is located opposite Suleiman Barau Technical College, along Maje-Minna Road, Kwamba, Suleja, Niger State (Abuja Corridor). Call or WhatsApp +234 805 555 8197 for car inspection, test drive, or conversion inquiries.',
                    ),
                ),
            ),
        );

        echo "<!-- Kelvin Cameo SEO Schema: AutoDealer -->\n";
        echo '<script type="application/ld+json">' . wp_json_encode( $auto_schema, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT ) . "</script>\n";

        echo "<!-- Kelvin Cameo SEO Schema: Automotive FAQ for AI -->\n";
        echo '<script type="application/ld+json">' . wp_json_encode( $auto_faq, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT ) . "</script>\n";
    }
}
add_action( 'wp_head', 'kelvin_cameo_seo_schema', 20 );

/**
 * Optimize robots.txt for AI Search Engines & LLM Assistants (GEO / LLMO)
 */
function kelvin_cameo_custom_robots_txt( $output, $public ) {
    $site_url = esc_url( home_url( '/' ) );
    $lines = array();
    $lines[] = 'User-agent: *';
    $lines[] = 'Allow: /';
    $lines[] = '';
    $lines[] = '# Explicit permissions for AI Search Engines & LLM Assistants (GEO / LLMO)';
    $ai_bots = array(
        'Googlebot',
        'Google-Extended',
        'Bingbot',
        'GPTBot',
        'OAI-SearchBot',
        'PerplexityBot',
        'ClaudeBot',
        'Applebot',
        'Applebot-Extended',
        'cohere-ai',
        'Meta-ExternalAgent',
    );
    foreach ( $ai_bots as $bot ) {
        $lines[] = 'User-agent: ' . $bot;
        $lines[] = 'Allow: /';
        $lines[] = '';
    }
    $lines[] = 'Sitemap: ' . esc_url( $site_url . 'sitemap_index.xml' );
    $lines[] = '';
    $lines[] = '# AI Knowledge Standard:';
    $lines[] = '# llms.txt: ' . esc_url( $site_url . 'llms.txt' );
    return implode( "\n", $lines ) . "\n";
}
add_filter( 'robots_txt', 'kelvin_cameo_custom_robots_txt', 100000, 2 );

/**
 * Smart Link Helper: Resolves WordPress permalinks or falls back to static files.
 */
function kc_url( $slug, $static_fallback = '' ) {
    if ( empty( $slug ) || $slug === 'home' || $slug === 'index' ) {
        return esc_url( home_url( '/' ) );
    }

    if ( $slug === 'reserve' || $slug === 'reservation' ) {
        $slug = 'hospitality';
    }

    $page = get_page_by_path( $slug );
    if ( $page ) {
        return esc_url( get_permalink( $page->ID ) );
    }

    return esc_url( home_url( '/' . trim( $slug, '/' ) . '/' ) );
}

/**
 * Dispatch Automated Multi-Channel Manager Notifications (WhatsApp Webhook / CallMeBot / SMS / Email).
 */
function kc_dispatch_server_whatsapp_ping( $title, $text, $meta = array() ) {
    // 1. Log notification to circular buffer for audit
    $logs = get_option( 'kc_notification_logs', array() );
    if ( ! is_array( $logs ) ) {
        $logs = array();
    }
    array_unshift( $logs, array(
        'time'    => current_time( 'mysql' ),
        'title'   => sanitize_text_field( $title ),
        'message' => $text,
        'meta'    => $meta,
    ) );
    if ( count( $logs ) > 50 ) {
        $logs = array_slice( $logs, 0, 50 );
    }
    update_option( 'kc_notification_logs', $logs, false );

    // 2. Dispatch to custom Webhook URL (Zapier / Make / Webhook / Telegram bridge)
    $webhook_url = get_option( 'kc_notification_webhook_url', '' );
    if ( ! empty( $webhook_url ) && filter_var( $webhook_url, FILTER_VALIDATE_URL ) ) {
        wp_remote_post( $webhook_url, array(
            'timeout'  => 5,
            'blocking' => false,
            'headers'  => array( 'Content-Type' => 'application/json; charset=utf-8' ),
            'body'     => wp_json_encode( array(
                'event'     => 'kelvin_cameo_alert',
                'title'     => $title,
                'message'   => $text,
                'meta'      => $meta,
                'timestamp' => current_time( 'c' ),
            ) ),
        ) );
    }

    // 3. Dispatch via CallMeBot Free WhatsApp API (if configured)
    $callmebot_key = get_option( 'kc_callmebot_apikey', '' );
    $callmebot_num = get_option( 'kc_callmebot_phone', '2348055558197' );
    if ( ! empty( $callmebot_key ) && ! empty( $callmebot_num ) ) {
        $clean_num = preg_replace( '/[^0-9]/', '', $callmebot_num );
        $endpoint = 'https://api.callmebot.com/whatsapp.php?phone=' . rawurlencode( $clean_num )
                  . '&text=' . rawurlencode( $text )
                  . '&apikey=' . rawurlencode( $callmebot_key );
        wp_remote_get( $endpoint, array( 'timeout' => 5, 'blocking' => false ) );
    }
}

/**
 * Handle Room Booking AJAX Submission & Email Notification.
 */
function kc_handle_room_booking() {
    // Verify nonce
    if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'kc_booking_nonce' ) ) {
        wp_send_json_error( array( 'message' => 'Security token expired. Please reload the page.' ), 403 );
    }

    $name       = isset( $_POST['guest_name'] ) ? sanitize_text_field( wp_unslash( $_POST['guest_name'] ) ) : '';
    $email      = isset( $_POST['guest_email'] ) ? sanitize_email( wp_unslash( $_POST['guest_email'] ) ) : '';
    $phone      = isset( $_POST['guest_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['guest_phone'] ) ) : '';
    $room       = isset( $_POST['room_name'] ) ? sanitize_text_field( wp_unslash( $_POST['room_name'] ) ) : 'Standard Room';
    $branch     = isset( $_POST['room_branch'] ) ? sanitize_text_field( wp_unslash( $_POST['room_branch'] ) ) : 'Main Hotel';
    $checkin    = isset( $_POST['checkin_date'] ) ? sanitize_text_field( wp_unslash( $_POST['checkin_date'] ) ) : '';
    $checkout   = isset( $_POST['checkout_date'] ) ? sanitize_text_field( wp_unslash( $_POST['checkout_date'] ) ) : '';
    $guests     = isset( $_POST['guest_count'] ) ? intval( $_POST['guest_count'] ) : 1;
    $nights     = isset( $_POST['nights_count'] ) ? intval( $_POST['nights_count'] ) : 1;
    $total      = isset( $_POST['total_amount'] ) ? sanitize_text_field( wp_unslash( $_POST['total_amount'] ) ) : '';
    $notes      = isset( $_POST['special_requests'] ) ? sanitize_textarea_field( wp_unslash( $_POST['special_requests'] ) ) : 'None';
    $paystack   = isset( $_POST['paystack_url'] ) ? esc_url_raw( wp_unslash( $_POST['paystack_url'] ) ) : '';

    if ( empty( $name ) || empty( $email ) || empty( $phone ) ) {
        wp_send_json_error( array( 'message' => 'Please fill in all required fields (Name, Email, Phone).' ), 400 );
    }

    // Fallback room Paystack map
    $room_paystack_map = array(
        'Deluxe Room'              => 'https://paystack.com/buy/deluxe-room-fgzwtc',
        'Executive Room'           => 'https://paystack.com/buy/executive-room-qyjqms',
        'Sunset Room'              => 'https://paystack.com/buy/sunset-room-nxwzrk',
        'Prestige Room'            => 'https://paystack.com/buy/prestige-lknrmy',
        'Love Night Room'          => 'https://paystack.com/buy/love-night-hdtfxs',
        'Golden Nest Room'         => 'https://paystack.com/buy/golden-nest-ugswqe',
        'Blissful Breeze Suite'    => 'https://paystack.com/buy/blissful-breeze-suite-jrcwry',
        'Luxury Retreat Apartment' => 'https://paystack.com/buy/luxury-retreat-apartment-nvadhl',
        'Royal Retreat Apartment'  => 'https://paystack.com/buy/royal-retreat-apartment-twvshd',
        'Celebrations Full Package'=> 'https://paystack.com/buy/banquet-hall--celebrations-vuwyfa',
    );

    if ( empty( $paystack ) && isset( $room_paystack_map[ $room ] ) ) {
        $paystack = $room_paystack_map[ $room ];
    }
    if ( empty( $paystack ) ) {
        $paystack = 'https://paystack.com/buy/deluxe-room-avbdle';
    }

    $payment_channel = isset( $_POST['payment_channel'] ) ? sanitize_text_field( wp_unslash( $_POST['payment_channel'] ) ) : 'Zenith Bank Transfer (1311320179)';

    // Prepare Executive HTML Email
    $to = array( 'kelvincameo73@gmail.com', get_option( 'admin_email' ) );
    $subject = sprintf( '[Zenith Bank Payment / Booking] %s - %s (%s to %s)', $room, $name, $checkin, $checkout );

    $clean_phone_digits = preg_replace( '/[^0-9]/', '', $phone );
    if ( substr( $clean_phone_digits, 0, 1 ) === '0' ) {
        $whatsapp_link = 'https://wa.me/234' . substr( $clean_phone_digits, 1 );
    } else {
        $whatsapp_link = 'https://wa.me/' . $clean_phone_digits;
    }

    $message  = '<!DOCTYPE html><html><body style="font-family: Arial, sans-serif; background:#f8fafc; margin:0; padding:24px; color:#1e293b;">';
    $message .= '<div style="max-width:600px; margin:0 auto; background:#ffffff; border-radius:12px; overflow:hidden; border:1px solid #e2e8f0; box-shadow:0 4px 15px rgba(0,0,0,0.06);">';
    $message .= '<div style="background: linear-gradient(135deg, #0b4ea2 0%, #ea580c 100%); padding:24px; text-align:center; color:#ffffff;">';
    $message .= '<h2 style="margin:0; font-size:22px; font-weight:800; letter-spacing:-0.5px;">KELVIN CAMEO RESORT HOTEL</h2>';
    $message .= '<p style="margin:4px 0 0; font-size:13px; opacity:0.9;">Zenith Bank Transfer Notification • RC: 1513032</p>';
    $message .= '</div>';
    $message .= '<div style="padding:28px;">';
    $message .= '<h3 style="margin:0 0 16px; color:#0b4ea2; font-size:18px;">Reservation & Payment Summary</h3>';
    $message .= '<table style="width:100%; border-collapse:collapse; font-size:14px; margin-bottom:20px;">';
    $message .= '<tr style="border-bottom:1px solid #f1f5f9;"><td style="padding:10px 0; color:#64748b; width:40%;"><strong>Selected Room:</strong></td><td style="padding:10px 0; font-weight:700; color:#0f172a;">' . esc_html( $room ) . '</td></tr>';
    $message .= '<tr style="border-bottom:1px solid #f1f5f9;"><td style="padding:10px 0; color:#64748b;"><strong>Branch Location:</strong></td><td style="padding:10px 0; color:#0f172a;">' . esc_html( $branch ) . '</td></tr>';
    $message .= '<tr style="border-bottom:1px solid #f1f5f9;"><td style="padding:10px 0; color:#64748b;"><strong>Guest Name:</strong></td><td style="padding:10px 0; font-weight:700; color:#0f172a;">' . esc_html( $name ) . '</td></tr>';
    $message .= '<tr style="border-bottom:1px solid #f1f5f9;"><td style="padding:10px 0; color:#64748b;"><strong>Phone / WhatsApp:</strong></td><td style="padding:10px 0; color:#0f172a;"><a href="tel:' . esc_attr( $phone ) . '" style="color:#0b4ea2; text-decoration:none; font-weight:700;">' . esc_html( $phone ) . '</a></td></tr>';
    $message .= '<tr style="border-bottom:1px solid #f1f5f9;"><td style="padding:10px 0; color:#64748b;"><strong>Email Address:</strong></td><td style="padding:10px 0; color:#0f172a;"><a href="mailto:' . esc_attr( $email ) . '" style="color:#0b4ea2; text-decoration:none;">' . esc_html( $email ) . '</a></td></tr>';
    $message .= '<tr style="border-bottom:1px solid #f1f5f9;"><td style="padding:10px 0; color:#64748b;"><strong>Check-In Date:</strong></td><td style="padding:10px 0; font-weight:700; color:#0f172a;">' . esc_html( $checkin ) . '</td></tr>';
    $message .= '<tr style="border-bottom:1px solid #f1f5f9;"><td style="padding:10px 0; color:#64748b;"><strong>Check-Out Date:</strong></td><td style="padding:10px 0; font-weight:700; color:#0f172a;">' . esc_html( $checkout ) . '</td></tr>';
    $message .= '<tr style="border-bottom:1px solid #f1f5f9;"><td style="padding:10px 0; color:#64748b;"><strong>Stay Duration:</strong></td><td style="padding:10px 0; color:#0f172a;">' . intval( $nights ) . ' Night(s)</td></tr>';
    $message .= '<tr style="border-bottom:1px solid #f1f5f9;"><td style="padding:10px 0; color:#64748b;"><strong>Guests:</strong></td><td style="padding:10px 0; color:#0f172a;">' . intval( $guests ) . ' Guest(s)</td></tr>';
    $message .= '<tr style="border-bottom:1px solid #f1f5f9;"><td style="padding:10px 0; color:#64748b;"><strong>Estimated Total:</strong></td><td style="padding:10px 0; font-size:16px; font-weight:800; color:#ea580c;">' . esc_html( $total ) . '</td></tr>';
    $message .= '<tr style="border-bottom:1px solid #f1f5f9; background:#f0fdf4;"><td style="padding:10px 0; color:#15803d;"><strong>Payment Mode:</strong></td><td style="padding:10px 0; font-weight:800; color:#15803d;">Zenith Bank Transfer (Acct: 1311320179 • KELVIN CAMEO RESORT)</td></tr>';
    $message .= '<tr><td style="padding:10px 0; color:#64748b; vertical-align:top;"><strong>Special Requests:</strong></td><td style="padding:10px 0; color:#334155;">' . nl2br( esc_html( $notes ) ) . '</td></tr>';
    $message .= '</table>';
    $message .= '<div style="text-align:center; margin-top:24px;">';
    $message .= '<a href="' . esc_url( $whatsapp_link ) . '" style="display:inline-block; background:#25D366; color:#ffffff; font-weight:700; padding:12px 24px; border-radius:6px; text-decoration:none; margin-right:10px;">Chat with Guest on WhatsApp</a>';
    $message .= '<a href="tel:' . esc_attr( $phone ) . '" style="display:inline-block; background:#0b4ea2; color:#ffffff; font-weight:700; padding:12px 24px; border-radius:6px; text-decoration:none;">Call Guest Directly</a>';
    $message .= '</div>';
    $message .= '</div>';
    $message .= '<div style="background:#f1f5f9; padding:14px; text-align:center; font-size:12px; color:#64748b;">';
    $message .= 'Kelvin Cameo Organization • RC: 1513032 • Automated Booking Gateway';
    $message .= '</div>';
    $message .= '</div></body></html>';

    // Always log reservation to database first so booking is never lost
    $recent_bookings = get_option( 'kc_recent_bookings', array() );
    if ( ! is_array( $recent_bookings ) ) {
        $recent_bookings = array();
    }
    array_unshift( $recent_bookings, array(
        'timestamp'        => current_time( 'mysql' ),
        'room'             => $room,
        'branch'           => $branch,
        'name'             => $name,
        'email'            => $email,
        'phone'            => $phone,
        'checkin'          => $checkin,
        'checkout'         => $checkout,
        'nights'           => $nights,
        'guests'           => $guests,
        'total'            => $total,
        'payment_channel'  => $payment_channel,
        'payment_status'   => 'Paid / Pending Verification',
        'notes'            => $notes,
    ) );
    if ( count( $recent_bookings ) > 100 ) {
        $recent_bookings = array_slice( $recent_bookings, 0, 100 );
    }
    update_option( 'kc_recent_bookings', $recent_bookings, false );

    // Insert into Front Desk Hotel Management PMS Table (wp_kc_hotel_bookings)
    global $wpdb;
    $table_hotel_bookings = $wpdb->prefix . 'kc_hotel_bookings';
    $booking_ref = 'KC-' . date('y') . '-' . strtoupper(wp_generate_password(5, false));
    $sender_name = isset($_POST['sender_name']) ? sanitize_text_field(wp_unslash($_POST['sender_name'])) : $name;
    $sender_bank = isset($_POST['sender_bank']) ? sanitize_text_field(wp_unslash($_POST['sender_bank'])) : 'Zenith Bank';
    $transfer_ref = isset($_POST['transfer_ref']) ? sanitize_text_field(wp_unslash($_POST['transfer_ref'])) : 'Web Transfer Alert';

    if ($wpdb->get_var("SHOW TABLES LIKE '$table_hotel_bookings'") === $table_hotel_bookings) {
        $clean_total = floatval(preg_replace('/[^0-9.]/', '', $total));
        $inventory = function_exists('kc_hotel_get_room_inventory') ? kc_hotel_get_room_inventory() : [];
        $matched_room_num = 'Web';
        $rate_per_night = $clean_total / max(1, intval($nights));
        foreach ($inventory as $r) {
            if (strcasecmp($r['type'], $room) === 0 || stripos($r['type'], $room) !== false) {
                $matched_room_num = $r['number'];
                $rate_per_night = floatval($r['rate']);
                break;
            }
        }

        $full_notes = trim("Guest reported booking from Website on " . current_time('mysql') . ".\nSender: $sender_name\nBank: $sender_bank" . ($notes ? "\nNotes: $notes" : ''));

        $wpdb->insert(
            $table_hotel_bookings,
            [
                'booking_ref'          => $booking_ref,
                'guest_name'           => $name,
                'guest_phone'          => $phone,
                'guest_email'          => $email,
                'room_number'          => $matched_room_num,
                'room_type'            => $room,
                'branch'               => $branch,
                'check_in'             => $checkin,
                'check_out'            => $checkout,
                'nights'               => intval($nights),
                'rate_per_night'       => $rate_per_night,
                'total_amount'         => $clean_total,
                'amount_paid'          => $clean_total,
                'balance_due'          => 0.00,
                'payment_status'       => 'pending',
                'payment_method'       => 'transfer',
                'payment_reference'    => $transfer_ref,
                'booking_status'       => 'reserved',
                'notes'                => $full_notes,
                'receptionist_name'    => 'Online Web Portal',
                'transfer_claimed'     => 1,
                'transfer_sender_name' => $sender_name,
                'transfer_sender_bank' => $sender_bank,
                'transfer_verified'    => 0,
                'created_at'           => current_time('mysql'),
                'updated_at'           => current_time('mysql')
            ]
        );
    }

    $headers = array(
        'Content-Type: text/html; charset=UTF-8',
        'From: Kelvin Cameo Portal <' . get_option( 'admin_email' ) . '>',
        'Reply-To: ' . $name . ' <' . $email . '>',
    );

    // Attempt email dispatch
    $mail_sent = false;
    try {
        if ( function_exists( 'mail' ) || has_action( 'phpmailer_init' ) ) {
            $mail_sent = @wp_mail( $to, $subject, $message, $headers );
        }
    } catch ( \Throwable $e ) {
        error_log( '[Kelvin Cameo Booking] Mail notice: ' . $e->getMessage() );
    }

    // Generate Direct WhatsApp Ping URL to Manager line (+234 805 555 8197)
    $manager_phone = get_option('kc_hotel_manager_phone', '+2348055558197');
    $clean_mgr_phone = preg_replace('/[^0-9]/', '', $manager_phone);
    if (substr($clean_mgr_phone, 0, 1) === '0') {
        $clean_mgr_phone = '234' . substr($clean_mgr_phone, 1);
    }
    if (empty($clean_mgr_phone)) {
        $clean_mgr_phone = '2348055558197';
    }

    $whatsapp_ping_text = "🏨 *KELVIN CAMEO RESORT — NEW RESERVATION ALERT*\n"
        . "────────────────────────\n"
        . "📌 *Ref:* {$booking_ref}\n"
        . "🛌 *Room:* {$room} ({$branch})\n"
        . "📅 *Stay:* {$checkin} to {$checkout} ({$nights} Nights)\n"
        . "👤 *Guest:* {$name}\n"
        . "📞 *Phone:* {$phone}\n"
        . "💰 *Total:* {$total}\n"
        . "🏦 *Payment Mode:* Zenith Bank Transfer (1311320179)\n"
        . "👤 *Sender Name:* {$sender_name}\n"
        . "🏛️ *Sender Bank:* {$sender_bank}\n"
        . ($notes && $notes !== 'None' ? "📝 *Notes:* {$notes}\n" : "")
        . "────────────────────────\n"
        . "Please confirm credit in Zenith Bank and assign room key at reception desk.";

    $manager_whatsapp_url = 'https://wa.me/' . $clean_mgr_phone . '?text=' . rawurlencode($whatsapp_ping_text);

    // Server-side automated ping
    kc_dispatch_server_whatsapp_ping('New Booking: ' . $room . ' - ' . $name, $whatsapp_ping_text, [
        'ref' => $booking_ref,
        'guest' => $name,
        'phone' => $phone,
        'amount' => $total
    ]);

    wp_send_json_success( array(
        'message'              => 'Transfer notification received! Booking recorded for front desk reconciliation.',
        'mail_sent'            => $mail_sent,
        'booking_ref'          => $booking_ref,
        'room'                 => $room,
        'branch'               => $branch,
        'guest_name'           => $name,
        'guest_phone'          => $phone,
        'checkin'              => $checkin,
        'checkout'             => $checkout,
        'nights'               => $nights,
        'total'                => $total,
        'sender_name'          => $sender_name,
        'sender_bank'          => $sender_bank,
        'manager_whatsapp_url' => $manager_whatsapp_url,
    ) );
}
add_action( 'wp_ajax_kc_room_booking', 'kc_handle_room_booking' );
add_action( 'wp_ajax_nopriv_kc_room_booking', 'kc_handle_room_booking' );

/**
 * Handle Corporate / Banquet Inquiry Form AJAX.
 */
function kc_handle_inquiry_submission() {
    $service  = isset( $_POST['service_type'] ) ? sanitize_text_field( wp_unslash( $_POST['service_type'] ) ) : 'General';
    $name     = isset( $_POST['full_name'] ) ? sanitize_text_field( wp_unslash( $_POST['full_name'] ) ) : '';
    $email    = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
    $phone    = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '';
    $timeline = isset( $_POST['timeline'] ) ? sanitize_text_field( wp_unslash( $_POST['timeline'] ) ) : '';
    $notes    = isset( $_POST['notes'] ) ? sanitize_textarea_field( wp_unslash( $_POST['notes'] ) ) : '';

    if ( empty( $name ) || empty( $email ) || empty( $phone ) ) {
        wp_send_json_error( array( 'message' => 'Please provide your name, email, and telephone line.' ), 400 );
    }

    $inquiry_ref = 'KC-INQ-' . strtoupper(wp_generate_password(5, false));

    // Save inquiry to options
    $inquiries = get_option( 'kc_recent_inquiries', array() );
    if ( ! is_array( $inquiries ) ) {
        $inquiries = array();
    }
    array_unshift( $inquiries, array(
        'ref'       => $inquiry_ref,
        'timestamp' => current_time( 'mysql' ),
        'service'   => $service,
        'name'      => $name,
        'email'     => $email,
        'phone'     => $phone,
        'timeline'  => $timeline,
        'notes'     => $notes,
    ) );
    if ( count( $inquiries ) > 100 ) {
        $inquiries = array_slice( $inquiries, 0, 100 );
    }
    update_option( 'kc_recent_inquiries', $inquiries, false );

    // Send email
    $to = array( 'kelvincameo73@gmail.com', get_option( 'admin_email' ) );
    $subject = sprintf( '[%s Inquiry / Quote] %s (%s)', $inquiry_ref, $name, ucfirst( $service ) );
    $headers = array(
        'Content-Type: text/html; charset=UTF-8',
        'From: Kelvin Cameo Portal <' . get_option( 'admin_email' ) . '>',
        'Reply-To: ' . $name . ' <' . $email . '>',
    );

    $clean_phone = preg_replace( '/[^0-9]/', '', $phone );
    $wa_url = ( substr( $clean_phone, 0, 1 ) === '0' ) ? 'https://wa.me/234' . substr( $clean_phone, 1 ) : 'https://wa.me/' . $clean_phone;

    $msg  = '<!DOCTYPE html><html><body style="font-family:Arial,sans-serif;background:#f8fafc;padding:24px;color:#1e293b;">';
    $msg .= '<div style="max-width:600px;margin:0 auto;background:#fff;border-radius:12px;overflow:hidden;border:1px solid #e2e8f0;">';
    $msg .= '<div style="background:linear-gradient(135deg,#0b4ea2,#ea580c);padding:24px;text-align:center;color:#fff;">';
    $msg .= '<h2 style="margin:0;">KELVIN CAMEO ORGANIZATION</h2>';
    $msg .= '<p style="margin:4px 0 0;font-size:13px;opacity:0.9;">New Business Inquiry / Quote Request • ' . esc_html($inquiry_ref) . '</p>';
    $msg .= '</div>';
    $msg .= '<div style="padding:28px;">';
    $msg .= '<table style="width:100%;border-collapse:collapse;font-size:14px;">';
    $msg .= '<tr style="border-bottom:1px solid #f1f5f9;"><td style="padding:10px 0;color:#64748b;width:35%;"><strong>Inquiry Ref:</strong></td><td style="padding:10px 0;font-weight:700;font-family:monospace;color:#0b4ea2;">' . esc_html( $inquiry_ref ) . '</td></tr>';
    $msg .= '<tr style="border-bottom:1px solid #f1f5f9;"><td style="padding:10px 0;color:#64748b;"><strong>Sector / Service:</strong></td><td style="padding:10px 0;font-weight:700;color:#0b4ea2;">' . esc_html( ucfirst( $service ) ) . '</td></tr>';
    $msg .= '<tr style="border-bottom:1px solid #f1f5f9;"><td style="padding:10px 0;color:#64748b;"><strong>Contact Name:</strong></td><td style="padding:10px 0;font-weight:700;">' . esc_html( $name ) . '</td></tr>';
    $msg .= '<tr style="border-bottom:1px solid #f1f5f9;"><td style="padding:10px 0;color:#64748b;"><strong>Phone Line:</strong></td><td style="padding:10px 0;"><a href="tel:' . esc_attr( $phone ) . '">' . esc_html( $phone ) . '</a></td></tr>';
    $msg .= '<tr style="border-bottom:1px solid #f1f5f9;"><td style="padding:10px 0;color:#64748b;"><strong>Email:</strong></td><td style="padding:10px 0;"><a href="mailto:' . esc_attr( $email ) . '">' . esc_html( $email ) . '</a></td></tr>';
    $msg .= '<tr style="border-bottom:1px solid #f1f5f9;"><td style="padding:10px 0;color:#64748b;"><strong>Target Timeline:</strong></td><td style="padding:10px 0;">' . esc_html( $timeline ) . '</td></tr>';
    $msg .= '<tr><td style="padding:10px 0;color:#64748b;vertical-align:top;"><strong>Project Scope / Notes:</strong></td><td style="padding:10px 0;">' . nl2br( esc_html( $notes ) ) . '</td></tr>';
    $msg .= '</table>';
    $msg .= '<div style="text-align:center;margin-top:24px;">';
    $msg .= '<a href="' . esc_url( $wa_url ) . '" style="background:#25D366;color:#fff;font-weight:700;padding:12px 24px;border-radius:6px;text-decoration:none;display:inline-block;margin-right:10px;">Chat on WhatsApp</a>';
    $msg .= '<a href="tel:' . esc_attr( $phone ) . '" style="background:#0b4ea2;color:#fff;font-weight:700;padding:12px 24px;border-radius:6px;text-decoration:none;display:inline-block;">Call Contact</a>';
    $msg .= '</div>';
    $msg .= '</div>';
    $msg .= '</div></body></html>';

    try {
        @wp_mail( $to, $subject, $msg, $headers );
    } catch ( \Throwable $e ) {
        error_log( '[Kelvin Cameo Inquiry] Mail note: ' . $e->getMessage() );
    }

    // Generate Manager WhatsApp Ping URL for Inquiries
    $manager_phone = get_option('kc_hotel_manager_phone', '+2348055558197');
    $clean_mgr_phone = preg_replace('/[^0-9]/', '', $manager_phone);
    if (substr($clean_mgr_phone, 0, 1) === '0') {
        $clean_mgr_phone = '234' . substr($clean_mgr_phone, 1);
    }
    if (empty($clean_mgr_phone)) {
        $clean_mgr_phone = '2348055558197';
    }

    $inquiry_ping_text = "🏛️ *KELVIN CAMEO RESORT — BANQUET / INQUIRY REQUEST*\n"
        . "────────────────────────\n"
        . "📌 *Ref:* {$inquiry_ref}\n"
        . "📦 *Service/Tier:* {$service}\n"
        . "👤 *Organizer:* {$name}\n"
        . "📞 *Phone:* {$phone}\n"
        . "✉️ *Email:* {$email}\n"
        . "🗓️ *Target Date / Attendance:* {$timeline}\n"
        . ($notes ? "📝 *Notes:* {$notes}\n" : "")
        . "────────────────────────\n"
        . "Please check hall calendar availability and follow up.";

    $manager_whatsapp_url = 'https://wa.me/' . $clean_mgr_phone . '?text=' . rawurlencode($inquiry_ping_text);

    // Server-side ping
    kc_dispatch_server_whatsapp_ping('New Inquiry: ' . $service . ' - ' . $name, $inquiry_ping_text, [
        'ref' => $inquiry_ref,
        'name' => $name,
        'phone' => $phone,
        'service' => $service
    ]);

    wp_send_json_success( array(
        'message'              => 'Thank you! Your request has been dispatched to our executive desk.',
        'inquiry_ref'          => $inquiry_ref,
        'manager_whatsapp_url' => $manager_whatsapp_url,
    ) );
}
add_action( 'wp_ajax_kc_submit_inquiry', 'kc_handle_inquiry_submission' );
add_action( 'wp_ajax_nopriv_kc_submit_inquiry', 'kc_handle_inquiry_submission' );

/**
 * Handle Career & Job Application AJAX Submission
 */
function kc_handle_job_application_submission() {
    $full_name  = sanitize_text_field( $_POST['full_name'] ?? '' );
    $phone      = sanitize_text_field( $_POST['phone'] ?? '' );
    $email      = sanitize_email( $_POST['email'] ?? '' );
    $position   = sanitize_text_field( $_POST['position'] ?? 'General Application' );
    $education  = sanitize_text_field( $_POST['education'] ?? 'Not Specified' );
    $experience = sanitize_text_field( $_POST['experience'] ?? 'Not Specified' );
    $branch     = sanitize_text_field( $_POST['branch'] ?? 'Any Branch' );
    $location   = sanitize_text_field( $_POST['location'] ?? '' );
    $cv_link    = esc_url_raw( $_POST['cv_link'] ?? '' );
    $cover_note = sanitize_textarea_field( $_POST['cover_note'] ?? '' );

    if ( empty( $full_name ) || empty( $phone ) ) {
        wp_send_json_error( array( 'message' => 'Please provide your full name and phone/WhatsApp number.' ) );
    }

    $app_ref = 'KC-JOB-' . date('y') . '-' . strtoupper( wp_generate_password( 5, false, false ) );

    // Store in circular buffer
    $apps = get_option( 'kc_job_applications', array() );
    if ( ! is_array( $apps ) ) {
        $apps = array();
    }
    array_unshift( $apps, array(
        'ref'        => $app_ref,
        'name'       => $full_name,
        'phone'      => $phone,
        'email'      => $email,
        'position'   => $position,
        'education'  => $education,
        'experience' => $experience,
        'branch'     => $branch,
        'location'   => $location,
        'cv_link'    => $cv_link,
        'cover_note' => $cover_note,
        'created_at' => current_time( 'mysql' ),
        'status'     => 'received'
    ) );
    if ( count( $apps ) > 100 ) {
        $apps = array_slice( $apps, 0, 100 );
    }
    update_option( 'kc_job_applications', $apps, false );

    // Send email alert to hotel management
    $to = array( 'kelvincameo73@gmail.com', get_option( 'admin_email' ) );
    $subject = sprintf( '💼 [JOB APPLICATION] %s - %s (%s)', $app_ref, $position, $full_name );
    $headers = array(
        'Content-Type: text/html; charset=UTF-8',
        'From: Kelvin Cameo Recruitment <' . get_option( 'admin_email' ) . '>',
        'Reply-To: ' . $full_name . ' <' . ($email ?: 'no-reply@kelvincameo.com') . '>',
    );

    $clean_phone = preg_replace( '/[^0-9]/', '', $phone );
    $wa_applicant_url = ( substr( $clean_phone, 0, 1 ) === '0' ) ? 'https://wa.me/234' . substr( $clean_phone, 1 ) : 'https://wa.me/' . $clean_phone;

    $msg  = '<!DOCTYPE html><html><body style="font-family:Arial,sans-serif;background:#f8fafc;padding:24px;color:#1e293b;">';
    $msg .= '<div style="max-width:620px;margin:0 auto;background:#fff;border-radius:12px;overflow:hidden;border:1px solid #e2e8f0;box-shadow:0 4px 12px rgba(0,0,0,0.06);">';
    $msg .= '<div style="background:#060e1e;border-bottom:3px solid #f25c05;padding:24px;text-align:center;color:#fff;">';
    $msg .= '<h2 style="margin:0;color:#f25c05;font-size:20px;letter-spacing:1px;">KELVIN CAMEO RESORT & CONGLOMERATE</h2>';
    $msg .= '<p style="margin:6px 0 0;font-size:13px;color:#94a3b8;">Talent Acquisition & HR Notification • Ref: ' . esc_html($app_ref) . '</p>';
    $msg .= '</div>';
    $msg .= '<div style="padding:28px;">';
    $msg .= '<div style="background:#eff6ff;border:1px solid #bfdbfe;border-radius:8px;padding:12px 16px;margin-bottom:20px;">';
    $msg .= '<strong style="color:#1e40af;font-size:15px;">New Job Application Received</strong>';
    $msg .= '<div style="color:#1d4ed8;font-size:13px;margin-top:2px;">Role: <strong>' . esc_html($position) . '</strong> • Location: ' . esc_html($location ?: 'Not specified') . '</div>';
    $msg .= '</div>';
    $msg .= '<table style="width:100%;border-collapse:collapse;font-size:14px;">';
    $msg .= '<tr style="border-bottom:1px solid #f1f5f9;"><td style="padding:10px 0;color:#64748b;width:35%;"><strong>Application Ref:</strong></td><td style="padding:10px 0;font-weight:700;font-family:monospace;color:#0b4ea2;">' . esc_html( $app_ref ) . '</td></tr>';
    $msg .= '<tr style="border-bottom:1px solid #f1f5f9;"><td style="padding:10px 0;color:#64748b;"><strong>Applicant Name:</strong></td><td style="padding:10px 0;font-weight:700;">' . esc_html( $full_name ) . '</td></tr>';
    $msg .= '<tr style="border-bottom:1px solid #f1f5f9;"><td style="padding:10px 0;color:#64748b;"><strong>Target Position:</strong></td><td style="padding:10px 0;font-weight:700;color:#f25c05;">' . esc_html( $position ) . '</td></tr>';
    $msg .= '<tr style="border-bottom:1px solid #f1f5f9;"><td style="padding:10px 0;color:#64748b;"><strong>Phone / WhatsApp:</strong></td><td style="padding:10px 0;"><a href="tel:' . esc_attr( $phone ) . '">' . esc_html( $phone ) . '</a></td></tr>';
    $msg .= '<tr style="border-bottom:1px solid #f1f5f9;"><td style="padding:10px 0;color:#64748b;"><strong>Email:</strong></td><td style="padding:10px 0;">' . ( $email ? '<a href="mailto:' . esc_attr( $email ) . '">' . esc_html( $email ) . '</a>' : '<span style="color:#94a3b8;">None provided</span>' ) . '</td></tr>';
    $msg .= '<tr style="border-bottom:1px solid #f1f5f9;"><td style="padding:10px 0;color:#64748b;"><strong>Qualification:</strong></td><td style="padding:10px 0;">' . esc_html( $education ) . '</td></tr>';
    $msg .= '<tr style="border-bottom:1px solid #f1f5f9;"><td style="padding:10px 0;color:#64748b;"><strong>Experience:</strong></td><td style="padding:10px 0;">' . esc_html( $experience ) . '</td></tr>';
    $msg .= '<tr style="border-bottom:1px solid #f1f5f9;"><td style="padding:10px 0;color:#64748b;"><strong>Branch Preference:</strong></td><td style="padding:10px 0;">' . esc_html( $branch ) . '</td></tr>';
    $msg .= '<tr style="border-bottom:1px solid #f1f5f9;"><td style="padding:10px 0;color:#64748b;"><strong>Residential Area:</strong></td><td style="padding:10px 0;">' . esc_html( $location ?: 'Not specified' ) . '</td></tr>';
    if ( ! empty( $cv_link ) ) {
        $msg .= '<tr style="border-bottom:1px solid #f1f5f9;"><td style="padding:10px 0;color:#64748b;"><strong>CV / Portfolio Link:</strong></td><td style="padding:10px 0;"><a href="' . esc_url( $cv_link ) . '" target="_blank" style="color:#0b4ea2;font-weight:700;text-decoration:underline;">View Submitted Resume / Document ↗</a></td></tr>';
    }
    if ( ! empty( $cover_note ) ) {
        $msg .= '<tr><td style="padding:10px 0;color:#64748b;vertical-align:top;"><strong>Statement / Pitch:</strong></td><td style="padding:10px 0;">' . nl2br( esc_html( $cover_note ) ) . '</td></tr>';
    }
    $msg .= '</table>';
    $msg .= '<div style="text-align:center;margin-top:24px;">';
    $msg .= '<a href="' . esc_url( $wa_applicant_url ) . '" style="background:#25D366;color:#fff;font-weight:700;padding:12px 24px;border-radius:6px;text-decoration:none;display:inline-block;margin-right:10px;">Chat Candidate on WhatsApp</a>';
    $msg .= '<a href="tel:' . esc_attr( $phone ) . '" style="background:#060e1e;color:#fff;font-weight:700;padding:12px 24px;border-radius:6px;text-decoration:none;display:inline-block;">Call Candidate</a>';
    $msg .= '</div>';
    $msg .= '</div>';
    $msg .= '<div style="background:#f8fafc;padding:12px 24px;text-align:center;font-size:11px;color:#94a3b8;border-top:1px solid #e2e8f0;">';
    $msg .= 'Kelvin Cameo Organization • Suleja, Niger State • RC: 1513032';
    $msg .= '</div>';
    $msg .= '</div></body></html>';

    try {
        @wp_mail( $to, $subject, $msg, $headers );
    } catch ( \Throwable $e ) {
        error_log( '[Kelvin Cameo Job App] Mail note: ' . $e->getMessage() );
    }

    // Candidate Confirmation Email
    if ( $email ) {
        $cand_subject = "Application Received: " . $position . " at Kelvin Cameo Resort (" . $app_ref . ")";
        $cand_msg  = '<div style="font-family:Arial,sans-serif;max-width:580px;margin:0 auto;border:1px solid #e2e8f0;border-radius:12px;overflow:hidden;">';
        $cand_msg .= '<div style="background:#060e1e;padding:20px 24px;color:#fff;border-bottom:2px solid #f25c05;">';
        $cand_msg .= '<h3 style="margin:0;color:#f25c05;">Kelvin Cameo Resort & Suite</h3>';
        $cand_msg .= '<p style="margin:4px 0 0;font-size:12px;color:#94a3b8;">Human Resources & Talent Desk • Suleja, Niger State</p>';
        $cand_msg .= '</div>';
        $cand_msg .= '<div style="padding:24px;color:#1e293b;line-height:1.6;">';
        $cand_msg .= '<p>Dear <strong>' . esc_html($full_name) . '</strong>,</p>';
        $cand_msg .= '<p>Thank you for applying for the position of <strong>' . esc_html($position) . '</strong> at Kelvin Cameo Resort Hotel. Your application reference is <strong style="color:#0b4ea2;">' . esc_html($app_ref) . '</strong>.</p>';
        $cand_msg .= '<p>Our human resources and front office management team will review your qualifications. If shortlisted, you will be invited for an interview at our executive complex in Kwamba, Suleja.</p>';
        $cand_msg .= '<p style="margin-top:20px;font-size:13px;color:#64748b;">Best regards,<br><strong>HR & Talent Desk</strong><br>Kelvin Cameo Organization (RC: 1513032)</p>';
        $cand_msg .= '</div></div>';
        try {
            @wp_mail( $email, $cand_subject, $cand_msg, $headers );
        } catch ( \Throwable $e ) {}
    }

    // Manager WhatsApp Ping
    $manager_phone = get_option('kc_hotel_manager_phone', '+2348055558197');
    $clean_mgr_phone = preg_replace('/[^0-9]/', '', $manager_phone);
    if (substr($clean_mgr_phone, 0, 1) === '0') {
        $clean_mgr_phone = '234' . substr($clean_mgr_phone, 1);
    }
    if (empty($clean_mgr_phone)) {
        $clean_mgr_phone = '2348055558197';
    }

    $job_ping_text = "💼 *KELVIN CAMEO — NEW JOB APPLICATION*\n"
        . "────────────────────────\n"
        . "📌 *Ref:* {$app_ref}\n"
        . "👤 *Applicant:* {$full_name}\n"
        . "💼 *Position:* {$position}\n"
        . "📞 *Phone:* {$phone}\n"
        . ($email ? "✉️ *Email:* {$email}\n" : "")
        . "🎓 *Qualification:* {$education}\n"
        . "⏳ *Experience:* {$experience}\n"
        . "📍 *Location:* {$location}\n"
        . ($cv_link ? "📎 *CV Link:* {$cv_link}\n" : "")
        . "────────────────────────\n"
        . "Applicant has submitted their details for recruitment consideration.";

    $hr_whatsapp_url = 'https://wa.me/' . $clean_mgr_phone . '?text=' . rawurlencode($job_ping_text);

    // Trigger server-side webhook/CallMeBot ping
    kc_dispatch_server_whatsapp_ping('Job Application: ' . $position . ' - ' . $full_name, $job_ping_text, [
        'ref'        => $app_ref,
        'name'       => $full_name,
        'phone'      => $phone,
        'position'   => $position,
        'experience' => $experience,
    ]);

    wp_send_json_success( array(
        'message'         => 'Application submitted successfully! Our HR desk has received your information.',
        'app_ref'         => $app_ref,
        'hr_whatsapp_url' => $hr_whatsapp_url,
    ) );
}
add_action( 'wp_ajax_kc_submit_job_application', 'kc_handle_job_application_submission' );
add_action( 'wp_ajax_nopriv_kc_submit_job_application', 'kc_handle_job_application_submission' );

/**
 * Automatically 301-redirect all 404 (Not Found) requests directly to the homepage,
 * while ensuring valid post or page slugs resolve seamlessly.
 */
function kc_redirect_404_to_homepage() {
    $req_path = trim( parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH ), '/' );
    if ( is_page( 'reserve' ) || $req_path === 'reserve' || $req_path === 'reservation' ) {
        $qs = ! empty( $_SERVER['QUERY_STRING'] ) ? '?' . $_SERVER['QUERY_STRING'] : '';
        wp_safe_redirect( home_url( '/hospitality/' . $qs ), 301 );
        exit;
    }

    if ( is_404() ) {
        $path = $req_path;
        if ( ! empty( $path ) ) {
            $matched_post = get_page_by_path( $path, OBJECT, array( 'post', 'page' ) );
            if ( $matched_post && $matched_post->post_status === 'publish' ) {
                wp_safe_redirect( get_permalink( $matched_post->ID ), 301 );
                exit;
            }
        }
        wp_safe_redirect( home_url( '/' ), 301 );
        exit;
    }
}
add_action( 'template_redirect', 'kc_redirect_404_to_homepage' );

/**
 * Kelvin Cameo Hotel Management & Reception Desk Engine
 */
if ( file_exists( get_stylesheet_directory() . '/inc/hotel-management.php' ) ) {
    require_once get_stylesheet_directory() . '/inc/hotel-management.php';
}

/**
 * Kelvin Cameo Bar & Beverage POS Management Engine
 */
if ( file_exists( get_stylesheet_directory() . '/inc/bar-management.php' ) ) {
    require_once get_stylesheet_directory() . '/inc/bar-management.php';
}

/**
 * Kelvin Cameo Kitchen & Restaurant POS Management Engine
 */
if ( file_exists( get_stylesheet_directory() . '/inc/kitchen-management.php' ) ) {
    require_once get_stylesheet_directory() . '/inc/kitchen-management.php';
}

/**
 * Kelvin Cameo Executive Manager Metrics Engine
 */
if ( file_exists( get_stylesheet_directory() . '/inc/metrics-management.php' ) ) {
    require_once get_stylesheet_directory() . '/inc/metrics-management.php';
}

/**
 * Kelvin Cameo Storekeeper Inventory & Stock Movement Engine
 */
if ( file_exists( get_stylesheet_directory() . '/inc/storekeeper-management.php' ) ) {
    require_once get_stylesheet_directory() . '/inc/storekeeper-management.php';
}

/**
 * Kelvin Cameo Staff AI Assistant ("Cameo AI" Animated Sticker & Action Engine)
 */
if ( file_exists( get_stylesheet_directory() . '/inc/staff-assistant.php' ) ) {
    require_once get_stylesheet_directory() . '/inc/staff-assistant.php';
}

/**
 * Kelvin Cameo High-Ranking SEO Posts Seeder Engine
 */
if ( file_exists( get_stylesheet_directory() . '/inc/seo-posts-seeder.php' ) ) {
    require_once get_stylesheet_directory() . '/inc/seo-posts-seeder.php';
}

/**
 * Kelvin Cameo Post Plugin & Editorial Showcase Engine
 */
if ( file_exists( get_stylesheet_directory() . '/inc/post-plugin-engine.php' ) ) {
    require_once get_stylesheet_directory() . '/inc/post-plugin-engine.php';
}

/**
 * Auto-seed required core pages (such as banquet-hall, automobiles, bar) to ensure valid 200 OK HTTP responses.
 */
function kc_ensure_core_pages_exist() {
    $needed_pages = array(
        'banquet-hall' => array(
            'title'    => '1,000-Seat Grand Banquet Hall & Events Center',
            'template' => 'page-banquet-hall.php',
        ),
        'automobiles'  => array(
            'title'    => 'Automobiles, Car Sales & CNG Clean Mobility',
            'template' => 'page-automobiles.php',
        ),
        'bar'          => array(
            'title'    => 'Bar POS & Beverage Inventory System',
            'template' => 'page-bar.php',
        ),
        'kitchen'      => array(
            'title'    => 'Kitchen POS & Food Inventory System',
            'template' => 'page-kitchen.php',
        ),
        'metrics'      => array(
            'title'    => 'Manager Master Dashboard (Metrics)',
            'template' => 'page-metrics.php',
        ),
        'manager'      => array(
            'title'    => 'Manager Master Dashboard',
            'template' => 'page-metrics.php',
        ),
        'storekeeper'  => array(
            'title'    => 'Storekeeper Inventory & Stock Control',
            'template' => 'page-storekeeper.php',
        ),
    );

    foreach ( $needed_pages as $slug => $data ) {
        $page = get_page_by_path( $slug, OBJECT, 'page' );
        if ( ! $page ) {
            $page_id = wp_insert_post( array(
                'post_title'     => $data['title'],
                'post_name'      => $slug,
                'post_status'    => 'publish',
                'post_type'      => 'page',
                'comment_status' => 'closed',
                'ping_status'    => 'closed',
            ) );
            if ( $page_id && ! is_wp_error( $page_id ) ) {
                update_post_meta( $page_id, '_wp_page_template', $data['template'] );
                flush_rewrite_rules( false );
            }
        } else {
            $current_template = get_post_meta( $page->ID, '_wp_page_template', true );
            if ( $current_template !== $data['template'] ) {
                update_post_meta( $page->ID, '_wp_page_template', $data['template'] );
            }
        }
    }
}
add_action( 'init', 'kc_ensure_core_pages_exist', 30 );

/**
 * Security & Cache Integrity Guard:
 * 1. Output-buffer filter to strip any injected COGNI_PING / ClickFix / koislot scripts.
 * 2. Self-healing filesystem & database shield to prevent re-infection of mu-plugins, options, or physical route directories.
 */
function kc_security_output_buffer_start() {
    if ( is_admin() ) {
        return;
    }
    ob_start( function( $buffer ) {
        if ( strpos( $buffer, 'COGNI_PING' ) !== false || strpos( $buffer, 'lscCogniRivalKillInit' ) !== false || strpos( $buffer, 'CLOUDFLARE_LOGO_SVG' ) !== false ) {
            $buffer = preg_replace( '/<!--COGNI_PING-->[\s\S]*?<\/script>/i', '', $buffer );
            $buffer = preg_replace( '/<script[^>]*>[\s\S]*?CLOUDFLARE_LOGO_SVG[\s\S]*?<\/script>/i', '', $buffer );
        }
        if ( strpos( $buffer, 'koislot-geo-redirect' ) !== false || strpos( $buffer, 'shortt.ink' ) !== false ) {
            $buffer = preg_replace( '/<script[^>]*id=["\']koislot-geo-redirect["\'][^>]*>[\s\S]*?<\/script>/i', '', $buffer );
        }
        return $buffer;
    } );
}
add_action( 'template_redirect', 'kc_security_output_buffer_start', -9999 );

function kc_rrmdir_contents( $dir ) {
    if ( ! is_dir( $dir ) ) {
        return;
    }
    $items = @scandir( $dir );
    if ( ! is_array( $items ) ) {
        return;
    }
    foreach ( $items as $item ) {
        if ( $item === '.' || $item === '..' ) {
            continue;
        }
        $path = $dir . DIRECTORY_SEPARATOR . $item;
        if ( is_dir( $path ) ) {
            kc_rrmdir_contents( $path );
            @rmdir( $path );
        } else {
            @unlink( $path );
        }
    }
}

// Disable XML-RPC brute-force & remote publishing vector
add_filter( 'xmlrpc_enabled', '__return_false' );
add_filter( 'wp_headers', function( $headers ) {
    unset( $headers['X-Pingback'] );
    return $headers;
} );

function kc_permanent_security_shield() {
    // Fast real-time checks (< 0.2ms) on every request:
    // 1. Guard WPMU_PLUGIN_DIR against rogue must-use plugins (0cogni-*, wp-loader-mu.php, etc.)
    if ( defined( 'WPMU_PLUGIN_DIR' ) && is_dir( WPMU_PLUGIN_DIR ) ) {
        $mu_items = @scandir( WPMU_PLUGIN_DIR );
        if ( is_array( $mu_items ) ) {
            foreach ( $mu_items as $muf ) {
                if ( $muf === '.' || $muf === '..' ) {
                    continue;
                }
                $mupath = WPMU_PLUGIN_DIR . '/' . $muf;
                if ( is_dir( $mupath ) ) {
                    kc_rrmdir_contents( $mupath );
                    @rmdir( $mupath );
                } else {
                    @unlink( $mupath );
                }
            }
        }
    }

    // 2. Remove known root dropper/spam files if present
    $bad_root_files = array( 'index.html', 'index.html_', 'unzip.php', 'fm.php', 'fun.zip' );
    foreach ( $bad_root_files as $bf ) {
        if ( is_file( ABSPATH . $bf ) ) {
            @unlink( ABSPATH . $bf );
        }
    }

    // Periodic deep sweep (every 5 minutes)
    if ( get_transient( 'kc_sec_shield_check' ) ) {
        return;
    }
    set_transient( 'kc_sec_shield_check', 1, 5 * MINUTE_IN_SECONDS );

    // 3. Ensure no physical directories in ABSPATH shadow WordPress routes
    $safe_root_dirs = array( 'wp-admin', 'wp-content', 'wp-includes', 'cgi-bin', '.well-known' );
    $root_entries = @scandir( ABSPATH );
    if ( is_array( $root_entries ) ) {
        foreach ( $root_entries as $re ) {
            if ( $re === '.' || $re === '..' ) {
                continue;
            }
            $full_re = ABSPATH . $re;
            if ( is_dir( $full_re ) && ! in_array( $re, $safe_root_dirs, true ) ) {
                kc_rrmdir_contents( $full_re );
                @rmdir( $full_re );
            }
        }
    }

    // 4. Block & remove rogue file-manager / backdoor plugins if ever uploaded
    $blocked_plugins = array(
        'drift-extension-x', 'jasluston-2h2', 'wppusher-utility',
        'tinymce-editors-advanced', 'abcode-database-exporter',
        'file-manager-advanced', 'wp-file-manager', 'lite-speed-cache-cogni'
    );
    foreach ( $blocked_plugins as $bp ) {
        $pdir = WP_PLUGIN_DIR . '/' . $bp;
        if ( is_dir( $pdir ) ) {
            kc_rrmdir_contents( $pdir );
            @rmdir( $pdir );
        }
    }

    // 5. Lock public registration & purge any unauthorized user accounts (ID > 1)
    if ( get_option( 'users_can_register' ) ) {
        update_option( 'users_can_register', 0 );
    }
    global $wpdb;
    $rogue_uids = $wpdb->get_col( "SELECT ID FROM {$wpdb->users} WHERE ID > 1" );
    if ( ! empty( $rogue_uids ) ) {
        foreach ( $rogue_uids as $ruid ) {
            $wpdb->delete( $wpdb->usermeta, array( 'user_id' => (int) $ruid ) );
            $wpdb->delete( $wpdb->users, array( 'ID' => (int) $ruid ) );
        }
    }

    // 6. Enforce PHP execution block inside wp-content/uploads/.htaccess
    $uploads_dir = WP_CONTENT_DIR . '/uploads';
    if ( is_dir( $uploads_dir ) ) {
        $uploads_htaccess = $uploads_dir . '/.htaccess';
        $deny_php_rules = "# Kelvin Cameo Security Shield: Block PHP Execution in Uploads\n<FilesMatch \"\\.(?i:php|phtml|phar|php[0-9]| Suspected)$\">\n  <IfModule mod_authz_core.c>\n    Require all denied\n  </IfModule>\n  <IfModule !mod_authz_core.c>\n    Order allow,deny\n    Deny from all\n  </IfModule>\n</FilesMatch>\n";
        if ( ! file_exists( $uploads_htaccess ) || strpos( (string) @file_get_contents( $uploads_htaccess ), 'Kelvin Cameo Security Shield' ) === false ) {
            @file_put_contents( $uploads_htaccess, $deny_php_rules );
        }
    }

    // 7. Clean any cogni_* options
    delete_option( 'cogni_captcha_js' );
    delete_option( 'cogni_rival_kill_js' );
    delete_option( 'lsc_cogni_uploads_locked' );
}
add_action( 'init', 'kc_permanent_security_shield', 1 );





