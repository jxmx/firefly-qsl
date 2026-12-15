-- For Firefly QSL 3.x installations created before the station callsign
-- column was widened. Lets special-event station calls such as PI26SANTA/P
-- (more than 10 characters) be stored. Safe to run more than once.
-- Installations created from qsl.sql or upgrade_2_to_3.sql after this
-- change already have the wider column.

ALTER TABLE qsos MODIFY station CHAR(20) NOT NULL;
