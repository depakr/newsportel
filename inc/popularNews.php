<div class="tabbing halchal-sidebar-tabs">
								<ul class="nav nav-tabs nav-justified halchal-sidebar-tabs-nav" role="tablist">
									<li class="nav-item" role="presentation"><a class="nav-link active" href="#recent" id="recent-tab" aria-controls="recent" role="tab" data-bs-toggle="tab" data-bs-target="#recent">ताजा समाचार</a></li>
									<li class="nav-item" role="presentation"><a class="nav-link" href="#mostread" id="mostread-tab" aria-controls="mostread" role="tab" data-bs-toggle="tab" data-bs-target="#mostread">धेरै पढिएको</a></li>
								</ul>
								<!-- Tab panes -->
								<div class="tab-content">
									<div role="tabpanel" class="tab-pane fade show active" id="recent" aria-labelledby="recent-tab">
										<ul class="news-title-list">
										<?php $obj->popularNews('main');?>
										</ul>
									</div>
									<div role="tabpanel" class="tab-pane fade" id="mostread" aria-labelledby="mostread-tab">
										<ul class="news-title-list">
											<?php $obj->popularNews(1);?>
										</ul>
                                                                        </div>
								</div>
							</div>
