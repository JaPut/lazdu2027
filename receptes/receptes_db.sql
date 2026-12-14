CREATE DATABASE receptes_db;
USE receptes_db;

CREATE TABLE receptes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    grupa VARCHAR(100),
    receptes_nosaukums VARCHAR(255),
    sastavdalas TEXT,
    pagatavosana TEXT,
    piezimes TEXT
);
