<?php
function redirect($url, $status, $messageType){
    $_SESSION['status'] = $status;
    $_SESSION['messageType'] = $messageType;
    header('Location: '. $url);
    exit(0);
}
//displaying a red warning message after a process
function alertMessage(){
if(isset($_SESSION['status']) && isset($_SESSION['messageType'])){
    echo '<div class="alert alert-'.$_SESSION['messageType'].'" role="alert">
            '.$_SESSION['status'].'
          </div>';  
    unset($_SESSION['status']);
    unset($_SESSION['messageType']);

}
}