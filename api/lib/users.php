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
   }

   function set_player($player_color,$input){ // function υπεύθυνη για το login του παίκτη
   }
?>