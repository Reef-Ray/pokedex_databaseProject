DROP DATABASE IF EXISTS pokedex_db;
CREATE DATABASE pokedex_db DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE pokedex_db;

CREATE TABLE Types (
    type_id INT PRIMARY KEY,
    name VARCHAR(45) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE Pokemon (
    pkm_id VARCHAR(15) PRIMARY KEY,
    name VARCHAR(45) NOT NULL UNIQUE,
    hp TINYINT UNSIGNED NOT NULL,
    atk TINYINT UNSIGNED NOT NULL,
    def TINYINT UNSIGNED NOT NULL,
    spa TINYINT UNSIGNED NOT NULL,
    sdf TINYINT UNSIGNED NOT NULL,
    spd TINYINT UNSIGNED NOT NULL,
    CONSTRAINT chk_pkm_id_digits CHECK (pkm_id REGEXP '^[0-9]+$'),
    CONSTRAINT chk_hp CHECK (hp BETWEEN 1 AND 255),
    CONSTRAINT chk_atk CHECK (atk BETWEEN 1 AND 255),
    CONSTRAINT chk_def CHECK (def BETWEEN 1 AND 255),
    CONSTRAINT chk_spa CHECK (spa BETWEEN 1 AND 255),
    CONSTRAINT chk_sdf CHECK (sdf BETWEEN 1 AND 255),
    CONSTRAINT chk_spd CHECK (spd BETWEEN 1 AND 255)
) ENGINE=InnoDB;

CREATE TABLE Moves (
    move_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(45) NOT NULL UNIQUE,
    power SMALLINT UNSIGNED NULL,
    accuracy TINYINT UNSIGNED NULL,
    type_id INT NOT NULL,
    isSpecial BOOLEAN NOT NULL DEFAULT FALSE,
    CONSTRAINT chk_power CHECK (power IS NULL OR power BETWEEN 1 AND 999),
    CONSTRAINT chk_accuracy CHECK (accuracy IS NULL OR accuracy BETWEEN 1 AND 100),
    FOREIGN KEY (type_id) REFERENCES Types(type_id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE Abilities (
    ability_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(45) NOT NULL UNIQUE,
    description VARCHAR(200) NULL
) ENGINE=InnoDB;

CREATE TABLE Pkm_Types (
    pkm_id VARCHAR(15) NOT NULL,
    type_id INT NOT NULL,
    secondary BOOLEAN NOT NULL DEFAULT FALSE,
    PRIMARY KEY (pkm_id, secondary),
    FOREIGN KEY (pkm_id) REFERENCES Pokemon(pkm_id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (type_id) REFERENCES Types(type_id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE Pkm_Ability (
    pkm_id VARCHAR(15) NOT NULL,
    ability_id INT NOT NULL,
    isHidden BOOLEAN NOT NULL DEFAULT FALSE,
    PRIMARY KEY (pkm_id, ability_id),
    FOREIGN KEY (pkm_id) REFERENCES Pokemon(pkm_id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (ability_id) REFERENCES Abilities(ability_id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE Pkm_Moves (
    pkm_id VARCHAR(15) NOT NULL,
    move_id INT NOT NULL,
    PRIMARY KEY (pkm_id, move_id),
    FOREIGN KEY (pkm_id) REFERENCES Pokemon(pkm_id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (move_id) REFERENCES Moves(move_id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE Pokedex_Audit (
    audit_id INT AUTO_INCREMENT PRIMARY KEY,
    action_type VARCHAR(20) NOT NULL,
    pkm_id VARCHAR(15) NOT NULL,
    details VARCHAR(255) NOT NULL,
    logged_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

DELIMITER //

CREATE TRIGGER trg_prevent_type_delete
BEFORE DELETE ON Types
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Cannot delete official Pokemon types.';
END//

CREATE TRIGGER trg_log_pkm_insert
AFTER INSERT ON Pokemon
FOR EACH ROW
BEGIN
    INSERT INTO Pokedex_Audit (action_type, pkm_id, details)
    VALUES ('INSERT', NEW.pkm_id, CONCAT('Added ', NEW.name));
END//

CREATE TRIGGER trg_log_pkm_delete
AFTER DELETE ON Pokemon
FOR EACH ROW
BEGIN
    INSERT INTO Pokedex_Audit (action_type, pkm_id, details)
    VALUES ('DELETE', OLD.pkm_id, CONCAT('Deleted ', OLD.name, ' (cascaded links)'));
END//

DELIMITER ;

CREATE VIEW vw_pokedex_full AS
SELECT
    p.pkm_id, p.name, p.hp, p.atk, p.def, p.spa, p.sdf, p.spd,
    (p.hp + p.atk + p.def + p.spa + p.sdf + p.spd) AS bst,
    t1.name AS type1,
    COALESCE(t2.name, '? / None') AS type2
FROM Pokemon p
JOIN Pkm_Types pt1 ON p.pkm_id = pt1.pkm_id AND pt1.secondary = FALSE
JOIN Types t1 ON pt1.type_id = t1.type_id
LEFT JOIN Pkm_Types pt2 ON p.pkm_id = pt2.pkm_id AND pt2.secondary = TRUE
LEFT JOIN Types t2 ON pt2.type_id = t2.type_id;

CREATE VIEW vw_top20_bst AS
SELECT * FROM vw_pokedex_full
ORDER BY bst DESC, CAST(pkm_id AS UNSIGNED) ASC
LIMIT 20;

CREATE VIEW vw_move_coverage AS
SELECT
    m.move_id,
    m.name AS move_name,
    t.name AS move_type,
    COALESCE(CAST(m.power AS CHAR), 'Status') AS power,
    COALESCE(CAST(m.accuracy AS CHAR), 'N/A') AS accuracy,
    CASE WHEN m.isSpecial THEN 'Special' ELSE 'Physical' END AS category,
    COUNT(pm.pkm_id) AS pokemon_count
FROM Moves m
JOIN Types t ON m.type_id = t.type_id
LEFT JOIN Pkm_Moves pm ON m.move_id = pm.move_id
GROUP BY m.move_id, m.name, t.name, m.power, m.accuracy, m.isSpecial
ORDER BY pokemon_count DESC, m.power DESC;

DELIMITER //

CREATE PROCEDURE sp_add_pokemon_with_types(
    IN p_id VARCHAR(15),
    IN p_name VARCHAR(45),
    IN p_hp TINYINT UNSIGNED,
    IN p_atk TINYINT UNSIGNED,
    IN p_def TINYINT UNSIGNED,
    IN p_spa TINYINT UNSIGNED,
    IN p_sdf TINYINT UNSIGNED,
    IN p_spd TINYINT UNSIGNED,
    IN p_type1 INT,
    IN p_type2 INT
)
BEGIN
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;
        INSERT INTO Pokemon (pkm_id, name, hp, atk, def, spa, sdf, spd)
        VALUES (p_id, p_name, p_hp, p_atk, p_def, p_spa, p_sdf, p_spd);
        INSERT INTO Pkm_Types (pkm_id, type_id, secondary) VALUES (p_id, p_type1, FALSE);
        INSERT INTO Pkm_Types (pkm_id, type_id, secondary) VALUES (p_id, p_type2, TRUE);
    COMMIT;
END//

CREATE PROCEDURE sp_pokemon_by_type(IN p_type_name VARCHAR(45))
BEGIN
    SELECT * FROM vw_pokedex_full
    WHERE LOWER(type1) = LOWER(p_type_name)
       OR LOWER(type2) = LOWER(p_type_name)
    ORDER BY bst DESC;
END//

DELIMITER ;

INSERT INTO Types (type_id, name) VALUES
(0, '? / None'), (1, 'Normal'), (2, 'Grass'), (3, 'Fire'), (4, 'Water'),
(5, 'Bug'), (6, 'Ghost'), (7, 'Rock'), (8, 'Ground'), (9, 'Steel'),
(10, 'Fighting'), (11, 'Psychic'), (12, 'Flying'), (13, 'Electric'),
(14, 'Dark'), (15, 'Poison'), (16, 'Dragon'), (17, 'Fairy'),
(18, 'Ice'), (19, 'Bird'), (20, 'Stellar');

INSERT INTO Pokemon (pkm_id, name, hp, atk, def, spa, sdf, spd) VALUES
('0', 'MissingNo.', 33, 136, 1, 6, 6, 29),
('1', 'Bulbasaur', 45, 49, 49, 65, 65, 45),
('4', 'Charmander', 39, 52, 43, 60, 50, 65),
('7', 'Squirtle', 44, 48, 65, 50, 64, 43),
('025', 'Mega Pikachu', 35, 105, 90, 100, 100, 140),
('92', 'Gastly', 30, 35, 30, 100, 35, 80),
('93', 'Haunter', 45, 50, 45, 115, 55, 95),
('94', 'Gengar', 60, 65, 60, 130, 75, 110),
('094', 'Mega Gengar', 60, 65, 80, 170, 95, 130),
('235', 'Smeargle', 55, 20, 35, 20, 45, 75),
('280', 'Ralts', 28, 25, 25, 45, 35, 40),
('281', 'Kirlia', 38, 35, 35, 65, 55, 50),
('282', 'Gardevoir', 68, 65, 65, 125, 115, 80),
('0282', 'Mega Gardevoir', 68, 85, 65, 165, 135, 100),
('358', 'Chimecho', 75, 50, 80, 95, 90, 65),
('433', 'Chingling', 45, 30, 50, 65, 50, 45),
('359', 'Absol', 65, 130, 60, 75, 60, 75),
('0359', 'Mega Absol', 65, 150, 60, 115, 60, 115),
('382', 'Kyogre', 100, 100, 90, 150, 140, 90),
('0382', 'Primal Kyogre', 100, 150, 90, 180, 160, 90),
('383', 'Groudon', 100, 150, 140, 100, 90, 90),
('0383', 'Primal Groudon', 100, 180, 160, 150, 90, 90),
('487', 'Giratina', 150, 100, 120, 100, 120, 90),
('885', 'Dreepy', 28, 60, 30, 40, 30, 82),
('886', 'Drakloak', 68, 80, 50, 60, 50, 102),
('887', 'Dragapult', 88, 120, 75, 100, 75, 142),
('909', 'Fuecoco', 67, 45, 59, 63, 40, 36),
('910', 'Crocalor', 81, 55, 78, 90, 58, 49),
('911', 'Skeledirge', 104, 75, 100, 110, 75, 66),
('1024', 'Terapagos', 95, 95, 110, 105, 110, 85);

INSERT INTO Pkm_Types (pkm_id, type_id, secondary) VALUES
('0', 19, FALSE),    ('0', 1, TRUE),
('1', 2, FALSE),     ('1', 15, TRUE),
('4', 3, FALSE),     ('4', 0, TRUE),
('7', 4, FALSE),     ('7', 0, TRUE),
('025', 13, FALSE),  ('025', 0, TRUE),
('92', 6, FALSE),    ('92', 15, TRUE),
('93', 6, FALSE),    ('93', 15, TRUE),
('94', 6, FALSE),    ('94', 15, TRUE),
('094', 6, FALSE),   ('094', 15, TRUE),
('235', 1, FALSE),   ('235', 0, TRUE),
('280', 11, FALSE),  ('280', 17, TRUE),
('281', 11, FALSE),  ('281', 17, TRUE),
('282', 11, FALSE),  ('282', 17, TRUE),
('0282', 11, FALSE), ('0282', 17, TRUE),
('358', 11, FALSE),  ('358', 0, TRUE),
('433', 11, FALSE),  ('433', 0, TRUE),
('359', 14, FALSE),  ('359', 0, TRUE),
('0359', 14, FALSE), ('0359', 0, TRUE),
('382', 4, FALSE),   ('382', 0, TRUE),
('0382', 4, FALSE),  ('0382', 0, TRUE),
('383', 8, FALSE),   ('383', 0, TRUE),
('0383', 8, FALSE),  ('0383', 3, TRUE),
('487', 6, FALSE),   ('487', 16, TRUE),
('885', 16, FALSE),  ('885', 6, TRUE),
('886', 16, FALSE),  ('886', 6, TRUE),
('887', 16, FALSE),  ('887', 6, TRUE),
('909', 3, FALSE),   ('909', 0, TRUE),
('910', 3, FALSE),   ('910', 0, TRUE),
('911', 3, FALSE),   ('911', 6, TRUE),
('1024', 1, FALSE),  ('1024', 20, TRUE);

INSERT INTO Abilities (ability_id, name, description) VALUES
(1, 'Overgrow', 'Powers up Grass-type moves when HP is low.'),
(2, 'Chlorophyll', 'Boosts Speed in harsh sunlight.'),
(3, 'Torrent', 'Powers up Water-type moves when HP is low.'),
(4, 'Blaze', 'Powers up Fire-type moves when HP is low.'),
(5, 'Tough Claws', 'Powers up contact moves.'),
(6, 'Drought', 'Turns sunlight harsh on entry.'),
(7, 'Shadow Tag', 'Prevents foes from fleeing.'),
(8, 'Levitate', 'Gives immunity to Ground-type moves.'),
(9, 'Telepathy', 'Dodges ally attacks.'),
(10, 'Synchronize', 'Passes status conditions to the foe.'),
(11, 'Primordial Sea', 'Summons heavy rain that nullifies Fire moves.'),
(12, 'Desolate Land', 'Summons harsh sunlight that nullifies Water moves.'),
(13, 'Lighntning Rod', 'Absorbs Electric-type moves and raises special attack.');

INSERT INTO Pkm_Ability (pkm_id, ability_id, isHidden) VALUES
('1', 1, FALSE), ('1', 2, TRUE),
('4', 4, FALSE), ('7', 3, FALSE),
('025', 13, FALSE),
('92', 8, FALSE), ('93', 8, FALSE), ('94', 8, FALSE), ('094', 7, FALSE),
('282', 10, FALSE), ('282', 9, TRUE), ('0282', 10, FALSE),
('358', 8, FALSE), ('433', 8, FALSE),
('0359', 5, FALSE), ('0382', 11, FALSE),
('383', 6, FALSE), ('0383', 12, FALSE),
('487', 9, TRUE), ('911', 4, FALSE);

INSERT INTO Moves (move_id, name, power, accuracy, type_id, isSpecial) VALUES
(1, 'Precipice Blades', 120, 85, 8, FALSE),
(2, 'Origin Pulse', 110, 85, 4, TRUE),
(3, 'Phantom Force', 90, 100, 6, FALSE),
(4, 'Shadow Ball', 80, 100, 6, TRUE),
(5, 'Trick Room', NULL, NULL, 11, TRUE),
(6, 'Protect', NULL, NULL, 1, FALSE),
(7, 'Sketch', NULL, NULL, 1, FALSE),
(8, 'Psychic', 90, 100, 11, TRUE),
(9, 'Slash', 70, 100, 1, FALSE),
(10, 'Night Slash', 70, 100, 14, FALSE),
(11, 'Frenzy Plant', 150, 90, 2, TRUE),
(12, 'Hydro Sphere', 110, 80, 4, TRUE),
(13, 'Fire Blast', 110, 85, 3, TRUE);

INSERT INTO Pkm_Moves (pkm_id, move_id) VALUES
('0', 9), ('1', 11), ('1', 6), ('4', 13), ('7', 12),
('94', 4), ('94', 5), ('094', 4), ('094', 6),
('235', 7), ('282', 8), ('282', 4), ('0282', 8),
('358', 8), ('359', 10), ('0359', 10),
('382', 2), ('0382', 2), ('383', 1), ('0383', 1),
('487', 3), ('487', 4), ('887', 3), ('911', 4), ('911', 13);
