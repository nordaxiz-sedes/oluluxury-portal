<?php
declare(strict_types=1);

namespace Olh\Portal;

/**
 * Block registry — schema for every block type used by the CMS.
 * Drives the generic singleton/collection block editor.
 *
 * Field types:
 *   text             — single-line plain text
 *   textarea         — multi-line plain text
 *   html_inline      — single-line text allowing <strong>, <em> only (rendered as-is)
 *   url_internal     — relative URL (contact.html, fleet.html#tab-jets, ...) or anchor
 *   url_external     — full URL with scheme
 *   media            — single media id
 *   media_collection — array of media ids (gallery)
 *   array_text       — array of plain-text strings (rotating words, use-case chips)
 *   icon_class       — icon class string (Bootstrap icon e.g. "bi-airplane")
 *   select           — one of `options`
 *   boolean          — checkbox
 */
final class BlockRegistry
{
    public static function types(): array {
        return [

            // ---- HERO SLIDER (home) ---------------------------------------
            'hero_slider' => [
                'label' => 'Hero slider',
                'kind'  => 'collection',
                'description' => 'Rotating fullscreen hero. Each item is a slide.',
                'container_fields' => [],
                'item_label' => 'Slide',
                'item_fields' => [
                    'eyebrow_text'     => ['type' => 'text',        'label' => 'Eyebrow text', 'max' => 120],
                    'main_heading'     => ['type' => 'html_inline', 'label' => 'Main heading', 'max' => 200, 'required' => true],
                    'subheading'       => ['type' => 'text',        'label' => 'Subheading',   'max' => 200],
                    'cta_label'        => ['type' => 'text',        'label' => 'Button label', 'max' => 60, 'required' => true],
                    'cta_url'          => ['type' => 'url_internal','label' => 'Button URL',   'required' => true],
                    'background_image' => ['type' => 'media',       'label' => 'Background image', 'required' => true],
                ],
                'min_items' => 1, 'max_items' => 6,
            ],

            // ---- TRUST BAR (home, services) -------------------------------
            'trust_bar' => [
                'label' => 'Trust bar',
                'kind'  => 'collection',
                'description' => 'Row of icon + short label items.',
                'item_label' => 'Trust item',
                'item_fields' => [
                    'icon_class' => ['type' => 'icon_class', 'label' => 'Icon class', 'required' => true],
                    'label_text' => ['type' => 'text', 'label' => 'Label', 'max' => 60, 'required' => true],
                ],
                'min_items' => 1, 'max_items' => 8,
            ],

            // ---- BRAND INTRO (home) ---------------------------------------
            'brand_intro' => [
                'label' => 'Brand intro',
                'kind'  => 'singleton',
                'fields' => [
                    'section_label'   => ['type' => 'text', 'label' => 'Section eyebrow', 'max' => 80],
                    'heading'         => ['type' => 'text', 'label' => 'Heading', 'max' => 200, 'required' => true],
                    'body'            => ['type' => 'rich_text', 'label' => 'Body', 'max' => 6000, 'required' => true],
                    'stat_text'       => ['type' => 'html_inline', 'label' => 'Stat / footer line', 'max' => 200],
                    'cta_label'       => ['type' => 'text', 'label' => 'CTA label', 'max' => 60],
                    'cta_url'         => ['type' => 'url_internal', 'label' => 'CTA URL'],
                    'main_image'      => ['type' => 'media', 'label' => 'Main image', 'required' => true],
                    'secondary_image' => ['type' => 'media', 'label' => 'Secondary image'],
                ],
            ],

            // ---- SERVICE TABS (home) --------------------------------------
            'service_tabs' => [
                'label' => 'Service tabs (3-tab core services)',
                'kind'  => 'collection',
                'item_label' => 'Service tab',
                'item_fields' => [
                    'service_name' => ['type' => 'text', 'label' => 'Service name', 'max' => 80, 'required' => true],
                    'icon_class'   => ['type' => 'icon_class', 'label' => 'Icon class'],
                    'heading'      => ['type' => 'text', 'label' => 'Heading', 'max' => 200, 'required' => true],
                    'body'         => ['type' => 'rich_text', 'label' => 'Body', 'max' => 3000, 'required' => true],
                    'cta_label'    => ['type' => 'text', 'label' => 'CTA label', 'max' => 60],
                    'cta_url'      => ['type' => 'url_internal', 'label' => 'CTA URL'],
                    'image'        => ['type' => 'media', 'label' => 'Tab image', 'required' => true],
                ],
                'min_items' => 1, 'max_items' => 6,
            ],

            // ---- FEATURE GRID (Why Choose Us) -----------------------------
            'feature_grid' => [
                'label' => 'Feature grid (Why choose us)',
                'kind'  => 'collection',
                'item_label' => 'Feature',
                'item_fields' => [
                    'icon_class'  => ['type' => 'icon_class', 'label' => 'Icon class'],
                    'heading'     => ['type' => 'text', 'label' => 'Heading', 'max' => 100, 'required' => true],
                    'description' => ['type' => 'rich_text', 'label' => 'Description', 'max' => 600, 'required' => true],
                    'is_featured' => ['type' => 'boolean', 'label' => 'Featured (highlighted card)'],
                ],
                'min_items' => 1, 'max_items' => 8,
            ],

            // ---- ACCORDION (Experience / Lifestyle) -----------------------
            'accordion' => [
                'label' => 'Accordion section',
                'kind'  => 'collection',
                'container_fields' => [
                    'section_label' => ['type' => 'text', 'label' => 'Section eyebrow', 'max' => 80],
                    'heading'       => ['type' => 'text', 'label' => 'Heading', 'max' => 200, 'required' => true],
                    'body'          => ['type' => 'rich_text', 'label' => 'Intro body', 'max' => 3000],
                    'cta_label'     => ['type' => 'text', 'label' => 'CTA label', 'max' => 60],
                    'cta_url'       => ['type' => 'url_internal', 'label' => 'CTA URL'],
                ],
                'item_label' => 'Accordion item',
                'item_fields' => [
                    'heading' => ['type' => 'text', 'label' => 'Item heading', 'max' => 200, 'required' => true],
                    'body'    => ['type' => 'rich_text', 'label' => 'Item body', 'max' => 3000, 'required' => true],
                    'is_open' => ['type' => 'boolean', 'label' => 'Open by default'],
                ],
                'min_items' => 1, 'max_items' => 8,
            ],

            // ---- ROTATING TEXT BANNER (showcase + enquiry CTA) ------------
            'rotating_text_banner' => [
                'label' => 'Rotating text banner',
                'kind'  => 'singleton',
                'fields' => [
                    'heading_prefix'   => ['type' => 'text', 'label' => 'Heading prefix', 'max' => 200, 'required' => true],
                    'rotating_words'   => ['type' => 'array_text', 'label' => 'Rotating phrases', 'min' => 1, 'max' => 8],
                    'cta_label'        => ['type' => 'text', 'label' => 'CTA label', 'max' => 60],
                    'cta_url'          => ['type' => 'url_internal', 'label' => 'CTA URL'],
                    'background_image' => ['type' => 'media', 'label' => 'Background image', 'required' => true],
                ],
            ],

            // ---- FLEET SHOWCASE GRID (home) -------------------------------
            'fleet_showcase_grid' => [
                'label' => 'Fleet showcase grid (3 category cards)',
                'kind'  => 'collection',
                'container_fields' => [
                    'section_label' => ['type' => 'text', 'label' => 'Section eyebrow', 'max' => 80],
                    'heading'       => ['type' => 'text', 'label' => 'Heading', 'max' => 200],
                    'cta_primary_label'   => ['type' => 'text', 'label' => 'Primary CTA label', 'max' => 60],
                    'cta_primary_url'     => ['type' => 'url_internal', 'label' => 'Primary CTA URL'],
                    'cta_secondary_label' => ['type' => 'text', 'label' => 'Secondary CTA label', 'max' => 60],
                    'cta_secondary_url'   => ['type' => 'url_internal', 'label' => 'Secondary CTA URL'],
                ],
                'item_label' => 'Category card',
                'item_fields' => [
                    'icon_class'       => ['type' => 'icon_class', 'label' => 'Icon class'],
                    'category_label'   => ['type' => 'text', 'label' => 'Category label', 'max' => 80, 'required' => true],
                    'vehicle_examples' => ['type' => 'text', 'label' => 'Vehicle examples', 'max' => 200],
                    'card_image'       => ['type' => 'media', 'label' => 'Card image', 'required' => true],
                    'card_url'         => ['type' => 'url_internal', 'label' => 'Card link URL'],
                ],
                'min_items' => 1, 'max_items' => 6,
            ],

            // ---- STICKY CTA (home) ----------------------------------------
            'sticky_cta' => [
                'label' => 'Sticky sidebar CTA',
                'kind'  => 'singleton',
                'fields' => [
                    'message_text' => ['type' => 'text', 'label' => 'Message', 'max' => 200, 'required' => true],
                    'cta_label'    => ['type' => 'text', 'label' => 'Link text', 'max' => 60, 'required' => true],
                    'cta_url'      => ['type' => 'url_internal', 'label' => 'Link URL', 'required' => true],
                ],
            ],

            // ---- PAGE HERO (services, fleet) ------------------------------
            'page_hero' => [
                'label' => 'Page hero / banner',
                'kind'  => 'singleton',
                'fields' => [
                    'page_title'       => ['type' => 'text', 'label' => 'Page title', 'max' => 200, 'required' => true],
                    'background_image' => ['type' => 'media', 'label' => 'Background image', 'required' => true],
                ],
            ],

            // ---- SERVICE SECTION (services jet/car/yacht) -----------------
            'service_section' => [
                'label' => 'Service section (image + text + use cases)',
                'kind'  => 'singleton',
                'fields' => [
                    'service_heading' => ['type' => 'text', 'label' => 'Service heading', 'max' => 200, 'required' => true],
                    'body'            => ['type' => 'rich_text', 'label' => 'Body', 'max' => 6000, 'required' => true],
                    'use_cases'       => ['type' => 'array_text', 'label' => 'Use cases (chips)', 'min' => 0, 'max' => 10],
                    'fleet_link_text' => ['type' => 'text', 'label' => 'Fleet link text', 'max' => 100],
                    'fleet_link_url'  => ['type' => 'url_internal', 'label' => 'Fleet link URL'],
                    'cta_label'       => ['type' => 'text', 'label' => 'CTA label', 'max' => 60],
                    'cta_url'         => ['type' => 'url_internal', 'label' => 'CTA URL'],
                    'main_image'      => ['type' => 'media', 'label' => 'Main image', 'required' => true],
                    'secondary_image' => ['type' => 'media', 'label' => 'Secondary image'],
                    'image_side'      => ['type' => 'select', 'label' => 'Image side', 'options' => ['left' => 'Left', 'right' => 'Right']],
                ],
            ],

            // ---- INTRO BLOCK (fleet) --------------------------------------
            'intro_block' => [
                'label' => 'Intro block',
                'kind'  => 'singleton',
                'fields' => [
                    'section_label' => ['type' => 'text', 'label' => 'Section eyebrow', 'max' => 80],
                    'heading'       => ['type' => 'text', 'label' => 'Heading', 'max' => 300, 'required' => true],
                    'body'          => ['type' => 'textarea', 'label' => 'Body', 'max' => 3000],
                ],
            ],

            // ---- FLEET CARD WITH GALLERY (fleet jets, fleet cars) ---------
            'fleet_card_with_gallery' => [
                'label' => 'Fleet card collection (with galleries)',
                'kind'  => 'collection',
                'container_fields' => [
                    'category_heading' => ['type' => 'text', 'label' => 'Category heading', 'max' => 120],
                ],
                'item_label' => 'Vehicle',
                'item_fields' => [
                    'name'        => ['type' => 'text', 'label' => 'Vehicle name', 'max' => 120, 'required' => true],
                    'description' => ['type' => 'textarea', 'label' => 'Short description', 'max' => 400, 'required' => true],
                    'card_image'  => ['type' => 'media', 'label' => 'Card cover image', 'required' => true],
                    'gallery'     => ['type' => 'media_collection', 'label' => 'Gallery images', 'max' => 12],
                ],
                'min_items' => 1, 'max_items' => 20,
            ],

            // ---- FLEET CARD SIMPLE (fleet yachts) -------------------------
            'fleet_card_simple' => [
                'label' => 'Fleet card collection (simple, no gallery)',
                'kind'  => 'collection',
                'container_fields' => [
                    'category_heading' => ['type' => 'text', 'label' => 'Category heading', 'max' => 120],
                ],
                'item_label' => 'Item',
                'item_fields' => [
                    'name'        => ['type' => 'text', 'label' => 'Name', 'max' => 120, 'required' => true],
                    'description' => ['type' => 'textarea', 'label' => 'Short description', 'max' => 400],
                    'card_image'  => ['type' => 'media', 'label' => 'Card image', 'required' => true],
                ],
                'min_items' => 1, 'max_items' => 20,
            ],

            // ---- BESPOKE PRICING (fleet) ----------------------------------
            'bespoke_pricing' => [
                'label' => 'Bespoke pricing section',
                'kind'  => 'singleton',
                'fields' => [
                    'section_label' => ['type' => 'text', 'label' => 'Section eyebrow', 'max' => 80],
                    'heading'       => ['type' => 'text', 'label' => 'Heading', 'max' => 300, 'required' => true],
                    'body'          => ['type' => 'rich_text', 'label' => 'Body', 'max' => 4000],
                    'cta_label'     => ['type' => 'text', 'label' => 'CTA label', 'max' => 60],
                    'cta_url'       => ['type' => 'url_internal', 'label' => 'CTA URL'],
                ],
            ],

            // ---- FAQ (fleet) ----------------------------------------------
            'faq' => [
                'label' => 'FAQ section',
                'kind'  => 'collection',
                'container_fields' => [
                    'section_label' => ['type' => 'text', 'label' => 'Section eyebrow', 'max' => 80],
                    'heading'       => ['type' => 'text', 'label' => 'Heading', 'max' => 200],
                ],
                'item_label' => 'Question',
                'item_fields' => [
                    'question' => ['type' => 'text', 'label' => 'Question', 'max' => 300, 'required' => true],
                    'answer'   => ['type' => 'rich_text', 'label' => 'Answer', 'max' => 6000, 'required' => true],
                    'is_open'  => ['type' => 'boolean', 'label' => 'Open by default'],
                ],
                'min_items' => 1, 'max_items' => 30,
            ],

            // ---- CONTACT INFO (contact page — phone + address only) -------
            'contact_info' => [
                'label' => 'Contact information (phone + address)',
                'kind'  => 'singleton',
                'fields' => [
                    'phone_display' => ['type' => 'text', 'label' => 'Phone (display)', 'max' => 60, 'required' => true],
                    'phone_tel'     => ['type' => 'text', 'label' => 'Phone (tel: link, digits only)', 'max' => 30, 'required' => true],
                    'whatsapp'      => ['type' => 'text', 'label' => 'WhatsApp (optional, digits only)', 'max' => 30],
                    'address_line'  => ['type' => 'text', 'label' => 'Address line', 'max' => 300],
                    'address_city'  => ['type' => 'text', 'label' => 'City', 'max' => 80],
                    'address_country' => ['type' => 'text', 'label' => 'Country', 'max' => 80],
                ],
            ],
        ];
    }

    public static function type(string $key): ?array {
        return self::types()[$key] ?? null;
    }

    /**
     * Page layout — which blocks belong on which page, in what order.
     * Used by the page editor to render the canonical block list, and by the seeder.
     */
    public static function pageLayout(): array {
        return [
            'home' => [
                ['key' => 'hero-slider',          'type' => 'hero_slider',          'label' => 'Hero slider'],
                ['key' => 'trust-bar',            'type' => 'trust_bar',            'label' => 'Trust bar'],
                ['key' => 'brand-intro',          'type' => 'brand_intro',          'label' => 'Brand intro'],
                ['key' => 'core-services-tabs',   'type' => 'service_tabs',         'label' => 'Core services tabs'],
                ['key' => 'why-choose-us',        'type' => 'feature_grid',         'label' => 'Why choose us grid'],
                ['key' => 'experience-accordion', 'type' => 'accordion',            'label' => 'Experience accordion'],
                ['key' => 'showcase-banner',      'type' => 'rotating_text_banner', 'label' => 'Showcase banner'],
                ['key' => 'fleet-showcase-grid',  'type' => 'fleet_showcase_grid',  'label' => 'Fleet showcase grid'],
                ['key' => 'enquiry-cta-banner',   'type' => 'rotating_text_banner', 'label' => 'Enquiry CTA banner'],
                ['key' => 'sticky-cta',           'type' => 'sticky_cta',           'label' => 'Sticky sidebar CTA'],
            ],
            'services' => [
                ['key' => 'page-hero',            'type' => 'page_hero',            'label' => 'Page hero'],
                ['key' => 'service-jet',          'type' => 'service_section',      'label' => 'Private jet charter'],
                ['key' => 'service-car',          'type' => 'service_section',      'label' => 'Luxury car rentals'],
                ['key' => 'service-yacht',        'type' => 'service_section',      'label' => 'Yacht charter'],
                ['key' => 'enquiry-cta-banner',   'type' => 'rotating_text_banner', 'label' => 'Enquiry CTA banner'],
            ],
            'fleet' => [
                ['key' => 'page-hero',          'type' => 'page_hero',                'label' => 'Page hero'],
                ['key' => 'fleet-intro',        'type' => 'intro_block',              'label' => 'Fleet intro'],
                ['key' => 'fleet-jets',         'type' => 'fleet_card_with_gallery',  'label' => 'Jets collection'],
                ['key' => 'fleet-cars',         'type' => 'fleet_card_with_gallery',  'label' => 'Cars collection'],
                ['key' => 'fleet-yachts',       'type' => 'fleet_card_simple',        'label' => 'Yachts collection'],
                ['key' => 'showcase-banner',    'type' => 'rotating_text_banner',     'label' => 'Showcase banner'],
                ['key' => 'bespoke-pricing',    'type' => 'bespoke_pricing',          'label' => 'Bespoke pricing'],
                ['key' => 'fleet-faq',          'type' => 'faq',                      'label' => 'FAQ'],
                ['key' => 'enquiry-cta-banner', 'type' => 'rotating_text_banner',     'label' => 'Enquiry CTA banner'],
            ],
            'contact' => [
                ['key' => 'contact-info', 'type' => 'contact_info', 'label' => 'Contact information'],
            ],
        ];
    }

    /**
     * Validate + sanitize a values payload against a field map.
     * Returns ['errors' => [...], 'clean' => [...]].
     */
    public static function validate(array $fieldMap, array $values): array {
        $errors = [];
        $clean  = [];
        foreach ($fieldMap as $name => $spec) {
            $type     = $spec['type'];
            $required = !empty($spec['required']);
            $label    = $spec['label'] ?? $name;
            $raw      = $values[$name] ?? null;

            switch ($type) {
                case 'text':
                case 'html_inline':
                case 'url_internal':
                case 'url_external':
                case 'icon_class':
                    $v = is_string($raw) ? trim($raw) : '';
                    if ($required && $v === '') { $errors[$name] = "{$label} is required."; break; }
                    if (!empty($spec['max']) && mb_strlen($v) > (int)$spec['max']) {
                        $errors[$name] = "{$label} is too long (max {$spec['max']}).";
                        break;
                    }
                    if ($type === 'html_inline') {
                        $v = strip_tags($v, ['strong', 'em', 'br']);
                    }
                    $clean[$name] = $v;
                    break;

                case 'textarea':
                    $v = is_string($raw) ? trim($raw) : '';
                    if ($required && $v === '') { $errors[$name] = "{$label} is required."; break; }
                    if (!empty($spec['max']) && mb_strlen($v) > (int)$spec['max']) {
                        $errors[$name] = "{$label} is too long (max {$spec['max']}).";
                        break;
                    }
                    $clean[$name] = $v;
                    break;

                case 'rich_text':
                    $v = is_string($raw) ? trim($raw) : '';
                    if ($required && trim(strip_tags($v)) === '') { $errors[$name] = "{$label} is required."; break; }
                    // Sanitize: keep only a small allowlist of inline tags.
                    $v = self::sanitizeRichText($v);
                    if (!empty($spec['max']) && mb_strlen($v) > (int)$spec['max']) {
                        $errors[$name] = "{$label} is too long (max {$spec['max']}).";
                        break;
                    }
                    $clean[$name] = $v;
                    break;

                case 'password':
                    $clean[$name] = is_string($raw) ? $raw : '';
                    break;

                case 'media':
                    $v = (int)($raw ?? 0);
                    if ($required && $v <= 0) { $errors[$name] = "{$label} is required."; break; }
                    $clean[$name] = $v ?: null;
                    break;

                case 'media_collection':
                    $arr = is_array($raw) ? $raw : (is_string($raw) ? array_filter(explode(',', $raw)) : []);
                    $ids = [];
                    foreach ($arr as $id) {
                        $id = (int)$id;
                        if ($id > 0) $ids[] = $id;
                    }
                    if (!empty($spec['max']) && count($ids) > (int)$spec['max']) {
                        $errors[$name] = "{$label} accepts at most {$spec['max']} images.";
                        break;
                    }
                    $clean[$name] = $ids;
                    break;

                case 'array_text':
                    $arr = is_array($raw) ? $raw : (is_string($raw) ? preg_split("/\r\n|\n|\r/", $raw) : []);
                    $arr = array_values(array_filter(array_map(fn($s) => trim((string)$s), $arr), fn($s) => $s !== ''));
                    $min = (int)($spec['min'] ?? 0);
                    $max = (int)($spec['max'] ?? 999);
                    if (count($arr) < $min) { $errors[$name] = "{$label} needs at least {$min} entries."; break; }
                    if (count($arr) > $max) { $errors[$name] = "{$label} accepts at most {$max} entries."; break; }
                    $clean[$name] = $arr;
                    break;

                case 'boolean':
                    $clean[$name] = !empty($raw) && $raw !== '0' && $raw !== 'false';
                    break;

                case 'select':
                    $opts = array_keys($spec['options'] ?? []);
                    $v = is_string($raw) ? $raw : '';
                    if ($required && $v === '') { $errors[$name] = "{$label} is required."; break; }
                    if ($v !== '' && !in_array($v, $opts, true)) { $errors[$name] = "{$label} is not a valid choice."; break; }
                    $clean[$name] = $v;
                    break;

                default:
                    $clean[$name] = is_scalar($raw) ? (string)$raw : '';
            }
        }
        return ['errors' => $errors, 'clean' => $clean];
    }

    /**
     * Allowlist sanitizer for rich-text body content. Keeps only a tiny set of
     * inline tags. URLs in <a> tags are restricted to http(s), mailto, tel, or
     * relative paths — javascript: and data: URLs are stripped.
     */
    public static function sanitizeRichText(string $html): string {
        $html = strip_tags($html, '<p><br><strong><b><em><i><a>');
        // Normalize <b>/<i> to <strong>/<em>
        $html = preg_replace('#<(/?)b(\s|>)#i', '<$1strong$2', $html) ?? $html;
        $html = preg_replace('#<(/?)i(\s|>)#i', '<$1em$2', $html) ?? $html;
        // Strip every attribute except href on <a>, then validate href
        $html = preg_replace_callback(
            '#<a\b([^>]*)>#i',
            function ($m) {
                if (preg_match('/href\s*=\s*("([^"]*)"|\'([^\']*)\')/i', $m[1], $hm)) {
                    $href = $hm[2] !== '' ? $hm[2] : $hm[3];
                    $href = trim($href);
                    $okScheme = preg_match('#^(https?:|mailto:|tel:)#i', $href)
                        || str_starts_with($href, '/')
                        || str_starts_with($href, '#')
                        || preg_match('#^[a-z0-9_.\-]+\.html(\#[a-z0-9_-]+)?$#i', $href);
                    if ($okScheme) {
                        $safe = htmlspecialchars($href, ENT_QUOTES, 'UTF-8');
                        return '<a href="' . $safe . '" rel="noopener">';
                    }
                }
                return '';
            },
            $html
        ) ?? $html;
        // Strip every attribute on remaining tags
        $html = preg_replace('#<(p|strong|em|br)\b[^>]*>#i', '<$1>', $html) ?? $html;
        // Collapse multiple <br>
        $html = preg_replace('#(<br\s*/?>\s*){3,}#i', '<br><br>', $html) ?? $html;
        return trim($html);
    }
}
