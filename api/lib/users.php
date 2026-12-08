// το συγκεκριμένο αρχείο είναι υπεύθυνο για την διαχείριση, τo login και την ταυτοποίηση των παικτών
<?php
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
            header("HTTP/1.1 405 Method Not Allowed");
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
   }
?>