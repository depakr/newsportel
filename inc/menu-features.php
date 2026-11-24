<?php
if (!isset($activePage)) {
    $activePage = basename($_SERVER['PHP_SELF'], '.php');
}
$halchalFmEnabled = isset($obj) && $obj->isFinancialManagerFrontendEnabled();
if ($halchalFmEnabled):
    $ipoHasNew = isset($GLOBALS['halchal_ipo_has_new']) ? (bool) $GLOBALS['halchal_ipo_has_new'] : false;
    $ipoFilterType = isset($_GET['type']) ? trim((string) $_GET['type']) : '';
    $isIpoActive = ($activePage === 'ipo' || in_array($ipoFilterType, array('upcoming', 'past', 'results'), true));
?>
<li class="halchal-utility-item halchal-utility-item--dropdown dropdown<?php echo $isIpoActive ? ' is-active' : ''; ?>">
    <a href="<?php echo SITE_URL; ?>ipo.php" class="halchal-utility-link dropdown-toggle" data-bs-toggle="dropdown" data-bs-display="static" data-bs-popper-config='{"strategy":"fixed"}' role="button" aria-expanded="false">
        IPO <?php if ($ipoHasNew): ?><span class="badge bg-danger halchal-badge-new">New</span><?php endif; ?>
    </a>
    <ul class="dropdown-menu halchal-utility-dropdown">
        <li><a class="dropdown-item" href="https://iporesult.cdsc.com.np/" target="_blank" rel="noopener">IPO Results</a></li>
        <li><a class="dropdown-item" href="<?php echo SITE_URL; ?>ipo.php?type=upcoming">Upcoming IPO</a></li>
        <li><a class="dropdown-item" href="<?php echo SITE_URL; ?>ipo.php?type=past">Past IPO</a></li>
    </ul>
</li>
<?php endif; ?>
<?php
if (isset($obj) && $obj->isGoldSilverFrontendEnabled()):
    $gsActive = (isset($activePage) && $activePage === 'gold-silver') ? ' is-active' : '';
?>
<li class="halchal-utility-item<?php echo $gsActive; ?>">
    <a href="<?php echo SITE_URL; ?>gold-silver.php" class="halchal-utility-link">सुनचाँदी</a>
</li>
<?php endif; ?>
<?php
if (isset($obj) && $obj->isRashifalFrontendEnabled()):
    $rfActive = (isset($activePage) && $activePage === 'rashifal') ? ' is-active' : '';
?>
<li class="halchal-utility-item<?php echo $rfActive; ?>">
    <a href="<?php echo SITE_URL; ?>rashifal.php" class="halchal-utility-link">राशिफल</a>
</li>
<?php endif; ?>
<?php
if (isset($obj) && $obj->isForexFrontendEnabled()):
    $fxActive = (isset($activePage) && $activePage === 'forex') ? ' is-active' : '';
?>
<li class="halchal-utility-item<?php echo $fxActive; ?>">
    <a href="<?php echo SITE_URL; ?>forex.php" class="halchal-utility-link">विनिमय दर</a>
</li>
<?php endif; ?>
<?php
if (isset($obj) && $obj->isWeatherFrontendEnabled()):
    $wxActive = (isset($activePage) && $activePage === 'mausam') ? ' is-active' : '';
?>
<li class="halchal-utility-item<?php echo $wxActive; ?>">
    <a href="<?php echo SITE_URL; ?>mausam.php?city=kathmandu" class="halchal-utility-link">मौसम</a>
</li>
<?php endif; ?>
<?php
if (isset($obj) && $obj->isFuelFrontendEnabled()):
    $fuelActive = (isset($activePage) && $activePage === 'fuel-prices') ? ' is-active' : '';
?>
<li class="halchal-utility-item<?php echo $fuelActive; ?>">
    <a href="<?php echo SITE_URL; ?>fuel-prices.php" class="halchal-utility-link">इन्धन</a>
</li>
<?php endif; ?>
<?php
if (isset($obj) && $obj->isNepseFrontendEnabled()):
    $nepseActive = (isset($activePage) && $activePage === 'nepse') ? ' is-active' : '';
?>
<li class="halchal-utility-item<?php echo $nepseActive; ?>">
    <a href="<?php echo SITE_URL; ?>nepse.php" class="halchal-utility-link">NEPSE</a>
</li>
<?php endif; ?>
<?php
if (isset($obj) && $obj->isPatroFrontendEnabled()):
    $patroActive = (isset($activePage) && $activePage === 'patro') ? ' is-active' : '';
?>
<li class="halchal-utility-item<?php echo $patroActive; ?>">
    <a href="<?php echo SITE_URL; ?>patro.php" class="halchal-utility-link">पात्रो</a>
</li>
<?php endif; ?>
<?php
if (isset($obj) && $obj->isExamResultsFrontendEnabled()):
    $examActive = (isset($activePage) && $activePage === 'exam-results') ? ' is-active' : '';
?>
<li class="halchal-utility-item<?php echo $examActive; ?>">
    <a href="<?php echo SITE_URL; ?>exam-results.php" class="halchal-utility-link">परीक्षा नतिजा</a>
</li>
<?php endif; ?>
<?php
if (isset($obj) && $obj->isHelplineFrontendEnabled()):
    $hlActive = (isset($activePage) && $activePage === 'helpline') ? ' is-active' : '';
?>
<li class="halchal-utility-item<?php echo $hlActive; ?>">
    <a href="<?php echo SITE_URL; ?>helpline.php" class="halchal-utility-link">हेल्पलाइन</a>
</li>
<?php endif; ?>
<?php
if (isset($obj) && $obj->isMoodSurveyFrontendEnabled()):
    $svActive = (isset($activePage) && $activePage === 'survey') ? ' is-active' : '';
?>
<li class="halchal-utility-item<?php echo $svActive; ?>">
    <a href="<?php echo SITE_URL; ?>survey.php" class="halchal-utility-link">ताली र गाली</a>
</li>
<?php endif; ?>
