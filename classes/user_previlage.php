<?php

class User_Privilage {

    private $db;
    private $prefix = 'u01';
    private $table = 'u01user';

    function __construct($DB_con) {
        $this->db = $DB_con;
    }

   
    
    function logged_in_user_details() {
        $sql = $this->db->query("select * from $this->table");
        if($sql->rowCount()>0){
            $row = $sql->fetchAll(PDO::FETCH_ASSOC);
        }
    }
    
   function current_loggedin_user($session_id) {
        $session_id = (int) $session_id;
        $sql = $this->db->query("select * from $this->table where uin=" . $session_id);
        if($sql->rowCount()==1){
            $row = $sql->fetch(PDO::FETCH_ASSOC);
        }
        return $row;
    }
    
    function checkPrevilage($session_id) {
        $session_id = (int) $session_id;
        $sql = $this->db->query("select * from $this->table where uin=$session_id");
        if($sql->rowCount()==1){
            $row = $sql->fetch(PDO::FETCH_ASSOC);
            $prv = isset($row['auth']) ? trim((string)$row['auth']) : '';
            if (strtoupper($prv) === 'ALL') {
                return 'All';
            }
            return $prv;
        }else{
            return FALSE;
        }
    }
    
    
    public function user_authentication(){
        
    }

}
