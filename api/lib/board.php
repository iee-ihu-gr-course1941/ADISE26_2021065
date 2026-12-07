<?php
function show_board(){ // συνάρτηση που διαβάζει την τρέχουσα εικόνα του παιχνιδιού όπως την κατάσταση, το board και τις κάρτες
    global $mysqli;
    
    $get_game_board = $mysqli -> query("SELECT * FROM game_board ORDER BY y DESC, x ASC"); // φέρνει τα 25 τετράγωνα του ταμπλό με τις γραμμές(y) από πάνω προς τα κάτω και τις στήλες x από αριστερά προς τα δεξιά
    $board = $get_game_board -> fetch_all(MYSQLI_ASSOC); // μετατροπή σε πίνακα

    $get_cards = $mysqli -> query("SELECT id, card_name, card_location, first_player, moves 
                                   FROM cards WHERE card_location!='Deck'"); // φέρνει τις 5 ενεργές κάρτες τις παρτίδας και αγνοεί αυτές που βρίσκονται στην άκρη (Deck)
    $cards = $get_cards -> fetch_all(MYSQLI_ASSOC);
    
    $get_game_status = $mysqli -> query("SELECT * FROM game_status");
    $status = $get_game_status -> fetch_assoc();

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
    $mysqli -> query("UPDATE game_board SET piece_type=NULL, piece_color=NULL"); //καθαρισμός ταμπλού από την προηγούμενη παρτίδα

    //σε αυτό το κομμάτι κώδικα θέτουμε τις θέσεις των πιονιών, Blue και Red, στις πρώτες γραμμές(y=1 & y=5)
    //στην μέση αυτών των γραμμών (στήλη x=3) υπάρχουν τα δύο πιόνια Master ενώ στις υπόλοιπες στήλες τα πιόνια Student
    //πρώτα για τον παίκτη που έχει τα πιόνια με χρώμα Red και έπειτα για αυτόν με τα πιόνια με χρώμα Blue
    $mysqli -> query("UPDATE game_board SET piece_type='Student', piece_color='Red' WHERE y=1 AND x IN(1,2,4,5)");
    $mysqli -> query("UPDATE game_board SET piece_type='Master', piece_color='Red' WHERE y=1 AND x=3");

    $mysqli -> query("UPDATE game_board SET piece_type='Student', piece_color='Blue' WHERE y=5 AND x IN(1,2,4,5)");
    $mysqli -> query("UPDATE game_board SET piece_type='Master', piece_color='Blue' WHERE y=5 AND x=3");

    $cards_location = ['Red','Red','Blue','Blue','Neutral']; // οι 5 θέσεις των καρτών στο μοίρασμα, από δύο στους Red και Blue και μία στη μέση 
    $first_player = 'Red';

    $random_cards = $mysqli -> query("SELECT id, first_player FROM cards ORDER BY RAND() LIMIT 5"); // επιλέγονται τυχαία οι 5 κάρτες 
    $picked_cards = $random_cards -> fetch_all(MYSQLI_ASSOC); // αποθήκευση των 5 τυχαίων καρτών σε πίνακα

    // αρχή τυχαίου μοιράσματος των 5 καρτών
    foreach($picked_cards as $index => $card){ 
        $card_id = (int)$card['id']; // id της κάρτας ως ακέραιος
        $loc = $cards_location[$index]; // θέση της κάρτας(Red,Blue,Neutral);
        $mysqli -> query("UPDATE cards SET card_location='$loc' WHERE id='$card_id'"); // ενημέρωση της θέσης της κάρτας στην βάση

        if($loc=='Neutral'){
            $first_player=$card['first_player'];
        }
    }
    $mysqli -> query("UPDATE game_status SET status='Initialized', player_turn='$first_player', result=NULL");// μηδενισμός αποτελέσματος και αλλαγή κατάστασης και σειράς παίκτη
    show_board();
}
?>