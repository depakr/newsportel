<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <!-- The above 3 meta tags *must* come first in the head; any other head content must come *after* these tags -->
    <title>Administrator</title>
	<!-- HTML5 shim and Respond.js for IE8 support of HTML5 elements and media queries -->
    <!-- WARNING: Respond.js doesn't work if you view the page via file:// -->
    <!--[if lt IE 9]>
      <script src="https://oss.maxcdn.com/html5shiv/3.7.3/html5shiv.min.js"></script>
      <script src="https://oss.maxcdn.com/respond/1.4.2/respond.min.js"></script>
    <![endif]-->
	<link href="https://fonts.googleapis.com/css?family=Roboto+Condensed:300,400,700" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
  </head>
  <body>
    <!--Header-->
	<?php require_once('header.php');?>
	<article class="module">
		<header>
			<h2>Reporter</h2>
			<a href="add-reporter.php" title=""><i class="fa fa-plus"></i> Add Reporter</a>
		</header>
		<section>
			<div class="action-wrap md-no-margin-form-group margin-bottom">
				<div class="row">
					<div class="col-md-4">
						<div class="form-group">
							<div class="input-group">
								<select class="form-control">
									<option>Bulk Action</option>
									<option>Delete</option>
								</select>
								<span class="input-group-btn">
									<button class="btn btn-default" type="button">Apply</button>
								</span>
							</div>
						</div>
					</div>
					<div class="col-md-4 col-md-offset-4">
						<div class="input-group">
							<input type="text"  class="form-control">
							<span class="input-group-btn">
								<button class="btn btn-default" type="button">Search</button>
							</span>
						</div>
					</div>
				</div>
			</div>
			<div class="table-responsive">
				<table class="table table-hover" id="news-table">
					<thead>
						<tr class="active">
							<th><input type="checkbox" id="check-all" value="check-all"></th>
							<th>Image</th>
							<th>Full Name</th>
							<th>Email</th>
							<th>Post Count</th>
							<th>Action</th>
						</tr>
					</thead>
					<tbody>
						<tr>
							<th><input type="checkbox" id="check1" value="check1"></th>
							<td><img src="assets/images/img-avatar.jpg" class="reporter-image" alt=""></td>
							<td>Bikrant Giri</td>
							<td>bikrant@itechnepal.com</td>
							<td>50</td>
							<td><a href="#" title="" class="btn btn-primary btn-xs"><i class="fa fa-edit"></i>Edit</a><a href="#" title="" class="btn btn-danger btn-xs"><i class="fa fa-close"></i>Delete</a></td>
						</tr>
						<tr>
							<th><input type="checkbox" id="check1" value="check1"></th>
							<td><img src="assets/images/img-avatar.jpg" class="reporter-image" alt=""></td>
							<td>Bikrant Giri</td>
							<td>bikrant@itechnepal.com</td>
							<td>50</td>
							<td><a href="#" title="" class="btn btn-primary btn-xs"><i class="fa fa-edit"></i>Edit</a><a href="#" title="" class="btn btn-danger btn-xs"><i class="fa fa-close"></i>Delete</a></td>
						</tr>
						<tr>
							<th><input type="checkbox" id="check1" value="check1"></th>
							<td><img src="assets/images/img-avatar.jpg" class="reporter-image" alt=""></td>
							<td>Bikrant Giri</td>
							<td>bikrant@itechnepal.com</td>
							<td>50</td>
							<td><a href="#" title="" class="btn btn-primary btn-xs"><i class="fa fa-edit"></i>Edit</a><a href="#" title="" class="btn btn-danger btn-xs"><i class="fa fa-close"></i>Delete</a></td>
						</tr>
						<tr>
							<th><input type="checkbox" id="check1" value="check1"></th>
							<td><img src="assets/images/img-avatar.jpg" class="reporter-image" alt=""></td>
							<td>Bikrant Giri</td>
							<td>bikrant@itechnepal.com</td>
							<td>50</td>
							<td><a href="#" title="" class="btn btn-primary btn-xs"><i class="fa fa-edit"></i>Edit</a><a href="#" title="" class="btn btn-danger btn-xs"><i class="fa fa-close"></i>Delete</a></td>
						</tr>
						<tr>
							<th><input type="checkbox" id="check1" value="check1"></th>
							<td><img src="assets/images/img-avatar.jpg" class="reporter-image" alt=""></td>
							<td>Bikrant Giri</td>
							<td>bikrant@itechnepal.com</td>
							<td>50</td>
							<td><a href="#" title="" class="btn btn-primary btn-xs"><i class="fa fa-edit"></i>Edit</a><a href="#" title="" class="btn btn-danger btn-xs"><i class="fa fa-close"></i>Delete</a></td>
						</tr>
					</tbody>
				</table>
			</div>
			<div class="row">
				<div class="col-md-6 total-news-count">
					<p><strong>Total User: </strong> 10</p>
				</div>
				<div class="col-md-6">
					<nav aria-label="Page navigation">
						<ul class="pagination">
							<li>
								<a href="#" aria-label="Previous">
									<span aria-hidden="true">&laquo;</span>
								</a>
							</li>
							<li class="active"><a href="#">1</a></li>
							<li><a href="#">2</a></li>
							<li><a href="#">3</a></li>
							<li><a href="#">4</a></li>
							<li><a href="#">5</a></li>
							<li>
								<a href="#" aria-label="Next">
									<span aria-hidden="true">&raquo;</span>
								</a>
							</li>
						</ul>
					</nav>
				</div>
			</div>
		</section>
	</article>
	<?php require_once('footer.php');?>
  </body>
</html>