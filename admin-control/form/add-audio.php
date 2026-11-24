
<form>
    <div class="row">
        <div class="col-sm-8 col-md-8  col-lg-9">
            <article class="module">
                <header>
                    <h2>Add Audio</h2>
                </header>
                <section>
                    <div class="form-group">
                        <label for="photoTitle">Title</label>
                        <input type="text" class="form-control" id="photoTitle">
                    </div>
                    <div class="form-group">
                        <label for="photoGrapher">Source</label>
                        <input type="text" class="form-control" id="photoGrapher">
                    </div>
                    <div class="form-group">
                        <label for="photoKeywords">Keywords</label>
                        <input type="text" class="form-control tokenfield" id="photoKeywords" placeholder="Type & Hit Enter" />
                    </div>
                    <div class="form-group">
                        <label for="content-editor">Content</label>
                        <textarea id="content-editor" class="form-control"></textarea>
                    </div>
                </section>
            </article>
        </div>
        <div class="col-sm-4 col-md-4 col-lg-3">
            <article class="module">
                <header>
                    <h2>Audio Album</h2>
                </header>
                <section>
                    <div class="bs-multiselect">
                        <ul>
                            <li>
                                <div class="checkbox">
                                    <label>
                                        <input type="checkbox" checked> Uncategorized
                                    </label>
                                </div>
                            </li>
                            <li>
                                <div class="checkbox">
                                    <label>
                                        <input type="checkbox"> Cartoon
                                    </label>
                                </div>
                            </li>
                            <li>
                                <div class="checkbox">
                                    <label>
                                        <input type="checkbox"> अर्थ व्यवसाय
                                    </label>
                                </div>
                            </li>
                            <li>
                                <div class="checkbox">
                                    <label>
                                        <input type="checkbox"> खेल
                                    </label>
                                </div>
                            </li>
                            <li>
                                <div class="checkbox">
                                    <label>
                                        <input type="checkbox"> अन्तर्वार्ता
                                    </label>
                                </div>
                            </li>
                            <li>
                                <div class="checkbox">
                                    <label>
                                        <input type="checkbox"> भिडियो
                                    </label>
                                </div>
                            </li>
                            <li>
                                <div class="checkbox">
                                    <label>
                                        <input type="checkbox"> विचार
                                    </label>
                                </div>
                            </li>
                            <li>
                                <div class="checkbox">
                                    <label>
                                        <input type="checkbox"> देश
                                    </label>
                                </div>
                            </li>
                            <li>
                                <div class="checkbox">
                                    <label>
                                        <input type="checkbox"> साहित्य र कला
                                    </label>
                                </div>
                            </li>
                            <li>
                                <div class="checkbox">
                                    <label>
                                        <input type="checkbox"> पुनर्निर्माण
                                    </label>
                                </div>
                            </li>
                            <li>
                                <div class="checkbox">
                                    <label>
                                        <input type="checkbox"> सम्पादकीय
                                    </label>
                                </div>
                            </li>
                        </ul>
                    </div>
                </section>
            </article>
            <article class="module margin-top">
                <header>
                    <h2>Audio</h2>
                </header>
                <section>
                    <div class="bs-upload-audio" data-toggle="modal" data-target=".bs-modal-lg">
                        Upload File
                    </div>
                    <div id="audio-preview">
                        <audio src="audio.mp3" controls></audio>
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
            <article class="module margin-top">
                <header>
                    <h2>Schedule</h2>
                </header>
                <section>
                    <div class="form-group">
                        <div class="input-group date" id="datePicker">
                            <input type="text" class="form-control" />
                            <span class="input-group-addon">
                                <span class="glyphicon glyphicon-calendar"></span>
                            </span>
                        </div>
                    </div>
                    <div class="form-group">
                        <div class="input-group date" id="timePicker">
                            <input type="text" class="form-control" />
                            <span class="input-group-addon">
                                <span class="glyphicon glyphicon-time"></span>
                            </span>
                        </div>
                    </div>
                </section>
            </article>
            <button type="submit" class="btn margin-top btn-default btn-lg btn-block">Save Draft</button>
            <button type="submit" class="btn margin-top btn-primary btn-lg btn-block">Publish</button>
        </div>
    </div>
</form>

<script src="assets/js/bootstrap-tokenfield.min.js"></script>
<script src="ckeditor/ckeditor.js"></script>
<script src="assets/js/dropzone.js"></script>
<script src="assets/js/moment.js"></script>
<script src="assets/js/bootstrap-datetimepicker.js"></script>
<script src="assets/js/require.js"></script>
<script>
    $('.tokenfield').tokenfield();
    CKEDITOR.replace('content-editor');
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
    $(function () {
        $('#datePicker').datetimepicker({
            format: "DD/MM/YYYY",
            showTodayButton: true,
            showClose: true
        });
        $('#timePicker').datetimepicker({
            format: 'LT',
            showClose: true
        });
    });
</script>
