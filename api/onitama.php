// το συγκεκριμένο αρχείο είναι υπεύθυνο για να δέχεται τα HTTP αιτήματα (GET,POST, PUT)
<?php
require_once __DIR__ . '/lib/db_connect.php'; // σύνδεση με την βάση δεδομένων 
require_once __DIR__ . '/lib/board.php'; // σύνδεση με τις show_board() και reset_board() functions
require_once __DIR__ . '/lib/game.php'; // σύνδεση με την show_game_status() function
require_once __DIR__ . '/lib/users.php';

header('Content-Type: application/json; charset=utf-8');

$http_method = $_SERVER['REQUEST_METHOD']; // παίρνουμε την μέθοδο του http αιτήματος (GET,POST,PUT);
$request = explode('/', trim($_SERVER['PATH_INFO'] ?? '', '/'));

switch($r = array_shift($request)){
    case 'board': // endpoint υπεύθυνο για ανάγνωση ταμπλό και καρτών
        if($http_method == 'GET'){
            show_board(); // εμφάνιση ταμπλό, καρτών και κατάστασης
        }elseif($http_method == 'POST'){
            reset_board();
        }else{
            header("HTTP/1.1 405 Method Not Allowed");
        }
        break;

    case 'status': // endpoint υπεύθυνο για την κατάσταση του παιχνιδιού και της σειράς παίκτη
        if($http_method == 'GET'){
            show_game_status();
        }else{
            header("HTTP/1.1 405 Method Not Allowed");
        } 

        default: // περίπτωση όπου το URL δεν αντιστοιχεί σε γνωστό endpoint
            header("HTTP/1.1 404 Not Found");
            echo json_encode(['errormsg' => 'Endpoint not found. Try /board']);
            break;
}
?>   