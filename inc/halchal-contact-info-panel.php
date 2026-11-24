<?php
/**
 * Contact details panel (same dynamic data as footer).
 * Expects $hcContact from halchal_contact_build_data().
 */
if (!isset($hcContact) || !is_array($hcContact)) {
    return;
}
$hasOrgBlock = ($hcContact['logo_url'] !== '' || $hcContact['org'] !== '' || $hcContact['chairperson'] !== ''
    || $hcContact['editor'] !== '' || $hcContact['owner'] !== '' || $hcContact['register_number'] !== ''
    || $hcContact['company_reg'] !== '');
$hasContact = ($hcContact['address'] !== '' || !empty($hcContact['phones']) || !empty($hcContact['emails']));
$hasAd = (!empty($hcContact['ad_emails']) || !empty($hcContact['ad_phones']));
$hasSocial = ($hcContact['social']['fb'] !== '' || $hcContact['social']['tw'] !== ''
    || $hcContact['social']['yt'] !== '' || $hcContact['social']['tt'] !== '');
?>
<aside class="halchal-contact-info" aria-label="सम्पर्क विवरण">
    <?php if ($hasOrgBlock): ?>
    <div class="halchal-contact-info-block">
        <?php if ($hcContact['logo_url'] !== ''): ?>
        <a href="<?php echo htmlspecialchars(SITE_URL, ENT_QUOTES, 'UTF-8'); ?>" class="halchal-contact-logo-link">
            <img src="<?php echo htmlspecialchars($hcContact['logo_url'], ENT_QUOTES, 'UTF-8'); ?>" alt="" class="halchal-contact-logo" width="180" height="72" loading="lazy">
        </a>
        <?php endif; ?>
        <?php if ($hcContact['org'] !== ''): ?>
        <p class="halchal-contact-org"><?php echo htmlspecialchars(Functions::fixNepaliMojibake($hcContact['org']), ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>
        <?php if ($hcContact['chairperson'] !== ''): ?>
        <p class="halchal-contact-line"><strong>अध्यक्ष:</strong> <?php echo htmlspecialchars(Functions::fixNepaliMojibake($hcContact['chairperson']), ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>
        <?php if ($hcContact['editor'] !== ''): ?>
        <p class="halchal-contact-line"><strong>सम्पादक:</strong> <?php echo htmlspecialchars(Functions::fixNepaliMojibake($hcContact['editor']), ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>
        <?php if ($hcContact['owner'] !== ''): ?>
        <p class="halchal-contact-line"><strong>प्रबन्ध निर्देशक:</strong> <?php echo htmlspecialchars(Functions::fixNepaliMojibake($hcContact['owner']), ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>
        <?php if ($hcContact['register_number'] !== ''): ?>
        <p class="halchal-contact-reg"><strong>आमसंचार प्राधिकरणको दर्ता नं.:</strong> <?php echo htmlspecialchars($hcContact['register_number'], ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>
        <?php if ($hcContact['company_reg'] !== ''): ?>
        <p class="halchal-contact-reg"><strong>कम्पनी दर्ता नं.:</strong> <?php echo htmlspecialchars($hcContact['company_reg'], ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <?php if ($hasContact): ?>
    <div class="halchal-contact-info-block">
        <div class="halchal-section-head"><h3 class="halchal-section-title halchal-contact-subhead">सम्पर्क</h3></div>
        <?php if ($hcContact['address'] !== ''): ?>
        <p class="halchal-contact-line halchal-contact-line--icon">
            <i class="fa fa-map-marker" aria-hidden="true"></i>
            <span><strong>ठेगाना:</strong> <?php echo htmlspecialchars(Functions::fixNepaliMojibake($hcContact['address']), ENT_QUOTES, 'UTF-8'); ?></span>
        </p>
        <?php endif; ?>
        <?php if (!empty($hcContact['phones'])): ?>
        <p class="halchal-contact-line halchal-contact-line--icon">
            <i class="fa fa-phone" aria-hidden="true"></i>
            <span><strong>सम्पर्क:</strong>
            <?php
            $pi = 0;
            foreach ($hcContact['phones'] as $ph) {
                if ($pi++) {
                    echo ', ';
                }
                $tel = preg_replace('/[^0-9+]/', '', $ph);
                echo '<a href="tel:' . htmlspecialchars($tel ?: $ph, ENT_QUOTES, 'UTF-8') . '" class="halchal-contact-link">' . htmlspecialchars($ph, ENT_QUOTES, 'UTF-8') . '</a>';
            }
            ?>
            </span>
        </p>
        <?php endif; ?>
        <?php if (!empty($hcContact['emails'])): ?>
        <p class="halchal-contact-line halchal-contact-line--icon">
            <i class="fa fa-envelope" aria-hidden="true"></i>
            <span><strong>इमेल:</strong>
            <?php
            $ei = 0;
            foreach ($hcContact['emails'] as $em) {
                if ($ei++) {
                    echo ', ';
                }
                echo '<a href="mailto:' . htmlspecialchars($em, ENT_QUOTES, 'UTF-8') . '" class="halchal-contact-link">' . htmlspecialchars($em, ENT_QUOTES, 'UTF-8') . '</a>';
            }
            ?>
            </span>
        </p>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <?php if ($hasAd): ?>
    <div class="halchal-contact-info-block">
        <div class="halchal-section-head"><h3 class="halchal-section-title halchal-contact-subhead">विज्ञापनका लागि सम्पर्क</h3></div>
        <?php if (!empty($hcContact['ad_emails'])): ?>
        <p class="halchal-contact-line halchal-contact-line--icon">
            <i class="fa fa-envelope" aria-hidden="true"></i>
            <span><strong>इमेल:</strong>
            <?php
            $ai = 0;
            foreach ($hcContact['ad_emails'] as $em) {
                if ($ai++) {
                    echo ', ';
                }
                echo '<a href="mailto:' . htmlspecialchars($em, ENT_QUOTES, 'UTF-8') . '" class="halchal-contact-link">' . htmlspecialchars($em, ENT_QUOTES, 'UTF-8') . '</a>';
            }
            ?>
            </span>
        </p>
        <?php endif; ?>
        <?php if (!empty($hcContact['ad_phones'])): ?>
        <p class="halchal-contact-line halchal-contact-line--icon">
            <i class="fa fa-phone" aria-hidden="true"></i>
            <span><strong>सम्पर्क:</strong>
            <?php
            $api = 0;
            foreach ($hcContact['ad_phones'] as $ph) {
                if ($api++) {
                    echo ', ';
                }
                $tel = preg_replace('/[^0-9+]/', '', $ph);
                echo '<a href="tel:' . htmlspecialchars($tel ?: $ph, ENT_QUOTES, 'UTF-8') . '" class="halchal-contact-link">' . htmlspecialchars($ph, ENT_QUOTES, 'UTF-8') . '</a>';
            }
            ?>
            </span>
        </p>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <?php if ($hasSocial): ?>
    <div class="halchal-contact-info-block">
        <div class="halchal-section-head"><h3 class="halchal-section-title halchal-contact-subhead">सामाजिक संजाल</h3></div>
        <div class="halchal-contact-social">
            <?php if ($hcContact['social']['fb'] !== ''): ?>
            <a href="<?php echo htmlspecialchars($hcContact['social']['fb'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer" aria-label="Facebook"><i class="fa fa-facebook"></i></a>
            <?php endif; ?>
            <?php if ($hcContact['social']['tw'] !== ''): ?>
            <a href="<?php echo htmlspecialchars($hcContact['social']['tw'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer" aria-label="Twitter"><i class="fa fa-twitter"></i></a>
            <?php endif; ?>
            <?php if ($hcContact['social']['yt'] !== ''): ?>
            <a href="<?php echo htmlspecialchars($hcContact['social']['yt'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer" aria-label="YouTube"><i class="fa fa-youtube-play"></i></a>
            <?php endif; ?>
            <?php if ($hcContact['social']['tt'] !== ''): ?>
            <a href="<?php echo htmlspecialchars($hcContact['social']['tt'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer" aria-label="TikTok"><i class="fa fa-music"></i></a>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>
</aside>
