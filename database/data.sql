INSERT INTO `game_board` (`x`, `y`) VALUES
(1,1),(2,1),(3,1),(4,1),(5,1),
(1,2),(2,2),(3,2),(4,2),(5,2),
(1,3),(2,3),(3,3),(4,3),(5,3),
(1,4),(2,4),(3,4),(4,4),(5,4),
(1,5),(2,5),(3,5),(4,5),(5,5);

INSERT INTO `players` (`username`, `piece_color`, `token`) VALUES
(NULL, 'Red', NULL),
(NULL, 'Blue', NULL);

INSERT INTO `game_status` (`status`, `player_turn`, `result`) VALUES ('Not Active', NULL, NULL);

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