<?php

/*
$CREATE DATABASE rest_api_demo;

$use rest_api_demo;
$CREATE TABLE `users` (
  `user_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `username` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `user_email` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `user_status` int(11) NOT NULL DEFAULT '0',
  PRIMARY KEY (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `Adatok` (
  `ID` int(11) NOT NULL,
  `IntAdat` int(11) DEFAULT NULL,
  `FloatAdat` float DEFAULT NULL,
  `Datum` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `Megjegyzés` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
  
*/
//require_once PROJECT_ROOT_PATH . "/inc/config.php";

//echo "From Database.php";

class Database
{
    protected $connection = null;
    public $attrs = array();  //Mező neveket tartalmaz
    protected $stmtStatus;

    public function __construct()
    {
        try {
            //$this->connection = new mysqli(DB_HOST, DB_USERNAME, DB_PASSWORD, DB_DATABASE_NAME);
            $this->connection = new PDO('mysql:host='.DB_HOST.';dbname='.DB_DATABASE_NAME.';charset=utf8',DB_USERNAME,DB_PASSWORD);
            $this->connection->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
            $this->connection->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, false);
            $this->connection->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            
//            if ( mysqli_connect_errno()) {
                //throw new Exception("Could not connect to database.");   
            //}
        } catch (Exception $e) {
            throw new Exception($e->getMessage());   
        }			
        $res = $this->select(DB_MODE_SELECT,"DESCRIBE ".DB_DATABASE_NAME.".".DB_TABLE);
        for($i=0; $i<count($res); $i++) {
            $this->attrs[]=$res[$i]["Field"];
        }
        //print_r($this->attrs);
    }


    public function select($mode = DB_MODE_SELECT, $query = "" , $params = [])
    {
        //echo "SQL=|".$query."|<br>";
        //print_r($params);
        try {
            $stmt = $this->executeStatement( $query , $params );
            //$result = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);				
            //$stmt->close();
            if($mode == DB_MODE_SELECT) {
                $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
            }else{
                $result = $this->stmtStatus;
            }
            //print_r($result);
            //echo "<br>".$this->stmtStatus."<br>";
            return $result;
        } catch(Exception $e) {
            throw New Exception( $e->getMessage() );
            //echo "Select";
        }
        return false;
    }
    private function executeStatement($query = "" , $params = [])
    {
        try {
            $stmt = $this->connection->prepare( $query );
            if($stmt === false) {
                throw New Exception("Unable to do prepared statement: " . $query);
            }
            if( count($params)>0 ) {
                foreach($params as $param) {
                    //$stmt->bind_param($param[0], $param[1]);
                    $stmt->bindParam($param[0], $param[1]);
                }
            }
            $this->stmtStatus = $stmt->execute();
            return $stmt;
        } catch(Exception $e) {
            throw New Exception( $e->getMessage() );
            //echo "Exec";
        }	
    }
}
?>