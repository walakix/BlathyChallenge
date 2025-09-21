<?php
//require_once PROJECT_ROOT_PATH . "/Controller/Api/BaseController.php";
//require_once PROJECT_ROOT_PATH . "/Model/UserModel.php";

class DataController extends BaseController
{
    /** 
* "/user/list" Endpoint - Get list of users 
*/

public function getRest($func, $id)
{
    $strErrorDesc = '';
    $requestMethod = strtoupper($_SERVER["REQUEST_METHOD"]);
    if ($requestMethod == 'GET'){
        try {
            $dataModel = new DataModel();
            //$arrDatas = $dataModel->getall();
            $arrDatas = $dataModel->{$func}($id);
            //print_r($arrDatas);
            $responseData = json_encode($arrDatas);
        } catch (Error $e) {
            $strErrorDesc = $e->getMessage().'Something went wrong! Please contact support.';
            $strErrorHeader = 'HTTP/1.1 555 Internal Server Error';
        }
    } else {
        $strErrorDesc = 'Method not supported';
        $strErrorHeader = 'HTTP/1.1 422 Unprocessable Entity';
    }
    // send output 
    if (!$strErrorDesc) {
        $this->sendOutput(
            $responseData,
            array('Content-Type: application/json', 'HTTP/1.1 ' . $dataModel->statusCode . ' ' . $dataModel->statusMsg,
            'Access-Control-Allow-Origin: *', 'Access-Control-Allow-Headers: Content-Type, content-type, Apikey, apikey',
            'Access-Control-Allow-Methods: OPTIONS, GET')
        );
    } else {
        $this->sendOutput(json_encode(array('error' => $strErrorDesc)), 
            array('Content-Type: application/json', $strErrorHeader)
        );
    }
}


public function getall()
    {
        $this->getRest('getall','');
    }


public function getlast()
    {
        $this->getRest('getlast','');
    }

public function getstat()
    {
        $this->getRest('getstat','');
    }

public function getact()
    {
        $this->getRest('getact','');
    }



public function writeRest($func, $id)
    {
        $strErrorDesc = '';
        $requestMethod = strtoupper($_SERVER["REQUEST_METHOD"]);

        if ( (($requestMethod == 'POST') && ($func=='add'))  ){
            //json felolvasás, ellenőrzés, konvertálás, majd írás
            $data = json_decode(file_get_contents("php://input"));  //Kapott adatok
            //print_r($data);
            try {
                $dataModel = new DataModel();
                //$arrDatas = $dataModel->writeone($data);
                $arrDatas = $dataModel->{$func}($data, $id);
                //$arrDatas=array();
                $responseData = json_encode($arrDatas);
            } catch (Error $e) {
                $strErrorDesc = $e->getMessage().'Something went wrong! Please contact support.';
                $strErrorHeader = 'HTTP/1.1 500 Internal Server Error';
            }
        } else {
            $strErrorDesc = 'Method not supported';
            $strErrorHeader = 'HTTP/1.1 422 Unprocessable Entity';
        }
        // send output 
        if (!$strErrorDesc) {
            $this->sendOutput(
                $responseData,
                array('Content-Type: application/json', 'HTTP/1.1 ' . $dataModel->statusCode . ' ' . $dataModel->statusMsg,
                'Access-Control-Allow-Origin: *', 'Access-Control-Allow-Headers: Content-Type, content-type, Apikey, apikey',
                'Access-Control-Allow-Methods: POST, PUT, OPTIONS, GET')
            );
        } else {
            $this->sendOutput(json_encode(array('error' => $strErrorDesc)), 
                array('Content-Type: application/json', $strErrorHeader)
            );
        }
    }

public function add() {
        $this->writeRest('add','');
    }



}
?>