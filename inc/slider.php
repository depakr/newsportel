<?php
$res_slider = isset($obj) ? $obj->getSlider() : null;
if (!$res_slider || $res_slider->rowCount() < 1) {
    if (isset($obj) && $obj->countPublishedNews() > 0) {
        echo '<div class="slider halchal-slider-placeholder" role="status">';
        echo '<p class="halchal-slider-placeholder-text">मुख्य स्लाइडर खाली छ। Admin → समाचार मा <strong>Highlight</strong> चिन्ह लगाउनुहोस् वा Homepage → Slider category सेट गर्नुहोस्।</p>';
        echo '</div>';
    }
    return;
}
?>
<div class="slider">
								<div id="carousel-slider" class="carousel slide carousel-fade" data-bs-ride="carousel">

								  <!-- Wrapper for slides -->
								  <div class="carousel-inner">
                                                                         <?php
                $i = 0;
                while ($row_slider = $res_slider->fetch()):
                    $date = $row_slider['posted_on'];
                    $yt = isset($row_slider['yt_code']) ? trim((string) $row_slider['yt_code']) : '';
                    $img_src = ($yt !== '') ? 'https://i.ytimg.com/vi/' . htmlspecialchars($yt, ENT_QUOTES, 'UTF-8') . '/hqdefault.jpg' : $obj->getNewsImageDisplayUrl(isset($row_slider['n01image']) ? $row_slider['n01image'] : '', 'thumb409');
                    $thumb_ph = $obj->getNewsThumbnailPlaceholderUrl();
                    ?>
									<div class="carousel-item<?php if ($i == 0) echo ' active'; ?>">
									  <div class="carousel-slide-media">
									    <img src="<?php echo htmlspecialchars($img_src, ENT_QUOTES, 'UTF-8'); ?>" class="carousel-slide-img halchal-news-thumb" data-placeholder="<?php echo htmlspecialchars($thumb_ph, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars(Functions::fixNepaliMojibake(stripslashes($row_slider['n01title'])), ENT_QUOTES, 'UTF-8'); ?>">
									  </div>
									  <div class="carousel-caption">
										<a href="<?php echo SITE_URL . 'news-details/' . $row_slider['uin'] . '/' . $date ?>" title=""><?php echo htmlspecialchars(Functions::fixNepaliMojibake(stripslashes($row_slider['n01title'])), ENT_QUOTES, 'UTF-8') ?></a>
									  </div>
									</div>
									  <?php
                $i++;
                endwhile;
                ?>
								  </div>

								  <!-- Controls -->
								  <button class="carousel-control-prev" type="button" data-bs-target="#carousel-slider" data-bs-slide="prev">
									<span class="carousel-control-prev-icon" aria-hidden="true"></span>
									<span class="visually-hidden">Previous</span>
								  </button>
								  <button class="carousel-control-next" type="button" data-bs-target="#carousel-slider" data-bs-slide="next">
									<span class="carousel-control-next-icon" aria-hidden="true"></span>
									<span class="visually-hidden">Next</span>
								  </button>
								</div>
							</div>
							
							
							
							
							
