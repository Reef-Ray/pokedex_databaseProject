# pokedex_databaseProject
a mockup database designed around pokemon, their moves, types, and abilities.
Open with this page: http://localhost:8000/index.php
To use in Ubuntu: 
sudo service mysql start -> unzip pokedex_project.zip -d pokedex && cd pokedex -> sudo mysql < pokedex.sql -> sudo mysql -e "ALTER USER 'root'@'localhost' IDENTIFIED WITH mysql_native_password BY ''; FLUSH PRIVILEGES;" -> php -S localhost:8000
