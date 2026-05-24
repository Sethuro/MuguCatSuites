-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Gazdă: 127.0.0.1
-- Timp de generare: mai 25, 2026 la 12:23 AM
-- Versiune server: 10.4.32-MariaDB
-- Versiune PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Bază de date: `mugucatsuites`
--

-- --------------------------------------------------------

--
-- Structură tabel pentru tabel `programari`
--

CREATE TABLE `programari` (
  `id` int(11) NOT NULL,
  `id_utilizator` int(11) NOT NULL,
  `nume_proprietar` varchar(100) NOT NULL,
  `nume_pisica` varchar(100) NOT NULL,
  `data_checkin` date NOT NULL,
  `tip_serviciu` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Eliminarea datelor din tabel `programari`
--

INSERT INTO `programari` (`id`, `id_utilizator`, `nume_proprietar`, `nume_pisica`, `data_checkin`, `tip_serviciu`) VALUES
(1, 5, 'Sebi', 'Shiro', '2026-05-13', 'Cazare Premium');

-- --------------------------------------------------------

--
-- Structură tabel pentru tabel `utilizatori`
--

CREATE TABLE `utilizatori` (
  `id` int(11) NOT NULL,
  `email` varchar(100) NOT NULL,
  `parola` varchar(255) NOT NULL,
  `token_validare` varchar(100) NOT NULL,
  `cont_activat` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Eliminarea datelor din tabel `utilizatori`
--

INSERT INTO `utilizatori` (`id`, `email`, `parola`, `token_validare`, `cont_activat`) VALUES
(1, 'seby_tes@yahoo.ro', '$2y$10$KUBcNn4bNSXxvUPLw17y/.zwrH70HZwnI3Z0TaSZbPI7UgOzYLy5S', '3b3e253ea15194cc0a78af52ad1885f4', 0),
(2, 'sethuro.tes@gmail.com', '$2y$10$FQK4Qe8ae9VpWagIvUr6Z.j2hzBe4/kd/m.N39eCVxgPYvkftEsCm', 'aab72b8790d86830e82957995dff1677', 0),
(3, 'test@gmail.com', '$2y$10$YM6G8H0BiSQvOVgRTMmMv.fNr0D9dBnilB6.9qMeTSgj03QutsuF6', '', 1),
(4, 'test1@gmail.com', '$2y$10$ATCKdKXmEhSBklU2dFextetYV/ewjwI67tNKk6.Sv6EVW/89ND0iW', '', 1),
(5, 'test2@gmail.com', '$2y$10$QKN.6l27Mqd6Zp.TZlSTkOtsrPJnDNqDTFVcmjtmU4vnV3VEreKp6', '', 1);

--
-- Indexuri pentru tabele eliminate
--

--
-- Indexuri pentru tabele `programari`
--
ALTER TABLE `programari`
  ADD PRIMARY KEY (`id`);

--
-- Indexuri pentru tabele `utilizatori`
--
ALTER TABLE `utilizatori`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT pentru tabele eliminate
--

--
-- AUTO_INCREMENT pentru tabele `programari`
--
ALTER TABLE `programari`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT pentru tabele `utilizatori`
--
ALTER TABLE `utilizatori`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
