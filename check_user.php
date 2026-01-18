<?php
include 'config/database.php';

if(isset($_POST['whatsapp'])){
    $wa = mysqli_real_escape_string($conn, $_POST['whatsapp']);
    $query = mysqli_query($conn, "SELECT * FROM guests WHERE whatsapp = '$wa'");
    
    if(mysqli_num_rows($query) > 0){
        $data = mysqli_fetch_assoc($query);
        echo json_encode(['status' => 'found', 'data' => $data]);
    } else {
        echo json_encode(['status' => 'new']);
    }
}
?>