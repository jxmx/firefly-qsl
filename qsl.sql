-- Firefly QSL v3 database schema (new installations).
-- Existing v2 installations should run upgrade_2_to_3.sql instead;
-- both produce the same `qsos` table.

CREATE DATABASE IF NOT EXISTS `fireflyqsl` DEFAULT CHARACTER SET latin1;

USE `fireflyqsl`;

CREATE TABLE IF NOT EXISTS `qsos` (
  `qsoid` int(11) NOT NULL AUTO_INCREMENT,
  `callsign` char(20) NOT NULL,
  `band` char(20) NOT NULL,
  `freq` char(30) NOT NULL,
  `rstrcvd` char(10) DEFAULT NULL,
  `qsodate` char(14) DEFAULT NULL,
  `timeon` char(14) DEFAULT NULL,
  `operator` char(10) NOT NULL,
  `station` char(10) NOT NULL,
  `mode` char(30) DEFAULT NULL,
  `tstamp` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `location` varchar(255) DEFAULT NULL,
  `comment` text DEFAULT NULL,
  PRIMARY KEY (`qsoid`),
  KEY `callsign_idx` (`callsign`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;
