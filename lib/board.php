<?php
function show_board(){ // συνάρτηση που διαβάζει την τρέχουσα εικόνα του παιχνιδιού όπως την κατάσταση, το board και τις κάρτες
    global $mysqli;
    
    $get_game_board = $mysqli -> query("SELECT * FROM game_board ORDER BY y DESC, x ASC"); // φέρνει τα 25 τετράγωνα του ταμπλό με τις γραμμές(y) από πάνω προς τα κάτω και τις στήλες x από αριστερά προς τα δεξιά
    $board = $get_game_board -> fetch_all(MYSQLI_ASSOC); // μετατροπή σε πίνακα

    $get_cards = $mysqli -> query("SELECT id, card_name, card_location, first_player, moves 
                                   FROM cards WHERE card_location!='Deck'"); // φέρνει τις 5 ενεργές κάρτες τις παρτίδας και αγνοεί αυτές που βρίσκονται στην άκρη (Deck)
    $cards = $get_cards -> fetch_all(MYSQLI_ASSOC);
    
    $get_game_status = $mysqlvar -> query("SELECT * from game_status");
    $status = $get_game_status -> fetch_all(MYSQLI_ASSOC);

    echo json_encode([ // μετατροπή των δεδομένων σε JSON
        'status' => $status, // η κατάσταση του παιχνιδιού
        'board' => $board, // 25 θέσεις του ταμπλό 
        'cards' => $cards // ενεργές κάρτες όπου είναι αρχικά ένα κενό array
    ],JSON_PRETTY_PRINT);
}

function reset_board(){
    global $mysqli;

    $mysqli -> query("UPDATE players SET token=NULL, username = NULL"); // μηδενισμός token και όνομα χρήστη

    $mysqli -> query("UPDATE cards SET card_location = 'Deck'"); // θέτει όλες τις κάρτες να βρίσκονται πίσω στην τράπουλα(Deck)

    $mysqli -> query("UPDATE game_status SET status='Initialized', player_turn='', result=NULL"); // μηδενισμός αποτελέσματος και αλλαγή κατάστασης και σειράς παίκτη
    
    

    show_board();
}

?>
