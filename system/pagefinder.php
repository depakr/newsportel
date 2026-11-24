<?php

class Page_finder {

    public static function pagefinder($page = 'home', $folder = 'pages') {
        if ($page == "" || $page === null) {
            $page = "news";
        }
        if ($folder == "" || $folder === null) {
            $folder = "pages";
        }
        $path = $folder . '/' . $page . '.php';
        return $path;
    }

    public static function getStatus($status) {
        if ($status == "i-success") {
            echo '<div class="box">
                     <div class="box_head"><i class="fa fa-check-circle"></i> Content Successfully Added!!</div>
                    </div>';
        } elseif ($status == "u-success") {
            echo '<div class="box">
                    <div class="box_head"><i class="fa fa-check-circle"></i> Content Successfully Edited!!</div>
                    </div>';
        }
    }

    public static function set_message($msg, $type) {
        if (!empty($msg)) {
            $_SESSION['session_message'] = $msg;
            $_SESSION['session_type'] = $type;
        }
    }

    public static function get_message() {
        if (isset($_SESSION['session_message']) && $_SESSION['session_message'] != "") {
            $type = $_SESSION['session_type'];
            if ($type === 'error') $type = 'danger';
            $msg = '<div class="alert alert-'.$type.'">
                    <strong> '.$_SESSION['session_message'].'</strong>
                   </div>';
            unset($_SESSION['session_message']);
            unset($_SESSION['session_type']);
            return $msg;
        } else {
            return FALSE;
        }
    }

}

?>