ALTER TABLE qsos
    CHANGE county location VARCHAR(255),
    ADD COLUMN comment TEXT,
    DROP COLUMN logid,
    MODIFY station CHAR(20) NOT NULL;

DROP TABLE loadlog;
DROP TABLE trans;

-- QSL card designs saved by the Card Designer (designer.php): one row per
-- card type, "single" (one QSO) and "multi" (several QSOs). `template` is a
-- file in the templates/ directory; `layout` is the JSON field layout.
CREATE TABLE IF NOT EXISTS `card_layouts` (
  `context` varchar(16) NOT NULL,
  `template` varchar(255) NOT NULL,
  `layout` mediumtext NOT NULL,
  `updated` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`context`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
