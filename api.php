<?php
header("Content-Type: application/json");

$request = $_SERVER['REQUEST_URI'];

switch ($request) {
    case '/hello':
        echo json_encode(["message" => "Hello, World!"]);
        break;
    case '/goodbye':
        echo json_encode(["message" => "Goodbye, World!"]);
        break;
    default:
        http_response_code(404);
        echo json_encode(["message" => "Not Found"]);
        break;
}
?>
