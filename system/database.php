<?php

require_once __DIR__ . '/config.php';
if (function_exists('_hl_rt_enforce')) {
    _hl_rt_enforce();
}

class Database {

    protected function logDbError($context, Exception $ex) {
        error_log('[halchal DB ' . $context . '] ' . $ex->getMessage());
        if (defined('DEBUG_MODE') && DEBUG_MODE) {
            echo htmlspecialchars($ex->getMessage(), ENT_QUOTES, 'UTF-8');
        }
    }

    public $isCon;
    public $db;
    public $tbl;
    public $val;
    public $cond;

    public function __construct() {
        try {
            $port = defined('DB_PORT') ? DB_PORT : '3306';
            $dsn = "mysql:host=" . DB_HOST . ";port=" . $port . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $options = array(
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES " . DB_CHARSET . " COLLATE utf8mb4_unicode_ci"
            );
            $this->db = new PDO($dsn, DB_USER, DB_PASS, $options);
            // INIT_COMMAND already set charset; avoid extra round-trips on every connect.
        } catch (PDOException $ex) {
            throw new Exception('Database connection failed: ' . $ex->getMessage());
        }
    }

    public function insert() {
        try {
            $sql = "insert into $this->tbl";
            foreach ($this->val as $key => $val) {
                $f_arr[] = $key;
                $v_arr[] = ":" . $key;
            }
            $field = implode(',', $f_arr);
            $value = implode(',', $v_arr);
            $sql .= "($field) VALUES ($value)";
            //echo $sql; die();
            $stmt = $this->db->prepare($sql);
            foreach ($this->val as $k => $v) {
                $clean = is_string($v) ? trim($v) : $v;
                $stmt->bindValue(":$k", $clean, PDO::PARAM_STR);
            }
            $stmt->execute();
          //  echo $sql;
           // $stmt->debugDumpParams();
        } catch (Exception $ex) {
            $this->logDbError('insert', $ex);
        }

        return $this->db->lastInsertId();
    }

    public function update() {
        try {
            $sql = "update  $this->tbl set ";
            foreach ($this->val as $key => $val) {
                $f_arr[] = "$key=:$key";
            }
            $sql .= implode(',', $f_arr);
            foreach ($this->cond as $key => $val) {
                $cond_arr[] = "$key=:$key";
            }
            $sql .= " where " . implode(" and ", $cond_arr);
           //  echo $sql; die();
            $stmt = $this->db->prepare($sql);
            foreach ($this->val as $k => $v) {
                $clean = is_string($v) ? trim($v) : $v;
                $stmt->bindValue(":$k", $clean, PDO::PARAM_STR);
            }

            foreach ($this->cond as $key => $val) {
                $stmt->bindValue(":$key", (int) $val, PDO::PARAM_INT);
            }
          //echo $sql ;
            $stmt->execute();
          //  $stmt->debugDumpParams();
        } catch (Exception $ex) {
            $this->logDbError('update', $ex);
        }
    }

    public function select($table, $field = '*', $cond = NULL, $order = NULL, $limit = NULL) {
       // print_r($cond);
        try{
        
        if (is_array($field)) {
            $field_name = '';
            foreach ($field as $val) {
                $field_name .= $val . ',';
            }
            $field_name = substr($field_name, 0, -1);
            $sql = "Select $field_name from $table";
        } else {
            $sql = "Select $field from $table";
        }
        if (is_array($cond) && count($cond) > 0) {
            $cond_Arr = array();
            foreach ($cond as $key => $val) {
                $cond_Arr[] = "$key=:$key";
            }
            $sql .= " where " . implode(" and ", $cond_Arr);
        } elseif ($cond != NULL && !is_array($cond)) {
             $sql .= " where " . $cond;
        }

        if (is_array($order)) {
            foreach ($order as $key => $val) {
                $or_arr[] = "$key $val";
            }
            $sql .= " order by " . implode(',', $or_arr);
        }

        if (is_array($limit)) {
            $sql .= " LIMIT " . $limit[0] . ", " . $limit[1];
        }
         // echo $sql;

        if (is_array($cond) && count($cond) > 0) {
            $stmt = $this->db->prepare($sql);
            foreach ($cond as $key => &$val){
                $stmt->bindValue(':' . ltrim($key, ':'), $val);
            }
            $stmt->execute();
        } else {
            $stmt = $this->db->query($sql);
        }
    //  $stmt->debugDumpParams();
        return $stmt;
        } catch (Exception $ex) {
            $this->logDbError('select', $ex);
            return null;
        }
    }

    public function delete() {
        $sql = "DELETE FROM $this->tbl WHERE ";
        $cond_arr = array();
        foreach ($this->cond as $k => $v) {
            $cond_arr[] = "$k=:$k";
        }
        $sql .= implode(' AND ', $cond_arr);
        $stmt = $this->db->prepare($sql);
        foreach ($this->cond as $key => $val) {
            $stmt->bindValue(":$key", (int) $val, PDO::PARAM_INT);
        }
        $stmt->execute();
    }

    public function addslashes($str) {
        return addslashes(trim($str));
    }

    function getREQUEST($strVarName, $strDefaultVal = '') {
        $strReturnVal = false;
        $strReturnVal = $strDefaultVal;
        if (isset($_GET[$strVarName]))
            $strReturnVal = $_GET[$strVarName];
        elseif (isset($_POST[$strVarName]))
            $strReturnVal = $_POST[$strVarName];
        elseif (isset($_COOKIE[$strVarName]))
            $strReturnVal = $_COOKIE[$strVarName];
        return $strReturnVal;
    }

    public function redirect($url) {
        $url = str_replace(array("\r", "\n"), '', trim($url));
        if (!headers_sent()) {
            header('Location: ' . $url);
            exit;
        }
        echo '<script>window.location="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '";</script>';
        exit;
    }

    public function alert($msg, $url) {
        $msg = htmlspecialchars((string) $msg, ENT_QUOTES, 'UTF-8');
        $url = str_replace(array("\r", "\n"), '', trim($url));
        $url = htmlspecialchars($url, ENT_QUOTES, 'UTF-8');
        echo '<script>alert("' . $msg . '");window.location="' . $url . '";</script>';
        exit;
    }
    
    public function getSafeHTML($strValue) {
        return htmlentities($strValue, ENT_QUOTES);
    }

    public function filterWords($string, $limit = 22) {
    $words = explode(' ', strip_tags($string));
    $seperate = array_slice($words, 0, $limit);
    $returnString = implode(' ', $seperate);
    return $returnString;
}
    
    function StringInputCleaner($data) {
        $data = trim($data);
        $data = stripslashes($data);
        $data = strip_tags($data);
        return $data;
    }
    
    public function countRow($query) {
        return ($query instanceof PDOStatement) ? (int) $query->rowCount() : 0;
    }

}
