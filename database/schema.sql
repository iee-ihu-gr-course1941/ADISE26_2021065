CREATE TABLE `game_board` ( -- 5x5 πίνακας/ταμπλό όπου αναπαριστούνται τα 25 τετράγωνα του παιχνιδιού
  `x` INT NOT NULL, -- στήλη 1 έως 5
  `y` INT NOT NULL, -- γραμμή 1 έως 5
  `piece_type` enum('Master','Student') DEFAULT NULL, -- σύμφωνα με το wikipedia, στο onitama υπάρχουν δύο τύποι πιονών/κομματιών, Master και Student
  `piece_color` enum('Red','Blue') DEFAULT NULL, -- σύμφωνα με εικόνες που μπορεί να βρει κανείς σχετικά με το παιχνίδι, τα χρώματα των πιονών είναι είτε κόκκινα είτε μπλε
  PRIMARY KEY (`x`,`y`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_bin;

CREATE TABLE `players` ( -- πίνακας με τα στοιχεία των (2) παικτών
  `username` varchar(30) DEFAULT NULL, -- όνομα παίκτη το οποίο θα είναι null μέχρι να κάνει login
  `piece_color` enum('Red','Blue') NOT NULL, -- το χρώμα των πιονιών του παίκτη (Primary Key)
  `token` varchar(255) DEFAULT NULL, -- μοναδικό session token για την επικοινωνία με το API
  `last_action` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, -- χρόνος από την τελευταία κίνηση του παίκτη
  PRIMARY KEY (`piece_color`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_bin; 

CREATE TABLE `game_status` (
  `status` enum('Start','End','Abort','Not Active','Initialized') NOT NULL DEFAULT 'Not Active', --  σε ποιο σημείο ή φάση του παιχνιδιού βρισκόμαστε
  `player_turn` enum('Red','Blue') DEFAULT NULL, -- ποιος παίκτης έχει σειρά
  `result` enum('Red Win','Blue Win','Draw') DEFAULT NULL, -- αποτέλεσμα παρτίδας
  `last_change` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP -- ότε έγινε η τελευταία ενημέρωση του status του παιχνιδιού
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_bin;

CREATE TABLE `cards` (
  `id` INT NOT NULL AUTO_INCREMENT, --  σύμφωνα με το wikipedia υπάρχουν 16 κάρτες οπότε θα γίνεται αυτόματη ανάθεση για το id από 1 εώς 16
  `card_name` varchar(30) NOT NULL UNIQUE, -- κάθε κάρτα έχει μια μοναδική ονομασία π.χ. Tiger,Dragon,Monkey κτλ
  `card_location` enum('Red','Blue','Neutral','Deck') NOT NULL DEFAULT 'Deck', -- που βρίσκεται η κάρτα στην παρτίδα, το Neutral σημαίνει ότι βρίσκεται στη μέση για ανταλλαγή
  `first_player` enum('Red','Blue') NOT NULL, -- ποιος παίζει πρώτος αν η κάρτα πέσει Neutral
  `moves` varchar(255) NOT NULL, -- json array που σχετίζεται με τις κινήσεις
  PRIMARY KEY(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_bin;

CREATE TABLE IF NOT EXISTS `scoreboard` (
  `id` INT AUTO_INCREMENT PRIMARY KEY, -- μοναδικό αναγνωριστικό (ID) κάθε εγγραφής αγώνα
  `winner_username` VARCHAR(50) NOT NULL, -- όνομα χρήστη του νικητή
  `winner_color` ENUM('Red','Blue') NOT NULL, -- χρώμα πιονιών του νικητή
  `win_reason` VARCHAR(50) NOT NULL, -- τρόπος που κέρδισε (Way of the Stone / Way of the Stream)
  `red_player_wins` INT NOT NULL DEFAULT 0, -- πόσες φορές κέρδισε το παιχνίδι ο κόκκινος παίκτης
  `blue_player_wins` INT NOT NULL DEFAULT 0, -- πόσες φορές κέρδισε το παιχνίδι ο μπλε παίκτης
  `ended_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP -- ημερομηνία και ώρα λήξης του παιχνιδιού
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_bin;