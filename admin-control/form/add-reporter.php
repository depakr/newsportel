
<form>
    <div class="row">
        <div class="col-sm-8 col-md-8  col-lg-9">
            <article class="module">
                <header>
                    <h2>Add Reporter</h2>
                </header>
                <section>
                    <div class="form-group">
                        <label for="reporterFirstName">First Name</label>
                        <input type="text" class="form-control" id="reporterFirstName">
                    </div>
                    <div class="form-group">
                        <label for="reporterLastName">Last Name</label>
                        <input type="text" class="form-control" id="reporterLastName">
                    </div>
                    <div class="form-group">
                        <label for="userEmail">Email</label>
                        <input type="email" class="form-control" id="userEmail">
                    </div>
                    <div class="form-group">
                        <label for="userContact">Contact Number</label>
                        <input type="number" class="form-control" id="userContact">
                    </div>
                    <div class="form-group">
                        <label for="reporterFacebookProfile">Facebook Profile</label>
                        <input type="text" class="form-control" id="reporterFacebookProfile">
                    </div>
                    <div class="form-group">
                        <label for="reporterTwitterProfile">Twitter Profile</label>
                        <input type="text" class="form-control" id="reporterTwitterProfile">
                    </div>
                    <div class="form-group">
                        <label for="reporterAboutReporter">About Reporter</label>
                        <textarea class="form-control" id="reporterAboutReporter"></textarea>
                    </div>
                </section>
            </article>
        </div>
        <div class="col-sm-4 col-md-4 col-lg-3">
            <article class="module">
                <header>
                    <h2>Image</h2>
                </header>
                <section>
                    <div class="bs-upload-image" data-toggle="modal" data-target=".bs-modal-lg">
                        <img src="assets/images/img-avatar.jpg">
                    </div>
                    <div class="modal fade bs-modal-lg" tabindex="-1" role="dialog" aria-labelledby="mediaModal">
                        <div class="modal-dialog modal-lg" role="document">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                                    <h4 class="modal-title" id="mediaModal">Insert Media</h4>
                                </div>
                                <div class="modal-body">
                                    <div>
                                        <ul class="nav nav-tabs" role="tablist">
                                            <li role="presentation" class="active"><a href="#uploadMedia" aria-controls="uploadMedia" role="tab" data-toggle="tab">Upload</a></li>
                                            <li role="presentation"><a href="#mediaLibrary" aria-controls="mediaLibrary" role="tab" data-toggle="tab">Media Library</a></li>
                                        </ul>
                                        <div class="tab-content">
                                            <div role="tabpanel" class="tab-pane active" id="uploadMedia">
                                                <div class="dropzone dz-clickable" id="mediaDrapDrop">
                                                    <div class="dz-default dz-message" data-dz-message="">
                                                        <span>Drop files here to upload</span>
                                                    </div>
                                                </div>
                                            </div>
                                            <div role="tabpanel" class="tab-pane" id="mediaLibrary">
                                                <div class="row margin-top">
                                                    <div class="col-md-6">
                                                        <div class="input-group">
                                                            <input type="text" class="form-control search" placeholder="Search Images" aria-label="...">                 
                                                        </div>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <nav>
                                                            <ul class="pagination">
                                                                <li class="disabled"><a href="#" aria-label="First"><span aria-hidden="true">First</span></a></li>
                                                                <li class="disabled"><a href="#" aria-label="Previous"><span aria-hidden="true">Previous</span></a></li>
                                                                <li class="active"><a href="#" id="1">1</a></li>
                                                                <li><a href="#" id="2">2</a></li>
                                                                <li><a href="#" id="3">3</a></li>
                                                                <li><a href="#" id="4">4</a></li>
                                                                <li><a href="#" id="2" aria-label="Next"><span aria-hidden="true">Next</span></a></li>
                                                                <li><a href="#" id="41" aria-label="Last"><span aria-hidden="true">Last</span></a></li>
                                                            </ul>
                                                        </nav>
                                                    </div>
                                                </div>
                                                <ul class="row">
                                                    <li class="col-md-3 mediaItem">
                                                        <label>
                                                            <input type="radio" name="mediaSelect" value="media1" />
                                                            <img src="assets/images/img-avatar.jpg">
                                                        </label>
                                                    </li>
                                                    <li class="col-md-3 mediaItem">
                                                        <label>
                                                            <input type="radio" name="mediaSelect" value="media1" />
                                                            <img src="assets/images/img-avatar.jpg">
                                                        </label>
                                                    </li>
                                                    <li class="col-md-3 mediaItem">
                                                        <label>
                                                            <input type="radio" name="mediaSelect" value="media1" />
                                                            <img src="assets/images/img-avatar.jpg">
                                                        </label>
                                                    </li>
                                                    <li class="col-md-3 mediaItem">
                                                        <label>
                                                            <input type="radio" name="mediaSelect" value="media1" />
                                                            <img src="assets/images/img-avatar.jpg">
                                                        </label>
                                                    </li>
                                                    <li class="col-md-3 mediaItem">
                                                        <label>
                                                            <input type="radio" name="mediaSelect" value="media1" />
                                                            <img src="assets/images/img-avatar.jpg">
                                                        </label>
                                                    </li>
                                                    <li class="col-md-3 mediaItem">
                                                        <label>
                                                            <input type="radio" name="mediaSelect" value="media1" />
                                                            <img src="assets/images/img-avatar.jpg">
                                                        </label>
                                                    </li>
                                                </ul>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                                    <button type="button" class="btn btn-primary">Insert</button>
                                </div>
                            </div>
                        </div>
                    </div>

                </section>
            </article>
            <button type="submit" class="btn margin-top btn-primary btn-lg btn-block">Save</button>
        </div>
    </div>
</form>

<script src="assets/js/dropzone.js"></script>
<script src="assets/js/moment.js"></script>
<script>
    Dropzone.autoDiscover = false;
    $('#mediaDrapDrop').dropzone({
        url: "uploads",
        maxFilesize: 100,
        paramName: "uploadfile",
        maxThumbnailFilesize: 5,
        init: function () {

            this.on('success', function (file, json) {
            });

            this.on('addedfile', function (file) {

            });

            this.on('drop', function (file) {
                alert('file');
            });
        }
    });
    var newsImgHolderWidth = $(".bs-upload-image").width();
    var newsImgHolderWidth = newsImgHolderWidth + 20;
    var newsImgHolderWidth = newsImgHolderWidth + "px";
    $(".bs-upload-image").css("height", newsImgHolderWidth);

    var newsImgWidth = $(".bs-upload-image>img").width();
    var newsImgWidth = newsImgWidth + "px";
    $(".bs-upload-image>img").css("height", newsImgWidth);

</script>
