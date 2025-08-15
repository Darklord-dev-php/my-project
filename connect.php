<?php
try{
    if(class_exists('pdo')){
        $pdo=new PDO("mysql:host=localhost;dbname=hhtq","root","");
    }
}
catch(Exception $exception){
    echo $exception->getMessage().'br';
    die();
    }
?>