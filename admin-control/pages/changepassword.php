<?php
if ($previlage == 'All') {
    $row_info = $obj->getDataByField("u01user", 'uin', $auth);
    if (isset($_POST['old_pass']) && $_POST['old_pass'] != "") {
        $change = $usr->changePassword($auth, $_POST['old_pass'], $_POST['password'], $_POST['email']);
        if ($change == TRUE) {
            $obj->alert("Password Changed Successfully",'?page=logout');
        } else {
            $msg = '<div class="alert alert-danger"><strong> Old Password is Invalid... </strong></div>';
        }
    }
    ?>

    <link href="assets/css/password.css" rel="stylesheet">
    <form method="post" enctype="multipart/form-data">
        <div class="row">
            <div class="col-sm-8 col-md-8  col-lg-9">
                <article class="module">
                    <header>
                        <?php if (isset($msg)) echo $msg; ?>
                        <h2>Change Password</h2>
                    </header>
                    <section>


                        <div class="form-group">
                            <label for="userEmail">Change Email</label>
                            <input type="email" name="email" class="form-control" id="userEmail" value="<?php if (isset($row_info)) echo stripslashes($row_info['u01email']); ?>" >
                        </div>               

                        <div class="form-group">
                            <label for="old_pass">Old Password</label>
                            <input type="password" name="old_pass" class="form-control" id="old_pass">
                        </div>    


                        <div class="form-group">
                            <label for="password">New Password</label> (Strong password is more secured)
                            <input type="password" name="password"  class="form-control" id="password">
                        </div>
                        <div class="form-group" style="display: none;" id="p-bar">
                            <div class="pass_progress red">
                                <span class="bar" style="width:0%"></span>
                                <small class="feedback"></small>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="userRePassword">Confirm Password</label>
                            <input type="password"  class="form-control" id="repass">
                        </div>


                    </section>
                </article>
            </div>
            <div class="col-sm-4 col-md-4 col-lg-3">

                <button type="submit" name="submit" class="btn margin-top btn-primary btn-lg btn-block">Save</button>

            </div>
        </div>
    </form>

    <script src="http://malsup.github.com/jquery.form.js"></script>
    <script src="assets/js/moment.js"></script>
    <script>
        var password = document.getElementById("password"), confirm_password = document.getElementById("repass");
        function validatePassword() {
            if (password.value != repass.value) {
                confirm_password.setCustomValidity("Password Doesn't Match");
            } else {
                confirm_password.setCustomValidity('');
            }
        }
        password.onchange = validatePassword;
        confirm_password.onkeyup = validatePassword;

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
    <script src="assets/js/password.js"></script>
    <?php
} else {
    $obj->redirect('?page=404');
}
?>