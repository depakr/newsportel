<?php
if (isset($_GET['id'])) {
    $action = "edit";
    $id = (int) $_GET['id'];
    $row = $obj->getDataByField("tbl_adclient", 'uin', $id);
} else {
    $action = "add";
}
?>
<form method="post" action="?fol=actpages&amp;page=act_adedadclient" enctype="multipart/form-data">
    <div class="row">
        <div class="col-sm-6 col-md-6  col-lg-7">
            <article class="module">
                <header>
                    <h2>Company Details</h2>
                </header>
                <section>
                    <div class="form-group">
                        <label for="photoTitle">Organization (Name/Title)</label>
                        <input type="text" name="org_name" value="<?php if (isset($row)) echo stripslashes($row['org_name']); ?>" class="form-control" id="photoTitle">
                    </div>
                    <div class="form-group">
                        <label for="address">Address</label>
                        <input type="text" class="form-control" name="address" id="address" value="<?php if (isset($row)) echo stripslashes($row['address']); ?>"/>
                    </div>	

                    <div class="form-group">
                        <label for="web">Website</label>
                        <input type="url" class="form-control" name="web" id="web" value="<?php if (isset($row)) echo stripslashes($row['web']); ?>"/>
                    </div>
                </section>
            </article>
        </div>
        <div class="col-sm-6 col-md-6 col-lg-5">
            <article class="module">
                <header>
                    <h2></h2>
                </header>
                <section>
                    <div class="form-group">
                        <label for="email1">Email1 (Primary)</label>
                        <td><input type="email" id="email1" class="form-control" name="email1" value="<?php if (isset($row)) echo $row['email1']; ?>"></td>
                    </div>

                    <div class="form-group">
                        <label for="email2">Email2</label>
                        <td><input type="email" id="email2" class="form-control" name="email2" value="<?php if (isset($row)) echo $row['email2']; ?>"></td>
                    </div>

                    <div class="form-group">
                        <label for="Phone">Phone</label>
                        <td><input type="tel" id="Phone" class="form-control" name="phone1" value="<?php if (isset($row)) echo $row['phone1']; ?>"></td>
                    </div>
                </section>
            </article>            
        </div>
    </div>

    <div class="row">
        <div class="col-sm-6 col-md-6  col-lg-7">

            <article class="module margin-top">
                <header>
                    <h2>Person 1</h2>
                </header>
                <section>

                    <div class="form-group">
                        <label for="person1">Contact Person1</label>
                        <td><input type="text" class="form-control" name="person1" id="person1" value="<?php if (isset($row)) echo $row['person1']; ?>" required/></td>
                    </div>

                    <div class="form-group">
                        <label for="contact1">Mobile Number</label>
                        <input type="text" class="form-control" name="contact1" id="contact1" value="<?php if (isset($row)) echo stripslashes($row['contact1']); ?>"/>
                    </div>	

                    <div class="form-group">
                        <label for="Position">Position</label>
                        <input type="text" class="form-control" name="position1" id="Position" value="<?php if (isset($row)) echo stripslashes($row['position1']); ?>"/>
                    </div>

                    <div class="form-group">
                        <label for="p_email1">Email</label>
                        <td><input type="email" id="p_email1" class="form-control" name="p_email1" value="<?php if (isset($row)) echo $row['p_email1']; ?>"></td>
                    </div>  
                </section>
            </article>
        </div>

        <div class="col-sm-6 col-md-6 col-lg-5">
            <article class="module margin-top">
                <header>
                    <h2>Person 2</h2>
                </header>
                <section>

                    <div class="form-group">
                        <label for="person2">Contact Person2</label>
                        <td><input type="text" id="person2" class="form-control" name="person2" value="<?php if (isset($row)) echo $row['person2']; ?>"></td>
                    </div>

                    <div class="form-group">
                        <label for="contact2">Mobile Number</label>
                        <input type="text" class="form-control" name="contact2" id="contact2" value="<?php if (isset($row)) echo stripslashes($row['contact2']); ?>"/>
                    </div>	

                    <div class="form-group">
                        <label for="Position2">Position</label>
                        <input type="text" class="form-control" name="position2" id="Position2" value="<?php if (isset($row)) echo stripslashes($row['position2']); ?>"/>
                    </div>

                    <div class="form-group">
                        <label for="p_email2">Email</label>
                        <td><input type="email" id="p_email2" class="form-control" name="p_email2" value="<?php if (isset($row)) echo $row['p_email2']; ?>"></td>
                    </div>     
                </section>
            </article>

            <input type="hidden" name="id" value="<?php echo $id ?>" />
            <input type="hidden" name="action" value="<?php echo $action ?>" />
            <input type="hidden" name="type" value="<?php echo $type ?>" />
            <button type="submit" class="btn margin-top btn-primary btn-lg btn-block">Publish</button>
        </div>
    </div>
</form>

<script src="assets/js/bootstrap-tokenfield.min.js"></script>
<script src="<?php echo EDITIOR ?>ckeditor.js"></script>
<script src="assets/js/require.js"></script>
<script>
    $('.tokenfield').tokenfield();
    CKEDITOR.replace('content-editor', {
        toolbar: 'toolbar_Basic',
        filebrowserBrowseUrl: '<?php echo CKFINDER; ?>ckf.php',
        filebrowserUploadUrl: '<?php echo IMAGE_URL; ?>'
    });
    function readURL(input) {

        $('#thumbnail').show();
        if (input.files && input.files[0]) {
            var reader = new FileReader();

            reader.onload = function (e) {
                $('#thumbnail').html('<img src="' + e.target.result + '"  height="200"/>');

            };

            reader.readAsDataURL(input.files[0]);
        }
    }
</script>
