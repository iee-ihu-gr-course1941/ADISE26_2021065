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

function move_piece($input){ // function υπεύθυνη για εκτέλεση κίνησης πιονιού
    global $mysqli;
    
    //έλεγχος ταυτοποίησης παίκτη μέσω session token
    if(!isset($input['token']) || trim($input['token'])==''){ // έλεγχος ύπαρξης token
        header("HTTP/1.1 401 Unauthorized");
        echo json_encode(['errormsg'=>'Token is required.']);
        return;
    }
    $token = trim($input['token']);
    $player_token = $mysqli -> prepare("SELECT username, piece_color FROM players WHERE token = ?"); // αναζήτηση παίκτη στην βάση μέσω token
    $player_token -> bind_param("s",$token);
    $player_token -> execute();
    $player = $player_token -> get_result() -> fetch_assoc();
    if(!$player){ // περίπτωση όπου δεν βρεθεί κανένας παίκτης με token
        header("HTTP/1.1 401 Not Authorized");
        echo json_encode(['errormsg'=>'Invalid token.']);
        return;
    }
    
    // προσδιορίζονται τα χρώματα του τρέχοντος παίκτη και του αντιπάλου
    $player_color = $player['piece_color'];
    if($player_color == 'Red'){
        $opponent_color = 'Blue';
    }else{
        $opponent_color = 'Red';
    }

    check_player_timeout();

    // έλεγχος αν η παρτίδα είναι ενεργή και ποιος παίκτης έχει σειρά
    $status = $mysqli -> query("SELECT * FROM game_status") -> fetch_assoc();
    if($status['status'] != 'Start'){
        header("HTTP/1.1 400 Bad Request");
        echo json_encode(['errormsg'=>'Game is not active. Current status:'.$status['status']]);
        return;
    }
    if($status['player_turn'] != $player_color){
        header("HTTP/1.1 400 Bad Request");
        echo json_encode(['errormsg'=>'Not your turn. Current turn:'.$status['player_turn']]);
        return;
    }

    //έλεγχος αν δόθηκε (μέσω curl) id κάρτας και αν αυτή ανήκει στον παίκτη που παίζει
    if(!isset($input['cardID'])){
        header("HTTP/1.1 400 Bad Request");
        echo json_encode(['errormsg'=>'Card ID is required.']);
        return;
    }
    $card_id = (int)$input['cardID'];
    $cardQuery = $mysqli -> prepare("SELECT id, card_name, moves FROM cards WHERE id = ? AND card_location = ?");
    $cardQuery -> bind_param("is",$card_id,$player_color);
    $cardQuery -> execute();
    $card = $cardQuery -> get_result() -> fetch_assoc();
    if(!$card){
        header("HTTP/1.1 400 Bad Request");
        echo json_encode(['errormsg'=>'Invalid card ID or card does not belong to your hand.']);
        return;
    }
    
    // περίπτωση Deadlock όπου ο παίκτης δεν έχει καμία νόμιμη κίνηση οπότε υποχρεωτικά ανταλλάσει κάρτα και λέει πάσο
    // δεν έχει νόμιμη κίνηση δηλαδή οταν κανένα από τα πιόνια του (Master και Student)
    // δεν μπορεί να μετακινηθεί σε έγκυρο τετράγωνο χρησιμοποιώντας οποιαδήποτε από τις 2 κάρτες που κρατάει στο χέρι του
    if(isset($input['pass']) && $input['pass'] === true){
        if(legal_move($player_color)){ // καλείται η function legal_move
            header("HTTP/1.1 400 Bad Request");
            echo json_encode(['errormsg'=>'Cannot play/say pass: you still have at least one legal move.']);
            return;
        }
        $mysqli -> query("UPDATE cards SET card_location = '$player_color' WHERE card_location = 'Neutral'");
        $mysqli -> query("UPDATE cards SET card_location = 'Neutral' WHERE id = '$card_id'");
        $mysqli -> query("UPDATE game_status SET player_turn = '$opponent_color'");
        $mysqli -> query("UPDATE players SET last_action = CURRENT_TIMESTAMP WHERE piece_color = '$player_color'");
        show_board();
        return;
    }

    // έλεγχος για το όριο συντεταγμένων να είναι μεταξύ 1-5 
    if(!isset($input['x'], $input['y'], $input['new_x'], $input['new_y'])){
        header("HTTP/1.1 400 Bad Request");
        echo json_encode(['errormsg'=>'Coordinates are required.']);
        return;
    }
    $x = (int)$input['x'];
    $y = (int)$input['y'];
    $new_x = (int)$input['new_x'];
    $new_y = (int)$input['new_y'];

    if(($x<1 || $x>5) || ($y<1 || $y>5) || ($new_x<1 || $new_x>5) || ($new_y<1 || $new_y>5)){
        header("HTTP/1.1 400 Bad Request");
        echo json_encode(['errormsg'=>'Coordinates must be between 1-5.']);
        return;
    }

    // έλεγχος εγκυρότητας κίνησης στο ταμπλό
    // δηλαδή αν ο παίκτης μετακινεί το δικό του πιόνι από το τετράγωνο αφετηρίας ($x, $y) και αν το τετράγωνο προορισμού ($new_x, $new_y) είναι ελεύθερο (από δικά του πιόνια)
    $from_cell = $mysqli -> query("SELECT piece_type, piece_color FROM game_board WHERE x=$x AND y=$y")->fetch_assoc();
    $to_cell = $mysqli -> query("SELECT piece_type, piece_color FROM game_board WHERE x=$new_x AND y=$new_y")->fetch_assoc();
    
    if($from_cell['piece_color'] != $player_color){
        header("HTTP/1.1 400 Bad Request");
        echo json_encode(['errormsg'=>'No piece of your color in the starting coordinates.']);
        return;
    }
    if($to_cell['piece_color'] === $player_color){
        header("HTTP/1.1 400 Bad Request");
        echo json_encode(['errormsg'=>'Destination is taken by your own piece.']);
        return;
    }

    // έλεγχος για το αν η κίνηση που ζήτησε ο παίκτης (από το $x,$y στο $new_x,$new_y) επιτρέπεται από το μοτίβο της κάρτας που επέλεξε
    // στο onitama οι κάρτες καθορίζουν πού επιτρέπεται να πάει οποιοδήποτε πιόνι στον συγκεκριμένο γύρο
    if($player_color=='Red'){
        $dir = 1;
    }elseif($player_color=='Blue'){
        $dir = -1;
    }
    $moves = json_decode($card['moves'],true);
    $valid_move = false;
    foreach($moves as $m){
        if($x + ($m[0] * $dir) === $new_x && $y + ($m[1] * $dir) === $new_y){
            $valid_move=true;
            break;
        }
    }
    if($valid_move==false){
        header("HTTP/1.1 400 Bad Request");
        echo json_encode(['errormsg'=>'Illegal move for card '. $card['card_name']]);
        return;
    }

    // κομμάτι κώδικα για την εκτέλεση κίνησης στο ταμπλό και εναλλαγή κάρτας
    $moving_piece = $from_cell['piece_type']; // αποθήκευση του πιονιού ανάλογα με τον τύπο του (Master ή Student)
    $captured_master = ($to_cell['piece_type']==='Master' && $to_cell['piece_color']===$opponent_color); // αν το τετράγωνο προορισμού περιλαμβάνει τον Master του αντιπάλου, τότε η μεταβλητή γίνεται true οπότε ο παίκτης κερδίζει με το Way of the Stone 
    
    $mysqli->query("UPDATE game_board SET piece_type=NULL, piece_color=NULL WHERE x=$x AND y=$y"); // άδειασμα του τετράγωνου αφετηρίας θέτοντας null 
    $mysqli->query("UPDATE game_board SET piece_type='$moving_piece', piece_color='$player_color' WHERE x=$new_x AND y=$new_y"); // τοποθέτηση πιονιού στο τετράγωνο προορισμού

    $mysqli->query("UPDATE cards SET card_location='$player_color' WHERE card_location='Neutral'"); // ο παίκτης πέρνει νέα κάρτα η οποία ήταν στην άκρη (Neutral)
    $mysqli->query("UPDATE cards SET card_location='Neutral' WHERE id=$card_id"); // η κάρτα που χρησιμοποιήθηκε για την κίνηση πηγαίνει στην θέση Neutral
    $mysqli->query("UPDATE players SET last_action=CURRENT_TIMESTAMP WHERE piece_color='$player_color'"); // ενημέρωση δραστηριότητας
    
    // έλεγχος νίκης
    // η νίκη πραγματοποιείται όταν: 
    // 1) "αιχμαλωτίζεται" το αντίπαλου πιόνι Master ή 
    // 2) γίνεται η είσοδος Master στο ναό του αντιπάλου
    $reached_enemy_temple = ($moving_piece === 'Master') && 
    ( ($player_color==='Red' && $new_x === 3 && $new_y === 5) ||
    ($player_color==='Blue' && $new_x === 3 && $new_y === 1)
    );

    if($captured_master==true || $reached_enemy_temple == true){
        $win = $player_color . ' Win';
        $tactic = $captured_master ? 'Way of the Stone' : 'Way of the Stream';
        $mysqli -> query("UPDATE game_status SET status='End', player_turn=NULL, result='$win'");
        record_game_wins($player_color, $tactic);
    }else{
        $mysqli -> query("UPDATE game_status SET player_turn='$opponent_color'");
    }
    show_board();
}
function legal_move($p_color){ // function που ελέγχει αν ο παίκτης έχει έστω μία νόμιμη κίνηση
    global $mysqli;
    
    // κομμάτι κώδικα όπου φορτώνουμε όλο το ταμπλό στη μνήμη και εντοπίζουμε τις θέσεις των πιονιών του παίκτη
    
    $board = []; // πίνακας όπου κρατά το χρώμα του πιονιού σε κάθε τετράγωνο
    $pieces = []; // πίνακας αποθήκευσης των συντεταγμένων των πιονιών του παίκτη που ελέγχεται αν έχει νόμιμη κίνηση

    $q = $mysqli -> query("SELECT x,y, piece_color FROM game_board");
    while($row = $q->fetch_assoc()){ // προσπέλαση κάθε τετραγώνου του ταμπλό, ανα γραμμή
        $x = (int)$row['x']; // μετατροπή της συντεταγμένης x σε ακέραιο
        $y = (int)$row['y']; // μετατροπή της συντεταγμένης y σε ακέραιο
        $board[$x][$y] = $row ['piece_color']; 
        if($row['piece_color']===$p_color){ // έλεγχος αν το πιόνι στην θέση αυτή ανήκει στον παίκτη που ελέγχεται
            $pieces[] = ['x' => $x, 'y' => $y];
        }
    }

    $player_moves = $mysqli -> prepare("SELECT moves FROM cards WHERE card_location = ?"); // query για τις κάρτες που κρατά ο παίκτης
    $player_moves -> bind_param("s",$p_color);
    $player_moves -> execute();
    $cards = $player_moves -> get_result() -> fetch_all(MYSQLI_ASSOC); // αποθήκευση των 2 καρτών

    if($p_color === 'Red'){
        $dir = 1; // συντελεστής φοράς/κατεύθυνσης Red στο ταμπλό, προς τα πάνω
    }
    else{
       $dir = -1; // συντελεστής φοράς/κατεύθυνσης Blue στο ταμπλό, αντίστροφα (προς τα κάτω)
    }

    foreach($pieces as $p){ // για κάθε πιόνι του παίκτη
        foreach($cards as $c){ // για κάθεμία από τις 2 κάρτες που κρατάει ο παίκτης
            $moves = json_decode($c['moves'], true);

            foreach($moves as $m){
                $tx = $p['x'] + ($m[0] * $dir);
                $ty = $p['y'] + ($m[1] * $dir);
                if( ($tx>=1 && $tx<=5) && ($ty>=1 && $ty <=5 )){ // έλεγχος ότι ο προορισμός βρίσκεται εντός των ορίων 1..5 του ταμπλό
                    if(($board[$tx][$ty] ?? null) !== $p_color){ // έλεγχος ότι το τετράγωνο προορισμού δεν περιέχει δικό μας πιόνι
                        return true; // εύρεση έστω μιας νόμιμης κίνησης
                    }
                }
            }
        } 
    }
    return false;
}

function record_game_wins($winner_color, $win_reason){ // function όπου καταγράφεται το αποτέλεσμα του αγώνα και ενημερώνεται το σύνολο νικών Red/Blue στον πίνακα scoreboard
    global $mysqli;

    // παίρνουμε το username του νικητή από τον πίνακα players
    $player_query = $mysqli -> prepare("SELECT username FROM players WHERE piece_color = ?");
    $player_query -> bind_param("s",$winner_color);
    $player_query -> execute();
    $username = $player_query->get_result()->fetch_assoc();

    if($username && !empty($username['username'])){ // έλεγχος αν βρέθηκε εγγραφή και το username δεν είναι κενό
        $winner_username = $username['username'];
    }else{
        $winner_username = $winner_color;
    }

    // παίρνουμε τις νίκες των παικτών (Red & Blue) από το scoreboard
    $query_wins = $mysqli -> query("SELECT red_player_wins, blue_player_wins FROM scoreboard ORDER BY ended_at DESC, id DESC LIMIT 1");
    $red_wins = 0;
    $blue_wins = 0;
    if($row = $query_wins->fetch_assoc()){
        $red_wins = (int)$row['red_player_wins'];
        $blue_wins = (int)$row['blue_player_wins'];
    }

    if($winner_color=='Red'){
        $red_wins++;
    }else{
        $blue_wins++;
    }

    // εισαγωγή νέας εγγραφής στον πίνακα scoreboard
    $new_entry = $mysqli->prepare(
        "INSERT INTO scoreboard (winner_username, winner_color, win_reason, red_player_wins, blue_player_wins) VALUES (?,?,?,?,?)"
    );
    $new_entry->bind_param("sssii",$winner_username, $winner_color, $win_reason, $red_wins, $blue_wins);
    $new_entry->execute();
}
?>