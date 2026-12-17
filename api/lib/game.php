<?php
// η game.php ελέγχει την κατάσταση του παιχνιδιού, αν έχει εγκαταλέιψει κάποιος παίκτης και τις νίκες των παικτών
// ζητούμενο το timeout από τις απαιτήσεις της εργασίας (session timeout)
// επιστρέφει τις νίκες των παικτών (επιπλέον λειτουργικότητα για bonus βαθμό)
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

function show_game_wins(){
    global $mysqli;
    // ταξινόμηση πρώτα με βάση τον χρόνο και σε περίπτωση που το παιχνίδι τελείωσε την ίδια στιγμή, χρησιμοποιείται το id για να βγαίνει ο πιο πρόσφατος αγώνας
    $query = $mysqli->query("SELECT * FROM scoreboard ORDER BY ended_at DESC, id DESC");
    $score = [];
    while($row = $query->fetch_assoc()){
        // σε κάθε πεδίο βάζουμε μπροστά int γιατί η PHP, by default, με το fetch_assoc() επιστρέφει όλες τις τιμές των πεδίων ως string
        $row['id'] = (int)$row['id'];
        $row['red_player_wins'] = (int)$row['red_player_wins'];
        $row['blue_player_wins'] = (int)$row['blue_player_wins'];
        $score[] = $row;
    }
    header('Content-Type: application/json');
    echo json_encode($score,JSON_PRETTY_PRINT);
}
?>