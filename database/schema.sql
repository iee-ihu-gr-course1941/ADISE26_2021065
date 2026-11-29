CREATE TABLE `game_board` ( -- 5x5 πίνακας/ταμπλό όπου αναπαριστούνται τα 25 τετράγωνα του παιχνιδιού
  `x` INT NOT NULL, -- στήλη 1 έως 5
  `y` INT NOT NULL, -- γραμμή 1 έως 5
  `piece_type` enum('Master','Student') DEFAULT NULL, -- σύμφωνα με το wikipedia, στο onitama υπάρχουν δύο τύποι πιονών/κομματιών, Master και Student
  `piece_color` enum('Red','Blue') DEFAULT NULL, -- σύμφωνα με εικόνες που μπορεί να βρει κανείς σχετικά με το παιχνίδι, τα χρώματα των πιονών είναι είτε κόκκινα είτε μπλε
  PRIMARY KEY (`x`,`y`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_bin;

-- Εισαγωγή των 25 τετραγώνων του ταμπλό (αρχικά άδεια)
INSERT INTO `game_board` (`x`, `y`) VALUES
(1,1),(2,1),(3,1),(4,1),(5,1),
(1,2),(2,2),(3,2),(4,2),(5,2),
(1,3),(2,3),(3,3),(4,3),(5,3),
(1,4),(2,4),(3,4),(4,4),(5,4),
(1,5),(2,5),(3,5),(4,5),(5,5);

CREATE TABLE `players` ( -- πίνακας με τα στοιχεία των παικτών
  `username` varchar(30) DEFAULT NULL, -- όνομα παίκτη το οποίο θα είναι null μέχρι να κάνει login
  `piece_color` enum('Red','Blue') NOT NULL, -- το χρώμα των πιονιών του παίκτη (Primary Key)
  `token` varchar(255) DEFAULT NULL, -- μοναδικό session token για την επικοινωνία με το API
  `last_action` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, -- χρόνος από την τελευταία κίνηση του παίκτη
  PRIMARY KEY (`piece_color`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_bin; 

INSERT INTO `players` (`username`, `piece_color`, `token`) VALUES
(NULL, 'Red', NULL),
(NULL, 'Blue', NULL);

CREATE TABLE `game_status` (
  `status` enum('Start','End','Abort','Not Active','Initialized') NOT NULL DEFAULT 'Not Active', --  σε ποιο σημείο ή φάση του παιχνιδιού βρισκόμαστε
  `player_turn` enum('Red','Blue') DEFAULT NULL, -- ποιος παίκτης έχει σειρά
  `result` enum('Red Win','Blue Win','Draw') DEFAULT NULL, -- αποτέλεσμα παρτίδας
  `last_change` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP -- ότε έγινε η τελευταία ενημέρωση του status του παιχνιδιού
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_bin;

INSERT INTO `game_status` (`status`, `player_turn`, `result`) VALUES ('Not Active', NULL, NULL);

CREATE TABLE `cards` (
  `id` INT NOT NULL AUTO_INCREMENT, --  σύμφωνα με το wikipedia υπάρχουν 16 κάρτες οπότε θα γίνεται αυτόματη ανάθεση για το id από 1 εώς 16
  `card_name` varchar(30) NOT NULL UNIQUE, -- κάθε κάρτα έχει μια μοναδική ονομασία π.χ. Tiger,Dragon,Monkey κτλ
  `card_location` enum('Red','Blue','Neutral','Deck') NOT NULL DEFAULT 'Deck', -- που βρίσκεται η κάρτα στην παρτίδα, το Neutral σημαίνει ότι βρίσκεται στη μέση για ανταλλαγή
  `first_player` enum('Red','Blue') NOT NULL, -- ποιος παίζει πρώτος αν η κάρτα πέσει Neutral
  `moves` varchar(255) NOT NULL, -- json array που σχετίζεται με τις κινήσεις
  PRIMARY KEY(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_bin;

INSERT INTO `cards` (`card_name`, `moves`, `first_player`) VALUES
('Tiger', '[[0,2],[0,-1]]', 'Blue'),
('Dragon', '[[-2,1],[2,1],[-1,-1],[1,-1]]', 'Red'),
('Frog', '[[-2,0],[-1,1],[1,-1]]', 'Red'),
('Rabbit', '[[-1,-1],[1,1],[2,0]]', 'Blue'),
('Crab', '[[-2,0],[0,1],[2,0]]', 'Blue'),
('Elephant', '[[-1,0],[-1,1],[1,0],[1,1]]', 'Red'),
('Goose', '[[-1,0],[-1,1],[1,0],[1,-1]]', 'Blue'),
('Rooster', '[[-1,0],[-1,-1],[1,0],[1,1]]', 'Red'),
('Monkey', '[[-1,1],[1,1],[-1,-1],[1,-1]]', 'Blue'),
('Mantis', '[[-1,1],[1,1],[0,-1]]', 'Red'),
('Horse', '[[-1,0],[0,1],[0,-1]]', 'Red'),
('Ox', '[[0,1],[1,0],[0,-1]]', 'Blue'),
('Crane', '[[0,1],[-1,-1],[1,-1]]', 'Blue'),
('Boar', '[[-1,0],[0,1],[1,0]]', 'Red'),
('Eel', '[[-1,1],[-1,-1],[1,0]]', 'Blue'),
('Cobra', '[[-1,0],[1,1],[1,-1]]', 'Red');