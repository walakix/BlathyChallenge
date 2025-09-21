-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Gép: ab:3306
-- Létrehozás ideje: 2025. Sze 15. 13:51
-- Kiszolgáló verziója: 10.5.29-MariaDB-ubu2004
-- PHP verzió: 8.2.27

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Adatbázis: `db_blathy_challenge`
--

-- --------------------------------------------------------

--
-- Tábla szerkezet ehhez a táblához `adatok`
--

CREATE TABLE `adatok` (
  `id` int(11) NOT NULL,
  `datum` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `forras` int(11) NOT NULL,
  `level` int(11) NOT NULL,
  `pin` varchar(4) NOT NULL,
  `ip` varchar(50) DEFAULT NULL,
  `clientip` varchar(50) DEFAULT NULL,
  `oktazon` varchar(11) DEFAULT NULL,
  `ellenorzott` tinyint(1) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_hungarian_ci;

--
-- A tábla adatainak kiíratása `adatok`
--

INSERT INTO `adatok` (`id`, `datum`, `forras`, `level`, `pin`, `ip`, `clientip`, `oktazon`, `ellenorzott`) VALUES
(1, '2025-09-14 18:28:12', 2, 1, '2222', '2.2.2.2', NULL, NULL, NULL),
(2, '2025-09-14 18:35:18', 1, 2, '3333', NULL, NULL, NULL, NULL),
(3, '2025-09-14 20:02:56', 0, 1, '2222', NULL, NULL, NULL, NULL),
(4, '2025-09-14 21:22:59', 0, 1, '4444', NULL, NULL, NULL, NULL),
(5, '2025-09-14 21:14:10', 0, 1, '555', NULL, NULL, NULL, NULL),
(6, '2025-09-14 21:55:45', 0, 1, '6666', NULL, '172.18.0.1', NULL, NULL);

--
-- Indexek a kiírt táblákhoz
--

--
-- A tábla indexei `adatok`
--
ALTER TABLE `adatok`
  ADD PRIMARY KEY (`id`);

--
-- A kiírt táblák AUTO_INCREMENT értéke
--

--
-- AUTO_INCREMENT a táblához `adatok`
--
ALTER TABLE `adatok`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
