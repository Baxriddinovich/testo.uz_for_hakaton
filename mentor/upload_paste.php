<?php
header('Content-Type: application/json');

if (!empty($_FILES['image'])) {

    $filename = uniqid().".png";
    $path = "../uploads/savollar/".$filename;

    if (move_uploaded_file($_FILES['image']['tmp_name'], $path)) {
        echo json_encode([
            "success" => true,
            "filename" => $filename
        ]);
    } else {
        echo json_encode(["success"=>false]);
    }
}