# Onitama Web API

Web API σχεδιασμένο για το επιτραπέζιο παιχνίδι Onitama

## Τεχνολογίες
- **Γλώσσα Προγραμματισμού:** PHP 8+
- **Διεπαφή / Τύπος Εφαρμογής:** RESTful Web API (ανταλλαγή δεδομένων σε JSON, χρήση μέσω CLI / `curl` ή Postman)
- **Πρόσβαση στη Βάση Δεδομένων:** MySQLi (Prepared Statements & Parameter Binding)
- **Βάση Δεδομένων:** MySQL / MariaDB
- **Web Server & Routing:** Apache HTTP Server (`AcceptPathInfo On`, `.htaccess`)
- **Αρχιτεκτονική:** Τμηματική Αρχιτεκτονική (HTTP Request -> Router `onitama.php` -> Domain Handlers `board.php`, `players.php`, `status.php` -> MySQL Database)