<?php
// το συγκεκριμένο αρχείο είναι υπεύθυνο για να δέχεται τα HTTP αιτήματα (GET,POST, PUT)

require_once __DIR__ . '/lib/db_connect.php'; // σύνδεση με την βάση δεδομένων 
require_once __DIR__ . '/lib/board.php'; // σύνδεση με τις show_board() και reset_board() functions
require_once __DIR__ . '/lib/game.php'; // σύνδεση με την show_game_status() function
require_once __DIR__ . '/lib/users.php';

header('Content-Type: application/json; charset=utf-8');

$http_method = $_SERVER['REQUEST_METHOD']; // παίρνουμε την μέθοδο του http αιτήματος (GET,POST,PUT);
$request = explode('/', trim($_SERVER['PATH_INFO'] ?? '', '/')); // χωρίζει το url (πχ http://localhost/.../onitama.php/board) μετά το onitama.php σε πίνακα λέξεων
$input = json_decode(file_get_contents('php://input'),true) ?? []; // διάβασμα των json δεδομένων και μετατροπή σε php πίνακα

switch($r = array_shift($request)){
    case 'board': // endpoint υπεύθυνο για ανάγνωση ταμπλό, καρτών, κινήσεις πιονιών
       $sub_resource = array_shift($request); // ελέγχουμε αν συνεχίζει το endpoint 
       if($sub_resource==null){ // περίπτωση όπου δεν συνεχίζει και σταματάει σε /board
        if($http_method=='GET'){
            show_board();
        }elseif($http_method=='POST'){
            reset_board();
        }else{
            header("HTTP/1.1 405 Method Not Allowed");
        }
       }elseif($sub_resource=='piece'){ // περίπτωση που συνεχίζει πχ .../board/piece
        if($http_method=='POST'){
            move_piece($input);
        }else{
            header("HTTP/1.1 405 Method Not Allowed");
        }
       }else{
        header("HTTP/1.1 404 Not Found");
        echo json_encode(['errormsg'=>'Endpoint not found.']);
       }
       break;

    case 'status': // endpoint υπεύθυνο για την κατάσταση του παιχνιδιού και της σειράς παίκτη
        if($http_method == 'GET'){
            show_game_status();
        }else{
            header("HTTP/1.1 405 Method Not Allowed");
        } 
        break;

    case 'players': //endpoint υπεύθυνο για την διαχείριση των παικτών
        $player_color = array_shift($request);
        playerControl($http_method,$player_color,$input);
        break;
    
    case 'scoreboard':
        if($http_method == 'GET'){
            show_game_wins();
        }else{
            header("HTTP/1.1 405 Method Not Allowed");
            echo json_encode(['errormsg'=>'Method Not Allowed']);
        }
        break;

        default: // περίπτωση όπου το URL δεν αντιστοιχεί σε γνωστό endpoint
            header("HTTP/1.1 404 Not Found");
            echo json_encode(['errormsg' => 'Endpoint not found. Try /board']);
            break;
}
?>   