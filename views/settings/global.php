<?php
/** @var array $contact */ /** @var array $social */ /** @var array $footer */
use Olh\Portal\Csrf;
?>
<div class="page-header">
    <h1 class="page-title">Settings</h1>
    <p class="page-sub">Brand-wide contact info, social links, and footer copy. Used across every page.</p>
</div>

<form method="post" action="<?= e(url('/settings/save')) ?>" class="block-form">
    <?= Csrf::field() ?>

    <div class="card">
        <h2 class="card-title">Contact</h2>
        <div class="grid grid-2">
            <div class="field">
                <label class="label" for="phone">Phone (display)</label>
                <input type="text" id="phone" name="phone" class="input" value="<?= e((string)($contact['phone'] ?? '')) ?>" maxlength="60" placeholder="+234 808 345 5988">
            </div>
            <div class="field">
                <label class="label" for="phone_tel">Phone (tel: link, digits only)</label>
                <input type="text" id="phone_tel" name="phone_tel" class="input" value="<?= e((string)($contact['phone_tel'] ?? '')) ?>" maxlength="30" placeholder="+2348083455988">
            </div>
            <div class="field">
                <label class="label" for="email">Email</label>
                <input type="email" id="email" name="email" class="input" value="<?= e((string)($contact['email'] ?? '')) ?>" maxlength="190" placeholder="info@olhmobilityservices.com">
            </div>
            <div class="field">
                <label class="label" for="whatsapp">WhatsApp (digits only)</label>
                <input type="text" id="whatsapp" name="whatsapp" class="input" value="<?= e((string)($contact['whatsapp'] ?? '')) ?>" maxlength="30" placeholder="2348083455988">
            </div>
            <div class="field">
                <label class="label" for="address_locality">City / locality</label>
                <input type="text" id="address_locality" name="address_locality" class="input" value="<?= e((string)($contact['address_locality'] ?? '')) ?>" maxlength="80" placeholder="Lagos">
            </div>
            <div class="field">
                <label class="label" for="address_country">Country code</label>
                <input type="text" id="address_country" name="address_country" class="input" value="<?= e((string)($contact['address_country'] ?? '')) ?>" maxlength="80" placeholder="NG">
            </div>
        </div>
        <div class="field">
            <label class="label" for="full_address">Full address (optional)</label>
            <textarea id="full_address" name="full_address" class="textarea" rows="3" maxlength="500" placeholder="Street, district, postal code (optional)"><?= e((string)($contact['full_address'] ?? '')) ?></textarea>
        </div>
    </div>

    <div class="card mt-24">
        <h2 class="card-title">Social links</h2>
        <table class="table social-table">
            <thead><tr><th>Platform</th><th>URL</th></tr></thead>
            <tbody>
                <?php
                $rows = $social ?: [];
                // Pad to 5 rows for editing convenience
                while (count($rows) < 5) $rows[] = ['platform' => '', 'url' => ''];
                foreach ($rows as $r): ?>
                    <tr>
                        <td><input type="text" name="social_platform[]" class="input" value="<?= e((string)($r['platform'] ?? '')) ?>" maxlength="40" placeholder="e.g. Instagram"></td>
                        <td><input type="url"  name="social_url[]"      class="input" value="<?= e((string)($r['url'] ?? '')) ?>"      maxlength="300" placeholder="https://..."></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="card mt-24">
        <h2 class="card-title">Footer</h2>
        <div class="grid grid-2">
            <div class="field">
                <label class="label" for="footer_tagline">Tagline</label>
                <input type="text" id="footer_tagline" name="footer_tagline" class="input" value="<?= e((string)($footer['tagline'] ?? '')) ?>" maxlength="200" placeholder="Private jets, luxury cars & yacht charters in Lagos.">
            </div>
            <div class="field">
                <label class="label" for="footer_year">Copyright year</label>
                <input type="number" id="footer_year" name="footer_year" class="input" value="<?= e((string)($footer['copyright_year'] ?? date('Y'))) ?>" min="2000" max="2100">
            </div>
        </div>
    </div>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Save settings</button>
    </div>
</form>
