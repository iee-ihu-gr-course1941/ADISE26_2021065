<?php
// το συγκεκριμένο αρχείο είναι υπεύθυνο για την διαχείριση, τo login και την ταυτοποίηση των παικτών
   function playerControl($method,$player_color,$input){
        if($method == 'GET'){
            show_player_info($player_color);
        }elseif($method == 'PUT'){
            set_player($player_color,$input);
        }else{
            header("HTTP/1.1 405 Method Not Allowed");
        }
    }

   function show_player_info($player_color){ // function υπεύθυνη για να εμφανίζει τα στοιχεία του παίκτη
        global $mysqli;

        if($player_color != 'Red' && $player_color != 'Blue'){ // έλεγχος χρώματος παίκτη σε περίπτωση που δεν είναι έγκυρο
            header("HTTP/1.1 400 Bad Request");
            echo json_encode(['errormsg' => 'Invalid player color. Use Red or Blue.']); // μήνυμα λάθους σε json μορφή
            return; // τερματισμός της function show_player_info
        }
        $query = $mysqli -> prepare("SELECT username, piece_color FROM players WHERE piece_color = ?");
        $query -> bind_param("s",$player_color); // αντικατάσταση του "?" στο query με την μεταβλητή $player_color, το "s" δηλώνει ότι η παράμετρος είναι τύπου String
        $query -> execute(); // εκτέλεση query
        $result = $query -> get_result(); // αποθήκευση του αποτελέσματος του query στην μεταβλητή result
        echo json_encode($result->fetch_assoc(), JSON_PRETTY_PRINT);
    }

   function set_player($player_color,$input){ // function υπεύθυνη για το login του παίκτη
        global $mysqli;
        if($player_color != 'Red' && $player_color != 'Blue'){
            header("HTTP/1.1 400 Bad Request");
            echo json_encode(['errormsg' => 'Invalid player color. Use Red or Blue.']);
            return;
        }

        if(!isset($input['username']) || trim($input['username'])==''){ // έλεγχος αν στάλθηκε username και αν δεν είναι κενό
            header("HTTP/1.1 400 Bad Request");
            echo json_encode(['errormsg' => 'Username is required.']);
            return;
        }

        $username = trim($input['username']);

        // ελέγχουμε αν υπάρχει ήδη παίκτης που έχει το χρώμα Red ή Blue 
        $check_query = $mysqli -> prepare("SELECT username FROM players WHERE piece_color = ?");
        $check_query -> bind_param("s",$player_color);
        $check_query -> execute();
        $existingPlayer = $check_query -> get_result() -> fetch_assoc();

        if($existingPlayer && $existingPlayer['username']!=null){
            header("HTTP/1.1 400 Bad Request");
            echo json_encode(['errormsg'=> "Player $player_color already exists with username " . $existingPlayer['username']]);
            return; // λήξη της function αν έχει βρεθεί παίκτης
        }

        // δημιουργία και ανάθεση token
        $token = bin2hex(random_bytes(16)); // μέσω αυτής της εντολής, δημιουργείται ένα τυχαίο session token 32 ψηφίων
        $update_query = $mysqli -> prepare("UPDATE players SET username = ?, token = ?, last_action=CURRENT_TIMESTAMP WHERE piece_color = ?");
        $update_query -> bind_param("sss",$username,$token,$player_color);
        $update_query -> execute();

        //ελέγχουμε το πλήθος τω συνδεδεμένων παικτών και αν είναι 2 τότε ξεκινάει το παιχνίδι
        $count = $mysqli -> query("SELECT COUNT(*) AS count FROM players WHERE username IS NOT NULL"); // μετράμε πόσοι παίκτες είναι συνδεδεμένοι συνολικά
        $countPlayers = (int)$count -> fetch_assoc()['count'];

        $status = $mysqli -> query("SELECT status FROM game_status");
        $currentStatus = $status -> fetch_assoc()['status'] ?? '';

        if($countPlayers == 1 && $currentStatus != 'Initialized'){
            ob_start();
            reset_board(); // κλήση από την board.php
            ob_end_clean();
            $update_query -> execute();
        }elseif($countPlayers == 2){
            $mysqli -> query("UPDATE game_status SET status='Start'");
        }

        echo json_encode([
            'username'=>$username,
            'piece_color'=>$player_color,
            'token'=>$token
        ],JSON_PRETTY_PRINT);
    }
?>