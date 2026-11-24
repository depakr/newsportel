<?php
require_once __DIR__ . '/system/application_top.php';
if (!isset($obj) || !is_object($obj)) {
    require_once __DIR__ . '/system/config.php';
    require_once __DIR__ . '/system/database.php';
    require_once __DIR__ . '/system/function.php';
    $obj = new Functions();
}
$categoryRow = null;
$thePage = 'news';
if (isset($_GET['catId']) && (int) $_GET['catId'] > 0) {
    $cat = (int) $_GET['catId'];
    $getTitle = $obj->getDataByField(NEWS_CAT, 'cat01id', $cat);
    if ($getTitle) {
        $thePage = 'category';
        $categoryRow = $getTitle;
    }
}
include 'inc/headerSec.php';
if (isset($_GET['catId']) && (int) $_GET['catId'] > 0) {
    $listType = 'cat';
    $listId = (int) $_GET['catId'];
    $getTitle = $categoryRow ?: $obj->getDataByField(NEWS_CAT, 'cat01id', $listId);
    $categoryName = $getTitle ? stripslashes($getTitle['cat01category']) : $obj->getSiteSetting('page_title_news', 'समाचार');
} elseif (isset($_GET['p_Id']) && (int) $_GET['p_Id'] != "") {
    $listId = 1;
    $listType = 'popular';
    $categoryName = $obj->getSiteSetting('page_title_popular', 'लोकप्रिय');
} else {
    $listId = 0;
    $listType = 'latest';
    $categoryName = $obj->getSiteSetting('page_title_latest', 'भर्खरै');
}
?>
	<body<?php
	if (isset($thePage) && $thePage === 'category' && !empty($categoryRow['cat01id'])) {
		echo ' data-hc-cat-id="' . (int) $categoryRow['cat01id'] . '"';
	}
	?>>
		<?php include 'inc/header.php';?>
		<!--Section Starts-->
		<main id="main-content" class="site-section">
			<div class="container">
				<div class="bg-white padding margin-top margin-bottom no-padding-top">
					<div class="row">
						<div class="col-md-8">
							<article class="module margin-top">
								<header>
									<h2><?php echo $categoryName; ?></h2>
								</header>
								<section>
                                                                    <ul class="page-news-list">
                                                                        
                                                                    </ul>
									<nav>
									  <ul class="pagination">
                                   <li class="active"><a href="#" id="1">1 <span class="sr-only">(current)</span></a></li>
                                </ul>
									</nav>
								</section>
							</article>
						</div>
						<div class="col-md-4">
							<?php include'inc/popularNews.php';?>
							<article class="module module-facebook margin-top">
								<?php include'inc/fb.php';?>
							</article>
						</div>
					</div>
				</div>
			</div>
		</main>
		<!--Section Ends-->
		
		<?php include 'inc/footer.php'; ?>
	 <script>
        $('document').ready(function () {
            $(".pagination a").trigger('click'); // When page is loaded we trigger a click
        });

        $('.pagination').on('click', 'a', function (e) {
            var listId = <?php echo (int) $listId; ?>;
            var page = this.id;
            var perPage = '20';
            var pagination = '';
            var data = {'perPage': perPage, 'page': page, '<?php echo htmlspecialchars($listType, ENT_QUOTES, 'UTF-8'); ?>': listId};
            $.ajax({
                url: '<?php echo SITE_URL ?>ajax/pagination.php',
                type: 'POST',
                data: data,
                dataType: 'json',
                success: function (response) {
                    $('.page-news-list').html(response.newsList);
                    $('html, body').animate({ scrollTop: 0 } , "slow");
                    if (page == 1)
                        pagination += '<li class="disabled"><a href="#" aria-label="First"><span aria-hidden="true">First</span></a></li><li class="disabled"><a href="#" aria-label="Previous"><span aria-hidden="true">Previous</span></a></li>';
                    else
                        pagination += '<li class=""><a href="#" id="1" aria-label="First"><span aria-hidden="true">First</span></a></li><li class=""><a href="#" id="' + (page - 1) + '" aria-label="Previous"><span aria-hidden="true">Previous</span></a></li>';

                    for (var i = parseInt(page) - 3; i <= parseInt(page) + 3; i++) {
                        //	alert(i);
                        if (i >= 1 && i <= response.numPage) {

                            if (i == page)
                                pagination += '<li class="active"><a href="#" id="' + i + '">' + i + '</a></li>';
                            else
                                pagination += '<li><a href="#" id="' + i + '">' + i + '</a></li>';

                        } //end of if		  	
                    } // end for loop

                    if (page == response.numPage)
                        pagination += '<li class="disabled"><a href="#"  aria-label="Next"><span aria-hidden="true">Next</span></a></li><li class="disabled"><a href="#" aria-label="Last"><span aria-hidden="true">Last</span></a></li>';
                    else
                        pagination += '<li><a href="#" id="' + (parseInt(page) + 1) + '" aria-label="Next"><span aria-hidden="true">Next</span></a></li><li><a href="#" id="' + response.numPage + '" aria-label="Last"><span aria-hidden="true">Last</span></a></li>';

                    $('.pagination').html(pagination); // We update the pagination DIV
                    

                }, // end of success

                error: function () { }

            });

            return false;

        });



    </script>

        </body>
</html>