-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Nov 30, 2026 at 11:15 PM
-- Server version: 8.4.3
-- PHP Version: 8.3.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `tinklu_it`
--

-- --------------------------------------------------------

--
-- Table structure for table `naudotojas`
--

CREATE TABLE `naudotojas` (
  `vardas` varchar(100) NOT NULL,
  `pavarde` varchar(100) NOT NULL,
  `el_pastas` varchar(255) NOT NULL,
  `slaptazodzio_maisa` varchar(255) NOT NULL,
  `registracijos_data` date NOT NULL,
  `role` char(16) NOT NULL,
  `id_Naudotojas` int NOT NULL
) ;

--
-- Dumping data for table `naudotojas`
--

INSERT INTO `naudotojas` (`vardas`, `pavarde`, `el_pastas`, `slaptazodzio_maisa`, `registracijos_data`, `role`, `id_Naudotojas`) VALUES
('Aistė', 'Kazlauskaitė', 'admin@pristatymas.test', '$2y$10$70PWV/PZy4LWatcRRzUuouJ2uYhHfX/yUTb9u3EPKSPeyRzUYtajy', '2026-11-01', 'Administratorius', 2),
('Tomas', 'Petrauskas', 'vadovas@pristatymas.test', '$2y$10$70PWV/PZy4LWatcRRzUuouJ2uYhHfX/yUTb9u3EPKSPeyRzUYtajy', '2026-11-01', 'Vadovas', 3),
('Rasa', 'Jankauskienė', 'vadove@pristatymas.test', '$2y$10$70PWV/PZy4LWatcRRzUuouJ2uYhHfX/yUTb9u3EPKSPeyRzUYtajy', '2026-11-01', 'Vadovas', 4),
('Mantas', 'Kazlauskas', 'studentas@pristatymas.test', '$2y$10$70PWV/PZy4LWatcRRzUuouJ2uYhHfX/yUTb9u3EPKSPeyRzUYtajy', '2026-11-01', 'Studentas', 5),
('Ieva', 'Petrauskaitė', 'studente@pristatymas.test', '$2y$10$70PWV/PZy4LWatcRRzUuouJ2uYhHfX/yUTb9u3EPKSPeyRzUYtajy', '2026-11-01', 'Studentas', 6),
('Lukas', 'Jankauskas', 'studentas2@pristatymas.test', '$2y$10$70PWV/PZy4LWatcRRzUuouJ2uYhHfX/yUTb9u3EPKSPeyRzUYtajy', '2026-11-01', 'Studentas', 7),
('Gabija', 'Vaitkutė', 'studente2@pristatymas.test', '$2y$10$70PWV/PZy4LWatcRRzUuouJ2uYhHfX/yUTb9u3EPKSPeyRzUYtajy', '2026-11-01', 'Studentas', 8),
('Domantas', 'Žukauskas', 'studentas3@pristatymas.test', '$2y$10$70PWV/PZy4LWatcRRzUuouJ2uYhHfX/yUTb9u3EPKSPeyRzUYtajy', '2026-11-01', 'Studentas', 9);

-- --------------------------------------------------------

--
-- Table structure for table `rezervacija`
--

CREATE TABLE `rezervacija` (
  `rezervacijos_data` date NOT NULL,
  `statusas` char(12) NOT NULL,
  `id_Rezervacija` int NOT NULL,
  `fk_Temaid_Tema` int NOT NULL,
  `fk_Naudotojasid_Naudotojas` int NOT NULL
) ;

--
-- Dumping data for table `rezervacija`
--

INSERT INTO `rezervacija` (`rezervacijos_data`, `statusas`, `id_Rezervacija`, `fk_Temaid_Tema`, `fk_Naudotojasid_Naudotojas`) VALUES
('2026-11-10', 'Uzrezervuota', 1, 1, 5),
('2026-11-09', 'Patvirtinta', 2, 2, 6),
('2026-11-09', 'Patvirtinta', 3, 3, 7),
('2026-11-08', 'Atsaukta', 4, 4, 8);

-- --------------------------------------------------------

--
-- Table structure for table `tema`
--

CREATE TABLE `tema` (
  `pavadinimas` varchar(255) NOT NULL,
  `aprasymas` varchar(255) DEFAULT NULL,
  `maksStudentu` int NOT NULL,
  `statusas` char(11) NOT NULL,
  `id_Tema` int NOT NULL,
  `fk_vadovo_id` int DEFAULT NULL,
  `fk_siulytojo_id` int DEFAULT NULL,
  `archived_at` datetime DEFAULT NULL
) ;

--
-- Dumping data for table `tema`
--

INSERT INTO `tema` (`pavadinimas`, `aprasymas`, `maksStudentu`, `statusas`, `id_Tema`, `fk_vadovo_id`, `fk_siulytojo_id`, `archived_at`) VALUES
('Studijų užduočių planavimo sistema', 'Sistema, leidžianti studentams planuoti užduotis, nustatyti terminus ir žymėti atliktus darbus.', 2, 'Patvirtinta', 1, 3, 3, NULL),
('Sporto klubo lankytojų registravimo sistema', 'Lankytojų registracija, treniruočių tvarkaraščio peržiūra ir vietų treniruotėse rezervavimas.', 1, 'Patvirtinta', 2, 3, 3, NULL),
('Studentų bendrabučio gedimų registravimo sistema', 'Gyventojai registruoja gedimus, o atsakingi darbuotojai peržiūri pranešimus ir atnaujina jų būsenas.', 2, 'Patvirtinta', 3, 4, 4, NULL),
('Gyvūnų prieglaudos informacinė sistema', 'Prieglaudos gyvūnų sąrašas, jų aprašymai ir norinčiųjų priglausti gyvūną užklausų valdymas.', 3, 'Patvirtinta', 4, 4, 4, NULL),
('Studentų dalijimosi mokymosi medžiaga sistema', 'Studentai skelbia mokymosi medžiagą ir suskirsto ją pagal studijų dalykus.', 2, 'Pasiulyta', 5, 3, 8, NULL),
('Universiteto savanoriškų veiklų sistema', 'Savanoriškų veiklų skelbimas ir studentų registracija į pasirinktas veiklas.', 2, 'Pasiulyta', 6, 4, 9, NULL),
('Asmeninių knygų kolekcijos apskaitos sistema', 'Knygų kolekcijos registravimas, skaitymo būsenų ir paskolintų knygų apskaita.', 1, 'Patvirtinta', 7, 3, 3, NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `naudotojas`
--
ALTER TABLE `naudotojas`
  ADD PRIMARY KEY (`id_Naudotojas`);

--
-- Indexes for table `rezervacija`
--
ALTER TABLE `rezervacija`
  ADD PRIMARY KEY (`id_Rezervacija`),
  ADD KEY `Turi` (`fk_Temaid_Tema`),
  ADD KEY `Atlieka` (`fk_Naudotojasid_Naudotojas`);

--
-- Indexes for table `tema`
--
ALTER TABLE `tema`
  ADD PRIMARY KEY (`id_Tema`),
  ADD UNIQUE KEY `uq_tema_pavadinimas` (`pavadinimas`),
  ADD KEY `Siūlo` (`fk_vadovo_id`),
  ADD KEY `Vadovauja` (`fk_siulytojo_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `naudotojas`
--
ALTER TABLE `naudotojas`
  MODIFY `id_Naudotojas` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `rezervacija`
--
ALTER TABLE `rezervacija`
  MODIFY `id_Rezervacija` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `tema`
--
ALTER TABLE `tema`
  MODIFY `id_Tema` int NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `rezervacija`
--
ALTER TABLE `rezervacija`
  ADD CONSTRAINT `Atlieka` FOREIGN KEY (`fk_Naudotojasid_Naudotojas`) REFERENCES `naudotojas` (`id_Naudotojas`),
  ADD CONSTRAINT `Turi` FOREIGN KEY (`fk_Temaid_Tema`) REFERENCES `tema` (`id_Tema`);

--
-- Constraints for table `tema`
--
ALTER TABLE `tema`
  ADD CONSTRAINT `Siūlo` FOREIGN KEY (`fk_vadovo_id`) REFERENCES `naudotojas` (`id_Naudotojas`),
  ADD CONSTRAINT `Vadovauja` FOREIGN KEY (`fk_siulytojo_id`) REFERENCES `naudotojas` (`id_Naudotojas`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
