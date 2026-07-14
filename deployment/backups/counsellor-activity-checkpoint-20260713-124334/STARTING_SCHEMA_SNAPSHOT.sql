-- Schema snapshot extracted from Database_BK/irmein_web_14-6-2026.sql (production dump, MySQL 5.7.23)
-- Captured: Mon Jul 13 12:43:43 IST 2026
-- NOTE: live/local schema may differ; capture authoritative schema in phpMyAdmin before migration.

CREATE TABLE `admin` (
  `id` int(11) NOT NULL,
  `type` varchar(25) DEFAULT NULL,
  `username` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `status` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1;


16:CREATE TABLE IF NOT EXISTS counsellors (
42:CREATE TABLE IF NOT EXISTS lead_assignments (
62:CREATE TABLE IF NOT EXISTS lead_activities (
82:CREATE TABLE IF NOT EXISTS counsellor_sessions (
121:SHOW CREATE TABLE counsellors;
122:SHOW CREATE TABLE lead_assignments;
123:SHOW CREATE TABLE lead_activities;
