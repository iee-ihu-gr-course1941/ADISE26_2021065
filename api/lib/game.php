// η game.php ελέγχει την κατάσταση του παιχνιδιού και αν έχει εγκαταλέιψει κάποιος παίκτης
// ζητούμενο το timeout από τις απαιτήσεις της εργασίας (session timeout)
<?php
function show_game_status(){
    global $mysqli;
    check_player_timeout();
    $get_game_status = $mysqli -> query("SELECT * FROM game_status"); // διάβασμα της τρέχουσας κατάστασης από τον πίνακα game_status
    $status = $get_game_status -> fetch_assoc();
    echo json_encode([
        'status' => $status
    ],JSON_PRETTY_PRINT);
}

function check_player_timeout(){
    global $mysqli;

    // ψάχνουμε παίκτη ο οποίος καθυστέρησε την κίνηση του ενώ έχουν περάσει 5 λεπτά-300 sec και το παιχνίδι έχει ξεκινήσει
    $sql = "SELECT player_turn FROM game_status 
            WHERE status = 'Start' 
            AND last_change < (NOW() - INTERVAL 300 SECOND)";
    $check_player_timeout = $mysqli->query($sql);

    if($row = $check_player_timeout->fetch_assoc()){ // αν βρέθηκε παίκτης που καθυστέρησε
        $result = ($row['player_turn'] == 'Red') ? 'Blue Win' : 'Red Win'; // νικάει ο αντίπαλος την παρτίδα
        $mysqli -> query("UPDATE game_status SET status = 'Abort', result = '$result', player_turn = NULL"); // τερματισμός της παρτίδας
    }
}
?>