<?php

class User extends Database {

    public $prefix = 'u01';
    public $salt;
    public $hashed_token;
    public $initializer;
    public $enable_captcha = false;

    function __construct($DB_con = null) {
        // Reuse shared PDO from Functions when provided — avoids a second MySQL connect (~2s on XAMPP).
        if ($DB_con instanceof PDO) {
            $this->db = $DB_con;
            $this->isCon = true;
        } else {
            parent::__construct();
        }
        $this->getToken();
    }

    public function createUser($username, $password, $email) {
        try {

            $hased_pass = $this->hashed_password($password);
            $stmt = $this->db->prepare("INSERT INTO u01user(u01username,u01password,u01email) VALUES(:u01username, :u01password, :u01email)");

            $stmt->bindparam(":u01username", $username);
            $stmt->bindparam(":u01password", $hased_pass);
            $stmt->bindparam(":u01email", $email);
            $stmt->execute();
            // $stmt->debugDumpParams();
            // var_dump($stmt);
            return $stmt;
        } catch (Exception $ex) {

            echo $ex->getMessage();
        }
    }

    public function updatePassword($username, $password, $email, $id) {
        try {

            $hased_pass = $this->hashed_password($password);
            $stmt = $this->db->prepare("UPDATE  u01user  SET u01username=:u01username, u01password=:u01password,u01email= :u01email where uin= " . $id . "");

            $stmt->bindparam(":u01username", $username);
            $stmt->bindparam(":u01password", $hased_pass);
            $stmt->bindparam(":u01email", $email);
            $stmt->execute();
            // $stmt->debugDumpParams();

            return $stmt;
        } catch (Exception $ex) {
            echo $ex->getMessage();
        }
    }
    
    public function updateUserPassword($password, $email, $id) {
        try {
          
            $hased_pass = $this->hashed_password($password);
            $stmt = $this->db->prepare("UPDATE  tbl_newsreader  SET email=:email, r_password=:password where uin= " . $id . "");

            $stmt->bindparam(":email", $email);
            $stmt->bindparam(":password", $hased_pass);
            $stmt->execute();
            // $stmt->debugDumpParams();

            return 1;
        } catch (Exception $ex) {
            echo $ex->getMessage();
        }
    }

    public function changePassword($id, $old_pass, $new_pass, $email) {
        try {
            $id = (int) $id;
            $hased_pass = $this->hashed_password($new_pass);
            $stmtSel = $this->db->prepare('SELECT u01password FROM u01user WHERE uin = ? AND u01email = ? LIMIT 1');
            $stmtSel->execute(array($id, $email));
            if ($stmtSel->rowCount() === 1) {
                $row = $stmtSel->fetch(PDO::FETCH_ASSOC);
                if (password_verify($old_pass, $row['u01password'])) {
                    $stmt = $this->db->prepare('UPDATE u01user SET u01password = :u01password, u01email = :u01email WHERE uin = :uin');
                    $stmt->bindparam(':u01password', $hased_pass);
                    $stmt->bindparam(':u01email', $email);
                    $stmt->bindparam(':uin', $id, PDO::PARAM_INT);
                    $stmt->execute();
                    //  $stmt->debugDumpParams();

                    return TRUE;
                } else {
                    return FALSE;
                }
            } else {
                return FALSE;
            }
        } catch (Exception $ex) {
            echo $ex->getMessage();
        }
    }

   public function changeUserPassword($id, $old_pass, $new_pass, $email) {
        try {
            $id = (int) $id;
            $hased_pass = $this->hashed_password($new_pass);
            $stmtSel = $this->db->prepare('SELECT r_password FROM tbl_newsreader WHERE uin = ? AND email = ? LIMIT 1');
            $stmtSel->execute(array($id, $email));
            if ($stmtSel->rowCount() === 1) {
                $row = $stmtSel->fetch(PDO::FETCH_ASSOC);
                if (password_verify($old_pass, $row['r_password'])) {
                    $stmt = $this->db->prepare('UPDATE tbl_newsreader SET r_password = :password WHERE uin = :uin');
                    $stmt->bindparam(':password', $hased_pass);
                    $stmt->bindparam(':uin', $id, PDO::PARAM_INT);
                    $stmt->execute();
                    //  $stmt->debugDumpParams();
                    return TRUE;
                } else {
                    return FALSE;
                }
            } else {
                return FALSE;
            }
        } catch (Exception $ex) {
            echo $ex->getMessage();
        }
    }

    public function hashed_password($unhashed_pass) {
        $options = ['cost' => 12];
        return password_hash($unhashed_pass, PASSWORD_DEFAULT, $options);
    }

    public function checkLogin($uname, $upass) {
        try {

            $stmt = $this->db->prepare("SELECT * FROM u01user WHERE u01username=:u01username LIMIT 1");
            $stmt->bindparam(":u01username", $uname);
            $stmt->execute();
            // $stmt->debugDumpParams();            
            $userRow = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($stmt->rowCount() > 0) {
                if (isset($userRow['status']) && (int)$userRow['status'] === 0) {
                    return 'locked';
                }
                if (password_verify($upass, $userRow['u01password'])) {

                    $_SESSION['authid'] = $userRow['uin'];
                    if (class_exists('Halchal_Security')) {
                        Halchal_Security::markDemoSession($userRow);
                    } else {
                        $_SESSION['is_demo_user'] = (
                            (!empty($userRow['is_demo']) && (int) $userRow['is_demo'] === 1)
                            || (isset($userRow['u01username']) && strtolower(trim((string) $userRow['u01username'])) === 'demo')
                        ) ? 1 : 0;
                    }
                    // Track public Demo Viewer logins (when + which location)
                    if (!empty($_SESSION['is_demo_user'])
                        && isset($GLOBALS['obj'])
                        && is_object($GLOBALS['obj'])
                        && method_exists($GLOBALS['obj'], 'recordDemoLogin')
                    ) {
                        try {
                            $GLOBALS['obj']->recordDemoLogin($userRow);
                        } catch (Exception $e) {
                            // never block login
                        }
                    }
                    $this->redirect("index.php");
                    //return true;
                } else {
                    $this->invalid_login();
                    return false;
                }
            } else {
                //echo "username not correct";
                $this->invalid_login();
            }
        } catch (PDOException $e) {
            // echo 'error';
            echo $e->getMessage();
        }
    }
    
    public function checkUserLogin($email, $upass,$table) {
        try {

            $stmt = $this->db->prepare("SELECT * FROM $table WHERE email=:email and activate=1 LIMIT 1");
            $stmt->bindparam(":email", $email);
            $stmt->execute();
            // $stmt->debugDumpParams();            
            $userRow = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($stmt->rowCount() > 0) {

                if (password_verify($upass, $userRow['r_password'])) {

                    $_SESSION['auth_id'] = $userRow['uin'];
                    $this->redirect(SITE_URL.'subscription');
                    //return true;
                } else {
                    $this->invalid_login();
                    $msg = "Invalid Username or Password";
                }
            } else {
                $msg =  "Either email Is not valid or email is not activated yet";
                $this->invalid_login();
            }
        } catch (PDOException $e) {
            // echo 'error';
            echo $e->getMessage();
        }
        
        return $msg ;
    }

   public function checkEmailLogin($email,$field_name,$table){
       try {
            $hash = md5( rand(0,1000) );
            $eml = new Email();
            $stmt = $this->db->prepare("SELECT * FROM $table WHERE $field_name=:email");
            $stmt->bindparam(":email", $email);
            $stmt->execute();
            // $stmt->debugDumpParams();            
            $userRow = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($stmt->rowCount() > 0) {
                echo $to_mail =  $email;
                $message = 'Please click this link to reset your password: <br/> ' .SITE_URL.'reset-password.php?email='.$email.'&ver_code='.$hash;
                $return_msg = $eml->sendEmail($to_mail, $to_mail, SITE_NAME, $to_mail, 'Reset Password', $message);
                if ($return_msg == TRUE) {
                     $msg = "Reset Link has been Sent to Your Email Address!";
                } else {
                     $msg = "Email Sending Failed! Please Contact Administrator";
                }
               
               return $this->getMessage($msg,'success');
            } else {
                $msg =  "Email Does not Exist!";
               return  $this->getMessage($msg,'danger');
            }
        } catch (PDOException $e) {
            // echo 'error';
            echo $e->getMessage();
        }
        
       
       
   }

    private function clientIp(): string
    {
        return isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : '127.0.0.1';
    }

    private function invalid_login($userId = NULL) {

        $date_time = date('Y-m-d H:i:s');
        $ip = $this->clientIp();
        $this->tbl = 'tbl_login_attempt';
        $this->val = array('ip' => $ip, 'logstatus' => 0, 'userid' => $userId, 'token' => $this->hashed_token, 'initializer' => $this->initializer, "login_time" => $date_time);
        //  $this->insert();
    }

    function check_attempt($generate = TRUE) {
        $count_attempt = $this->count_login_attempt();
        if ($count_attempt > 3) {
            $this->enable_captcha = TRUE;
            return $this->generateCaptcha();
        }
    }

    public function count_login_attempt() {
        $ip = $this->clientIp();
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) AS count_attempt FROM tbl_login_attempt WHERE ip = :ip AND token = :token AND initializer = :initializer'
        );
        $stmt->execute([
            ':ip' => $ip,
            ':token' => $this->hashed_token,
            ':initializer' => $this->initializer,
        ]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? (int) $row['count_attempt'] : 0;
    }

    public function setToken() {
        $browser_info = isset($_SERVER['HTTP_USER_AGENT']) ? (string) $_SERVER['HTTP_USER_AGENT'] : 'CLI';
        $browser_array = explode(' ', $browser_info);
        $browser_name = $browser_array[0] !== '' ? $browser_array[0] : 'unknown';
        $this->initializer = rand();
        $this->hashed_token = md5($this->initializer . $this->clientIp() . $browser_name);
        $_SESSION['login_token'] = $this->hashed_token;
        $_SESSION['initializer'] = $this->initializer;
    }

    public function getToken() {
        if (isset($_SESSION['login_token'])) {
            $this->session_to_properties();
        } else {
            $this->setToken();
        }
        return $this;
    }

    public function generateCaptcha() {
        echo '<div>                
                <p style="background:none; border:none;height:auto; font:normal 2px Mangal, Arial, Helvetica, sans-serif; ">
                  <img src="' . ADMIN_URL . 'captcha/securimage_show.php?sid=' . md5(uniqid(time())) . '" id="image" align="absmiddle" style="width:130px; height: 40px;" />
                  <a href="javascript:void(0)" onClick="document.getElementById(\'image\').src = \'' . ADMIN_URL . '/captcha/securimage_show.php?sid=\' + Math.random(); return false"><img src="' . ADMIN_URL . 'captcha/refresh.gif" border="0" style="width:18px; height:18px;"></a><br />
                </p>
             </div>';
    }

    public function session_to_properties() {

        $this->initializer = $_SESSION['initializer'];
        $this->hashed_token = $_SESSION['login_token'];
    }

    public function is_loggedin() {
        if (isset($_SESSION['authid'])) {
            return true;
        }
    }



   public function is_userloggedin() {
        if (isset($_SESSION['auth_id'])) {
            return true;
        }
    }
    
    public function logout() {
        session_destroy();
        unset($_SESSION['authid']);
        return true;
    }

   public function logoutUser() {
        session_destroy();
        unset($_SESSION['auth_id']);
        return true;
    }

    public function check_pass($password) {
        $hashed_password = "$2y$10$BBCpJxgPa8K.iw9ZporxzuW2Lt478RPUV/JFvKRHKzJhIwGhd1tpa";
        password_verify($password, $hashed_password);
    }

    /** Create password-reset table if missing. */
    private function ensurePasswordResetTable() {
        $this->db->exec("CREATE TABLE IF NOT EXISTS tbl_admin_password_reset (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            user_id INT UNSIGNED NOT NULL,
            token VARCHAR(64) NOT NULL,
            expires_at DATETIME NOT NULL,
            used TINYINT(1) NOT NULL DEFAULT 0,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY token (token),
            KEY user_id (user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    /**
     * Request admin password reset by registered email.
     * Always returns the same user-facing message (no email enumeration).
     */
    public function requestAdminPasswordReset($email) {
        $genericMsg = 'If that email is registered, you will receive a password reset link shortly.';
        try {
            $email = trim(filter_var($email, FILTER_SANITIZE_EMAIL));
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                return array('success' => false, 'message' => 'Please enter a valid email address.');
            }
            $this->ensurePasswordResetTable();
            $stmt = $this->db->prepare("SELECT uin, u01email, status FROM u01user WHERE u01email = :email LIMIT 1");
            $stmt->bindValue(':email', $email, PDO::PARAM_STR);
            $stmt->execute();
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($user && (!isset($user['status']) || (int) $user['status'] !== 0)) {
                $token = bin2hex(random_bytes(32));
                $expires = date('Y-m-d H:i:s', time() + 3600);
                $ins = $this->db->prepare("INSERT INTO tbl_admin_password_reset (user_id, token, expires_at) VALUES (:uid, :token, :exp)");
                $ins->bindValue(':uid', (int) $user['uin'], PDO::PARAM_INT);
                $ins->bindValue(':token', $token, PDO::PARAM_STR);
                $ins->bindValue(':exp', $expires, PDO::PARAM_STR);
                $ins->execute();
                $resetUrl = ADMIN_URL . 'reset-password.php?token=' . urlencode($token);
                $siteName = defined('SITE_NAME') ? SITE_NAME : 'Admin';
                $body = '<p>Hello,</p><p>You requested a password reset for your ' . htmlspecialchars($siteName, ENT_QUOTES, 'UTF-8') . ' admin account.</p>'
                    . '<p><a href="' . htmlspecialchars($resetUrl, ENT_QUOTES, 'UTF-8') . '">Reset your password</a></p>'
                    . '<p>This link expires in 1 hour. If you did not request this, you can ignore this email.</p>';
                $this->sendAdminMail($user['u01email'], 'Password reset – ' . $siteName, $body);
            }
            return array('success' => true, 'message' => $genericMsg);
        } catch (Exception $ex) {
            error_log('[halchal password reset] ' . $ex->getMessage());
            return array('success' => false, 'message' => 'Unable to process your request. Please try again later.');
        }
    }

    /** Validate reset token; returns user row or false. */
    public function validateAdminResetToken($token) {
        if (!is_string($token) || !preg_match('/^[a-f0-9]{64}$/', $token)) {
            return false;
        }
        try {
            $this->ensurePasswordResetTable();
            $stmt = $this->db->prepare("SELECT r.*, u.u01email FROM tbl_admin_password_reset r
                INNER JOIN u01user u ON u.uin = r.user_id
                WHERE r.token = :token AND r.used = 0 AND r.expires_at > NOW() LIMIT 1");
            $stmt->bindValue(':token', $token, PDO::PARAM_STR);
            $stmt->execute();
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: false;
        } catch (Exception $ex) {
            return false;
        }
    }

    /** Set new password using a valid reset token. */
    public function resetAdminPasswordWithToken($token, $newPassword) {
        if (strlen($newPassword) < 8) {
            return array('success' => false, 'message' => 'Password must be at least 8 characters.');
        }
        $row = $this->validateAdminResetToken($token);
        if (!$row) {
            return array('success' => false, 'message' => 'This reset link is invalid or has expired.');
        }
        try {
            $hash = $this->hashed_password($newPassword);
            $upd = $this->db->prepare("UPDATE u01user SET u01password = :pass WHERE uin = :id");
            $upd->bindValue(':pass', $hash, PDO::PARAM_STR);
            $upd->bindValue(':id', (int) $row['user_id'], PDO::PARAM_INT);
            $upd->execute();
            $done = $this->db->prepare("UPDATE tbl_admin_password_reset SET used = 1 WHERE id = :id");
            $done->bindValue(':id', (int) $row['id'], PDO::PARAM_INT);
            $done->execute();
            return array('success' => true, 'message' => 'Your password has been updated. You can log in now.');
        } catch (Exception $ex) {
            return array('success' => false, 'message' => 'Unable to reset password. Please try again.');
        }
    }

    private function sendAdminMail($to, $subject, $htmlBody) {
        $siteName = defined('SITE_NAME') ? SITE_NAME : 'Halchal Admin';
        $from = defined('ADMIN_MAIL_FROM') ? ADMIN_MAIL_FROM : 'noreply@localhost';
        $headers = "MIME-Version: 1.0\r\n";
        $headers .= "Content-type: text/html; charset=UTF-8\r\n";
        $headers .= "From: " . $siteName . " <" . $from . ">\r\n";
        return @mail($to, $subject, $htmlBody, $headers);
    }

}
