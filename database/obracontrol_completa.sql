-- MySQL dump 10.13  Distrib 8.0.46, for Win64 (x86_64)
--
-- Host: 127.0.0.1    Database: obracontrol
-- ------------------------------------------------------
-- Server version	8.0.46

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Current Database: `obracontrol`
--

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `obracontrol` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci */ /*!80016 DEFAULT ENCRYPTION='N' */;

USE `obracontrol`;

--
-- Table structure for table `password_reset_tokens`
--

DROP TABLE IF EXISTS `password_reset_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `password_reset_tokens` (
  `email` varchar(100) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `password_reset_tokens`
--

/*!40000 ALTER TABLE `password_reset_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `password_reset_tokens` ENABLE KEYS */;

--
-- Table structure for table `personal_access_tokens`
--

DROP TABLE IF EXISTS `personal_access_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `personal_access_tokens` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tokenable_type` varchar(255) NOT NULL,
  `tokenable_id` bigint unsigned NOT NULL,
  `name` text NOT NULL,
  `token` varchar(64) NOT NULL,
  `abilities` text,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `personal_access_tokens_token_unique` (`token`),
  KEY `personal_access_tokens_tokenable_type_tokenable_id_index` (`tokenable_type`,`tokenable_id`),
  KEY `personal_access_tokens_expires_at_index` (`expires_at`)
) ENGINE=InnoDB AUTO_INCREMENT=47 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `personal_access_tokens`
--

/*!40000 ALTER TABLE `personal_access_tokens` DISABLE KEYS */;
INSERT INTO `personal_access_tokens` VALUES (40,'App\\Models\\Usuario',10,'prueba','c197fc339b7c6865eab7c96b03faef2d8631c0c55b93573624521f80bb1ca9cc','[\"*\"]',NULL,NULL,'2026-11-29 20:25:21','2026-11-29 20:25:21'),(41,'App\\Models\\Usuario',10,'prueba','719d2863cbf5965a280420ab7d6aeb166e83a920bbd9c4b5aebe053a1ce87546','[\"*\"]','2026-11-29 20:32:54',NULL,'2026-11-29 20:32:53','2026-11-29 20:32:54'),(43,'App\\Models\\Usuario',10,'app-movil','35f62193c0020d196764b72aa45b8ad2c668b0f99218b429f742c62cd9223844','[\"*\"]','2026-11-29 21:21:16',NULL,'2026-11-29 20:48:49','2026-11-29 21:21:16'),(44,'App\\Models\\Usuario',10,'prueba','8ca507d2697bad715d17b5c05271afd5de1d53cea825e9d5a0606ffcad55343e','[\"*\"]',NULL,NULL,'2026-11-29 20:54:50','2026-11-29 20:54:50'),(45,'App\\Models\\Usuario',10,'prueba','984a5803ffe65ce86d2568de5ddbd70635b41e39e60154db2bf177eb9964eb8a','[\"*\"]',NULL,NULL,'2026-11-29 21:06:59','2026-11-29 21:06:59');
/*!40000 ALTER TABLE `personal_access_tokens` ENABLE KEYS */;

--
-- Table structure for table `t_actividad`
--

DROP TABLE IF EXISTS `t_actividad`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `t_actividad` (
  `id_actividad` int NOT NULL AUTO_INCREMENT,
  `id_cronograma` int NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `descripcion` varchar(300) DEFAULT NULL,
  `fecha_inicio` date NOT NULL,
  `fecha_fin` date NOT NULL,
  `estado` varchar(12) NOT NULL DEFAULT 'PENDIENTE',
  PRIMARY KEY (`id_actividad`),
  KEY `ix_actividad_estado` (`id_cronograma`,`estado`),
  CONSTRAINT `fk_actividad_cronograma` FOREIGN KEY (`id_cronograma`) REFERENCES `t_cronograma` (`id_cronograma`) ON DELETE CASCADE,
  CONSTRAINT `chk_actividad_estado` CHECK ((`estado` in (_utf8mb4'PENDIENTE',_utf8mb4'EN_CURSO',_utf8mb4'COMPLETADA'))),
  CONSTRAINT `chk_actividad_fechas` CHECK ((`fecha_fin` >= `fecha_inicio`)),
  CONSTRAINT `chk_actividad_nombre` CHECK ((trim(`nombre`) <> _utf8mb4''))
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `t_actividad`
--

/*!40000 ALTER TABLE `t_actividad` DISABLE KEYS */;
INSERT INTO `t_actividad` VALUES (1,1,'Retiro de enchape antiguo','Demolición de piso y muros, retiro de escombros.','2026-11-18','2026-11-21','COMPLETADA'),(2,1,'Instalación de enchape','Piso y muros en porcelanato 60x60.','2026-11-22','2026-12-04','EN_CURSO'),(3,1,'Aparatos sanitarios y mueble','Sanitario, lavamanos y mueble flotante.','2026-12-05','2026-12-12','PENDIENTE'),(4,1,'Acabados y entrega','Boquilla, silicona, limpieza final y entrega.','2026-12-13','2026-12-17','PENDIENTE'),(5,2,'Armado del muro en drywall',NULL,'2026-11-28','2026-12-02','PENDIENTE'),(6,2,'Estuco y pintura',NULL,'2026-12-03','2026-12-09','PENDIENTE'),(7,3,'Impermeabilización',NULL,'2026-11-28','2026-11-30','COMPLETADA'),(8,3,'Instalación del enchape',NULL,'2026-12-01','2026-12-04','COMPLETADA');
/*!40000 ALTER TABLE `t_actividad` ENABLE KEYS */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `trg_actividad_bi` BEFORE INSERT ON `t_actividad` FOR EACH ROW BEGIN
    DECLARE v_msg VARCHAR(128);
    DECLARE v_estado_cron VARCHAR(12);
    SET v_estado_cron = (SELECT estado FROM t_cronograma WHERE id_cronograma = NEW.id_cronograma);
    IF v_estado_cron <> 'BORRADOR' THEN
        SET v_msg = CONCAT('El cronograma está ', v_estado_cron,
                           ': para cambiar la planeación cree una nueva versión');
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_msg;
    END IF;
    CALL sp_validar_fechas_actividad(NEW.id_cronograma, NEW.fecha_inicio, NEW.fecha_fin);
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `trg_actividad_bu` BEFORE UPDATE ON `t_actividad` FOR EACH ROW BEGIN
    DECLARE v_msg VARCHAR(128);
    DECLARE v_estado_cron VARCHAR(12);
    SET v_estado_cron = (SELECT estado FROM t_cronograma WHERE id_cronograma = OLD.id_cronograma);

    IF v_estado_cron <> 'BORRADOR' AND (
           NOT (NEW.nombre <=> OLD.nombre)
        OR NOT (NEW.descripcion <=> OLD.descripcion)
        OR NEW.fecha_inicio  <> OLD.fecha_inicio
        OR NEW.fecha_fin     <> OLD.fecha_fin
        OR NEW.id_cronograma <> OLD.id_cronograma) THEN
        SET v_msg = CONCAT('El cronograma está ', v_estado_cron,
                           ': para cambiar la planeación cree una nueva versión');
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_msg;
    END IF;

    IF NEW.fecha_inicio <> OLD.fecha_inicio OR NEW.fecha_fin <> OLD.fecha_fin THEN
        CALL sp_validar_fechas_actividad(NEW.id_cronograma, NEW.fecha_inicio, NEW.fecha_fin);
    END IF;

    IF NEW.estado <> OLD.estado THEN
        IF NOT (   (OLD.estado = 'PENDIENTE' AND NEW.estado IN ('EN_CURSO', 'COMPLETADA'))
                OR (OLD.estado = 'EN_CURSO'  AND NEW.estado = 'COMPLETADA')) THEN
            SET v_msg = CONCAT('Transición no permitida en t_actividad: ', OLD.estado, ' -> ', NEW.estado);
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_msg;
        END IF;
        IF NEW.estado = 'COMPLETADA' AND NOT EXISTS (
            SELECT 1 FROM t_avance_obra a
              JOIN t_evidencia e ON e.id_avance = a.id_avance
             WHERE a.id_actividad = NEW.id_actividad) THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'La actividad no puede completarse sin al menos un avance con evidencia';
        END IF;
    END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `trg_actividad_bd` BEFORE DELETE ON `t_actividad` FOR EACH ROW BEGIN
    IF (SELECT estado FROM t_cronograma WHERE id_cronograma = OLD.id_cronograma) <> 'BORRADOR' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Solo se eliminan actividades de un cronograma en BORRADOR';
    END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Table structure for table `t_actividad_trabajador`
--

DROP TABLE IF EXISTS `t_actividad_trabajador`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `t_actividad_trabajador` (
  `id_actividad_trabajador` int NOT NULL AUTO_INCREMENT,
  `id_actividad` int NOT NULL,
  `id_trabajador` int NOT NULL,
  `rol_en_actividad` varchar(12) NOT NULL DEFAULT 'APOYO',
  `fecha_asignacion` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `flag_responsable` tinyint GENERATED ALWAYS AS ((case when (`rol_en_actividad` = _utf8mb4'RESPONSABLE') then 1 end)) STORED,
  PRIMARY KEY (`id_actividad_trabajador`),
  UNIQUE KEY `uq_actividad_trabajador` (`id_actividad`,`id_trabajador`),
  UNIQUE KEY `uq_actividad_responsable` (`id_actividad`,`flag_responsable`),
  KEY `fk_actividad_trabajador_trabajador` (`id_trabajador`),
  CONSTRAINT `fk_actividad_trabajador_actividad` FOREIGN KEY (`id_actividad`) REFERENCES `t_actividad` (`id_actividad`) ON DELETE CASCADE,
  CONSTRAINT `fk_actividad_trabajador_trabajador` FOREIGN KEY (`id_trabajador`) REFERENCES `t_trabajador` (`id_trabajador`),
  CONSTRAINT `chk_actividad_trabajador_rol` CHECK ((`rol_en_actividad` in (_utf8mb4'RESPONSABLE',_utf8mb4'APOYO')))
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `t_actividad_trabajador`
--

/*!40000 ALTER TABLE `t_actividad_trabajador` DISABLE KEYS */;
INSERT INTO `t_actividad_trabajador` (`id_actividad_trabajador`, `id_actividad`, `id_trabajador`, `rol_en_actividad`, `fecha_asignacion`) VALUES (1,1,2,'RESPONSABLE','2026-11-28 01:13:30'),(2,1,1,'APOYO','2026-11-28 01:13:30'),(3,2,2,'RESPONSABLE','2026-11-28 01:13:30'),(4,2,1,'APOYO','2026-11-28 01:13:30'),(5,3,2,'RESPONSABLE','2026-11-28 01:13:30'),(6,3,1,'APOYO','2026-11-28 01:13:30'),(7,4,2,'RESPONSABLE','2026-11-28 01:13:30'),(8,4,1,'APOYO','2026-11-28 01:13:30'),(9,5,21,'RESPONSABLE','2026-11-28 16:27:33'),(10,6,21,'RESPONSABLE','2026-11-28 16:27:33'),(11,7,2,'RESPONSABLE','2026-11-28 16:27:33'),(12,8,3,'RESPONSABLE','2026-11-28 16:27:33');
/*!40000 ALTER TABLE `t_actividad_trabajador` ENABLE KEYS */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `trg_actividad_trabajador_bi` BEFORE INSERT ON `t_actividad_trabajador` FOR EACH ROW BEGIN
    CALL sp_validar_trabajador_actividad(NEW.id_actividad, NEW.id_trabajador);
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `trg_actividad_trabajador_bu` BEFORE UPDATE ON `t_actividad_trabajador` FOR EACH ROW BEGIN
    IF NEW.id_trabajador <> OLD.id_trabajador OR NEW.id_actividad <> OLD.id_actividad THEN
        CALL sp_validar_trabajador_actividad(NEW.id_actividad, NEW.id_trabajador);
    END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Table structure for table `t_adjunto_novedad`
--

DROP TABLE IF EXISTS `t_adjunto_novedad`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `t_adjunto_novedad` (
  `id_adjunto` int NOT NULL AUTO_INCREMENT,
  `id_novedad` int NOT NULL,
  `tipo_archivo` varchar(20) NOT NULL,
  `url_archivo` varchar(255) NOT NULL,
  `tamano_mb` decimal(6,2) NOT NULL,
  `fecha_carga` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_adjunto`),
  KEY `fk_adjunto_novedad_novedad` (`id_novedad`),
  KEY `fk_adjunto_novedad_tipo` (`tipo_archivo`),
  CONSTRAINT `fk_adjunto_novedad_novedad` FOREIGN KEY (`id_novedad`) REFERENCES `t_novedad` (`id_novedad`) ON DELETE CASCADE,
  CONSTRAINT `fk_adjunto_novedad_tipo` FOREIGN KEY (`tipo_archivo`) REFERENCES `t_tipo_evidencia` (`codigo`) ON UPDATE CASCADE,
  CONSTRAINT `chk_adjunto_novedad_tamano` CHECK ((`tamano_mb` > 0)),
  CONSTRAINT `chk_adjunto_novedad_url` CHECK ((trim(`url_archivo`) <> _utf8mb4''))
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `t_adjunto_novedad`
--

/*!40000 ALTER TABLE `t_adjunto_novedad` DISABLE KEYS */;
INSERT INTO `t_adjunto_novedad` VALUES (1,1,'FOTO','adjuntos/novedades/0qmq27xZMYL5WJNwtRt4FxoG3Guno3EQxe1uRa1A.png',0.03,'2026-11-28 01:13:30');
/*!40000 ALTER TABLE `t_adjunto_novedad` ENABLE KEYS */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `trg_adjunto_novedad_bi` BEFORE INSERT ON `t_adjunto_novedad` FOR EACH ROW BEGIN CALL sp_validar_tamano(NEW.tipo_archivo, NEW.tamano_mb); END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `trg_adjunto_novedad_bu` BEFORE UPDATE ON `t_adjunto_novedad` FOR EACH ROW BEGIN CALL sp_validar_tamano(NEW.tipo_archivo, NEW.tamano_mb); END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Table structure for table `t_adjunto_solicitud`
--

DROP TABLE IF EXISTS `t_adjunto_solicitud`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `t_adjunto_solicitud` (
  `id_adjunto` int NOT NULL AUTO_INCREMENT,
  `id_solicitud` int NOT NULL,
  `tipo_archivo` varchar(20) NOT NULL,
  `url_archivo` varchar(255) NOT NULL,
  `tamano_mb` decimal(6,2) NOT NULL,
  `fecha_carga` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_adjunto`),
  KEY `fk_adjunto_solicitud_solicitud` (`id_solicitud`),
  KEY `fk_adjunto_solicitud_tipo` (`tipo_archivo`),
  CONSTRAINT `fk_adjunto_solicitud_solicitud` FOREIGN KEY (`id_solicitud`) REFERENCES `t_solicitud` (`id_solicitud`) ON DELETE CASCADE,
  CONSTRAINT `fk_adjunto_solicitud_tipo` FOREIGN KEY (`tipo_archivo`) REFERENCES `t_tipo_evidencia` (`codigo`) ON UPDATE CASCADE,
  CONSTRAINT `chk_adjunto_solicitud_tamano` CHECK ((`tamano_mb` > 0)),
  CONSTRAINT `chk_adjunto_solicitud_url` CHECK ((trim(`url_archivo`) <> _utf8mb4''))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `t_adjunto_solicitud`
--

/*!40000 ALTER TABLE `t_adjunto_solicitud` DISABLE KEYS */;
/*!40000 ALTER TABLE `t_adjunto_solicitud` ENABLE KEYS */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `trg_adjunto_solicitud_bi` BEFORE INSERT ON `t_adjunto_solicitud` FOR EACH ROW BEGIN CALL sp_validar_tamano(NEW.tipo_archivo, NEW.tamano_mb); END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `trg_adjunto_solicitud_bu` BEFORE UPDATE ON `t_adjunto_solicitud` FOR EACH ROW BEGIN CALL sp_validar_tamano(NEW.tipo_archivo, NEW.tamano_mb); END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Table structure for table `t_avance_obra`
--

DROP TABLE IF EXISTS `t_avance_obra`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `t_avance_obra` (
  `id_avance` int NOT NULL AUTO_INCREMENT,
  `id_obra` int NOT NULL,
  `id_actividad` int NOT NULL,
  `numero_avance` int NOT NULL DEFAULT '1',
  `titulo` varchar(100) NOT NULL,
  `descripcion` varchar(500) DEFAULT NULL,
  `fecha_avance` date NOT NULL DEFAULT (curdate()),
  `porcentaje_registrado` decimal(5,2) DEFAULT NULL,
  `notificado` tinyint(1) NOT NULL DEFAULT '0',
  `fecha_notificacion` datetime DEFAULT NULL,
  PRIMARY KEY (`id_avance`),
  UNIQUE KEY `uq_avance_obra_numero` (`id_actividad`,`numero_avance`),
  KEY `ix_avance_obra_fecha` (`id_obra`,`fecha_avance`),
  KEY `ix_avance_notificado` (`notificado`),
  CONSTRAINT `fk_avance_obra_actividad` FOREIGN KEY (`id_actividad`) REFERENCES `t_actividad` (`id_actividad`),
  CONSTRAINT `fk_avance_obra_obra` FOREIGN KEY (`id_obra`) REFERENCES `t_obra` (`id_obra`),
  CONSTRAINT `chk_avance_obra_notificacion` CHECK ((`notificado` = (`fecha_notificacion` is not null))),
  CONSTRAINT `chk_avance_obra_numero` CHECK ((`numero_avance` >= 1)),
  CONSTRAINT `chk_avance_obra_porcentaje` CHECK (((`porcentaje_registrado` is null) or (`porcentaje_registrado` between 0 and 100))),
  CONSTRAINT `chk_avance_obra_titulo` CHECK ((trim(`titulo`) <> _utf8mb4''))
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `t_avance_obra`
--

/*!40000 ALTER TABLE `t_avance_obra` DISABLE KEYS */;
INSERT INTO `t_avance_obra` VALUES (1,1,1,1,'Demolición completa','Se retiró todo el enchape y se sacaron 3 viajes de escombro.','2026-11-28',13.33,1,'2026-11-28 01:13:30'),(2,1,2,1,'Piso instalado','Piso terminado; mañana se empieza con los muros.','2026-11-28',13.33,1,'2026-11-28 01:13:30'),(3,1,2,2,'Muro norte enchapado','Avance del día: muro norte completo.','2026-11-28',13.33,1,'2026-11-29 12:10:53'),(5,4,7,1,'Impermeabilización terminada','Trabajo completo y revisado.','2026-11-28',0.00,1,'2026-11-29 12:10:53'),(6,4,8,1,'Instalación del enchape terminada','Trabajo completo y revisado.','2026-11-28',0.00,1,'2026-11-29 12:10:53');
/*!40000 ALTER TABLE `t_avance_obra` ENABLE KEYS */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `trg_avance_obra_bi` BEFORE INSERT ON `t_avance_obra` FOR EACH ROW BEGIN
    DECLARE v_estado_act  VARCHAR(12);
    DECLARE v_estado_cron VARCHAR(12);
    DECLARE v_estado_obra VARCHAR(20);
    DECLARE v_obra        INT;
    DECLARE v_msg         VARCHAR(128);

    SELECT a.estado, cr.estado, o.estado, o.id_obra
      INTO v_estado_act, v_estado_cron, v_estado_obra, v_obra
      FROM t_actividad a
      JOIN t_cronograma cr ON cr.id_cronograma = a.id_cronograma
      JOIN t_obra o        ON o.id_obra = cr.id_obra
     WHERE a.id_actividad = NEW.id_actividad;

    IF NEW.id_obra IS NULL OR NEW.id_obra = 0 THEN
        SET NEW.id_obra = v_obra;
    ELSEIF NEW.id_obra <> v_obra THEN
        SET v_msg = CONCAT('id_obra (', NEW.id_obra, ') no coincide con la obra de la actividad (',
                           v_obra, ')');
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_msg;
    END IF;

    IF v_estado_cron <> 'PUBLICADO' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Solo se registran avances en actividades de un cronograma PUBLICADO';
    END IF;
    IF v_estado_obra <> 'EN_EJECUCION' THEN
        SET v_msg = CONCAT('La obra está ', v_estado_obra, ': no admite avances');
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_msg;
    END IF;
    IF v_estado_act = 'COMPLETADA' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La actividad está COMPLETADA y no admite más avances';
    END IF;

    SET NEW.numero_avance = (SELECT COALESCE(MAX(numero_avance), 0) + 1
                               FROM t_avance_obra WHERE id_actividad = NEW.id_actividad);
    SET NEW.notificado = FALSE;
    SET NEW.fecha_notificacion = NULL;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `trg_avance_obra_ai` AFTER INSERT ON `t_avance_obra` FOR EACH ROW BEGIN
    UPDATE t_actividad SET estado = 'EN_CURSO'
     WHERE id_actividad = NEW.id_actividad AND estado = 'PENDIENTE';
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `trg_avance_obra_bu` BEFORE UPDATE ON `t_avance_obra` FOR EACH ROW BEGIN
    IF (NEW.id_obra <> OLD.id_obra OR NEW.id_actividad <> OLD.id_actividad)
       AND NEW.id_obra <> (SELECT cr.id_obra FROM t_actividad a
                             JOIN t_cronograma cr ON cr.id_cronograma = a.id_cronograma
                            WHERE a.id_actividad = NEW.id_actividad) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'id_obra no coincide con la obra de la actividad';
    END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Table structure for table `t_bitacora_proceso`
--

DROP TABLE IF EXISTS `t_bitacora_proceso`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `t_bitacora_proceso` (
  `id_bitacora` bigint NOT NULL AUTO_INCREMENT,
  `proceso` varchar(60) NOT NULL,
  `fecha_inicio` datetime NOT NULL,
  `fecha_fin` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `filas_afectadas` int NOT NULL DEFAULT '0',
  `resultado` varchar(10) NOT NULL,
  `mensaje` varchar(500) DEFAULT NULL,
  PRIMARY KEY (`id_bitacora`),
  KEY `ix_bitacora_proceso_fecha` (`proceso`,`fecha_inicio`),
  CONSTRAINT `chk_bitacora_fechas` CHECK ((`fecha_fin` >= `fecha_inicio`)),
  CONSTRAINT `chk_bitacora_filas` CHECK ((`filas_afectadas` >= 0)),
  CONSTRAINT `chk_bitacora_resultado` CHECK ((`resultado` in (_utf8mb4'OK',_utf8mb4'ERROR')))
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `t_bitacora_proceso`
--

/*!40000 ALTER TABLE `t_bitacora_proceso` DISABLE KEYS */;
INSERT INTO `t_bitacora_proceso` VALUES (1,'ACTUALIZAR_AVANCE','2026-11-28 01:13:30','2026-11-28 01:13:30',1,'OK','1 obra(s) con porcentaje cambiado'),(2,'PUBLICAR_AVANCES','2026-11-28 01:13:30','2026-11-28 01:13:30',2,'OK','2 avance(s) publicado(s)'),(3,'LIMPIAR_BITACORA','2026-11-29 12:10:53','2026-11-29 12:10:53',0,'OK','0 registro(s) de más de 90 días borrado(s)'),(4,'ACTUALIZAR_AVANCE','2026-11-29 12:10:53','2026-11-29 12:10:53',0,'OK','0 obra(s) con porcentaje cambiado'),(5,'EXPIRAR_SOLICITUDES','2026-11-29 12:10:53','2026-11-29 12:10:53',0,'OK','0 solicitud(es) expirada(s)'),(6,'PUBLICAR_AVANCES','2026-11-29 12:10:53','2026-11-29 12:10:53',3,'OK','3 avance(s) publicado(s)');
/*!40000 ALTER TABLE `t_bitacora_proceso` ENABLE KEYS */;

--
-- Table structure for table `t_cliente`
--

DROP TABLE IF EXISTS `t_cliente`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `t_cliente` (
  `id_cliente` int NOT NULL AUTO_INCREMENT,
  `id_usuario` int NOT NULL,
  `tipo_persona` varchar(10) NOT NULL,
  `nombre_razon_social` varchar(100) NOT NULL,
  `documento` varchar(20) NOT NULL,
  `telefono` varchar(15) NOT NULL,
  PRIMARY KEY (`id_cliente`),
  UNIQUE KEY `uq_cliente_documento` (`documento`),
  UNIQUE KEY `uq_cliente_usuario` (`id_usuario`),
  CONSTRAINT `fk_cliente_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `t_usuario` (`id_usuario`),
  CONSTRAINT `chk_cliente_documento_formato` CHECK (regexp_like(`documento`,_utf8mb4'^[0-9]{5,12}(-[0-9])?$')),
  CONSTRAINT `chk_cliente_juridica_nit` CHECK (((`tipo_persona` <> _utf8mb4'JURIDICA') or regexp_like(`documento`,_utf8mb4'-[0-9]$'))),
  CONSTRAINT `chk_cliente_nombre` CHECK ((trim(`nombre_razon_social`) <> _utf8mb4'')),
  CONSTRAINT `chk_cliente_telefono_formato` CHECK (regexp_like(`telefono`,_utf8mb4'^([+]57)?[0-9]{7,10}$')),
  CONSTRAINT `chk_cliente_tipo_persona` CHECK ((`tipo_persona` in (_utf8mb4'NATURAL',_utf8mb4'JURIDICA')))
) ENGINE=InnoDB AUTO_INCREMENT=52 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `t_cliente`
--

/*!40000 ALTER TABLE `t_cliente` DISABLE KEYS */;
INSERT INTO `t_cliente` VALUES (1,1,'NATURAL','Yimi Soro','22222222','3121323125'),(2,10,'NATURAL','Camila Martínez','1020304050','+573001234567'),(47,125,'NATURAL','Cuenta de correo 1','100000001','3000000001'),(48,126,'NATURAL','Cuenta de correo 2','100000002','3000000002'),(49,127,'NATURAL','Julián Herrera','1012345601','3104567801'),(50,128,'NATURAL','Mariana López','1012345602','3114567802'),(51,129,'NATURAL','Andrés Castro','1012345603','3124567803');
/*!40000 ALTER TABLE `t_cliente` ENABLE KEYS */;

--
-- Table structure for table `t_cotizacion`
--

DROP TABLE IF EXISTS `t_cotizacion`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `t_cotizacion` (
  `id_cotizacion` int NOT NULL AUTO_INCREMENT,
  `id_solicitud_entidad` int NOT NULL,
  `version` int NOT NULL DEFAULT '1',
  `monto_total` decimal(12,2) NOT NULL DEFAULT '0.00',
  `plazo_estimado` int NOT NULL,
  `tipo_plazo` varchar(10) NOT NULL,
  `estado` varchar(15) NOT NULL DEFAULT 'PENDIENTE',
  `motivo_rechazo` varchar(300) DEFAULT NULL,
  `fecha_envio` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `flag_pendiente` tinyint GENERATED ALWAYS AS ((case when (`estado` = _utf8mb4'PENDIENTE') then 1 end)) STORED,
  PRIMARY KEY (`id_cotizacion`),
  UNIQUE KEY `uq_cotizacion_version` (`id_solicitud_entidad`,`version`),
  UNIQUE KEY `uq_cotizacion_pendiente` (`id_solicitud_entidad`,`flag_pendiente`),
  CONSTRAINT `fk_cotizacion_solicitud_entidad` FOREIGN KEY (`id_solicitud_entidad`) REFERENCES `t_solicitud_entidad` (`id_solicitud_entidad`),
  CONSTRAINT `chk_cotizacion_estado` CHECK ((`estado` in (_utf8mb4'PENDIENTE',_utf8mb4'ACEPTADA',_utf8mb4'RECHAZADA',_utf8mb4'SIN_ACUERDO',_utf8mb4'CANCELADA'))),
  CONSTRAINT `chk_cotizacion_monto` CHECK ((`monto_total` >= 0)),
  CONSTRAINT `chk_cotizacion_motivo` CHECK (((`estado` <> _utf8mb4'RECHAZADA') or (`motivo_rechazo` is not null))),
  CONSTRAINT `chk_cotizacion_plazo` CHECK ((`plazo_estimado` > 0)),
  CONSTRAINT `chk_cotizacion_tipo_plazo` CHECK ((`tipo_plazo` in (_utf8mb4'HABILES',_utf8mb4'CALENDARIO'))),
  CONSTRAINT `chk_cotizacion_version` CHECK ((`version` >= 1))
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `t_cotizacion`
--

/*!40000 ALTER TABLE `t_cotizacion` DISABLE KEYS */;
INSERT INTO `t_cotizacion` (`id_cotizacion`, `id_solicitud_entidad`, `version`, `monto_total`, `plazo_estimado`, `tipo_plazo`, `estado`, `motivo_rechazo`, `fecha_envio`) VALUES (1,1,1,6934000.00,30,'CALENDARIO','ACEPTADA',NULL,'2026-11-28 01:13:30'),(2,2,1,25900000.00,25,'HABILES','PENDIENTE',NULL,'2026-11-28 01:13:31'),(3,3,1,27400000.00,30,'HABILES','PENDIENTE',NULL,'2026-11-28 01:13:31'),(5,11,1,6340000.00,15,'CALENDARIO','ACEPTADA',NULL,'2026-11-28 16:27:33'),(6,12,1,2980000.00,10,'CALENDARIO','ACEPTADA',NULL,'2026-11-28 16:27:33');
/*!40000 ALTER TABLE `t_cotizacion` ENABLE KEYS */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `trg_cotizacion_bi` BEFORE INSERT ON `t_cotizacion` FOR EACH ROW BEGIN
    DECLARE v_version INT DEFAULT NULL;
    DECLARE v_estado  VARCHAR(15) DEFAULT NULL;
    DECLARE v_max     INT;
    DECLARE v_msg     VARCHAR(128);

    IF NOT EXISTS (SELECT 1 FROM t_solicitud_entidad
                    WHERE id_solicitud_entidad = NEW.id_solicitud_entidad
                      AND estado = 'APROBADA') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Solo se cotiza sobre una solicitud a entidad APROBADA';
    END IF;

    SELECT version, estado INTO v_version, v_estado
      FROM t_cotizacion
     WHERE id_solicitud_entidad = NEW.id_solicitud_entidad
     ORDER BY version DESC LIMIT 1;

    IF v_version IS NOT NULL AND v_estado <> 'RECHAZADA' THEN
        SET v_msg = CONCAT('No se puede enviar otra versión: la versión ', v_version,
                           ' está ', v_estado);
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_msg;
    END IF;

    SET v_max = fn_parametro_entero('MAX_VERSIONES_COTIZACION');
    IF COALESCE(v_version, 0) + 1 > v_max THEN
        SET v_msg = CONCAT('Se alcanzó el máximo de ', v_max, ' versiones de cotización');
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_msg;
    END IF;

    SET NEW.version     = COALESCE(v_version, 0) + 1;
    SET NEW.estado      = 'PENDIENTE';
    SET NEW.monto_total = 0;
    SET NEW.fecha_envio = NOW();
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `trg_cotizacion_ai` AFTER INSERT ON `t_cotizacion` FOR EACH ROW BEGIN
    UPDATE t_solicitud_entidad
       SET fecha_limite_respuesta =
           NOW() + INTERVAL fn_parametro_entero('DIAS_RESPUESTA_ENTIDAD') DAY
     WHERE id_solicitud_entidad = NEW.id_solicitud_entidad;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `trg_cotizacion_bu` BEFORE UPDATE ON `t_cotizacion` FOR EACH ROW BEGIN
    DECLARE v_msg VARCHAR(128);
    IF NEW.estado <> OLD.estado THEN
        IF NOT (   (OLD.estado = 'PENDIENTE' AND NEW.estado IN
                        ('ACEPTADA', 'RECHAZADA', 'SIN_ACUERDO', 'CANCELADA'))
                OR (OLD.estado = 'RECHAZADA' AND NEW.estado IN ('SIN_ACUERDO', 'CANCELADA'))) THEN
            SET v_msg = CONCAT('Transición no permitida en t_cotizacion: ',
                               OLD.estado, ' -> ', NEW.estado);
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_msg;
        END IF;

        -- última versión rechazada: termina la negociación con esa entidad
        IF NEW.estado = 'RECHAZADA'
           AND NEW.version >= fn_parametro_entero('MAX_VERSIONES_COTIZACION') THEN
            SET NEW.estado = 'SIN_ACUERDO';
        END IF;

        -- aceptar cancela lo de las demás entidades (modifica esta misma
        -- tabla): en MySQL solo puede hacerlo un procedimiento
        IF NEW.estado = 'ACEPTADA' AND COALESCE(@oc_aceptando, 0) <> NEW.id_cotizacion THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Para aceptar use CALL sp_aceptar_cotizacion(id_cotizacion)';
        END IF;
    END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `trg_cotizacion_au` AFTER UPDATE ON `t_cotizacion` FOR EACH ROW BEGIN
    IF NEW.estado = 'RECHAZADA' AND OLD.estado <> 'RECHAZADA' THEN
        UPDATE t_solicitud_entidad
           SET fecha_limite_respuesta =
               NOW() + INTERVAL fn_parametro_entero('DIAS_RESPUESTA_ENTIDAD') DAY
         WHERE id_solicitud_entidad = NEW.id_solicitud_entidad;
    END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Table structure for table `t_cronograma`
--

DROP TABLE IF EXISTS `t_cronograma`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `t_cronograma` (
  `id_cronograma` int NOT NULL AUTO_INCREMENT,
  `id_obra` int NOT NULL,
  `version` int NOT NULL DEFAULT '1',
  `estado` varchar(12) NOT NULL DEFAULT 'BORRADOR',
  `fecha_publicacion` datetime DEFAULT NULL,
  `flag_publicado` tinyint GENERATED ALWAYS AS ((case when (`estado` = _utf8mb4'PUBLICADO') then 1 end)) STORED,
  `flag_borrador` tinyint GENERATED ALWAYS AS ((case when (`estado` = _utf8mb4'BORRADOR') then 1 end)) STORED,
  PRIMARY KEY (`id_cronograma`),
  UNIQUE KEY `uq_cronograma_version` (`id_obra`,`version`),
  UNIQUE KEY `uq_cronograma_vigente` (`id_obra`,`flag_publicado`),
  UNIQUE KEY `uq_cronograma_borrador` (`id_obra`,`flag_borrador`),
  CONSTRAINT `fk_cronograma_obra` FOREIGN KEY (`id_obra`) REFERENCES `t_obra` (`id_obra`),
  CONSTRAINT `chk_cronograma_estado` CHECK ((`estado` in (_utf8mb4'BORRADOR',_utf8mb4'PUBLICADO',_utf8mb4'REEMPLAZADO'))),
  CONSTRAINT `chk_cronograma_publicacion` CHECK (((`estado` = _utf8mb4'BORRADOR') = (`fecha_publicacion` is null))),
  CONSTRAINT `chk_cronograma_version` CHECK ((`version` >= 1))
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `t_cronograma`
--

/*!40000 ALTER TABLE `t_cronograma` DISABLE KEYS */;
INSERT INTO `t_cronograma` (`id_cronograma`, `id_obra`, `version`, `estado`, `fecha_publicacion`) VALUES (1,1,1,'PUBLICADO','2026-11-28 01:13:30'),(2,3,1,'PUBLICADO','2026-11-28 16:27:33'),(3,4,1,'PUBLICADO','2026-11-28 16:27:33');
/*!40000 ALTER TABLE `t_cronograma` ENABLE KEYS */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `trg_cronograma_bi` BEFORE INSERT ON `t_cronograma` FOR EACH ROW BEGIN
    IF NOT EXISTS (SELECT 1 FROM t_obra WHERE id_obra = NEW.id_obra
                      AND estado = 'EN_EJECUCION') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Solo se arma cronograma para una obra EN_EJECUCION';
    END IF;
    SET NEW.version = (SELECT COALESCE(MAX(version), 0) + 1
                         FROM t_cronograma WHERE id_obra = NEW.id_obra);
    SET NEW.estado            = 'BORRADOR';
    SET NEW.fecha_publicacion = NULL;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `trg_cronograma_bu` BEFORE UPDATE ON `t_cronograma` FOR EACH ROW BEGIN
    DECLARE v_msg VARCHAR(128);
    IF NEW.estado <> OLD.estado
       AND NOT (   (OLD.estado = 'BORRADOR'  AND NEW.estado = 'PUBLICADO')
                OR (OLD.estado = 'PUBLICADO' AND NEW.estado = 'REEMPLAZADO')) THEN
        SET v_msg = CONCAT('Transición no permitida en t_cronograma: ', OLD.estado, ' -> ', NEW.estado);
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_msg;
    END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `trg_cronograma_bd` BEFORE DELETE ON `t_cronograma` FOR EACH ROW BEGIN
    IF OLD.estado <> 'BORRADOR' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Solo se puede eliminar un cronograma en BORRADOR';
    END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Table structure for table `t_entidad`
--

DROP TABLE IF EXISTS `t_entidad`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `t_entidad` (
  `id_entidad` int NOT NULL AUTO_INCREMENT,
  `id_usuario_admin` int NOT NULL,
  `razon_social` varchar(120) NOT NULL,
  `nit` varchar(20) DEFAULT NULL,
  `certificado_url` varchar(255) DEFAULT NULL,
  `estado_verificacion` varchar(15) NOT NULL DEFAULT 'BORRADOR',
  `motivo_rechazo` varchar(300) DEFAULT NULL,
  `calificacion_promedio` decimal(2,1) DEFAULT NULL,
  `descripcion` varchar(500) DEFAULT NULL,
  `telefono_contacto` varchar(15) DEFAULT NULL,
  PRIMARY KEY (`id_entidad`),
  UNIQUE KEY `uq_entidad_admin` (`id_usuario_admin`),
  UNIQUE KEY `uq_entidad_nit` (`nit`),
  KEY `ix_entidad_estado` (`estado_verificacion`),
  CONSTRAINT `fk_entidad_usuario` FOREIGN KEY (`id_usuario_admin`) REFERENCES `t_usuario` (`id_usuario`),
  CONSTRAINT `chk_entidad_calificacion` CHECK (((`calificacion_promedio` is null) or (`calificacion_promedio` between 1 and 5))),
  CONSTRAINT `chk_entidad_completa_al_enviar` CHECK (((`estado_verificacion` = _utf8mb4'BORRADOR') or ((`nit` is not null) and (`certificado_url` is not null) and (`descripcion` is not null) and (`telefono_contacto` is not null)))),
  CONSTRAINT `chk_entidad_estado` CHECK ((`estado_verificacion` in (_utf8mb4'BORRADOR',_utf8mb4'PENDIENTE',_utf8mb4'VERIFICADA',_utf8mb4'RECHAZADA'))),
  CONSTRAINT `chk_entidad_motivo_rechazo` CHECK (((`estado_verificacion` <> _utf8mb4'RECHAZADA') or (`motivo_rechazo` is not null))),
  CONSTRAINT `chk_entidad_nit_formato` CHECK (((`nit` is null) or regexp_like(`nit`,_utf8mb4'^[0-9]{8,10}-[0-9]$'))),
  CONSTRAINT `chk_entidad_razon_social` CHECK ((trim(`razon_social`) <> _utf8mb4'')),
  CONSTRAINT `chk_entidad_telefono_formato` CHECK (((`telefono_contacto` is null) or regexp_like(`telefono_contacto`,_utf8mb4'^([+]57)?[0-9]{7,10}$')))
) ENGINE=InnoDB AUTO_INCREMENT=47 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `t_entidad`
--

/*!40000 ALTER TABLE `t_entidad` DISABLE KEYS */;
INSERT INTO `t_entidad` VALUES (1,2,'ffffff','900080875-4',NULL,'BORRADOR',NULL,NULL,NULL,'3216549872'),(2,4,'Andina Construcciones S.A.S.','900123456-7','certificados/ejemplo-andina-construcciones-sas.pdf','VERIFICADA',NULL,NULL,'Remodelaciones de cocinas, baños y fachadas en Chapinero, Usaquén y Teusaquillo. 12 años de experiencia.','+576017451820'),(3,5,'Hábitat Obras S.A.S.','901234567-1','certificados/ejemplo-habitat-obras-sas.pdf','VERIFICADA',NULL,NULL,'Acabados, pintura y carpintería para vivienda y oficina en el norte de Bogotá.','+576016123048'),(4,6,'Cubierta Urbana S.A.S.','902345678-4','certificados/ejemplo-cubierta-urbana-sas.pdf','PENDIENTE',NULL,NULL,'Impermeabilización de cubiertas y terrazas. Garantía escrita de 5 años.','+576014329016'),(5,11,'Constructora La Sabana S.A.S.','903456789-2','certificados/ejemplo-constructora-la-sabana-sas.pdf','VERIFICADA',NULL,NULL,'Construcción de casas campestres y ampliaciones en Chía, Cajicá y Zipaquirá. 15 años de experiencia.','+576017778899'),(6,12,'Eléctricos R&V S.A.S.','904567891-3','certificados/ejemplo-electricos-rv-sas.pdf','VERIFICADA',NULL,NULL,'Instalaciones eléctricas residenciales y comerciales certificadas RETIE.','+573104567890'),(7,13,'Plomería Express S.A.S.','905678912-5','certificados/ejemplo-plomeria-express-sas.pdf','VERIFICADA',NULL,NULL,'Redes hidráulicas, sanitarias y de gas. Atención de daños en 24 horas.','+573157894561'),(8,14,'Drywall Pro Colombia S.A.S.','906789123-8','certificados/ejemplo-drywall-pro-colombia-sas.pdf','VERIFICADA',NULL,NULL,'Divisiones en drywall, cielos rasos y muebles a medida para apartamentos y oficinas.','+573209876543'),(9,15,'Pisos y Acabados del Norte S.A.S.','907891234-0','certificados/ejemplo-pisos-y-acabados-del-norte-sas.pdf','VERIFICADA',NULL,NULL,'Instalación de pisos laminados, madera, porcelanato y microcemento.','+576016547788'),(35,98,'Obras Rápidas Bogotá S.A.S.','908112233-5','certificados/ejemplo-obras-rapidas-bogota-sas.pdf','RECHAZADA','El certificado de Cámara de Comercio está vencido: fue expedido hace 5 meses y se exige uno de máximo 30 días. Sube un certificado reciente.',NULL,'Construcción de ampliaciones, segundos pisos y obra gris para vivienda en Bogotá.','6017208811'),(36,99,'Construcciones del Valle S.A.S.','908223344-1','certificados/ejemplo-construcciones-del-valle-sas.pdf','RECHAZADA','El NIT del formulario (908223344-1) no coincide con el del certificado (908223399-7). Corrige el NIT o sube el certificado correcto.',NULL,'Construcción de vivienda nueva, estructuras en concreto y mampostería.','6017334400'),(37,100,'Acabados Premium S.A.S.','908334455-9','certificados/ejemplo-acabados-premium-sas.pdf','RECHAZADA','La razón social del certificado (\"Acabados y Diseños Premium Ltda.\") no coincide con la registrada (\"Acabados Premium S.A.S.\"). Verifica el nombre legal de la empresa.',NULL,'Remodelación de cocinas y baños: enchapes, mesones y carpintería a la medida.','3157719020'),(38,101,'Remodelar Ya S.A.S.','908445566-2','certificados/ejemplo-remodelar-ya-sas.pdf','RECHAZADA','Según el certificado, la matrícula mercantil está CANCELADA. Solo se aceptan empresas con matrícula activa y renovada.',NULL,'Remodelación de apartamentos: pisos, pintura, drywall y redes eléctricas.','3204418877'),(39,102,'Distribuciones JR S.A.S.','908556677-4','certificados/ejemplo-distribuciones-jr-sas.pdf','RECHAZADA','El objeto social de la empresa (venta de alimentos y productos de aseo) no corresponde a construcción ni remodelación, que son los únicos servicios de ObraControl.',NULL,'Distribución y venta al por mayor de alimentos y productos de aseo en Bogotá.','6014452290');
/*!40000 ALTER TABLE `t_entidad` ENABLE KEYS */;

--
-- Table structure for table `t_evidencia`
--

DROP TABLE IF EXISTS `t_evidencia`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `t_evidencia` (
  `id_evidencia` int NOT NULL AUTO_INCREMENT,
  `id_avance` int NOT NULL,
  `tipo_evidencia` varchar(20) NOT NULL,
  `url_archivo` varchar(255) NOT NULL,
  `tamano_mb` decimal(6,2) NOT NULL,
  `fecha_carga` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_evidencia`),
  KEY `fk_evidencia_avance` (`id_avance`),
  KEY `fk_evidencia_tipo` (`tipo_evidencia`),
  CONSTRAINT `fk_evidencia_avance` FOREIGN KEY (`id_avance`) REFERENCES `t_avance_obra` (`id_avance`) ON DELETE CASCADE,
  CONSTRAINT `fk_evidencia_tipo` FOREIGN KEY (`tipo_evidencia`) REFERENCES `t_tipo_evidencia` (`codigo`) ON UPDATE CASCADE,
  CONSTRAINT `chk_evidencia_tamano` CHECK ((`tamano_mb` > 0)),
  CONSTRAINT `chk_evidencia_url` CHECK ((trim(`url_archivo`) <> _utf8mb4''))
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `t_evidencia`
--

/*!40000 ALTER TABLE `t_evidencia` DISABLE KEYS */;
INSERT INTO `t_evidencia` VALUES (1,1,'FOTO','evidencias/egRDz2IMgkiIk0aGeUydd6WKXfEz8BL0UmHYEkFk.png',0.73,'2026-11-28 01:13:30'),(2,2,'FOTO','evidencias/gWyQX8o8Jx03vLGQMolfRhKKlFaC8UfNsFXsi5WU.png',0.03,'2026-11-28 01:13:30'),(3,3,'FOTO','evidencias/ISBGRII7lFoOAMjzx3Hp0cXr0yNu1SUJyTXpmDRk.png',0.73,'2026-11-28 01:13:30'),(5,5,'FOTO','evidencias/rZofJJi37H0oSnWNSBr0Qom57Ea7ahl13ZZLoqMd.jpg',0.10,'2026-11-28 16:27:33'),(6,6,'FOTO','evidencias/hXv5baziIieArMWtFUTrJfn9KjmmjiKjmbQTrnAn.jpg',0.10,'2026-11-28 16:27:33');
/*!40000 ALTER TABLE `t_evidencia` ENABLE KEYS */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `trg_evidencia_bi` BEFORE INSERT ON `t_evidencia` FOR EACH ROW BEGIN CALL sp_validar_tamano(NEW.tipo_evidencia, NEW.tamano_mb); END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `trg_evidencia_bu` BEFORE UPDATE ON `t_evidencia` FOR EACH ROW BEGIN CALL sp_validar_tamano(NEW.tipo_evidencia, NEW.tamano_mb); END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Table structure for table `t_item_cotizacion`
--

DROP TABLE IF EXISTS `t_item_cotizacion`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `t_item_cotizacion` (
  `id_item` int NOT NULL AUTO_INCREMENT,
  `id_cotizacion` int NOT NULL,
  `id_material` int NOT NULL,
  `detalle` varchar(200) DEFAULT NULL,
  `cantidad` decimal(10,2) NOT NULL,
  `valor_unitario` decimal(12,2) NOT NULL,
  `subtotal` decimal(14,2) GENERATED ALWAYS AS ((`cantidad` * `valor_unitario`)) STORED,
  PRIMARY KEY (`id_item`),
  KEY `fk_item_cotizacion_cotizacion` (`id_cotizacion`),
  KEY `fk_item_cotizacion_material` (`id_material`),
  CONSTRAINT `fk_item_cotizacion_cotizacion` FOREIGN KEY (`id_cotizacion`) REFERENCES `t_cotizacion` (`id_cotizacion`) ON DELETE CASCADE,
  CONSTRAINT `fk_item_cotizacion_material` FOREIGN KEY (`id_material`) REFERENCES `t_material` (`id_material`) ON DELETE RESTRICT,
  CONSTRAINT `chk_item_cotizacion_cantidad` CHECK ((`cantidad` > 0)),
  CONSTRAINT `chk_item_cotizacion_detalle` CHECK (((`detalle` is null) or (trim(`detalle`) <> _utf8mb4''))),
  CONSTRAINT `chk_item_cotizacion_valor` CHECK ((`valor_unitario` > 0))
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `t_item_cotizacion`
--

/*!40000 ALTER TABLE `t_item_cotizacion` DISABLE KEYS */;
INSERT INTO `t_item_cotizacion` (`id_item`, `id_cotizacion`, `id_material`, `detalle`, `cantidad`, `valor_unitario`) VALUES (1,1,2,NULL,12.00,32000.00),(2,1,1,'Enchape porcelanato 60x60',14.00,95000.00),(3,1,7,NULL,18.00,180000.00),(4,1,8,NULL,18.00,110000.00),(5,2,1,'Mesón en cuarzo blanco',1.00,9800000.00),(6,2,1,'Gabinetes en madera RH',1.00,12500000.00),(7,2,7,NULL,20.00,180000.00),(8,3,1,'Mesón en cuarzo blanco',1.00,10700000.00),(9,3,1,'Gabinetes en madera RH',1.00,13100000.00),(10,3,7,NULL,20.00,180000.00),(12,5,7,'Instalación de muro y pintura',1.00,5200000.00),(13,5,6,'Pintura tipo 1 (galones)',12.00,95000.00),(14,6,7,'Mano de obra de enchape',1.00,2600000.00),(15,6,2,'Cemento gris (bultos)',10.00,38000.00);
/*!40000 ALTER TABLE `t_item_cotizacion` ENABLE KEYS */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `trg_item_cotizacion_bi` BEFORE INSERT ON `t_item_cotizacion` FOR EACH ROW BEGIN
    DECLARE v_estado_mat VARCHAR(10);
    DECLARE v_nombre_mat VARCHAR(150);
    DECLARE v_msg VARCHAR(128);

    IF (SELECT estado FROM t_cotizacion WHERE id_cotizacion = NEW.id_cotizacion) <> 'PENDIENTE' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Solo se agregan ítems a una cotización PENDIENTE';
    END IF;

    SELECT estado, nombre INTO v_estado_mat, v_nombre_mat
      FROM t_material WHERE id_material = NEW.id_material;
    IF v_estado_mat <> 'ACTIVO' THEN
        SET v_msg = CONCAT('El material «', v_nombre_mat, '» está INACTIVO');
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_msg;
    END IF;
    IF v_nombre_mat = 'Otro' AND NEW.detalle IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El material «Otro» exige escribir el detalle';
    END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `trg_item_cotizacion_ai` AFTER INSERT ON `t_item_cotizacion` FOR EACH ROW BEGIN
    UPDATE t_cotizacion
       SET monto_total = (SELECT COALESCE(SUM(subtotal), 0) FROM t_item_cotizacion
                           WHERE id_cotizacion = NEW.id_cotizacion)
     WHERE id_cotizacion = NEW.id_cotizacion;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `trg_item_cotizacion_bu` BEFORE UPDATE ON `t_item_cotizacion` FOR EACH ROW BEGIN
    DECLARE v_estado VARCHAR(15);
    DECLARE v_msg VARCHAR(128);
    SET v_estado = (SELECT estado FROM t_cotizacion WHERE id_cotizacion = OLD.id_cotizacion);
    IF v_estado <> 'PENDIENTE' OR NEW.id_cotizacion <> OLD.id_cotizacion THEN
        SET v_msg = CONCAT('La cotización ', OLD.id_cotizacion, ' está ', v_estado,
                           ' y sus ítems ya no se modifican');
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_msg;
    END IF;
    IF (SELECT nombre FROM t_material WHERE id_material = NEW.id_material) = 'Otro'
       AND NEW.detalle IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El material «Otro» exige escribir el detalle';
    END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `trg_item_cotizacion_au` AFTER UPDATE ON `t_item_cotizacion` FOR EACH ROW BEGIN
    UPDATE t_cotizacion
       SET monto_total = (SELECT COALESCE(SUM(subtotal), 0) FROM t_item_cotizacion
                           WHERE id_cotizacion = NEW.id_cotizacion)
     WHERE id_cotizacion = NEW.id_cotizacion;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `trg_item_cotizacion_bd` BEFORE DELETE ON `t_item_cotizacion` FOR EACH ROW BEGIN
    IF (SELECT estado FROM t_cotizacion WHERE id_cotizacion = OLD.id_cotizacion) <> 'PENDIENTE' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Solo se eliminan ítems de una cotización PENDIENTE';
    END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `trg_item_cotizacion_ad` AFTER DELETE ON `t_item_cotizacion` FOR EACH ROW BEGIN
    UPDATE t_cotizacion
       SET monto_total = (SELECT COALESCE(SUM(subtotal), 0) FROM t_item_cotizacion
                           WHERE id_cotizacion = OLD.id_cotizacion)
     WHERE id_cotizacion = OLD.id_cotizacion;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Table structure for table `t_material`
--

DROP TABLE IF EXISTS `t_material`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `t_material` (
  `id_material` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(150) NOT NULL,
  `tipo` varchar(15) NOT NULL,
  `unidad_medida` varchar(20) NOT NULL,
  `estado` varchar(10) NOT NULL DEFAULT 'ACTIVO',
  PRIMARY KEY (`id_material`),
  UNIQUE KEY `uq_material_nombre` (`nombre`),
  CONSTRAINT `chk_material_estado` CHECK ((`estado` in (_utf8mb4'ACTIVO',_utf8mb4'INACTIVO'))),
  CONSTRAINT `chk_material_nombre` CHECK ((trim(`nombre`) <> _utf8mb4'')),
  CONSTRAINT `chk_material_otro_activo` CHECK (((`nombre` <> _utf8mb4'Otro') or (`estado` = _utf8mb4'ACTIVO'))),
  CONSTRAINT `chk_material_tipo` CHECK ((`tipo` in (_utf8mb4'MATERIAL',_utf8mb4'MANO_DE_OBRA',_utf8mb4'OTRO'))),
  CONSTRAINT `chk_material_unidad` CHECK ((trim(`unidad_medida`) <> _utf8mb4''))
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `t_material`
--

/*!40000 ALTER TABLE `t_material` DISABLE KEYS */;
INSERT INTO `t_material` VALUES (1,'Otro','OTRO','unidad','ACTIVO'),(2,'Cemento gris','MATERIAL','bulto 50 kg','ACTIVO'),(3,'Arena de río','MATERIAL','m3','ACTIVO'),(4,'Varilla corrugada','MATERIAL','unidad 6 m','ACTIVO'),(5,'Bloque de concreto','MATERIAL','unidad','ACTIVO'),(6,'Pintura tipo 1','MATERIAL','galón','ACTIVO'),(7,'Mano de obra oficial','MANO_DE_OBRA','día','ACTIVO'),(8,'Mano de obra ayudante','MANO_DE_OBRA','día','ACTIVO');
/*!40000 ALTER TABLE `t_material` ENABLE KEYS */;

--
-- Table structure for table `t_novedad`
--

DROP TABLE IF EXISTS `t_novedad`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `t_novedad` (
  `id_novedad` int NOT NULL AUTO_INCREMENT,
  `id_obra` int NOT NULL,
  `tipo_novedad` varchar(30) NOT NULL,
  `id_usuario` int NOT NULL,
  `descripcion` varchar(500) NOT NULL,
  `fecha_novedad` date NOT NULL DEFAULT (curdate()),
  `dias_solicitados` int DEFAULT NULL,
  `visible_cliente` tinyint(1) NOT NULL DEFAULT '1',
  `decision_entidad` varchar(10) DEFAULT NULL,
  `observacion_entidad` varchar(300) DEFAULT NULL,
  `decision_cliente` varchar(10) DEFAULT NULL,
  `observacion_cliente` varchar(300) DEFAULT NULL,
  `estado` varchar(10) NOT NULL DEFAULT 'ABIERTA',
  `observacion_cierre` varchar(300) DEFAULT NULL,
  `fecha_resolucion` datetime DEFAULT NULL,
  PRIMARY KEY (`id_novedad`),
  KEY `fk_novedad_tipo` (`tipo_novedad`),
  KEY `fk_novedad_usuario` (`id_usuario`),
  KEY `ix_novedad_obra_estado` (`id_obra`,`estado`),
  CONSTRAINT `fk_novedad_obra` FOREIGN KEY (`id_obra`) REFERENCES `t_obra` (`id_obra`),
  CONSTRAINT `fk_novedad_tipo` FOREIGN KEY (`tipo_novedad`) REFERENCES `t_tipo_novedad` (`codigo`) ON UPDATE CASCADE,
  CONSTRAINT `fk_novedad_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `t_usuario` (`id_usuario`),
  CONSTRAINT `chk_novedad_aplica_decision_cliente` CHECK (((`dias_solicitados` is not null) = (`decision_cliente` is not null))),
  CONSTRAINT `chk_novedad_aplica_decision_entidad` CHECK ((((`dias_solicitados` is not null) or (0 = `visible_cliente`)) = (`decision_entidad` is not null))),
  CONSTRAINT `chk_novedad_aprobada` CHECK (((`estado` <> _utf8mb4'APROBADA') or ((coalesce(`decision_entidad`,_utf8mb4'') = _utf8mb4'APROBADA') and (coalesce(`decision_cliente`,_utf8mb4'APROBADA') = _utf8mb4'APROBADA')))),
  CONSTRAINT `chk_novedad_decision_cliente_valor` CHECK ((`decision_cliente` in (_utf8mb4'PENDIENTE',_utf8mb4'APROBADA',_utf8mb4'RECHAZADA'))),
  CONSTRAINT `chk_novedad_decision_entidad_valor` CHECK ((`decision_entidad` in (_utf8mb4'PENDIENTE',_utf8mb4'APROBADA',_utf8mb4'RECHAZADA'))),
  CONSTRAINT `chk_novedad_descripcion` CHECK ((trim(`descripcion`) <> _utf8mb4'')),
  CONSTRAINT `chk_novedad_dias` CHECK (((`dias_solicitados` is null) or (`dias_solicitados` > 0))),
  CONSTRAINT `chk_novedad_estado` CHECK ((`estado` in (_utf8mb4'ABIERTA',_utf8mb4'CERRADA',_utf8mb4'APROBADA',_utf8mb4'RECHAZADA'))),
  CONSTRAINT `chk_novedad_estado_segun_tipo` CHECK ((((`decision_entidad` is null) and (`estado` in (_utf8mb4'ABIERTA',_utf8mb4'CERRADA'))) or ((`decision_entidad` is not null) and (`estado` in (_utf8mb4'ABIERTA',_utf8mb4'APROBADA',_utf8mb4'RECHAZADA'))))),
  CONSTRAINT `chk_novedad_extension_visible` CHECK (((`dias_solicitados` is null) or (0 <> `visible_cliente`))),
  CONSTRAINT `chk_novedad_fecha_resolucion` CHECK (((`estado` = _utf8mb4'ABIERTA') = (`fecha_resolucion` is null))),
  CONSTRAINT `chk_novedad_obs_cierre` CHECK (((`estado` <> _utf8mb4'CERRADA') or (`observacion_cierre` is not null))),
  CONSTRAINT `chk_novedad_obs_cliente` CHECK (((`decision_cliente` is null) or (`decision_cliente` = _utf8mb4'PENDIENTE') or (`observacion_cliente` is not null))),
  CONSTRAINT `chk_novedad_obs_entidad` CHECK (((`decision_entidad` is null) or (`decision_entidad` = _utf8mb4'PENDIENTE') or (`observacion_entidad` is not null))),
  CONSTRAINT `chk_novedad_orden_decision` CHECK (((`decision_cliente` is null) or (`decision_cliente` = _utf8mb4'PENDIENTE') or (coalesce(`decision_entidad`,_utf8mb4'') = _utf8mb4'APROBADA'))),
  CONSTRAINT `chk_novedad_rechazada` CHECK (((`estado` <> _utf8mb4'RECHAZADA') or (coalesce(`decision_entidad`,_utf8mb4'') = _utf8mb4'RECHAZADA') or (coalesce(`decision_cliente`,_utf8mb4'') = _utf8mb4'RECHAZADA')))
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `t_novedad`
--

/*!40000 ALTER TABLE `t_novedad` DISABLE KEYS */;
INSERT INTO `t_novedad` VALUES (1,1,'CLIMA',7,'Lluvia fuerte dos días seguidos: el mortero necesita más tiempo de secado.','2026-11-28',3,1,'APROBADA','De acuerdo, son días de lluvia reportados.','PENDIENTE',NULL,'ABIERTA',NULL,NULL),(2,1,'FALTA_MATERIAL',7,'El proveedor retrasó 2 cajas de porcelanato.','2026-11-28',NULL,0,'PENDIENTE',NULL,NULL,NULL,'ABIERTA',NULL,NULL),(3,1,'OTRO',10,'¿Pueden trabajar el sábado en la mañana?','2026-11-28',NULL,1,NULL,NULL,NULL,NULL,'ABIERTA',NULL,NULL),(6,3,'FALTA_MATERIAL',130,'El proveedor aplazó la entrega de las láminas de drywall.','2026-11-28',3,1,'PENDIENTE',NULL,'PENDIENTE',NULL,'ABIERTA',NULL,NULL);
/*!40000 ALTER TABLE `t_novedad` ENABLE KEYS */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `trg_novedad_bi` BEFORE INSERT ON `t_novedad` FOR EACH ROW BEGIN
    DECLARE v_permite_ext  BOOLEAN;
    DECLARE v_es_interna   BOOLEAN;
    DECLARE v_autor_perm   VARCHAR(10);
    DECLARE v_estado_obra  VARCHAR(20);
    DECLARE v_usr_lider    INT;
    DECLARE v_usr_cliente  INT;
    DECLARE v_autor        VARCHAR(10);
    DECLARE v_msg          VARCHAR(128);

    SELECT permite_extension, es_interna, autor_permitido
      INTO v_permite_ext, v_es_interna, v_autor_perm
      FROM t_tipo_novedad WHERE codigo = NEW.tipo_novedad;

    SELECT o.estado, tw.id_usuario, cl.id_usuario
      INTO v_estado_obra, v_usr_lider, v_usr_cliente
      FROM t_obra o
      JOIN t_trabajador tw        ON tw.id_trabajador = o.id_lider
      JOIN t_cotizacion c         ON c.id_cotizacion = o.id_cotizacion
      JOIN t_solicitud_entidad se ON se.id_solicitud_entidad = c.id_solicitud_entidad
      JOIN t_solicitud s          ON s.id_solicitud = se.id_solicitud
      JOIN t_cliente cl           ON cl.id_cliente = s.id_cliente
     WHERE o.id_obra = NEW.id_obra;

    SET v_autor = CASE NEW.id_usuario
                      WHEN v_usr_lider   THEN 'LIDER'
                      WHEN v_usr_cliente THEN 'CLIENTE'
                  END;
    IF v_autor IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Solo el líder o el cliente de la obra registran novedades';
    END IF;

    IF v_autor_perm NOT IN (v_autor, 'AMBOS') THEN
        SET v_msg = CONCAT('El tipo ', NEW.tipo_novedad, ' no lo puede registrar el ', LOWER(v_autor));
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_msg;
    END IF;

    IF v_autor = 'LIDER' AND v_estado_obra NOT IN ('EN_EJECUCION', 'FINALIZADA_LIDER') THEN
        SET v_msg = CONCAT('El líder no registra novedades con la obra en ', v_estado_obra);
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_msg;
    END IF;
    IF v_autor = 'CLIENTE' AND v_estado_obra = 'CERRADA' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El cliente no registra novedades en una obra CERRADA';
    END IF;

    IF NEW.dias_solicitados IS NOT NULL THEN
        IF NOT v_permite_ext THEN
            SET v_msg = CONCAT('El tipo ', NEW.tipo_novedad, ' no admite extensión de plazo');
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_msg;
        END IF;
        IF v_estado_obra <> 'EN_EJECUCION' THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Solo se pide extensión con la obra EN_EJECUCION';
        END IF;
    END IF;

    -- valores derivados (coherentes con los CHECK de la tabla)
    SET NEW.visible_cliente  = (NEW.dias_solicitados IS NOT NULL OR NOT v_es_interna);
    SET NEW.decision_entidad = CASE WHEN NEW.dias_solicitados IS NOT NULL
                                      OR NOT NEW.visible_cliente THEN 'PENDIENTE' END;
    SET NEW.decision_cliente = CASE WHEN NEW.dias_solicitados IS NOT NULL THEN 'PENDIENTE' END;
    SET NEW.estado           = 'ABIERTA';
    SET NEW.fecha_resolucion = NULL;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `trg_novedad_bu` BEFORE UPDATE ON `t_novedad` FOR EACH ROW BEGIN
    DECLARE v_msg VARCHAR(128);

    IF OLD.estado <> 'ABIERTA' THEN
        SET v_msg = CONCAT('La novedad ', OLD.id_novedad, ' ya está ', OLD.estado, ' y no se modifica');
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_msg;
    END IF;

    IF COALESCE(OLD.decision_entidad, '') IN ('APROBADA', 'RECHAZADA')
       AND NOT (NEW.decision_entidad <=> OLD.decision_entidad) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La entidad ya decidió esta novedad';
    END IF;

    IF NEW.decision_entidad = 'RECHAZADA' OR NEW.decision_cliente = 'RECHAZADA' THEN
        SET NEW.estado = 'RECHAZADA';
    ELSEIF NEW.decision_entidad = 'APROBADA'
           AND COALESCE(NEW.decision_cliente, 'APROBADA') = 'APROBADA' THEN
        SET NEW.estado = 'APROBADA';
    END IF;

    IF NEW.estado <> 'ABIERTA' THEN
        SET NEW.fecha_resolucion = NOW();
    END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `trg_novedad_au` AFTER UPDATE ON `t_novedad` FOR EACH ROW BEGIN
    IF NEW.estado = 'APROBADA' AND OLD.estado <> 'APROBADA'
       AND NEW.dias_solicitados IS NOT NULL THEN
        UPDATE t_obra
           SET fecha_fin_estimada = fecha_fin_estimada + INTERVAL NEW.dias_solicitados DAY
         WHERE id_obra = NEW.id_obra;
    END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Table structure for table `t_obra`
--

DROP TABLE IF EXISTS `t_obra`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `t_obra` (
  `id_obra` int NOT NULL AUTO_INCREMENT,
  `id_cotizacion` int NOT NULL,
  `id_lider` int NOT NULL,
  `fecha_inicio` date NOT NULL,
  `fecha_fin_estimada` date NOT NULL,
  `porcentaje_avance` decimal(5,2) NOT NULL DEFAULT '0.00',
  `estado` varchar(20) NOT NULL DEFAULT 'EN_EJECUCION',
  PRIMARY KEY (`id_obra`),
  UNIQUE KEY `uq_obra_cotizacion` (`id_cotizacion`),
  KEY `fk_obra_lider` (`id_lider`),
  KEY `ix_obra_estado` (`estado`),
  CONSTRAINT `fk_obra_cotizacion` FOREIGN KEY (`id_cotizacion`) REFERENCES `t_cotizacion` (`id_cotizacion`),
  CONSTRAINT `fk_obra_lider` FOREIGN KEY (`id_lider`) REFERENCES `t_trabajador` (`id_trabajador`),
  CONSTRAINT `chk_obra_estado` CHECK ((`estado` in (_utf8mb4'EN_EJECUCION',_utf8mb4'FINALIZADA_LIDER',_utf8mb4'APROBADA_ENTIDAD',_utf8mb4'APROBADA_CLIENTE',_utf8mb4'CERRADA'))),
  CONSTRAINT `chk_obra_fechas` CHECK ((`fecha_fin_estimada` > `fecha_inicio`)),
  CONSTRAINT `chk_obra_porcentaje` CHECK ((`porcentaje_avance` between 0 and 100))
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `t_obra`
--

/*!40000 ALTER TABLE `t_obra` DISABLE KEYS */;
INSERT INTO `t_obra` VALUES (1,1,1,'2026-11-18','2026-12-18',13.33,'EN_EJECUCION'),(3,5,21,'2026-11-28','2026-12-13',0.00,'EN_EJECUCION'),(4,6,1,'2026-11-28','2026-12-08',0.00,'APROBADA_ENTIDAD');
/*!40000 ALTER TABLE `t_obra` ENABLE KEYS */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `trg_obra_bi` BEFORE INSERT ON `t_obra` FOR EACH ROW BEGIN
    CALL sp_validar_lider(NEW.id_cotizacion, NEW.id_lider);
    SET NEW.estado            = 'EN_EJECUCION';
    SET NEW.porcentaje_avance = 0;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `trg_obra_bu` BEFORE UPDATE ON `t_obra` FOR EACH ROW BEGIN
    DECLARE v_msg VARCHAR(128);

    IF NEW.id_lider <> OLD.id_lider OR NEW.id_cotizacion <> OLD.id_cotizacion THEN
        CALL sp_validar_lider(NEW.id_cotizacion, NEW.id_lider);
    END IF;

    IF NEW.estado <> OLD.estado THEN
        IF NOT (   (OLD.estado = 'EN_EJECUCION'     AND NEW.estado = 'FINALIZADA_LIDER')
                OR (OLD.estado = 'FINALIZADA_LIDER' AND NEW.estado = 'APROBADA_ENTIDAD')
                OR (OLD.estado = 'APROBADA_ENTIDAD' AND NEW.estado = 'APROBADA_CLIENTE')
                OR (OLD.estado = 'APROBADA_CLIENTE' AND NEW.estado = 'CERRADA')) THEN
            SET v_msg = CONCAT('Transición no permitida en t_obra: ', OLD.estado, ' -> ', NEW.estado);
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_msg;
        END IF;

        IF NEW.estado = 'CERRADA' AND EXISTS (
            SELECT 1 FROM t_novedad n
              JOIN t_cliente cl ON cl.id_usuario = n.id_usuario
             WHERE n.id_obra = NEW.id_obra AND n.estado = 'ABIERTA') THEN
            SET v_msg = CONCAT('La obra ', NEW.id_obra,
                               ' tiene novedades del cliente ABIERTAS y no puede cerrarse');
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_msg;
        END IF;
    END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Table structure for table `t_parametro`
--

DROP TABLE IF EXISTS `t_parametro`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `t_parametro` (
  `codigo` varchar(40) NOT NULL,
  `valor` varchar(100) NOT NULL,
  `tipo_dato` varchar(10) NOT NULL DEFAULT 'ENTERO',
  `descripcion` varchar(200) DEFAULT NULL,
  `fecha_actualizacion` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`codigo`),
  CONSTRAINT `chk_parametro_codigo` CHECK (regexp_like(`codigo`,_utf8mb4'^[A-Z0-9_]+$',_utf8mb4'c')),
  CONSTRAINT `chk_parametro_decimal` CHECK (((`tipo_dato` <> _utf8mb4'DECIMAL') or regexp_like(`valor`,_utf8mb4'^-?[0-9]+([.][0-9]+)?$'))),
  CONSTRAINT `chk_parametro_entero` CHECK (((`tipo_dato` <> _utf8mb4'ENTERO') or regexp_like(`valor`,_utf8mb4'^-?[0-9]+$'))),
  CONSTRAINT `chk_parametro_tipo_dato` CHECK ((`tipo_dato` in (_utf8mb4'ENTERO',_utf8mb4'DECIMAL',_utf8mb4'TEXTO')))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `t_parametro`
--

/*!40000 ALTER TABLE `t_parametro` DISABLE KEYS */;
INSERT INTO `t_parametro` VALUES ('DIAS_RESPUESTA_ENTIDAD','7','ENTERO','Días que tiene cada parte para responder una solicitud o cotización antes de que expire','2026-11-28 00:49:51'),('DIAS_RETENCION_BITACORA','90','ENTERO','Días que se conservan los registros de t_bitacora_proceso','2026-11-28 00:49:51'),('MAX_VERSIONES_COTIZACION','3','ENTERO','Número máximo de versiones de cotización por solicitud a entidad','2026-11-28 16:28:15');
/*!40000 ALTER TABLE `t_parametro` ENABLE KEYS */;

--
-- Table structure for table `t_resena`
--

DROP TABLE IF EXISTS `t_resena`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `t_resena` (
  `id_resena` int NOT NULL AUTO_INCREMENT,
  `id_obra` int NOT NULL,
  `calificacion_estrellas` int NOT NULL,
  `comentario` varchar(300) DEFAULT NULL,
  `fecha` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_resena`),
  UNIQUE KEY `uq_resena_obra` (`id_obra`),
  CONSTRAINT `fk_resena_obra` FOREIGN KEY (`id_obra`) REFERENCES `t_obra` (`id_obra`),
  CONSTRAINT `chk_resena_comentario` CHECK (((`comentario` is null) or (trim(`comentario`) <> _utf8mb4''))),
  CONSTRAINT `chk_resena_estrellas` CHECK ((`calificacion_estrellas` between 1 and 5))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `t_resena`
--

/*!40000 ALTER TABLE `t_resena` DISABLE KEYS */;
/*!40000 ALTER TABLE `t_resena` ENABLE KEYS */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `trg_resena_bi` BEFORE INSERT ON `t_resena` FOR EACH ROW BEGIN
    IF NOT EXISTS (SELECT 1 FROM t_obra WHERE id_obra = NEW.id_obra AND estado = 'CERRADA') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Solo se califica una obra CERRADA';
    END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `trg_resena_ai` AFTER INSERT ON `t_resena` FOR EACH ROW BEGIN
    DECLARE v_entidad INT;
    SET v_entidad = (
        SELECT se.id_entidad
          FROM t_obra o
          JOIN t_cotizacion c         ON c.id_cotizacion = o.id_cotizacion
          JOIN t_solicitud_entidad se ON se.id_solicitud_entidad = c.id_solicitud_entidad
         WHERE o.id_obra = NEW.id_obra);

    UPDATE t_entidad
       SET calificacion_promedio = (
             SELECT ROUND(AVG(r.calificacion_estrellas), 1)
               FROM t_resena r
               JOIN t_obra o               ON o.id_obra = r.id_obra
               JOIN t_cotizacion c         ON c.id_cotizacion = o.id_cotizacion
               JOIN t_solicitud_entidad se ON se.id_solicitud_entidad = c.id_solicitud_entidad
              WHERE se.id_entidad = v_entidad)
     WHERE id_entidad = v_entidad;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Table structure for table `t_rol`
--

DROP TABLE IF EXISTS `t_rol`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `t_rol` (
  `id_rol` int NOT NULL AUTO_INCREMENT,
  `nombre_rol` varchar(50) NOT NULL,
  `descripcion` varchar(150) DEFAULT NULL,
  PRIMARY KEY (`id_rol`),
  UNIQUE KEY `uq_rol_nombre` (`nombre_rol`),
  CONSTRAINT `chk_rol_nombre_formato` CHECK (regexp_like(`nombre_rol`,_utf8mb4'^[A-Z_]+$',_utf8mb4'c'))
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `t_rol`
--

/*!40000 ALTER TABLE `t_rol` DISABLE KEYS */;
INSERT INTO `t_rol` VALUES (1,'CLIENTE','Persona natural o jurídica que solicita y sigue obras'),(2,'ADMIN_ENTIDAD','Administrador de una entidad contratista'),(3,'LIDER_OBRA','Trabajador que lidera la ejecución de una obra'),(4,'TRABAJADOR','Trabajador de una entidad asignado a actividades'),(5,'SUPER_ADMIN','Gestiona entidades, cuentas, catálogos y parámetros');
/*!40000 ALTER TABLE `t_rol` ENABLE KEYS */;

--
-- Table structure for table `t_solicitud`
--

DROP TABLE IF EXISTS `t_solicitud`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `t_solicitud` (
  `id_solicitud` int NOT NULL AUTO_INCREMENT,
  `id_cliente` int NOT NULL,
  `tipo_obra` varchar(150) NOT NULL,
  `descripcion` varchar(1000) NOT NULL,
  `presupuesto_estimado` decimal(12,2) NOT NULL,
  `direccion_obra` varchar(200) NOT NULL,
  `fecha_creacion` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_solicitud`),
  KEY `fk_solicitud_cliente` (`id_cliente`),
  CONSTRAINT `fk_solicitud_cliente` FOREIGN KEY (`id_cliente`) REFERENCES `t_cliente` (`id_cliente`),
  CONSTRAINT `chk_solicitud_descripcion` CHECK ((trim(`descripcion`) <> _utf8mb4'')),
  CONSTRAINT `chk_solicitud_direccion` CHECK ((trim(`direccion_obra`) <> _utf8mb4'')),
  CONSTRAINT `chk_solicitud_presupuesto` CHECK ((`presupuesto_estimado` > 0)),
  CONSTRAINT `chk_solicitud_tipo_obra` CHECK ((trim(`tipo_obra`) <> _utf8mb4''))
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `t_solicitud`
--

/*!40000 ALTER TABLE `t_solicitud` DISABLE KEYS */;
INSERT INTO `t_solicitud` VALUES (1,2,'Remodelación de baño','Cambiar enchape de piso y muros, sanitario y mueble de lavamanos. Baño de 2,5 x 1,8 m.',18000000.00,'Cra. 13 # 58-24, Chapinero','2026-11-28 01:13:30'),(2,2,'Remodelación de cocina','Mesón en cuarzo, gabinetes superiores e inferiores y enchape de salpicadero.',30000000.00,'Cl. 140 # 11-45, Usaquén','2026-11-28 01:13:31'),(3,2,'Pintura de apartamento','Pintura de muros y techos, 3 habitaciones, sala y comedor. 85 m².',6500000.00,'Cra. 19 # 39-20, Teusaquillo','2026-11-28 01:13:31'),(6,49,'Ampliación de segundo piso','Construir dos habitaciones y un baño sobre la placa actual. Casa de un piso en buen estado.',68000000.00,'Calle 72 # 80-15, Engativá','2026-11-28 16:27:32'),(7,49,'Cambio de redes eléctricas','Renovar el cableado y el tablero de un apartamento de 70 m2 con 25 años de uso.',7500000.00,'Carrera 50 # 26-40, Teusaquillo','2026-11-28 16:27:32'),(8,50,'Pintura y drywall de oficina','Dividir la oficina con un muro en drywall y pintar 120 m2.',9800000.00,'Calle 100 # 19-61, Usaquén','2026-11-28 16:27:32'),(9,51,'Enchape de terraza','Impermeabilizar y enchapar una terraza de 18 m2.',4500000.00,'Carrera 7 # 140-30, Cedritos','2026-11-28 16:27:33');
/*!40000 ALTER TABLE `t_solicitud` ENABLE KEYS */;

--
-- Table structure for table `t_solicitud_entidad`
--

DROP TABLE IF EXISTS `t_solicitud_entidad`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `t_solicitud_entidad` (
  `id_solicitud_entidad` int NOT NULL AUTO_INCREMENT,
  `id_solicitud` int NOT NULL,
  `id_entidad` int NOT NULL,
  `estado` varchar(15) NOT NULL DEFAULT 'PENDIENTE',
  `fecha_envio` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `fecha_limite_respuesta` datetime DEFAULT NULL,
  `motivo_rechazo` varchar(300) DEFAULT NULL,
  PRIMARY KEY (`id_solicitud_entidad`),
  UNIQUE KEY `uq_solicitud_entidad` (`id_solicitud`,`id_entidad`),
  KEY `ix_solicitud_entidad_entidad` (`id_entidad`,`estado`),
  KEY `ix_solicitud_entidad_limite` (`estado`,`fecha_limite_respuesta`),
  CONSTRAINT `fk_solicitud_entidad_entidad` FOREIGN KEY (`id_entidad`) REFERENCES `t_entidad` (`id_entidad`),
  CONSTRAINT `fk_solicitud_entidad_solicitud` FOREIGN KEY (`id_solicitud`) REFERENCES `t_solicitud` (`id_solicitud`),
  CONSTRAINT `chk_solicitud_entidad_estado` CHECK ((`estado` in (_utf8mb4'PENDIENTE',_utf8mb4'APROBADA',_utf8mb4'RECHAZADA',_utf8mb4'EXPIRADA',_utf8mb4'CANCELADA'))),
  CONSTRAINT `chk_solicitud_entidad_limite` CHECK (((`estado` not in (_utf8mb4'PENDIENTE',_utf8mb4'APROBADA')) or (`fecha_limite_respuesta` is not null))),
  CONSTRAINT `chk_solicitud_entidad_motivo` CHECK (((`estado` <> _utf8mb4'RECHAZADA') or (`motivo_rechazo` is not null)))
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `t_solicitud_entidad`
--

/*!40000 ALTER TABLE `t_solicitud_entidad` DISABLE KEYS */;
INSERT INTO `t_solicitud_entidad` VALUES (1,1,2,'APROBADA','2026-11-28 01:13:30','2026-12-05 01:13:30',NULL),(2,2,2,'APROBADA','2026-11-28 01:13:31','2026-12-05 01:13:31',NULL),(3,2,3,'APROBADA','2026-11-28 01:13:31','2026-12-05 01:13:31',NULL),(5,6,5,'APROBADA','2026-11-28 16:27:32','2026-12-05 16:27:32',NULL),(6,6,2,'PENDIENTE','2026-11-28 16:27:32','2026-12-05 16:27:32',NULL),(7,6,9,'PENDIENTE','2026-11-28 16:27:32','2026-12-05 16:27:32',NULL),(8,7,6,'APROBADA','2026-11-28 16:27:32','2026-12-05 16:27:32',NULL),(9,7,8,'PENDIENTE','2026-11-28 16:27:32','2026-12-05 16:27:32',NULL),(10,7,7,'PENDIENTE','2026-11-28 16:27:32','2026-12-05 16:27:32',NULL),(11,8,3,'APROBADA','2026-11-28 16:27:32','2026-12-05 16:27:33',NULL),(12,9,2,'APROBADA','2026-11-28 16:27:33','2026-12-05 16:27:33',NULL);
/*!40000 ALTER TABLE `t_solicitud_entidad` ENABLE KEYS */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `trg_solicitud_entidad_bi` BEFORE INSERT ON `t_solicitud_entidad` FOR EACH ROW BEGIN
    IF NOT EXISTS (SELECT 1 FROM t_entidad WHERE id_entidad = NEW.id_entidad
                      AND estado_verificacion = 'VERIFICADA') THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Solo se pueden enviar solicitudes a entidades VERIFICADAS';
    END IF;
    IF NEW.estado <> 'PENDIENTE' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Una solicitud a entidad nace en estado PENDIENTE';
    END IF;
    SET NEW.fecha_envio = NOW();
    SET NEW.fecha_limite_respuesta =
        NOW() + INTERVAL fn_parametro_entero('DIAS_RESPUESTA_ENTIDAD') DAY;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `trg_solicitud_entidad_bu` BEFORE UPDATE ON `t_solicitud_entidad` FOR EACH ROW BEGIN
    DECLARE v_msg VARCHAR(128);
    IF NEW.estado <> OLD.estado THEN
        IF NOT (   (OLD.estado = 'PENDIENTE' AND NEW.estado IN
                        ('APROBADA', 'RECHAZADA', 'EXPIRADA', 'CANCELADA'))
                OR (OLD.estado = 'APROBADA'  AND NEW.estado IN ('EXPIRADA', 'CANCELADA'))) THEN
            SET v_msg = CONCAT('Transición no permitida en t_solicitud_entidad: ',
                               OLD.estado, ' -> ', NEW.estado);
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_msg;
        END IF;
        IF NEW.estado = 'APROBADA' THEN
            SET NEW.fecha_limite_respuesta =
                NOW() + INTERVAL fn_parametro_entero('DIAS_RESPUESTA_ENTIDAD') DAY;
        END IF;
    END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Table structure for table `t_tipo_evidencia`
--

DROP TABLE IF EXISTS `t_tipo_evidencia`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `t_tipo_evidencia` (
  `codigo` varchar(20) NOT NULL,
  `descripcion` varchar(100) DEFAULT NULL,
  `tamano_max_mb` decimal(6,2) NOT NULL,
  PRIMARY KEY (`codigo`),
  CONSTRAINT `chk_tipo_evidencia_codigo` CHECK (regexp_like(`codigo`,_utf8mb4'^[A-Z_]+$',_utf8mb4'c')),
  CONSTRAINT `chk_tipo_evidencia_tamano` CHECK ((`tamano_max_mb` > 0))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `t_tipo_evidencia`
--

/*!40000 ALTER TABLE `t_tipo_evidencia` DISABLE KEYS */;
INSERT INTO `t_tipo_evidencia` VALUES ('DOCUMENTO','Documento (PDF, planos, actas)',20.00),('FOTO','Fotografía',10.00),('VIDEO','Video',100.00);
/*!40000 ALTER TABLE `t_tipo_evidencia` ENABLE KEYS */;

--
-- Table structure for table `t_tipo_novedad`
--

DROP TABLE IF EXISTS `t_tipo_novedad`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `t_tipo_novedad` (
  `codigo` varchar(30) NOT NULL,
  `descripcion` varchar(150) DEFAULT NULL,
  `permite_extension` tinyint(1) NOT NULL DEFAULT '0',
  `requiere_adjunto` tinyint(1) NOT NULL DEFAULT '0',
  `es_interna` tinyint(1) NOT NULL DEFAULT '0',
  `autor_permitido` varchar(10) NOT NULL DEFAULT 'LIDER',
  PRIMARY KEY (`codigo`),
  CONSTRAINT `chk_tipo_novedad_autor` CHECK ((`autor_permitido` in (_utf8mb4'LIDER',_utf8mb4'CLIENTE',_utf8mb4'AMBOS'))),
  CONSTRAINT `chk_tipo_novedad_codigo` CHECK (regexp_like(`codigo`,_utf8mb4'^[A-Z_]+$',_utf8mb4'c')),
  CONSTRAINT `chk_tipo_novedad_extension_lider` CHECK (((0 = `permite_extension`) or (`autor_permitido` = _utf8mb4'LIDER'))),
  CONSTRAINT `chk_tipo_novedad_interna_lider` CHECK (((0 = `es_interna`) or (`autor_permitido` = _utf8mb4'LIDER')))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `t_tipo_novedad`
--

/*!40000 ALTER TABLE `t_tipo_novedad` DISABLE KEYS */;
INSERT INTO `t_tipo_novedad` VALUES ('ACCIDENTE','Accidente en la obra',1,1,0,'LIDER'),('AUSENCIA_PERSONAL','Ausencia de personal',1,0,1,'LIDER'),('CAMBIO_ALCANCE','Cambio en el alcance del trabajo',1,0,0,'LIDER'),('CLIMA','Condiciones climáticas que afectan la obra',1,1,0,'LIDER'),('DANO_EQUIPO','Daño de equipo o herramienta',0,1,0,'LIDER'),('FALTA_MATERIAL','Falta o retraso de materiales',1,0,1,'LIDER'),('OBSERVACION_CLIENTE','Observación o reclamo del cliente',0,1,0,'CLIENTE'),('OTRO','Otra novedad',0,0,0,'AMBOS');
/*!40000 ALTER TABLE `t_tipo_novedad` ENABLE KEYS */;

--
-- Table structure for table `t_trabajador`
--

DROP TABLE IF EXISTS `t_trabajador`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `t_trabajador` (
  `id_trabajador` int NOT NULL AUTO_INCREMENT,
  `id_usuario` int NOT NULL,
  `id_entidad` int NOT NULL,
  `nombre` varchar(80) NOT NULL,
  `foto_url` varchar(255) NOT NULL,
  `es_lider` tinyint(1) NOT NULL DEFAULT '0',
  `estado` varchar(10) NOT NULL DEFAULT 'ACTIVO',
  PRIMARY KEY (`id_trabajador`),
  UNIQUE KEY `uq_trabajador_usuario` (`id_usuario`),
  KEY `fk_trabajador_entidad` (`id_entidad`),
  CONSTRAINT `fk_trabajador_entidad` FOREIGN KEY (`id_entidad`) REFERENCES `t_entidad` (`id_entidad`),
  CONSTRAINT `fk_trabajador_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `t_usuario` (`id_usuario`),
  CONSTRAINT `chk_trabajador_estado` CHECK ((`estado` in (_utf8mb4'ACTIVO',_utf8mb4'RETIRADO'))),
  CONSTRAINT `chk_trabajador_foto` CHECK ((trim(`foto_url`) <> _utf8mb4'')),
  CONSTRAINT `chk_trabajador_nombre` CHECK ((trim(`nombre`) <> _utf8mb4''))
) ENGINE=InnoDB AUTO_INCREMENT=22 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `t_trabajador`
--

/*!40000 ALTER TABLE `t_trabajador` DISABLE KEYS */;
INSERT INTO `t_trabajador` VALUES (1,7,2,'Laura Torres','trabajadores/4Q4UZyGBwq1JmJOhWmjI3PVYEc1vNi90zaxVmkkX.png',1,'ACTIVO'),(2,8,2,'Carlos Rojas','trabajadores/JYclCBu7aChRLOYNpHjzz39YJ6Xhtyu7YjL5AJS9.png',0,'ACTIVO'),(3,9,2,'Pedro Gómez','trabajadores/zFcHYyLvddvRrAREbJ6vmMjowgwRnPBhGBfdU3Jb.png',0,'ACTIVO'),(21,130,3,'Diana Ruiz','trabajadores/4Q4UZyGBwq1JmJOhWmjI3PVYEc1vNi90zaxVmkkX.png',1,'ACTIVO');
/*!40000 ALTER TABLE `t_trabajador` ENABLE KEYS */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `trg_trabajador_bi` BEFORE INSERT ON `t_trabajador` FOR EACH ROW BEGIN
    IF NOT EXISTS (SELECT 1 FROM t_entidad WHERE id_entidad = NEW.id_entidad
                      AND estado_verificacion = 'VERIFICADA') THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'La entidad no está VERIFICADA: no puede vincular trabajadores';
    END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `trg_trabajador_bu` BEFORE UPDATE ON `t_trabajador` FOR EACH ROW BEGIN
    IF NEW.id_entidad <> OLD.id_entidad AND NOT EXISTS (
        SELECT 1 FROM t_entidad WHERE id_entidad = NEW.id_entidad
           AND estado_verificacion = 'VERIFICADA') THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'La entidad no está VERIFICADA: no puede vincular trabajadores';
    END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Table structure for table `t_usuario`
--

DROP TABLE IF EXISTS `t_usuario`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `t_usuario` (
  `id_usuario` int NOT NULL AUTO_INCREMENT,
  `correo` varchar(100) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `id_rol` int NOT NULL,
  `acepta_tratamiento_datos` tinyint(1) NOT NULL DEFAULT '0',
  `fecha_aceptacion_datos` datetime DEFAULT NULL,
  `version_politica` varchar(10) DEFAULT NULL,
  `debe_cambiar_password` tinyint(1) NOT NULL DEFAULT '0',
  `estado` varchar(15) NOT NULL DEFAULT 'ACTIVO',
  `fecha_registro` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_usuario`),
  UNIQUE KEY `uq_usuario_correo` (`correo`),
  KEY `fk_usuario_rol` (`id_rol`),
  KEY `ix_usuario_estado` (`estado`),
  CONSTRAINT `fk_usuario_rol` FOREIGN KEY (`id_rol`) REFERENCES `t_rol` (`id_rol`),
  CONSTRAINT `chk_usuario_aceptacion_datos` CHECK ((`acepta_tratamiento_datos` = ((`fecha_aceptacion_datos` is not null) and (`version_politica` is not null)))),
  CONSTRAINT `chk_usuario_correo_formato` CHECK (regexp_like(`correo`,_utf8mb4'^[a-z0-9._%+-]+@[a-z0-9.-]+[.][a-z]{2,}$',_utf8mb4'c')),
  CONSTRAINT `chk_usuario_estado` CHECK ((`estado` in (_utf8mb4'ACTIVO',_utf8mb4'SUSPENDIDO'))),
  CONSTRAINT `chk_usuario_hash_longitud` CHECK ((char_length(`password_hash`) >= 60))
) ENGINE=InnoDB AUTO_INCREMENT=131 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `t_usuario`
--

/*!40000 ALTER TABLE `t_usuario` DISABLE KEYS */;
INSERT INTO `t_usuario` VALUES (1,'ejemplo@gmail.com','$2y$12$xZx9KdIcMexZ4PDbLgbJrOGB.bnTwaXtzXgPgdwqB1KgglIzYfgJa',1,1,'2026-11-28 01:10:41','1.0',0,'ACTIVO','2026-11-28 01:10:42'),(2,'ejemplo1@gmail.com','$2y$12$.UAxu47o9a/C3B0XwhJrV.hqd8WthDI.zrGb2/2D.m7q5xtrSTnHa',2,1,'2026-11-28 01:11:46','1.0',0,'ACTIVO','2026-11-28 01:11:47'),(3,'admin@demo.co','$2y$12$3.0/cj2Q0vJi7H8cHfx11eeImWaeEtUYoU832qsKhul49mlUZh2be',5,1,'2026-11-28 01:13:29','1.0',0,'ACTIVO','2026-11-28 01:13:29'),(4,'andina@demo.co','$2y$12$mJHSfx/lg2d5DZbrY8YpeeIXmNC0H5apq9nABLHLB4bEYV5kPKTPm',2,1,'2026-11-28 01:13:29','1.0',0,'ACTIVO','2026-11-28 01:13:29'),(5,'habitat@demo.co','$2y$12$qcpVUN1RD8JdqdVJYcHsf.Kia0Pd65gQo5KEnYX5RfJwo3Fe8jiLK',2,1,'2026-11-28 01:13:29','1.0',0,'ACTIVO','2026-11-28 01:13:29'),(6,'cubierta@demo.co','$2y$12$dWsAQUSWLNaGg1BsQQO82uYJK1r6tihfWgO/8JIMx6jVfFIjupR5m',2,1,'2026-11-28 01:13:29','1.0',0,'ACTIVO','2026-11-28 01:13:29'),(7,'laura@demo.co','$2y$12$PMjw2t31CxPK/xcGc7L5OOuGjMLvQIOIe8ljV8REUY/jIpeTxyg7G',4,1,'2026-11-28 01:13:29','1.0',0,'ACTIVO','2026-11-28 01:13:30'),(8,'carlos@demo.co','$2y$12$newJHj3a.ZWlsfwKQRmYNusvlfRD1OvDcZAueIlc5LSBUvViGUExK',4,1,'2026-11-28 01:13:30','1.0',0,'ACTIVO','2026-11-28 01:13:30'),(9,'pedro@demo.co','$2y$12$lI6T8To0luTdzlbqb2xDcOMtEaJA5cJrXywcIUqKc5mWlONjwg9Fm',4,1,'2026-11-28 01:13:30','1.0',0,'ACTIVO','2026-11-28 01:13:30'),(10,'camila@demo.co','$2y$12$YA2TAWJhFqgMoUerSI06eOssBps9WwuhWk42eZO1R14/vYc1ekRZa',1,1,'2026-11-28 01:13:30','1.0',0,'ACTIVO','2026-11-28 01:13:30'),(11,'constructora.sabana@demo.co','$2y$12$BsXldV6a5KUVznFXdrAwQee.ayfgRCCoam4GxFO02e2mr8pA8aNWm',2,1,'2026-11-28 01:15:11','1.0',0,'ACTIVO','2026-11-28 01:15:12'),(12,'electricos.rv@demo.co','$2y$12$MgH7LzSmKPAby1/huhahlO5BkiRPPqePho0Z1QqsKHt8/R9urk5rG',2,1,'2026-11-28 01:15:12','1.0',0,'ACTIVO','2026-11-28 01:15:12'),(13,'plomeria.express@demo.co','$2y$12$iTaT.eq3KT/Iz09t1D22M.W972b8qZZt1F1b15VP.Mjiti4eq.Ji2',2,1,'2026-11-28 01:15:12','1.0',0,'ACTIVO','2026-11-28 01:15:12'),(14,'drywall.pro@demo.co','$2y$12$8a0syaiBXACljO9tcVn5RuKu1zjKjaJEpEYe38BqE16scrKv/j.Yu',2,1,'2026-11-28 01:15:12','1.0',0,'ACTIVO','2026-11-28 01:15:12'),(15,'pisos.acabados@demo.co','$2y$12$sA1mRI5pwnTXfyQNF1od3OAaZDyWoi3ecUu0R2xCUTx55Qoy13rFa',2,1,'2026-11-28 01:15:12','1.0',0,'ACTIVO','2026-11-28 01:15:13'),(98,'obras.rapidas@demo.co','$2y$12$fkCwFoFKXY/XMbDktCq.Ou9pLn2Q9a9ZVtNgW.5ayUm.wYjkKASIm',2,1,'2026-11-28 02:58:40','1.0',0,'ACTIVO','2026-11-28 02:58:40'),(99,'construcciones.valle@demo.co','$2y$12$Bg2zr1v19K0aqRwSigDCAuMF0vUf835ba446NY2BlD9eAhm2lRXcG',2,1,'2026-11-28 02:58:40','1.0',0,'ACTIVO','2026-11-28 02:58:41'),(100,'acabados.premium@demo.co','$2y$12$FVaCVMz0vi2gZdNyNBSuP.opnt2eDjJ8cFClMZNipIbDqRQZwW5he',2,1,'2026-11-28 02:58:41','1.0',0,'ACTIVO','2026-11-28 02:58:41'),(101,'remodelar.ya@demo.co','$2y$12$/eFR6CiHLF2cWE7tOoIdzuH935DV5BUMYA7Yn4.D/jYoKY1kY7B/a',2,1,'2026-11-28 02:58:42','1.0',0,'ACTIVO','2026-11-28 02:58:42'),(102,'distribuciones.jr@demo.co','$2y$12$cps/VtlU.LAtYilfA5Ij3uHD1OTw8.9SNH3LhRsvsx5T/JlzE7o/S',2,1,'2026-11-28 02:58:42','1.0',0,'ACTIVO','2026-11-28 02:58:42'),(125,'yimialejandro2006@gmail.com','$2y$12$XYw5ayUaBUB13bPnQoRQRuZdCOaGGS0jOVGIuhwWF4EqGQlQJXQPK',1,1,'2026-11-28 15:42:19','1.0',0,'ACTIVO','2026-11-28 15:42:19'),(126,'obracontrol210@gmail.com','$2y$12$46IyRwp3y6pSTaillpQyGO1UqxnVQy8le6ORBM0XoiAKqBBDmsn..',1,1,'2026-11-28 15:42:19','1.0',0,'ACTIVO','2026-11-28 15:42:20'),(127,'julian@demo.co','$2y$12$9Bg8qZ4zaUoPHM68BDHdb.xXbOsDeKMslEJNwFhdPvrF5PvFbOjW.',1,1,'2026-11-28 16:27:31','1.0',0,'ACTIVO','2026-11-28 16:27:31'),(128,'mariana@demo.co','$2y$12$xWsdSHdBs.RaixhEDUaZoOHp3ImB6rEWpx8HmuAB61hCTNO55q.Sm',1,1,'2026-11-28 16:27:31','1.0',0,'ACTIVO','2026-11-28 16:27:31'),(129,'andres@demo.co','$2y$12$tzmXl5cbxBcH/Jieov60iuMl4O/67LthsQLlZsya0mWsACTabir5O',1,1,'2026-11-28 16:27:32','1.0',0,'ACTIVO','2026-11-28 16:27:32'),(130,'diana@demo.co','$2y$12$agIk3X6aTcy34.4exeyTjuZQg1T16VM8kTZx7mYLwjlB3vxO45W2S',4,1,'2026-11-28 16:27:32','1.0',0,'ACTIVO','2026-11-28 16:27:32');
/*!40000 ALTER TABLE `t_usuario` ENABLE KEYS */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `trg_usuario_bi` BEFORE INSERT ON `t_usuario` FOR EACH ROW BEGIN
    SET NEW.correo = LOWER(TRIM(NEW.correo));
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `trg_usuario_bu` BEFORE UPDATE ON `t_usuario` FOR EACH ROW BEGIN
    SET NEW.correo = LOWER(TRIM(NEW.correo));
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Temporary view structure for view `v_actividades_trabajador`
--

DROP TABLE IF EXISTS `v_actividades_trabajador`;
/*!50001 DROP VIEW IF EXISTS `v_actividades_trabajador`*/;
SET @saved_cs_client     = @@character_set_client;
/*!50503 SET character_set_client = utf8mb4 */;
/*!50001 CREATE VIEW `v_actividades_trabajador` AS SELECT 
 1 AS `id_trabajador`,
 1 AS `id_obra`,
 1 AS `id_actividad`,
 1 AS `nombre`,
 1 AS `fecha_inicio`,
 1 AS `fecha_fin`,
 1 AS `estado`,
 1 AS `rol_en_actividad`*/;
SET character_set_client = @saved_cs_client;

--
-- Temporary view structure for view `v_actividades_vencidas`
--

DROP TABLE IF EXISTS `v_actividades_vencidas`;
/*!50001 DROP VIEW IF EXISTS `v_actividades_vencidas`*/;
SET @saved_cs_client     = @@character_set_client;
/*!50503 SET character_set_client = utf8mb4 */;
/*!50001 CREATE VIEW `v_actividades_vencidas` AS SELECT 
 1 AS `id_obra`,
 1 AS `id_actividad`,
 1 AS `nombre`,
 1 AS `fecha_fin`,
 1 AS `estado`,
 1 AS `dias_vencida`*/;
SET character_set_client = @saved_cs_client;

--
-- Temporary view structure for view `v_bitacora_procesos`
--

DROP TABLE IF EXISTS `v_bitacora_procesos`;
/*!50001 DROP VIEW IF EXISTS `v_bitacora_procesos`*/;
SET @saved_cs_client     = @@character_set_client;
/*!50503 SET character_set_client = utf8mb4 */;
/*!50001 CREATE VIEW `v_bitacora_procesos` AS SELECT 
 1 AS `proceso`,
 1 AS `fecha_inicio`,
 1 AS `fecha_fin`,
 1 AS `filas_afectadas`,
 1 AS `resultado`,
 1 AS `mensaje`*/;
SET character_set_client = @saved_cs_client;

--
-- Temporary view structure for view `v_entidades_verificadas`
--

DROP TABLE IF EXISTS `v_entidades_verificadas`;
/*!50001 DROP VIEW IF EXISTS `v_entidades_verificadas`*/;
SET @saved_cs_client     = @@character_set_client;
/*!50503 SET character_set_client = utf8mb4 */;
/*!50001 CREATE VIEW `v_entidades_verificadas` AS SELECT 
 1 AS `id_entidad`,
 1 AS `razon_social`,
 1 AS `descripcion`,
 1 AS `telefono_contacto`,
 1 AS `calificacion_promedio`,
 1 AS `trabajadores_activos`*/;
SET character_set_client = @saved_cs_client;

--
-- Temporary view structure for view `v_estado_solicitud`
--

DROP TABLE IF EXISTS `v_estado_solicitud`;
/*!50001 DROP VIEW IF EXISTS `v_estado_solicitud`*/;
SET @saved_cs_client     = @@character_set_client;
/*!50503 SET character_set_client = utf8mb4 */;
/*!50001 CREATE VIEW `v_estado_solicitud` AS SELECT 
 1 AS `id_solicitud`,
 1 AS `id_cliente`,
 1 AS `tipo_obra`,
 1 AS `fecha_creacion`,
 1 AS `estado`*/;
SET character_set_client = @saved_cs_client;

--
-- Temporary view structure for view `v_insumos_obra`
--

DROP TABLE IF EXISTS `v_insumos_obra`;
/*!50001 DROP VIEW IF EXISTS `v_insumos_obra`*/;
SET @saved_cs_client     = @@character_set_client;
/*!50503 SET character_set_client = utf8mb4 */;
/*!50001 CREATE VIEW `v_insumos_obra` AS SELECT 
 1 AS `id_obra`,
 1 AS `material`,
 1 AS `tipo`,
 1 AS `unidad_medida`,
 1 AS `detalle`,
 1 AS `cantidad`*/;
SET character_set_client = @saved_cs_client;

--
-- Temporary view structure for view `v_resumen_obra`
--

DROP TABLE IF EXISTS `v_resumen_obra`;
/*!50001 DROP VIEW IF EXISTS `v_resumen_obra`*/;
SET @saved_cs_client     = @@character_set_client;
/*!50503 SET character_set_client = utf8mb4 */;
/*!50001 CREATE VIEW `v_resumen_obra` AS SELECT 
 1 AS `id_obra`,
 1 AS `estado`,
 1 AS `porcentaje_avance`,
 1 AS `fecha_inicio`,
 1 AS `fecha_fin_estimada`,
 1 AS `id_solicitud`,
 1 AS `tipo_obra`,
 1 AS `direccion_obra`,
 1 AS `id_cliente`,
 1 AS `cliente`,
 1 AS `id_entidad`,
 1 AS `entidad`,
 1 AS `id_lider`,
 1 AS `lider`,
 1 AS `id_cotizacion`,
 1 AS `monto_total`,
 1 AS `novedades_abiertas`*/;
SET character_set_client = @saved_cs_client;

--
-- Dumping events for database 'obracontrol'
--
/*!50106 SET @save_time_zone= @@TIME_ZONE */ ;
/*!50106 DROP EVENT IF EXISTS `ev_actualizar_avance_obras` */;
DELIMITER ;;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;;
/*!50003 SET character_set_client  = utf8mb4 */ ;;
/*!50003 SET character_set_results = utf8mb4 */ ;;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;;
/*!50003 SET @saved_time_zone      = @@time_zone */ ;;
/*!50003 SET time_zone             = 'SYSTEM' */ ;;
/*!50106 CREATE*/ /*!50117 DEFINER=`root`@`localhost`*/ /*!50106 EVENT `ev_actualizar_avance_obras` ON SCHEDULE EVERY 1 DAY STARTS '2026-11-29 00:10:00' ON COMPLETION PRESERVE ENABLE COMMENT 'Recalcula porcentaje_avance de las obras EN_EJECUCION' DO CALL sp_actualizar_avance_obras() */ ;;
/*!50003 SET time_zone             = @saved_time_zone */ ;;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;;
/*!50003 SET character_set_client  = @saved_cs_client */ ;;
/*!50003 SET character_set_results = @saved_cs_results */ ;;
/*!50003 SET collation_connection  = @saved_col_connection */ ;;
/*!50106 DROP EVENT IF EXISTS `ev_expirar_solicitudes` */;;
DELIMITER ;;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;;
/*!50003 SET character_set_client  = utf8mb4 */ ;;
/*!50003 SET character_set_results = utf8mb4 */ ;;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;;
/*!50003 SET @saved_time_zone      = @@time_zone */ ;;
/*!50003 SET time_zone             = 'SYSTEM' */ ;;
/*!50106 CREATE*/ /*!50117 DEFINER=`root`@`localhost`*/ /*!50106 EVENT `ev_expirar_solicitudes` ON SCHEDULE EVERY 1 DAY STARTS '2026-11-29 00:05:00' ON COMPLETION PRESERVE ENABLE COMMENT 'Expira solicitudes a entidad vencidas y cancela sus cotizaciones pendientes' DO CALL sp_expirar_solicitudes() */ ;;
/*!50003 SET time_zone             = @saved_time_zone */ ;;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;;
/*!50003 SET character_set_client  = @saved_cs_client */ ;;
/*!50003 SET character_set_results = @saved_cs_results */ ;;
/*!50003 SET collation_connection  = @saved_col_connection */ ;;
/*!50106 DROP EVENT IF EXISTS `ev_limpiar_bitacora` */;;
DELIMITER ;;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;;
/*!50003 SET character_set_client  = utf8mb4 */ ;;
/*!50003 SET character_set_results = utf8mb4 */ ;;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;;
/*!50003 SET @saved_time_zone      = @@time_zone */ ;;
/*!50003 SET time_zone             = 'SYSTEM' */ ;;
/*!50106 CREATE*/ /*!50117 DEFINER=`root`@`localhost`*/ /*!50106 EVENT `ev_limpiar_bitacora` ON SCHEDULE EVERY 1 WEEK STARTS '2026-11-29 01:00:00' ON COMPLETION PRESERVE ENABLE COMMENT 'Borra registros de t_bitacora_proceso más viejos que el parámetro' DO CALL sp_limpiar_bitacora() */ ;;
/*!50003 SET time_zone             = @saved_time_zone */ ;;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;;
/*!50003 SET character_set_client  = @saved_cs_client */ ;;
/*!50003 SET character_set_results = @saved_cs_results */ ;;
/*!50003 SET collation_connection  = @saved_col_connection */ ;;
/*!50106 DROP EVENT IF EXISTS `ev_publicar_avances` */;;
DELIMITER ;;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;;
/*!50003 SET character_set_client  = utf8mb4 */ ;;
/*!50003 SET character_set_results = utf8mb4 */ ;;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;;
/*!50003 SET @saved_time_zone      = @@time_zone */ ;;
/*!50003 SET time_zone             = 'SYSTEM' */ ;;
/*!50106 CREATE*/ /*!50117 DEFINER=`root`@`localhost`*/ /*!50106 EVENT `ev_publicar_avances` ON SCHEDULE EVERY 1 DAY STARTS '2026-11-29 00:15:00' ON COMPLETION PRESERVE ENABLE COMMENT 'Marca como notificados los avances registrados' DO CALL sp_publicar_avances() */ ;;
/*!50003 SET time_zone             = @saved_time_zone */ ;;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;;
/*!50003 SET character_set_client  = @saved_cs_client */ ;;
/*!50003 SET character_set_results = @saved_cs_results */ ;;
/*!50003 SET collation_connection  = @saved_col_connection */ ;;
DELIMITER ;
/*!50106 SET TIME_ZONE= @save_time_zone */ ;

--
-- Dumping routines for database 'obracontrol'
--
/*!50003 DROP FUNCTION IF EXISTS `fn_parametro_entero` */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
CREATE DEFINER=`root`@`localhost` FUNCTION `fn_parametro_entero`(p_codigo VARCHAR(40)) RETURNS int
    READS SQL DATA
BEGIN
    DECLARE v_valor VARCHAR(100) DEFAULT NULL;
    DECLARE v_msg   VARCHAR(128);
    SELECT valor INTO v_valor FROM t_parametro WHERE codigo = p_codigo;
    IF v_valor IS NULL THEN
        SET v_msg = CONCAT('Falta el parámetro ', p_codigo, ' en t_parametro');
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_msg;
    END IF;
    RETURN CAST(v_valor AS SIGNED);
END ;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 DROP PROCEDURE IF EXISTS `sp_aceptar_cotizacion` */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_aceptar_cotizacion`(IN p_id_cotizacion INT)
BEGIN
    DECLARE v_se        INT DEFAULT NULL;
    DECLARE v_solicitud INT DEFAULT NULL;
    DECLARE v_bloqueo   INT;
    DECLARE v_msg       VARCHAR(128);

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        SET @oc_aceptando = NULL;
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    SELECT c.id_solicitud_entidad, se.id_solicitud INTO v_se, v_solicitud
      FROM t_cotizacion c
      JOIN t_solicitud_entidad se ON se.id_solicitud_entidad = c.id_solicitud_entidad
     WHERE c.id_cotizacion = p_id_cotizacion;
    IF v_se IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La cotización no existe';
    END IF;

    SELECT id_solicitud INTO v_bloqueo FROM t_solicitud
     WHERE id_solicitud = v_solicitud FOR UPDATE;

    IF EXISTS (SELECT 1 FROM t_cotizacion c
                 JOIN t_solicitud_entidad se ON se.id_solicitud_entidad = c.id_solicitud_entidad
                WHERE se.id_solicitud = v_solicitud AND c.estado = 'ACEPTADA') THEN
        SET v_msg = CONCAT('La solicitud ', v_solicitud, ' ya tiene una cotización aceptada');
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_msg;
    END IF;

    SET @oc_aceptando = p_id_cotizacion;      -- autoriza el cambio en trg_cotizacion_bu
    UPDATE t_cotizacion SET estado = 'ACEPTADA' WHERE id_cotizacion = p_id_cotizacion;
    SET @oc_aceptando = NULL;

    UPDATE t_cotizacion c
      JOIN t_solicitud_entidad se ON se.id_solicitud_entidad = c.id_solicitud_entidad
       SET c.estado = 'CANCELADA'
     WHERE se.id_solicitud = v_solicitud
       AND c.id_solicitud_entidad <> v_se
       AND c.estado IN ('PENDIENTE', 'RECHAZADA');

    UPDATE t_solicitud_entidad SET estado = 'CANCELADA'
     WHERE id_solicitud = v_solicitud
       AND id_solicitud_entidad <> v_se
       AND estado IN ('PENDIENTE', 'APROBADA');

    COMMIT;
END ;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 DROP PROCEDURE IF EXISTS `sp_actualizar_avance_obras` */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_actualizar_avance_obras`()
BEGIN
    DECLARE v_inicio DATETIME DEFAULT NOW();
    DECLARE v_filas  INT DEFAULT 0;
    DECLARE v_msg    VARCHAR(500);

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        GET DIAGNOSTICS CONDITION 1 v_msg = MESSAGE_TEXT;
        ROLLBACK;
        CALL sp_registrar_bitacora('ACTUALIZAR_AVANCE', v_inicio, 0, 'ERROR', v_msg);
        RESIGNAL;
    END;

    START TRANSACTION;

    UPDATE t_obra o
      LEFT JOIN (
            SELECT cr.id_obra,
                   ROUND(100 * SUM(CASE WHEN a.estado = 'COMPLETADA'
                                        THEN DATEDIFF(a.fecha_fin, a.fecha_inicio) + 1
                                        ELSE 0 END)
                         / NULLIF(SUM(DATEDIFF(a.fecha_fin, a.fecha_inicio) + 1), 0), 2) AS pct
              FROM t_actividad a
              JOIN t_cronograma cr ON cr.id_cronograma = a.id_cronograma
             WHERE cr.estado = 'PUBLICADO'
             GROUP BY cr.id_obra) x ON x.id_obra = o.id_obra
       SET o.porcentaje_avance = COALESCE(x.pct, 0)
     WHERE o.estado = 'EN_EJECUCION';
    SET v_filas = ROW_COUNT();

    COMMIT;

    CALL sp_registrar_bitacora('ACTUALIZAR_AVANCE', v_inicio, v_filas, 'OK',
                               CONCAT(v_filas, ' obra(s) con porcentaje cambiado'));
END ;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 DROP PROCEDURE IF EXISTS `sp_expirar_solicitudes` */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_expirar_solicitudes`()
BEGIN
    DECLARE v_inicio DATETIME DEFAULT NOW();
    DECLARE v_filas  INT DEFAULT 0;
    DECLARE v_msg    VARCHAR(500);

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        GET DIAGNOSTICS CONDITION 1 v_msg = MESSAGE_TEXT;
        ROLLBACK;
        DROP TEMPORARY TABLE IF EXISTS tmp_vencidas;
        CALL sp_registrar_bitacora('EXPIRAR_SOLICITUDES', v_inicio, 0, 'ERROR', v_msg);
        RESIGNAL;
    END;

    START TRANSACTION;

    -- tabla temporal: MySQL no deja actualizar una tabla filtrando con
    -- una subconsulta sobre esa misma tabla
    DROP TEMPORARY TABLE IF EXISTS tmp_vencidas;
    CREATE TEMPORARY TABLE tmp_vencidas AS
    SELECT se.id_solicitud_entidad
      FROM t_solicitud_entidad se
     WHERE se.estado IN ('PENDIENTE', 'APROBADA')
       AND se.fecha_limite_respuesta < NOW()
       AND NOT EXISTS (SELECT 1 FROM t_cotizacion c
                        WHERE c.id_solicitud_entidad = se.id_solicitud_entidad
                          AND c.estado IN ('ACEPTADA', 'SIN_ACUERDO'));

    UPDATE t_cotizacion SET estado = 'CANCELADA'
     WHERE estado = 'PENDIENTE'
       AND id_solicitud_entidad IN (SELECT id_solicitud_entidad FROM tmp_vencidas);

    UPDATE t_solicitud_entidad SET estado = 'EXPIRADA'
     WHERE id_solicitud_entidad IN (SELECT id_solicitud_entidad FROM tmp_vencidas);
    SET v_filas = ROW_COUNT();

    DROP TEMPORARY TABLE tmp_vencidas;
    COMMIT;

    CALL sp_registrar_bitacora('EXPIRAR_SOLICITUDES', v_inicio, v_filas, 'OK',
                               CONCAT(v_filas, ' solicitud(es) expirada(s)'));
END ;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 DROP PROCEDURE IF EXISTS `sp_limpiar_bitacora` */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_limpiar_bitacora`()
BEGIN
    DECLARE v_inicio DATETIME DEFAULT NOW();
    DECLARE v_dias   INT;
    DECLARE v_filas  INT DEFAULT 0;

    SET v_dias = fn_parametro_entero('DIAS_RETENCION_BITACORA');

    DELETE FROM t_bitacora_proceso
     WHERE fecha_inicio < NOW() - INTERVAL v_dias DAY;
    SET v_filas = ROW_COUNT();

    CALL sp_registrar_bitacora('LIMPIAR_BITACORA', v_inicio, v_filas, 'OK',
                               CONCAT(v_filas, ' registro(s) de más de ', v_dias, ' días borrado(s)'));
END ;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 DROP PROCEDURE IF EXISTS `sp_nueva_version_cronograma` */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_nueva_version_cronograma`(IN p_id_obra INT, OUT p_id_nuevo INT)
BEGIN
    DECLARE v_vigente   INT DEFAULT NULL;
    DECLARE v_act       INT;
    DECLARE v_nueva_act INT;
    DECLARE v_fin       BOOLEAN DEFAULT FALSE;
    DECLARE cur_act CURSOR FOR
        SELECT id_actividad FROM t_actividad WHERE id_cronograma = v_vigente
         ORDER BY id_actividad;
    DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_fin = TRUE;
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    SET v_vigente = (SELECT id_cronograma FROM t_cronograma
                      WHERE id_obra = p_id_obra AND estado = 'PUBLICADO');
    IF v_vigente IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La obra no tiene cronograma PUBLICADO para copiar';
    END IF;

    START TRANSACTION;

    INSERT INTO t_cronograma (id_obra) VALUES (p_id_obra);
    SET p_id_nuevo = LAST_INSERT_ID();

    OPEN cur_act;
    copiar: LOOP
        FETCH cur_act INTO v_act;
        IF v_fin THEN
            LEAVE copiar;
        END IF;

        INSERT INTO t_actividad (id_cronograma, nombre, descripcion, fecha_inicio, fecha_fin, estado)
        SELECT p_id_nuevo, nombre, descripcion, fecha_inicio, fecha_fin, estado
          FROM t_actividad WHERE id_actividad = v_act;
        SET v_nueva_act = LAST_INSERT_ID();

        INSERT INTO t_actividad_trabajador (id_actividad, id_trabajador, rol_en_actividad)
        SELECT v_nueva_act, id_trabajador, rol_en_actividad
          FROM t_actividad_trabajador WHERE id_actividad = v_act;
    END LOOP;
    CLOSE cur_act;

    COMMIT;
END ;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 DROP PROCEDURE IF EXISTS `sp_publicar_avances` */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_publicar_avances`()
BEGIN
    DECLARE v_inicio DATETIME DEFAULT NOW();
    DECLARE v_filas  INT DEFAULT 0;
    DECLARE v_msg    VARCHAR(500);

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        GET DIAGNOSTICS CONDITION 1 v_msg = MESSAGE_TEXT;
        ROLLBACK;
        CALL sp_registrar_bitacora('PUBLICAR_AVANCES', v_inicio, 0, 'ERROR', v_msg);
        RESIGNAL;
    END;

    START TRANSACTION;

    UPDATE t_avance_obra a
      JOIN t_obra o ON o.id_obra = a.id_obra
       SET a.porcentaje_registrado = o.porcentaje_avance,
           a.notificado            = TRUE,
           a.fecha_notificacion    = NOW()
     WHERE a.notificado = FALSE;
    SET v_filas = ROW_COUNT();

    COMMIT;

    CALL sp_registrar_bitacora('PUBLICAR_AVANCES', v_inicio, v_filas, 'OK',
                               CONCAT(v_filas, ' avance(s) publicado(s)'));
END ;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 DROP PROCEDURE IF EXISTS `sp_publicar_cronograma` */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_publicar_cronograma`(IN p_id_cronograma INT)
BEGIN
    DECLARE v_obra   INT DEFAULT NULL;
    DECLARE v_estado VARCHAR(12) DEFAULT NULL;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    SELECT id_obra, estado INTO v_obra, v_estado
      FROM t_cronograma WHERE id_cronograma = p_id_cronograma FOR UPDATE;

    IF v_estado IS NULL OR v_estado <> 'BORRADOR' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Solo se publica un cronograma en BORRADOR';
    END IF;
    IF NOT EXISTS (SELECT 1 FROM t_actividad WHERE id_cronograma = p_id_cronograma) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El cronograma no tiene actividades';
    END IF;
    IF EXISTS (SELECT 1 FROM t_actividad a
                WHERE a.id_cronograma = p_id_cronograma
                  AND NOT EXISTS (SELECT 1 FROM t_actividad_trabajador atr
                                   WHERE atr.id_actividad = a.id_actividad
                                     AND atr.rol_en_actividad = 'RESPONSABLE')) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Hay actividades sin trabajador RESPONSABLE';
    END IF;

    UPDATE t_cronograma SET estado = 'REEMPLAZADO'
     WHERE id_obra = v_obra AND estado = 'PUBLICADO';

    UPDATE t_cronograma SET estado = 'PUBLICADO', fecha_publicacion = CURRENT_TIMESTAMP
     WHERE id_cronograma = p_id_cronograma;

    COMMIT;
END ;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 DROP PROCEDURE IF EXISTS `sp_registrar_bitacora` */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_registrar_bitacora`(IN p_proceso VARCHAR(60), IN p_inicio DATETIME,
                                       IN p_filas INT, IN p_resultado VARCHAR(10),
                                       IN p_mensaje VARCHAR(500))
BEGIN
    INSERT INTO t_bitacora_proceso (proceso, fecha_inicio, fecha_fin,
                                    filas_afectadas, resultado, mensaje)
    VALUES (p_proceso, p_inicio, GREATEST(NOW(), p_inicio),
            COALESCE(p_filas, 0), p_resultado, p_mensaje);
END ;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 DROP PROCEDURE IF EXISTS `sp_validar_fechas_actividad` */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_validar_fechas_actividad`(IN p_id_cronograma INT,
                                             IN p_inicio DATE, IN p_fin DATE)
BEGIN
    DECLARE v_ini DATE;
    DECLARE v_fin DATE;
    DECLARE v_msg VARCHAR(128);
    SELECT o.fecha_inicio, o.fecha_fin_estimada INTO v_ini, v_fin
      FROM t_cronograma cr JOIN t_obra o ON o.id_obra = cr.id_obra
     WHERE cr.id_cronograma = p_id_cronograma;
    IF p_inicio < v_ini OR p_fin > v_fin THEN
        SET v_msg = CONCAT('La actividad debe estar entre ', v_ini, ' y ', v_fin);
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_msg;
    END IF;
END ;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 DROP PROCEDURE IF EXISTS `sp_validar_lider` */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_validar_lider`(IN p_id_cotizacion INT, IN p_id_lider INT)
BEGIN
    DECLARE v_entidad INT;
    SET v_entidad = (
        SELECT se.id_entidad
          FROM t_cotizacion c
          JOIN t_solicitud_entidad se ON se.id_solicitud_entidad = c.id_solicitud_entidad
         WHERE c.id_cotizacion = p_id_cotizacion AND c.estado = 'ACEPTADA');
    IF v_entidad IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La obra solo se crea desde una cotización ACEPTADA';
    END IF;
    IF NOT EXISTS (SELECT 1 FROM t_trabajador
                    WHERE id_trabajador = p_id_lider AND id_entidad = v_entidad
                      AND estado = 'ACTIVO' AND es_lider = TRUE) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'El líder debe ser un trabajador ACTIVO de la entidad, con es_lider = TRUE';
    END IF;
END ;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 DROP PROCEDURE IF EXISTS `sp_validar_tamano` */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_validar_tamano`(IN p_tipo VARCHAR(20), IN p_mb DECIMAL(6,2))
BEGIN
    DECLARE v_max DECIMAL(6,2) DEFAULT NULL;
    DECLARE v_msg VARCHAR(128);
    SET v_max = (SELECT tamano_max_mb FROM t_tipo_evidencia WHERE codigo = p_tipo);
    IF v_max IS NULL THEN
        SET v_msg = CONCAT('El tipo de archivo ', p_tipo, ' no existe');
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_msg;
    END IF;
    IF p_mb > v_max THEN
        SET v_msg = CONCAT('El archivo pesa ', p_mb, ' MB y el máximo para ', p_tipo,
                           ' es ', v_max, ' MB');
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_msg;
    END IF;
END ;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 DROP PROCEDURE IF EXISTS `sp_validar_trabajador_actividad` */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_validar_trabajador_actividad`(IN p_id_actividad INT,
                                                 IN p_id_trabajador INT)
BEGIN
    DECLARE v_entidad INT;
    SET v_entidad = (
        SELECT se.id_entidad
          FROM t_actividad a
          JOIN t_cronograma cr        ON cr.id_cronograma = a.id_cronograma
          JOIN t_obra o               ON o.id_obra = cr.id_obra
          JOIN t_cotizacion c         ON c.id_cotizacion = o.id_cotizacion
          JOIN t_solicitud_entidad se ON se.id_solicitud_entidad = c.id_solicitud_entidad
         WHERE a.id_actividad = p_id_actividad);
    IF NOT EXISTS (SELECT 1 FROM t_trabajador
                    WHERE id_trabajador = p_id_trabajador
                      AND id_entidad = v_entidad AND estado = 'ACTIVO') THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'El trabajador debe estar ACTIVO y pertenecer a la entidad de la obra';
    END IF;
END ;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Current Database: `obracontrol`
--

USE `obracontrol`;

--
-- Final view structure for view `v_actividades_trabajador`
--

/*!50001 DROP VIEW IF EXISTS `v_actividades_trabajador`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_0900_ai_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `v_actividades_trabajador` AS select `atr`.`id_trabajador` AS `id_trabajador`,`cr`.`id_obra` AS `id_obra`,`a`.`id_actividad` AS `id_actividad`,`a`.`nombre` AS `nombre`,`a`.`fecha_inicio` AS `fecha_inicio`,`a`.`fecha_fin` AS `fecha_fin`,`a`.`estado` AS `estado`,`atr`.`rol_en_actividad` AS `rol_en_actividad` from ((`t_actividad_trabajador` `atr` join `t_actividad` `a` on((`a`.`id_actividad` = `atr`.`id_actividad`))) join `t_cronograma` `cr` on((`cr`.`id_cronograma` = `a`.`id_cronograma`))) where (`cr`.`estado` = 'PUBLICADO') */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;

--
-- Final view structure for view `v_actividades_vencidas`
--

/*!50001 DROP VIEW IF EXISTS `v_actividades_vencidas`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_0900_ai_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `v_actividades_vencidas` AS select `cr`.`id_obra` AS `id_obra`,`a`.`id_actividad` AS `id_actividad`,`a`.`nombre` AS `nombre`,`a`.`fecha_fin` AS `fecha_fin`,`a`.`estado` AS `estado`,(to_days(curdate()) - to_days(`a`.`fecha_fin`)) AS `dias_vencida` from (`t_actividad` `a` join `t_cronograma` `cr` on((`cr`.`id_cronograma` = `a`.`id_cronograma`))) where ((`cr`.`estado` = 'PUBLICADO') and (`a`.`estado` <> 'COMPLETADA') and (`a`.`fecha_fin` < curdate())) */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;

--
-- Final view structure for view `v_bitacora_procesos`
--

/*!50001 DROP VIEW IF EXISTS `v_bitacora_procesos`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_0900_ai_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `v_bitacora_procesos` AS select `b`.`proceso` AS `proceso`,`b`.`fecha_inicio` AS `fecha_inicio`,`b`.`fecha_fin` AS `fecha_fin`,`b`.`filas_afectadas` AS `filas_afectadas`,`b`.`resultado` AS `resultado`,`b`.`mensaje` AS `mensaje` from `t_bitacora_proceso` `b` where (`b`.`id_bitacora` = (select max(`b2`.`id_bitacora`) from `t_bitacora_proceso` `b2` where (`b2`.`proceso` = `b`.`proceso`))) */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;

--
-- Final view structure for view `v_entidades_verificadas`
--

/*!50001 DROP VIEW IF EXISTS `v_entidades_verificadas`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_0900_ai_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `v_entidades_verificadas` AS select `e`.`id_entidad` AS `id_entidad`,`e`.`razon_social` AS `razon_social`,`e`.`descripcion` AS `descripcion`,`e`.`telefono_contacto` AS `telefono_contacto`,`e`.`calificacion_promedio` AS `calificacion_promedio`,(select count(0) from `t_trabajador` `t` where ((`t`.`id_entidad` = `e`.`id_entidad`) and (`t`.`estado` = 'ACTIVO'))) AS `trabajadores_activos` from `t_entidad` `e` where (`e`.`estado_verificacion` = 'VERIFICADA') */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;

--
-- Final view structure for view `v_estado_solicitud`
--

/*!50001 DROP VIEW IF EXISTS `v_estado_solicitud`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_0900_ai_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `v_estado_solicitud` AS select `s`.`id_solicitud` AS `id_solicitud`,`s`.`id_cliente` AS `id_cliente`,`s`.`tipo_obra` AS `tipo_obra`,`s`.`fecha_creacion` AS `fecha_creacion`,(case when (not exists(select 1 from `t_solicitud_entidad` `se` where (`se`.`id_solicitud` = `s`.`id_solicitud`))) then 'BORRADOR' when exists(select 1 from (`t_solicitud_entidad` `se` join `t_cotizacion` `c` on((`c`.`id_solicitud_entidad` = `se`.`id_solicitud_entidad`))) where ((`se`.`id_solicitud` = `s`.`id_solicitud`) and (`c`.`estado` = 'ACEPTADA'))) then 'ACEPTADA' when exists(select 1 from `t_solicitud_entidad` `se` where ((`se`.`id_solicitud` = `s`.`id_solicitud`) and ((`se`.`estado` = 'PENDIENTE') or ((`se`.`estado` = 'APROBADA') and exists(select 1 from `t_cotizacion` `c` where ((`c`.`id_solicitud_entidad` = `se`.`id_solicitud_entidad`) and (`c`.`estado` in ('SIN_ACUERDO','CANCELADA')))) is false)))) then 'ABIERTA' else 'CERRADA' end) AS `estado` from `t_solicitud` `s` */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;

--
-- Final view structure for view `v_insumos_obra`
--

/*!50001 DROP VIEW IF EXISTS `v_insumos_obra`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_0900_ai_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `v_insumos_obra` AS select `o`.`id_obra` AS `id_obra`,`m`.`nombre` AS `material`,`m`.`tipo` AS `tipo`,`m`.`unidad_medida` AS `unidad_medida`,`i`.`detalle` AS `detalle`,`i`.`cantidad` AS `cantidad` from ((`t_obra` `o` join `t_item_cotizacion` `i` on((`i`.`id_cotizacion` = `o`.`id_cotizacion`))) join `t_material` `m` on((`m`.`id_material` = `i`.`id_material`))) */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;

--
-- Final view structure for view `v_resumen_obra`
--

/*!50001 DROP VIEW IF EXISTS `v_resumen_obra`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_0900_ai_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `v_resumen_obra` AS select `o`.`id_obra` AS `id_obra`,`o`.`estado` AS `estado`,`o`.`porcentaje_avance` AS `porcentaje_avance`,`o`.`fecha_inicio` AS `fecha_inicio`,`o`.`fecha_fin_estimada` AS `fecha_fin_estimada`,`s`.`id_solicitud` AS `id_solicitud`,`s`.`tipo_obra` AS `tipo_obra`,`s`.`direccion_obra` AS `direccion_obra`,`cl`.`id_cliente` AS `id_cliente`,`cl`.`nombre_razon_social` AS `cliente`,`e`.`id_entidad` AS `id_entidad`,`e`.`razon_social` AS `entidad`,`t`.`id_trabajador` AS `id_lider`,`t`.`nombre` AS `lider`,`c`.`id_cotizacion` AS `id_cotizacion`,`c`.`monto_total` AS `monto_total`,(select count(0) from `t_novedad` `n` where ((`n`.`id_obra` = `o`.`id_obra`) and (`n`.`estado` = 'ABIERTA'))) AS `novedades_abiertas` from ((((((`t_obra` `o` join `t_cotizacion` `c` on((`c`.`id_cotizacion` = `o`.`id_cotizacion`))) join `t_solicitud_entidad` `se` on((`se`.`id_solicitud_entidad` = `c`.`id_solicitud_entidad`))) join `t_solicitud` `s` on((`s`.`id_solicitud` = `se`.`id_solicitud`))) join `t_cliente` `cl` on((`cl`.`id_cliente` = `s`.`id_cliente`))) join `t_entidad` `e` on((`e`.`id_entidad` = `se`.`id_entidad`))) join `t_trabajador` `t` on((`t`.`id_trabajador` = `o`.`id_lider`))) */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-11-29 16:33:05
