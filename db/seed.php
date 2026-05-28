<?php
declare(strict_types=1);

/**
 * OLH Portal — content seeder.
 *
 * Populates blocks + block_items + settings to match the EXACT content
 * currently hardcoded in the static HTML pages (index, services, fleet, contact),
 * and copies every referenced image into the media library via Media::ingest()
 * (which deduplicates by SHA-256 and converts JPEG/PNG/AVIF to WebP).
 *
 * Usage:
 *   php portal/db/seed.php           # idempotent — only writes blocks that are empty
 *   php portal/db/seed.php --force   # overwrite existing block content
 */

require __DIR__ . '/../bootstrap.php';

use Olh\Portal\BlockRegistry;
use Olh\Portal\Db;
use Olh\Portal\Media;
use Olh\Portal\Repository\BlockItemRepo;
use Olh\Portal\Repository\BlockRepo;
use Olh\Portal\Repository\PageRepo;
use Olh\Portal\Repository\SettingsRepo;

$FORCE = in_array('--force', $argv, true);
$PUBLIC_IMAGES = realpath(__DIR__ . '/../../images') ?: (__DIR__ . '/../../images');
$logPath = PORTAL_STORAGE . '/logs/seed.log';
$LOG = fopen($logPath, 'a');
function logln(string $s): void {
    global $LOG;
    $line = '[' . date('Y-m-d H:i:s') . "] {$s}\n";
    fwrite(STDOUT, $line);
    if ($LOG) fwrite($LOG, $line);
}

logln('==== seed start' . ($FORCE ? ' (force)' : '') . ' ====');

$mediaCache = [];
function mediaId(string $relName, ?string $alt = null): ?int {
    global $mediaCache, $PUBLIC_IMAGES;
    if (isset($mediaCache[$relName])) return $mediaCache[$relName];
    $abs = $PUBLIC_IMAGES . DIRECTORY_SEPARATOR . $relName;
    if (!is_file($abs)) {
        logln("WARN missing image: {$relName}");
        return null;
    }
    try {
        $row = Media::ingest($abs, $alt);
        $id  = (int)$row['id'];
        $mediaCache[$relName] = $id;
        return $id;
    } catch (\Throwable $e) {
        logln("ERR media ingest {$relName}: " . $e->getMessage());
        return null;
    }
}

/**
 * Upsert a block by (page_slug, key). When $FORCE is false and block already has
 * content/items, the block is skipped.
 */
function upsertSingleton(string $pageSlug, string $blockKey, string $type, int $sortOrder, array $content): void {
    global $FORCE;
    $page = PageRepo::bySlug($pageSlug);
    if (!$page) { logln("ERR no page: {$pageSlug}"); return; }
    $kind = BlockRegistry::type($type)['kind'] ?? 'singleton';
    $existing = BlockRepo::byPageAndKey((int)$page['id'], $blockKey);
    if ($existing && !$FORCE && !empty($existing['content'])) {
        logln("SKIP singleton {$pageSlug}/{$blockKey} (already has content)");
        return;
    }
    $id = BlockRepo::upsert((int)$page['id'], $blockKey, $type, $kind, $sortOrder, $content);
    logln("OK   singleton {$pageSlug}/{$blockKey} (block_id={$id})");
}

function upsertCollection(string $pageSlug, string $blockKey, string $type, int $sortOrder, array $containerFields, array $items): void {
    global $FORCE;
    $page = PageRepo::bySlug($pageSlug);
    if (!$page) { logln("ERR no page: {$pageSlug}"); return; }
    $existing = BlockRepo::byPageAndKey((int)$page['id'], $blockKey);
    $hasItems = false;
    if ($existing) {
        $hasItems = !empty(BlockItemRepo::byBlock((int)$existing['id']));
    }
    if ($existing && $hasItems && !$FORCE) {
        logln("SKIP collection {$pageSlug}/{$blockKey} (already has items)");
        return;
    }
    $id = BlockRepo::upsert((int)$page['id'], $blockKey, $type, 'collection', $sortOrder, $containerFields);
    // Wipe existing items if forcing
    if ($FORCE && $existing) {
        Db::run('DELETE FROM block_items WHERE block_id = :b', ['b' => $id]);
    }
    foreach ($items as $i => $data) {
        BlockItemRepo::create($id, $data, $i);
    }
    logln("OK   collection {$pageSlug}/{$blockKey} (block_id={$id}, items=" . count($items) . ')');
}

// =============================================================================
// HOME
// =============================================================================
upsertCollection('home', 'hero-slider', 'hero_slider', 0, [], [
    [
        'eyebrow_text'     => 'Premium Car Rentals & Concierge in Lagos',
        'main_heading'     => 'Luxury <strong>Without Limits.</strong>',
        'subheading'       => '',
        'cta_label'        => 'Request a Booking',
        'cta_url'          => 'contact.html',
        'background_image' => mediaId('hero-01.webp', 'Hero — Lagos luxury'),
    ],
    [
        'eyebrow_text'     => 'Private Jets · Yachts · Luxury Cars',
        'main_heading'     => 'Exceptional <strong>experiences.</strong>',
        'subheading'       => '',
        'cta_label'        => 'Speak to Concierge',
        'cta_url'          => 'contact.html',
        'background_image' => mediaId('hero-02.webp', 'Hero — concierge'),
    ],
    [
        'eyebrow_text'     => 'Local & International Mobility',
        'main_heading'     => 'Crafted <strong>for the few.</strong>',
        'subheading'       => '',
        'cta_label'        => 'Make an Enquiry',
        'cta_url'          => 'contact.html',
        'background_image' => mediaId('hero-03.webp', 'Hero — mobility'),
    ],
]);

upsertCollection('home', 'trust-bar', 'trust_bar', 1, [], [
    ['icon_class' => 'bi-shield-check', 'label_text' => 'Verified Fleet'],
    ['icon_class' => 'bi-lock',         'label_text' => 'Private Booking'],
    ['icon_class' => 'bi-person-check', 'label_text' => 'Elite Concierge'],
    ['icon_class' => 'bi-globe2',       'label_text' => 'Global Access'],
]);

upsertSingleton('home', 'brand-intro', 'brand_intro', 2, [
    'section_label'   => 'About Olu Luxury Holdings',
    'heading'         => 'Premium lifestyle & mobility, tailored to you.',
    'body'            => '<p>Olu Luxury Holdings delivers exclusive access to luxury car rentals, yacht charters, and private jet charters in Lagos, Nigeria, designed for those who value comfort, privacy, and excellence. We create seamless, high-end experiences tailored to your lifestyle.</p>',
    'stat_text'       => 'Excellence in every <strong>luxury experience.</strong>',
    'cta_label'       => 'Learn More About Us',
    'cta_url'         => 'about.html',
    'main_image'      => mediaId('home-01.webp'),
    'secondary_image' => mediaId('home-02.webp'),
]);

upsertCollection('home', 'core-services-tabs', 'service_tabs', 3, [], [
    [
        'service_name' => 'Private Jet Charter',
        'icon_class'   => 'bi-airplane',
        'heading'      => 'Fly privately with world-class service',
        'body'         => '<p>Travel on your terms. Our private jet solutions offer unmatched comfort, flexibility, and privacy for business travel, international trips, and VIP transport worldwide.</p>',
        'cta_label'    => 'Explore Jets',
        'cta_url'      => 'services.html#private-jet',
        'image'        => mediaId('private-luxury-jet-airport-terminal.webp'),
    ],
    [
        'service_name' => 'Luxury Car Rentals',
        'icon_class'   => 'bi-car-front',
        'heading'      => 'Drive in unmatched comfort and style',
        'body'         => '<p>Choose from a curated fleet of luxury vehicles for events, executive transfers, weddings, or city explorations. Every vehicle is professionally maintained and delivered with discretion.</p>',
        'cta_label'    => 'Explore Fleet',
        'cta_url'      => 'services.html#luxury-car',
        'image'        => mediaId('c2829c86-2d3b-4087-b281-bd85978d76fa.webp'),
    ],
    [
        'service_name' => 'Yacht Charter',
        'icon_class'   => 'bi-water',
        'heading'      => 'Luxury experiences on the water',
        'body'         => '<p>From private day cruises to multi-day voyages and corporate events on the water, our yacht charter service combines refinement, privacy, and breathtaking settings.</p>',
        'cta_label'    => 'Explore Charter',
        'cta_url'      => 'services.html#yacht',
        'image'        => mediaId('home-04.webp'),
    ],
]);

upsertCollection('home', 'why-choose-us', 'feature_grid', 4, [], [
    ['icon_class' => 'bi-shield-check', 'heading' => 'Premium Verified Fleet',      'description' => '<p>Every vehicle and partner is rigorously vetted to ensure premium standards in every booking.</p>', 'is_featured' => false],
    ['icon_class' => 'bi-lock',         'heading' => 'Fast & Discreet Booking',     'description' => '<p>Seamless, confidential reservations crafted for discerning clients with discretion in mind.</p>',          'is_featured' => false],
    ['icon_class' => 'bi-person-check', 'heading' => 'Tailored Experiences',        'description' => '<p>Every booking is personalised — from chauffeur to itinerary — for a flawless experience.</p>',           'is_featured' => true],
    ['icon_class' => 'bi-headset',      'heading' => 'Dedicated Concierge',         'description' => '<p>A personal concierge team available throughout your booking, end to end.</p>',                              'is_featured' => false],
    ['icon_class' => 'bi-globe2',       'heading' => 'Local & International',       'description' => '<p>Available for requests across Nigeria and destinations worldwide.</p>',                                       'is_featured' => false],
]);

upsertCollection('home', 'experience-accordion', 'accordion', 5, [
    'section_label' => 'Beyond Rentals',
    'heading'       => 'A lifestyle service, not just a rental.',
    'body'          => '<p>We don\'t just rent — we craft experiences. Our concierge approach means every booking is delivered with the care and attention of a personal service.</p>',
    'cta_label'     => 'Make an Enquiry',
    'cta_url'       => 'contact.html',
], [
    ['heading' => 'Tailored For Each Client',     'body' => '<p>No two bookings are the same. We tailor every detail to your preferences, from vehicle and crew to route and onboard touches.</p>', 'is_open' => true],
    ['heading' => 'Premium Verified Partners',    'body' => '<p>Our partners are vetted for safety, service, and condition. Every booking is delivered to a standard you can rely on.</p>',           'is_open' => false],
    ['heading' => 'Discretion & Professionalism', 'body' => '<p>Your booking, identity, and movements remain entirely private. Confidentiality is the baseline, not a feature.</p>',                  'is_open' => false],
]);

upsertSingleton('home', 'showcase-banner', 'rotating_text_banner', 6, [
    'heading_prefix'   => 'Exceptional experiences for',
    'rotating_words'   => ['every journey!', 'every occasion!', 'every client!'],
    'cta_label'        => '',
    'cta_url'          => '',
    'background_image' => mediaId('home-06.webp'),
]);

upsertCollection('home', 'fleet-showcase-grid', 'fleet_showcase_grid', 7, [
    'section_label'       => 'Our Fleet',
    'heading'             => 'A curated selection of jets, cars and yachts.',
    'cta_primary_label'   => 'View Full Fleet',
    'cta_primary_url'     => 'fleet.html',
    'cta_secondary_label' => 'Request a Custom Booking',
    'cta_secondary_url'   => 'contact.html',
], [
    ['icon_class' => 'bi-airplane',  'category_label' => 'Private Jets',        'vehicle_examples' => 'Challenger 605 · Hawker HS-125',                'card_image' => mediaId('hawker.webp'),                                              'card_url' => 'fleet.html#tab-jets'],
    ['icon_class' => 'bi-car-front', 'category_label' => 'Luxury Car Rentals',  'vehicle_examples' => 'Mercedes GLE · Lexus LX600 · V-Class',          'card_image' => mediaId('side-view-young-african-american-businessman-black-suit-is-automobile.webp'), 'card_url' => 'fleet.html#tab-cars'],
    ['icon_class' => 'bi-water',     'category_label' => 'Yacht Charters',      'vehicle_examples' => 'Day cruisers · Motor yachts · Sailing yachts',  'card_image' => mediaId('dubai-marina-with-luxury-yachts-uae.webp'),                 'card_url' => 'fleet.html#tab-yachts'],
]);

upsertSingleton('home', 'enquiry-cta-banner', 'rotating_text_banner', 8, [
    'heading_prefix'   => 'Start your luxury experience',
    'rotating_words'   => ['Book Today.', 'Fly Private.', 'Sail Luxuriously.', 'Drive in Style.'],
    'cta_label'        => 'Make an Enquiry',
    'cta_url'          => 'contact.html',
    'background_image' => mediaId('cta.webp'),
]);

upsertSingleton('home', 'sticky-cta', 'sticky_cta', 9, [
    'message_text' => 'Ready for a luxury experience?',
    'cta_label'    => 'Request a Booking',
    'cta_url'      => 'contact.html',
]);

// =============================================================================
// SERVICES
// =============================================================================
upsertSingleton('services', 'page-hero', 'page_hero', 0, [
    'page_title'       => 'Our Services',
    'background_image' => mediaId('service-bg.webp'),
]);

upsertSingleton('services', 'service-jet', 'service_section', 1, [
    'service_heading' => 'Private Jet Charter in Nigeria',
    'body'            => '<p>Fly privately with comfort, flexibility, and world-class service. Our private jet charter solutions are tailored to your travel needs, ensuring total privacy, efficiency, and an unmatched onboard experience from departure to arrival.</p><p>We arrange access to a range of aircraft, from agile light jets for short hops to ultra-long-range cabins for intercontinental travel, all managed by our dedicated aviation concierge team.</p>',
    'use_cases'       => ['Business Travel', 'International Trips', 'VIP Transport', 'Private Getaways'],
    'fleet_link_text' => 'View our jet fleet',
    'fleet_link_url'  => 'fleet.html#tab-jets',
    'cta_label'       => 'Request a Jet',
    'cta_url'         => 'contact.html',
    'main_image'      => mediaId('service-05.webp'),
    'secondary_image' => mediaId('service-06.webp'),
    'image_side'      => 'left',
]);

upsertSingleton('services', 'service-car', 'service_section', 2, [
    'service_heading' => 'Luxury Car Rentals in Lagos',
    'body'            => '<p>We provide access to a curated selection of luxury and exotic vehicles suitable for any occasion. Every car in our fleet is immaculately maintained, verified, and delivered with white-glove service. Whether you need a statement arrival or a discreet executive transfer, we have the perfect vehicle for you.</p><p>Our fleet spans the world\'s most prestigious marques, from Mercedes GLE and Mercedes V-Class to Lexus LX600 2024, Toyota Prado, and Mercedes C300.</p>',
    'use_cases'       => ['Events', 'Airport Transfers', 'Business Travel', 'Personal Use'],
    'fleet_link_text' => 'Explore the full car fleet',
    'fleet_link_url'  => 'fleet.html#tab-cars',
    'cta_label'       => 'Request a Car',
    'cta_url'         => 'contact.html',
    'main_image'      => mediaId('service-01.webp'),
    'secondary_image' => mediaId('service-02.webp'),
    'image_side'      => 'right',
]);

upsertSingleton('services', 'service-yacht', 'service_section', 3, [
    'service_heading' => 'Yacht Charter in Lagos',
    'body'            => '<p>Experience luxury on water with bespoke yacht charter experiences tailored to your specific needs. Our yacht charter service covers everything from intimate private cruises to large-scale corporate events on the water. Every detail — crew, catering, itinerary — is arranged to perfection.</p><p>We partner with premium operators to ensure your time on the water is nothing short of extraordinary, whether for a few hours or a multi-day voyage.</p>',
    'use_cases'       => ['Private Parties', 'Corporate Events', 'Private Leisure Cruises', 'Personal Use'],
    'fleet_link_text' => 'View our yacht fleet',
    'fleet_link_url'  => 'fleet.html#tab-yachts',
    'cta_label'       => 'Request a Yacht',
    'cta_url'         => 'contact.html',
    'main_image'      => mediaId('service-03.webp'),
    'secondary_image' => mediaId('service-04.webp'),
    'image_side'      => 'left',
]);

upsertSingleton('services', 'enquiry-cta-banner', 'rotating_text_banner', 4, [
    'heading_prefix'   => 'Start your luxury experience',
    'rotating_words'   => ['Book Today.', 'Fly Private.', 'Sail Luxuriously.', 'Drive in Style.'],
    'cta_label'        => 'Make an Enquiry',
    'cta_url'          => 'contact.html',
    'background_image' => mediaId('cta.webp'),
]);

// =============================================================================
// FLEET
// =============================================================================
upsertSingleton('fleet', 'page-hero', 'page_hero', 0, [
    'page_title'       => 'Our Luxury Fleet',
    'background_image' => mediaId('fleet-bg.webp'),
]);

upsertSingleton('fleet', 'fleet-intro', 'intro_block', 1, [
    'section_label' => 'Our Collection',
    'heading'       => 'A Curated Showcase of Exceptional Private Jets, Luxury Cars & Yacht Charters in Nigeria',
    'body'          => '<p>Each vehicle in our collection is selected for craftsmanship, service standards, and presence. Choose from private jets, luxury cars, and yacht charters tailored to your occasion.</p>',
]);

upsertCollection('fleet', 'fleet-jets', 'fleet_card_with_gallery', 2, [
    'category_heading' => 'Private Jets',
], [
    [
        'name'        => 'Hawker HS-125',
        'description' => 'A versatile light business jet delivering reliability and comfort on short to mid-range regional routes.',
        'card_image'  => mediaId('hawker.webp'),
        'gallery'     => array_values(array_filter([
            mediaId('hawker-01.webp'),
            mediaId('hawker-02.webp'),
            mediaId('hawker-03.webp'),
            mediaId('hawker-04.webp'),
        ])),
    ],
    [
        'name'        => 'Challenger 605',
        'description' => 'A long-range heavy jet combining intercontinental capability with executive cabin comfort.',
        'card_image'  => mediaId('private-luxury-jet-airport-terminal.webp'),
        'gallery'     => [],
    ],
    [
        'name'        => 'Heavy Jet Charter',
        'description' => 'On-request access to heavy jets for larger groups and long-haul international travel.',
        'card_image'  => mediaId('jet-03.webp'),
        'gallery'     => [],
    ],
]);

upsertCollection('fleet', 'fleet-cars', 'fleet_card_with_gallery', 3, [
    'category_heading' => 'Luxury Cars',
], [
    [
        'name'        => 'Mercedes GLE 2021',
        'description' => 'A commanding luxury SUV blending athletic performance with refined comfort for any occasion.',
        'card_image'  => mediaId('gle.webp'),
        'gallery'     => array_values(array_filter([
            mediaId('gle-01.webp'), mediaId('gle-02.webp'), mediaId('gle-03.webp'), mediaId('gle-04.webp'),
        ])),
    ],
    [
        'name'        => 'Mercedes C300 2017',
        'description' => 'Sleek executive saloon with turbocharged performance and beautifully crafted hand-finished interior.',
        'card_image'  => mediaId('c300.webp'),
        'gallery'     => array_values(array_filter([
            mediaId('c300-01.webp'), mediaId('c300-02.webp'), mediaId('c300-03.webp'), mediaId('c300-04.webp'),
        ])),
    ],
    [
        'name'        => 'Mercedes V-Class 2022',
        'description' => 'Ultimate luxury MPV offering first-class cabin comfort for group transfers and VIP events.',
        'card_image'  => mediaId('V-class.webp'),
        'gallery'     => array_values(array_filter([
            mediaId('V-class -01.webp'), mediaId('V-class -02.webp'), mediaId('V-class -03.webp'), mediaId('V-class -04.webp'),
        ])),
    ],
    [
        'name'        => 'Lexus LX600 2024',
        'description' => 'Flagship luxury SUV — bold presence, twin-turbo power, and serene executive 4-seat cabin.',
        'card_image'  => mediaId('lexus.webp'),
        'gallery'     => array_values(array_filter([
            mediaId('lexus-01.webp'), mediaId('lexus-02.webp'), mediaId('lexus-03.webp'), mediaId('lexus-04.webp'),
        ])),
    ],
    [
        'name'        => 'Toyota Prado 2018',
        'description' => 'Trusted executive 4x4 built for city luxury and adventurous terrain with equal distinction.',
        'card_image'  => mediaId('silver-prado-fr.webp'),
        'gallery'     => array_values(array_filter([
            mediaId('Grey prado passng.webp'),
            mediaId('Grey prado rear int.webp'),
            mediaId('Grey prado rear view.webp'),
            mediaId('Grey prado side.webp'),
        ])),
    ],
    [
        'name'        => 'Mercedes C300 Black Edition',
        'description' => 'Refined executive saloon, perfect for city transfers, weekend escapes, and VIP arrivals in Lagos.',
        'card_image'  => mediaId('black-on-black.webp'),
        'gallery'     => array_values(array_filter([
            mediaId('black-on-black-01.webp'),
            mediaId('black-on-black-02.webp'),
            mediaId('black-on-black-03.webp'),
            mediaId('black-on-black-05.webp'),
        ])),
    ],
]);

upsertCollection('fleet', 'fleet-yachts', 'fleet_card_simple', 4, [
    'category_heading' => 'Yachts',
], [
    ['name' => 'Private Day Cruiser',      'description' => 'Half-day and full-day private cruises off the Lagos coastline.',   'card_image' => mediaId('y1.webp')],
    ['name' => 'Luxury Motor Yacht',       'description' => 'Refined motor yacht for VIP outings and intimate gatherings.',    'card_image' => mediaId('y2.webp')],
    ['name' => 'Event Charter Vessel',     'description' => 'Larger vessel suited to corporate events and celebrations.',     'card_image' => mediaId('y3.webp')],
    ['name' => 'Classic Sailing Yacht',    'description' => 'Sail charter for a quieter, classic on-water experience.',       'card_image' => mediaId('y4.webp')],
    ['name' => 'Superyacht Charter',       'description' => 'On-request access to superyachts for international itineraries.', 'card_image' => mediaId('y5.webp')],
    ['name' => 'Speed Boat Experience',    'description' => 'Speed boats for quick coastal hops and watersport adventures.',  'card_image' => mediaId('y6.webp')],
]);

upsertSingleton('fleet', 'showcase-banner', 'rotating_text_banner', 5, [
    'heading_prefix'   => 'Every detail. Every journey. Every',
    'rotating_words'   => ['moment elevated.', 'client satisfied.', 'mile in luxury.'],
    'cta_label'        => '',
    'cta_url'          => '',
    'background_image' => mediaId('fleet-01.webp'),
]);

upsertSingleton('fleet', 'bespoke-pricing', 'bespoke_pricing', 6, [
    'section_label' => 'Bespoke Pricing',
    'heading'       => 'Every luxury experience is exclusively tailored for you.',
    'body'          => '<p>Our bespoke approach means pricing is built around your specific brief — vehicle, duration, destinations, crew, and service touches. Reach out for a tailored quote.</p>',
    'cta_label'     => 'Make an Enquiry',
    'cta_url'       => 'contact.html',
]);

upsertCollection('fleet', 'fleet-faq', 'faq', 7, [
    'section_label' => 'Frequently asked',
    'heading'       => 'Fleet & booking — answers',
], [
    [
        'question' => 'What luxury cars are available to rent in Lagos?',
        'answer'   => '<p>Our luxury car fleet includes the Mercedes GLE, Mercedes V-Class, Lexus LX600 2024, Toyota Prado, Mercedes C300, and a Mercedes C300 Black Edition. We can also source specific marques on request.</p>',
        'is_open'  => true,
    ],
    [
        'question' => 'Which private jets are available for charter in Nigeria?',
        'answer'   => '<p>We arrange access to a range of aircraft, from the Hawker HS-125 light jet to the Challenger 605 long-range jet and additional heavy jets for international itineraries.</p>',
        'is_open'  => false,
    ],
    [
        'question' => 'Can I view the interior and exterior of vehicles before booking?',
        'answer'   => '<p>Yes. Cars in our gallery have full image sets, and on request we can arrange a private viewing or share additional photos and specifications.</p>',
        'is_open'  => false,
    ],
    [
        'question' => 'How do I book a vehicle or jet from the fleet?',
        'answer'   => '<p>Send us an enquiry via the contact page with your dates, location, and preferences. Our concierge team will respond with options and a tailored quote.</p>',
        'is_open'  => false,
    ],
    [
        'question' => 'Is the fleet available outside of Lagos?',
        'answer'   => '<p>Yes. We service requests across Nigeria and arrange international bookings via partner operators.</p>',
        'is_open'  => false,
    ],
]);

upsertSingleton('fleet', 'enquiry-cta-banner', 'rotating_text_banner', 8, [
    'heading_prefix'   => 'Start your luxury experience',
    'rotating_words'   => ['Book Today.', 'Fly Private.', 'Sail Luxuriously.', 'Drive in Style.'],
    'cta_label'        => 'Make an Enquiry',
    'cta_url'          => 'contact.html',
    'background_image' => mediaId('cta.webp'),
]);

// =============================================================================
// CONTACT (phone + address only per scope)
// =============================================================================
upsertSingleton('contact', 'contact-info', 'contact_info', 0, [
    'phone_display'   => '+234 808 345 5988',
    'phone_tel'       => '+2348083455988',
    'whatsapp'        => '2348083455988',
    'address_line'    => '',
    'address_city'    => 'Lagos',
    'address_country' => 'NG',
]);

// =============================================================================
// GLOBAL SETTINGS — brand contact, social, footer
// =============================================================================
$existingContact = SettingsRepo::get('brand.contact', []);
if ($FORCE || empty($existingContact['phone'])) {
    SettingsRepo::set('brand.contact', [
        'phone'            => '+234 808 345 5988',
        'phone_tel'        => '+2348083455988',
        'email'            => 'info@olhmobilityservices.com',
        'whatsapp'         => '2348083455988',
        'address_locality' => 'Lagos',
        'address_country'  => 'NG',
        'full_address'     => '',
    ]);
    logln('OK   settings brand.contact');
} else {
    logln('SKIP settings brand.contact');
}

if ($FORCE || empty(SettingsRepo::get('brand.social', []))) {
    SettingsRepo::set('brand.social', [
        ['platform' => 'Instagram',   'url' => 'https://www.instagram.com/'],
        ['platform' => 'Twitter / X', 'url' => 'https://twitter.com/'],
        ['platform' => 'LinkedIn',    'url' => 'https://www.linkedin.com/'],
    ]);
    logln('OK   settings brand.social');
} else {
    logln('SKIP settings brand.social');
}

$existingFooter = SettingsRepo::get('brand.footer', []);
if ($FORCE || empty($existingFooter['tagline'])) {
    SettingsRepo::set('brand.footer', [
        'tagline'        => 'Private jets, luxury car rentals & yacht charters in Lagos & beyond.',
        'copyright_year' => (int)date('Y'),
    ]);
    logln('OK   settings brand.footer');
} else {
    logln('SKIP settings brand.footer');
}

logln('==== seed end ====');
if ($LOG) fclose($LOG);
