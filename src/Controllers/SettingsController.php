<?php
declare(strict_types=1);

namespace Olh\Portal\Controllers;

use Olh\Portal\Audit;
use Olh\Portal\Auth;
use Olh\Portal\Csrf;
use Olh\Portal\Repository\SettingsRepo;

final class SettingsController
{
    public function show(): void {
        Auth::requireUser();
        \render('settings/global', [
            'title'   => 'Settings',
            'contact' => SettingsRepo::get('brand.contact', []),
            'social'  => SettingsRepo::get('brand.social', []),
            'footer'  => SettingsRepo::get('brand.footer', []),
        ]);
    }

    public function save(): void {
        Auth::requireUser();
        Csrf::check();

        $contact = [
            'phone'            => trim((string)($_POST['phone'] ?? '')),
            'phone_tel'        => trim((string)($_POST['phone_tel'] ?? '')),
            'email'            => trim((string)($_POST['email'] ?? '')),
            'whatsapp'         => trim((string)($_POST['whatsapp'] ?? '')),
            'address_locality' => trim((string)($_POST['address_locality'] ?? '')),
            'address_country'  => trim((string)($_POST['address_country'] ?? '')),
            'full_address'     => trim((string)($_POST['full_address'] ?? '')),
        ];

        $social = [];
        $platforms = $_POST['social_platform'] ?? [];
        $urls      = $_POST['social_url'] ?? [];
        if (is_array($platforms)) {
            foreach ($platforms as $i => $p) {
                $u = trim((string)($urls[$i] ?? ''));
                $p = trim((string)$p);
                if ($p !== '' && $u !== '') {
                    $social[] = ['platform' => $p, 'url' => $u];
                }
            }
        }

        $footer = [
            'tagline'        => trim((string)($_POST['footer_tagline'] ?? '')),
            'copyright_year' => (int)($_POST['footer_year'] ?? date('Y')),
        ];

        SettingsRepo::set('brand.contact', $contact);
        SettingsRepo::set('brand.social',  $social);
        SettingsRepo::set('brand.footer',  $footer);
        Audit::log('settings.update', 'settings', null, ['keys' => ['brand.contact', 'brand.social', 'brand.footer']]);

        \flash_set('success', 'Settings saved.');
        \redirect('/settings');
    }
}
