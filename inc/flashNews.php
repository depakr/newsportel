<div class="bg-light-gray padding margin-top margin-bottom">
    <?php
    $cur_time = date('Y-m-d H:i:s');
    $res_flash = $obj->getFeaturedNewsForDisplay();

    while ($row_flash = $res_flash->fetch()):

        $shortCut = $obj->getNewsListExcerpt($row_flash, 50);
        $nw01id = $row_flash['n01type'];
        $category = $obj->getCategory($nw01id);
        $author = $obj->getReporterInfo($row_flash['author']);
        $hide_time = $row_flash['mytime'] . ' ' . $row_flash['hide_time'];
        $ribbon_label = trim(stripslashes(isset($row_flash['ribbon_news']) ? $row_flash['ribbon_news'] : ''));
        if ($ribbon_label === '' && is_array($category) && !empty($category['cat01category'])) {
            $ribbon_label = $category['cat01category'];
        }
        $ribbon_label = Functions::fixNepaliMojibake($ribbon_label);
        ?>
        <!--Flash News-->
        <article class="module-flash-news">
            <header class="text-center">

                <?php if ($ribbon_label !== ''): ?>
                <div><span class="ribbon"><?php echo htmlspecialchars($ribbon_label, ENT_QUOTES, 'UTF-8'); ?></span></div>
                <?php endif; ?>

                <?php
                $flash_title = trim(stripslashes(isset($row_flash['n01title']) ? $row_flash['n01title'] : ''));
                $flash_title = Functions::fixNepaliMojibake($flash_title);
                $flash_sub = trim(stripslashes(isset($row_flash['sub_title']) ? $row_flash['sub_title'] : ''));
                $flash_sub = Functions::fixNepaliMojibake($flash_sub);
                if ($flash_title !== ''):
                ?>
                    <h2><a href="<?php echo SITE_URL . 'news-details/' . $row_flash['uin'] . '/' . $row_flash['posted_on']; ?>"><?php echo htmlspecialchars($flash_title, ENT_QUOTES, 'UTF-8'); ?></a></h2>
                <?php endif; ?>
                <?php if ($flash_sub !== ''): ?>
                <h4><?php echo htmlspecialchars($flash_sub, ENT_QUOTES, 'UTF-8'); ?></h4>
                <?php endif; ?>
                <!--<a href="#" class="author" rel="author"><i class="fa fa-user"></i><?php echo $author; ?></a>-->
                
                <?php
                $flash_thumb = $obj->getNewsThumbnailHtml($row_flash);
                if ($flash_thumb !== ''): ?>
                <figure>
                    <?php echo $flash_thumb; ?>
                </figure><br>
                <?php endif; ?>
                
                <p class="halchal-flash-excerpt">
                    <?php echo htmlspecialchars($shortCut, ENT_QUOTES, 'UTF-8'); ?>
                </p>
            </header>

        </article>
        <br>
        <?php
//endif;
    endwhile;
    ?>
  
</div>