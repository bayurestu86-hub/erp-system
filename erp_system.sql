/*
 Navicat Premium Data Transfer

 Source Server         : Local
 Source Server Type    : MySQL
 Source Server Version : 100432 (10.4.32-MariaDB)
 Source Host           : localhost:3306
 Source Schema         : erp_system

 Target Server Type    : MySQL
 Target Server Version : 100432 (10.4.32-MariaDB)
 File Encoding         : 65001

 Date: 09/12/2026 16:31:21
*/

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ----------------------------
-- Table structure for accounting_periods
-- ----------------------------
DROP TABLE IF EXISTS `accounting_periods`;
CREATE TABLE `accounting_periods`  (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `status` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'open',
  `created_at` datetime NULL DEFAULT NULL,
  `updated_at` datetime NULL DEFAULT NULL,
  UNIQUE INDEX `id`(`id` ASC) USING BTREE,
  INDEX `start_date_end_date`(`start_date` ASC, `end_date` ASC) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 4 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_general_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of accounting_periods
-- ----------------------------
INSERT INTO `accounting_periods` VALUES (1, 'DES 2026', '2026-11-30', '2026-12-30', 'open', '2026-12-09 07:39:46', '2026-12-09 07:55:11');
INSERT INTO `accounting_periods` VALUES (2, 'JAN 2027', '2026-12-31', '2027-01-30', 'closed', '2026-12-09 07:45:54', '2026-12-09 07:55:11');
INSERT INTO `accounting_periods` VALUES (3, 'FEB 2027', '2027-01-31', '2027-02-27', 'closed', '2026-12-09 07:49:15', '2026-12-09 07:51:34');

-- ----------------------------
-- Table structure for chemical_stock_movements
-- ----------------------------
DROP TABLE IF EXISTS `chemical_stock_movements`;
CREATE TABLE `chemical_stock_movements`  (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `warehouse_id` int UNSIGNED NOT NULL,
  `chemical_id` int UNSIGNED NOT NULL,
  `movement_type` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL DEFAULT NULL,
  `quantity` decimal(18, 3) NOT NULL,
  `unit` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `reference` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL DEFAULT NULL,
  `note` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL,
  `created_by` int UNSIGNED NULL DEFAULT NULL,
  `created_at` datetime NULL DEFAULT NULL,
  `period_id` int UNSIGNED NULL DEFAULT NULL,
  `movement_purpose` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL DEFAULT NULL,
  `counterpart_warehouse_id` int UNSIGNED NULL DEFAULT NULL,
  `movement_group_id` varchar(36) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL DEFAULT NULL,
  UNIQUE INDEX `id`(`id` ASC) USING BTREE,
  INDEX `warehouse_id_created_at`(`warehouse_id` ASC, `created_at` ASC) USING BTREE,
  INDEX `chemical_id_created_at`(`chemical_id` ASC, `created_at` ASC) USING BTREE,
  INDEX `idx_chemical_stock_movements_period_id`(`period_id` ASC) USING BTREE,
  INDEX `idx_chemical_stock_movements_counterpart`(`counterpart_warehouse_id` ASC) USING BTREE,
  CONSTRAINT `chemical_stock_movements_chemical_id_foreign` FOREIGN KEY (`chemical_id`) REFERENCES `chemicals` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `chemical_stock_movements_warehouse_id_foreign` FOREIGN KEY (`warehouse_id`) REFERENCES `chemical_warehouses` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_chemical_stock_movements_counterpart_warehouse` FOREIGN KEY (`counterpart_warehouse_id`) REFERENCES `chemical_warehouses` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_chemical_stock_movements_period_id` FOREIGN KEY (`period_id`) REFERENCES `accounting_periods` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE = InnoDB AUTO_INCREMENT = 7 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_general_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of chemical_stock_movements
-- ----------------------------
INSERT INTO `chemical_stock_movements` VALUES (1, 2, 1, 'opening', 50.000, 'KG', 'Saldo awal', 'Saldo awal periode DES 2026', 1, '2026-11-30 00:00:00', 1, NULL, NULL, NULL);
INSERT INTO `chemical_stock_movements` VALUES (2, 2, 8, 'opening', 1000.250, 'KG', 'Saldo awal', 'Saldo awal periode DES 2026', 1, '2026-11-30 00:00:00', 1, NULL, NULL, NULL);
INSERT INTO `chemical_stock_movements` VALUES (3, 2, 1, 'opening', 50.000, 'KG', 'Saldo awal', 'Saldo awal dibawa dari periode DES 2026', 1, '2026-12-31 00:00:00', 2, NULL, NULL, NULL);
INSERT INTO `chemical_stock_movements` VALUES (4, 2, 8, 'opening', 1000.250, 'KG', 'Saldo awal', 'Saldo awal dibawa dari periode DES 2026', 1, '2026-12-31 00:00:00', 2, NULL, NULL, NULL);
INSERT INTO `chemical_stock_movements` VALUES (5, 2, 1, 'opening', 50.000, 'KG', 'Saldo awal', 'Saldo awal dibawa dari periode JAN 2027', 1, '2027-01-31 00:00:00', 3, NULL, NULL, NULL);
INSERT INTO `chemical_stock_movements` VALUES (6, 2, 8, 'opening', 1000.250, 'KG', 'Saldo awal', 'Saldo awal dibawa dari periode JAN 2027', 1, '2027-01-31 00:00:00', 3, NULL, NULL, NULL);

-- ----------------------------
-- Table structure for chemical_warehouse_period_allocations
-- ----------------------------
DROP TABLE IF EXISTS `chemical_warehouse_period_allocations`;
CREATE TABLE `chemical_warehouse_period_allocations`  (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `warehouse_id` int UNSIGNED NOT NULL,
  `period_id` int UNSIGNED NOT NULL,
  `chemical_id` int UNSIGNED NOT NULL,
  `formulation_reference` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `opening_quantity` decimal(18, 3) NOT NULL DEFAULT 0.000,
  `quantity` decimal(18, 3) NOT NULL DEFAULT 0.000,
  `unit` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `created_at` datetime NULL DEFAULT NULL,
  `updated_at` datetime NULL DEFAULT NULL,
  UNIQUE INDEX `id`(`id` ASC) USING BTREE,
  UNIQUE INDEX `warehouse_id_period_id_chemical_id_formulation_reference`(`warehouse_id` ASC, `period_id` ASC, `chemical_id` ASC, `formulation_reference` ASC) USING BTREE,
  INDEX `chemical_warehouse_period_allocations_chemical_id_foreign`(`chemical_id` ASC) USING BTREE,
  INDEX `period_id_warehouse_id_chemical_id`(`period_id` ASC, `warehouse_id` ASC, `chemical_id` ASC) USING BTREE,
  CONSTRAINT `chemical_warehouse_period_allocations_chemical_id_foreign` FOREIGN KEY (`chemical_id`) REFERENCES `chemicals` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `chemical_warehouse_period_allocations_period_id_foreign` FOREIGN KEY (`period_id`) REFERENCES `accounting_periods` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `chemical_warehouse_period_allocations_warehouse_id_foreign` FOREIGN KEY (`warehouse_id`) REFERENCES `chemical_warehouses` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE = InnoDB AUTO_INCREMENT = 1 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_general_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of chemical_warehouse_period_allocations
-- ----------------------------

-- ----------------------------
-- Table structure for chemical_warehouse_period_stocks
-- ----------------------------
DROP TABLE IF EXISTS `chemical_warehouse_period_stocks`;
CREATE TABLE `chemical_warehouse_period_stocks`  (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `warehouse_id` int UNSIGNED NOT NULL,
  `period_id` int UNSIGNED NOT NULL,
  `chemical_id` int UNSIGNED NOT NULL,
  `opening_quantity` decimal(18, 3) NOT NULL DEFAULT 0.000,
  `quantity` decimal(18, 3) NOT NULL DEFAULT 0.000,
  `unit` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `created_at` datetime NULL DEFAULT NULL,
  `updated_at` datetime NULL DEFAULT NULL,
  `allocated_quantity` decimal(18, 3) NULL DEFAULT 0.000,
  `opening_allocated_quantity` decimal(18, 3) NULL DEFAULT 0.000,
  `opening_available_quantity` decimal(18, 3) NULL DEFAULT 0.000,
  UNIQUE INDEX `id`(`id` ASC) USING BTREE,
  UNIQUE INDEX `warehouse_id_period_id_chemical_id`(`warehouse_id` ASC, `period_id` ASC, `chemical_id` ASC) USING BTREE,
  INDEX `chemical_warehouse_period_stocks_chemical_id_foreign`(`chemical_id` ASC) USING BTREE,
  INDEX `period_id_warehouse_id`(`period_id` ASC, `warehouse_id` ASC) USING BTREE,
  CONSTRAINT `chemical_warehouse_period_stocks_chemical_id_foreign` FOREIGN KEY (`chemical_id`) REFERENCES `chemicals` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `chemical_warehouse_period_stocks_period_id_foreign` FOREIGN KEY (`period_id`) REFERENCES `accounting_periods` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `chemical_warehouse_period_stocks_warehouse_id_foreign` FOREIGN KEY (`warehouse_id`) REFERENCES `chemical_warehouses` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE = InnoDB AUTO_INCREMENT = 7 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_general_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of chemical_warehouse_period_stocks
-- ----------------------------
INSERT INTO `chemical_warehouse_period_stocks` VALUES (1, 2, 1, 1, 50.000, 50.000, 'KG', '2026-12-09 08:16:42', '2026-12-09 08:25:35', 0.000, 0.000, 50.000);
INSERT INTO `chemical_warehouse_period_stocks` VALUES (2, 2, 1, 8, 1000.250, 1000.250, 'KG', '2026-12-09 08:17:21', '2026-12-09 08:17:21', 0.000, 0.000, 1000.250);
INSERT INTO `chemical_warehouse_period_stocks` VALUES (3, 2, 2, 1, 50.000, 50.000, 'KG', '2026-12-31 00:00:00', '2026-12-31 00:00:00', 0.000, 0.000, 50.000);
INSERT INTO `chemical_warehouse_period_stocks` VALUES (4, 2, 2, 8, 1000.250, 1000.250, 'KG', '2026-12-31 00:00:00', '2026-12-31 00:00:00', 0.000, 0.000, 1000.250);
INSERT INTO `chemical_warehouse_period_stocks` VALUES (5, 2, 3, 1, 50.000, 50.000, 'KG', '2027-01-31 00:00:00', '2027-01-31 00:00:00', 0.000, 0.000, 50.000);
INSERT INTO `chemical_warehouse_period_stocks` VALUES (6, 2, 3, 8, 1000.250, 1000.250, 'KG', '2027-01-31 00:00:00', '2027-01-31 00:00:00', 0.000, 0.000, 1000.250);

-- ----------------------------
-- Table structure for chemical_warehouse_periods
-- ----------------------------
DROP TABLE IF EXISTS `chemical_warehouse_periods`;
CREATE TABLE `chemical_warehouse_periods`  (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `warehouse_id` int UNSIGNED NOT NULL,
  `period_id` int UNSIGNED NOT NULL,
  `source_period_id` int UNSIGNED NULL DEFAULT NULL,
  `created_by` int UNSIGNED NULL DEFAULT NULL,
  `created_at` datetime NULL DEFAULT NULL,
  UNIQUE INDEX `id`(`id` ASC) USING BTREE,
  UNIQUE INDEX `warehouse_id_period_id`(`warehouse_id` ASC, `period_id` ASC) USING BTREE,
  INDEX `chemical_warehouse_periods_period_id_foreign`(`period_id` ASC) USING BTREE,
  INDEX `source_period_id`(`source_period_id` ASC) USING BTREE,
  CONSTRAINT `chemical_warehouse_periods_period_id_foreign` FOREIGN KEY (`period_id`) REFERENCES `accounting_periods` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `chemical_warehouse_periods_source_period_id_foreign` FOREIGN KEY (`source_period_id`) REFERENCES `accounting_periods` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `chemical_warehouse_periods_warehouse_id_foreign` FOREIGN KEY (`warehouse_id`) REFERENCES `chemical_warehouses` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE = InnoDB AUTO_INCREMENT = 7 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_general_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of chemical_warehouse_periods
-- ----------------------------
INSERT INTO `chemical_warehouse_periods` VALUES (1, 1, 1, NULL, 1, '2026-12-09 07:40:51');
INSERT INTO `chemical_warehouse_periods` VALUES (2, 1, 2, 1, 1, '2026-12-09 07:54:17');
INSERT INTO `chemical_warehouse_periods` VALUES (3, 2, 1, NULL, 1, '2026-12-09 07:57:56');
INSERT INTO `chemical_warehouse_periods` VALUES (4, 1, 3, 2, 1, '2026-12-09 08:30:39');
INSERT INTO `chemical_warehouse_periods` VALUES (5, 2, 2, 1, 1, '2026-12-09 08:34:20');
INSERT INTO `chemical_warehouse_periods` VALUES (6, 2, 3, 2, 1, '2026-12-09 08:34:20');

-- ----------------------------
-- Table structure for chemical_warehouse_stocks
-- ----------------------------
DROP TABLE IF EXISTS `chemical_warehouse_stocks`;
CREATE TABLE `chemical_warehouse_stocks`  (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `warehouse_id` int UNSIGNED NOT NULL,
  `chemical_id` int UNSIGNED NOT NULL,
  `quantity` decimal(18, 3) NOT NULL DEFAULT 0.000,
  `unit` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `created_at` datetime NULL DEFAULT NULL,
  `updated_at` datetime NULL DEFAULT NULL,
  UNIQUE INDEX `id`(`id` ASC) USING BTREE,
  UNIQUE INDEX `warehouse_id_chemical_id`(`warehouse_id` ASC, `chemical_id` ASC) USING BTREE,
  INDEX `chemical_id`(`chemical_id` ASC) USING BTREE,
  CONSTRAINT `chemical_warehouse_stocks_chemical_id_foreign` FOREIGN KEY (`chemical_id`) REFERENCES `chemicals` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `chemical_warehouse_stocks_warehouse_id_foreign` FOREIGN KEY (`warehouse_id`) REFERENCES `chemical_warehouses` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE = InnoDB AUTO_INCREMENT = 1 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_general_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of chemical_warehouse_stocks
-- ----------------------------

-- ----------------------------
-- Table structure for chemical_warehouses
-- ----------------------------
DROP TABLE IF EXISTS `chemical_warehouses`;
CREATE TABLE `chemical_warehouses`  (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `name` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `location` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL DEFAULT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL,
  `status` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'active',
  `created_at` datetime NULL DEFAULT NULL,
  `updated_at` datetime NULL DEFAULT NULL,
  UNIQUE INDEX `id`(`id` ASC) USING BTREE,
  UNIQUE INDEX `code`(`code` ASC) USING BTREE,
  INDEX `status`(`status` ASC) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 3 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_general_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of chemical_warehouses
-- ----------------------------
INSERT INTO `chemical_warehouses` VALUES (1, 'G-DYE', 'DO Dyeing', 'DYEING', '', 'active', '2026-12-09 07:14:19', '2026-12-09 07:14:19');
INSERT INTO `chemical_warehouses` VALUES (2, 'G-FIN', 'DO FINISHING', 'FINISHING', '', 'active', '2026-12-09 07:15:20', '2026-12-09 07:15:20');

-- ----------------------------
-- Table structure for chemicals
-- ----------------------------
DROP TABLE IF EXISTS `chemicals`;
CREATE TABLE `chemicals`  (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `part_no` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL DEFAULT NULL,
  `trade_name` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `usage_tags` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `supplier` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `created_at` datetime NULL DEFAULT NULL,
  `updated_at` datetime NULL DEFAULT NULL,
  UNIQUE INDEX `id`(`id` ASC) USING BTREE,
  UNIQUE INDEX `code`(`part_no` ASC) USING BTREE,
  INDEX `trade_name`(`trade_name` ASC) USING BTREE,
  INDEX `supplier`(`supplier` ASC) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 278 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_general_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of chemicals
-- ----------------------------
INSERT INTO `chemicals` VALUES (1, 'C-3S7-DA-ACA', 'ACETIC ACID', 'DYE', 'CV. INDEX TOHO AUGIES', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (2, 'C-906', 'ACRYLIC EMULSION 906', 'STN', 'JIAXING HAIGUANG CHEMICAL CO.LTD', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (3, 'C-907A', 'ACRYLIC EMULSION 907A', 'STN', 'JIAXING HAIGUANG CHEMICAL CO.LTD', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (4, 'C-955', 'ACRYLIC EMULSION 955', 'STN', 'JIAXING HAIGUANG CHEMICAL CO.LTD', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (5, 'C-958', 'ACRYLIC EMULSION 958', 'STN', 'JIAXING HAIGUANG CHEMICAL CO.LTD', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (6, 'C-998', 'ACRYLIC EMULSION 998', 'STN', 'JIAXING HAIGUANG CHEMICAL CO.LTD', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (7, 'C-3BP-AEM5707', 'AEM-5707 ANTIMICROBIAL', 'STN', '', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (8, 'C-3IA-RA-940-1 ID', 'AICA AIBON RA 940-1 ID', 'STN', 'PT INABATA INDONESIA', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (9, 'C-3A6-DI-AMN-SS', 'AMACRON SCARLET S-BWFL 150%', 'DYE', 'PT. ANUGERAH MULTISARI INDOTAMA', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (10, 'C-2LL-SI-AC-02', 'AMINON C - O2 SA', 'STN', '', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (11, 'C-3G4-SI-AM-LQ-LITER', 'AMONIAQ LIQ (LITER)', 'STN', '', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (12, 'C-3I1-AMNSULPH', 'AMONIUM SULPHATE', 'DYE', 'CV. INDEX TOHO AUGIES', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (13, 'C-3WL-DA-AF', 'ANTIFOAM LB', 'BOILER IPAL', 'CV WARNA LANGGENG', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (14, 'C-3SW-DA-AS12', 'ANTISPUMIN KL 12', 'BOILER IPAL', 'PT SINERGIA WAHANA NUSANTARA', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (15, 'C-BTN-ARGASDLB', 'ARGASOFT SDLB', 'STN', 'PT CYGMA CITRA CEMERLANG', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (16, 'C-ICO-STEN-AROMABALL', 'AROMABAL S-GREENTEA', 'STN', '', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (17, 'C-ICO-STEN-AROMABALE', 'AROMABALL EUCALYPTUS', 'STN', 'PT RUDOLF TRADING INDONESIA', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (18, 'C-3SD-DI-ATL-BRLBL', 'ATLACRON BRILL BLUE SBG', 'DYE', '', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (19, 'C-3SD-DI-ATL-NVBL', 'ATLACRON NAVY BLUE SERF', 'DYE', '', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (20, 'C-3SD-DI-ATL-RDF', 'ATLACRON RED FBB', 'DYE', '', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (21, 'C-3SD-DI-ATL-RBN', 'ATLACRON RUBINE RDFLN', 'DYE', '', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (22, 'C-3SD-DI-ATL-YLBN', 'ATLACRON YELL BROWN GLH', 'DYE', '', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (23, 'C-3SD-DI-ATL-4GN', 'ATLACRON YELLOW 4GN', 'DYE', '', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (24, 'C-3C2-BAY-BCS', 'BAYGUARD BCS', 'STN', 'PT. CHEMSTAR INDONESIA Tbk', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (25, 'C-3C2-BAY-EAS', 'BAYGUARD EASY', 'STN', 'PT. CHEMSTAR INDONESIA Tbk', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (26, 'C-3C2-DM-BAYNANO', 'BAYPRET NANO PU', 'STN', '', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (27, 'C-3BP-BNE', 'BAYSCENT NEUTRALIZER', 'STN', 'PT. BIOPOLYTECH INNOVATION', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (28, 'C-3C4-DYE-BEG-ATJ', 'BEGACRON BLACK ATJ', 'DYE', '', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (29, 'C-3PE-SI-BD-MHC', 'BINDER P-MHC', 'STN', 'CV PETRA HELSINDO PRIMA', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (30, 'C-3PL-ST-N3', 'BREVIOL PAM N3', 'DYE', 'PT.PULCRA CHEMICALS INDONESIA', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (31, 'C-CAR-LUM-PINK', 'CAROLINE LUMINOUS PINK RBSF', 'DYE', 'PT.POLARIS PRIMA CHEMICALS', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (32, 'C-CAR-LUM-YELL', 'CAROLINE LUMINOUS YELLOW', 'DYE', 'PT.POLARIS PRIMA CHEMICALS', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (33, 'C-3I1-DI-NAOH', 'CAUSTIC SODA LIQUID', 'DYE', 'CV. GARUDA MAS LESTARI', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (34, 'C-3RT-ALOEVERA', 'CELESSENCE ALOE VERA', 'DYE', 'PT RUDOLF TRADING INDONESIA', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (35, 'C-3RT-GREENTEA', 'CELESSENCE GREEN TEA', 'STN', 'PT RUDOLF TRADING INDONESIA', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (36, 'C-ICO-STEN-AROMABALJS', 'CELESSENCE JASMINE', 'STN', '', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (37, 'C-3RT-ROSE', 'CELESSENCE ROSE', 'STN', '', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (38, 'C-ICO-STEN-AROMABALR', 'CELESSENCE ROSE', 'STN', '', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (39, 'C-3RT-YLANG-YLANG', 'CELESSENCE YLANG-YLANG', 'STN', '', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (40, 'C-3C4-DYE-CEM-DRD', 'CEMACRON BLACK DRD', 'DYE', '', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (41, 'C-3SJI-EV', 'CF 06', 'STN', 'PT ARINDO PACIFIC CHEMICALS', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (42, 'C-2IC-CHEMTEX-T5190', 'CHEMTEX T-5190', 'STN', 'PT.INAWAN CHEMTEX', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (43, 'C-3MTI-CID-ECSLIQ', 'CID ECS LIQ', 'STN', '', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (44, 'C-3S7-CT-AC', 'CITRIC ACID', 'STN', 'PT. SINAR SURYA CHEMINDO', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (45, 'C-3KRD-DI-CRC', 'CRISTEX CR', 'DYE', 'PT. TRITUNGGAL ABADI SEJAHTERA', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (46, 'C-3C2-DA-DRC', 'DEMULGEN RC', 'DYE', 'PT. CHEMSTAR INDONESIA Tbk', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (47, 'C-3L2-DI-DSL-RD', 'DISPERSIL RED S3BL', 'DYE', '', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (48, 'C-THO-CL', 'DK GUARD CL', 'STN', 'CV.THOYOKEM INDONESIA', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (49, 'C-THO-EF46', 'DK GUARD EF-46', 'STN', 'CV.THOYOKEM INDONESIA', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (50, 'C-3MTI-DNS-43', 'DNS 43', 'DYE', '', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (51, 'C-3C4-DYE-DOR-KLNF', 'DOROSPERS BLACK KLNF', 'DYE', 'PT. CLARICHEM INDONESIA', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (52, 'C-3C4-DOR-BKLZ', 'DOROSPERS BLUE KLBZ', 'DYE', 'PT. CLARICHEM INDONESIA', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (53, 'C-3C2-DA-DRS-OKR', 'DOROSPERS ORANGE KR', 'DYE', '', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (54, 'C-3C4-DA-DRS-RDK', 'DOROSPERS RED KAS', 'DYE', 'PT. CLARICHEM INDONESIA', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (55, 'C-3C4-DOR-RKLR', 'DOROSPERS RED KLR NEW', 'DYE', 'PT. CLARICHEM INDONESIA', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (56, 'C-3C4-DOR-YEL', 'DOROSPERS YELL KHM 150%', 'DYE', 'PT. CLARICHEM INDONESIA', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (57, 'C-3C4-DA-DRS-YKCH', 'DOROSPERS YELLOW K-HM 150 0025', 'DYE', '', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (58, 'C-DS36C', 'DS36C', 'STN', 'CTCC (NANOFLAM)', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (59, 'C-DS36C-BLK', 'DS36C BLACK', 'STN', 'CTCC (NANOFLAM)', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (60, 'C-DS47C', 'DS47C', 'STN', 'CTCC (NANOFLAM)', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (61, 'C-DYAPRINT GP50DK', 'DYAPRINT GP 50 DK', 'STN', '', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (62, 'C-3M4-SI-DYASOFT-CTG', 'DYASOFT CTG', 'STN', 'CV.GEMILANG HARAPAN', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (63, 'C-3BP-ECOPLUS+', 'ECOPLUS +', 'STN', '', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (64, 'C-3C2-DA-EST-MCL', 'ESKALET MCL', 'DYE', 'PT. CHEMSTAR INDONESIA Tbk', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (65, 'C-3C2-DI-ESL-WL', 'ESKAPOL WL', 'DYE', 'PT. CHEMSTAR INDONESIA Tbk', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (66, 'C-3C2-DA-ESKAFAS', 'ESKATOP FAS', 'DYE', 'PT. CHEMSTAR INDONESIA Tbk', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (67, 'C-3C2-EULANSPA01', 'EULAN SPA 01', 'STN', 'PT. CHEMSTAR INDONESIA Tbk', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (68, 'C-3L1-EVA-HA-207', 'EVAFANOL HA-207', 'STN', 'PT. LAJU SAKTI JAYA', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (69, 'C-3SJI-EV-FR', 'Evertex CF 06 FR', 'LTB', 'PT ARINDO PACIFIC CHEMICALS', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (70, 'C-3C4-DA-FFC', 'FADEX F CONC', 'DYE', 'PT. CLARICHEM INDONESIA', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (71, 'C-3R3-FERANGU', 'FERAN GU-ID', 'STN', '', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (72, 'C-3R3-FERAN-ICE', 'FERAN ICE', 'STN', '', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (73, 'C-3C4-FIX-NETLIQ', 'FIXAPRET NET LIQ', 'STN', 'PT. CLARICHEM INDONESIA', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (74, 'C-3C2-FLAMEGUARD', 'FLAMEGUARD', 'DYE', 'PT. CHEMSTAR INDONESIA Tbk', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (75, 'C-3BP-FLM/FMC', 'FLAMGUARD FMC', 'STN', '', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (76, 'C-3C4-DYE-FLAP-BL-BK101', 'FLAPERSE BLACK BK-101 BS', 'DYE', 'PT.POLARIS PRIMA CHEMICALS', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (77, 'C-3C4-DYE-FLAP-BLUE-AM-N', 'FLAPERSE BLUE AM-N BS', 'DYE', 'PT.POLARIS PRIMA CHEMICALS', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (78, 'C-3C4-DYE-FLAP-RED-AM-SLR', 'FLAPERSE RED AM SLR BS', 'DYE', 'PT.POLARIS PRIMA CHEMICALS', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (79, 'C-3C4-DYE-FLAP-YELL-AM-G', 'FLAPERSE YELLOW AM-G', 'DYE', 'PT.POLARIS PRIMA CHEMICALS', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (80, 'C-3R3-ST-FOC4052', 'FOC 4052', 'STN', '', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (81, 'C-3S7-DA-FA', 'FORMIC ACID', 'DYE', 'PT. SINAR SURYA CHEMINDO', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (82, 'C-3AR-DA-FN-BL', 'FORON BLUE AS 3 L', 'DYE', '', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (83, 'C-3C4-DI-FN-BL-RDS', 'FORON BLUE S-RD 0025', 'DYE', 'PT. CLARICHEM INDONESIA', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (84, 'C-3AR-DI-FN-BRRED', 'FORON BRILL RED S RGL', 'DYE', '', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (85, 'C-3C4-DI-FN-BRYL', 'FORON BRILL. YELLOW SE-RD 0020', 'DYE', 'PT. CLARICHEM INDONESIA', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (86, 'C-3AR-DA-FN-NV', 'FORON NAVY AS 3L', 'DYE', '', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (87, 'C-3C4-FN-NAV-RDS', 'FORON NAVY RD-S 0025', 'DYE', 'PT. CLARICHEM INDONESIA', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (88, 'C-3AR-DA-FN-RD', 'FORON RED AS 3 L', 'DYE', '', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (89, 'C-3C4-DA-FN-RDR', 'FORON RED SE-RD 0025', 'DYE', 'PT. CLARICHEM INDONESIA', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (90, 'C-3C4-DI-FN-RBN-R', 'FORON RUBINE RD GFL', 'DYE', '', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (91, 'C-3C4-DA-FN-SCARRDS', 'FORON SCARLET RD-S', 'DYE', 'PT. CLARICHEM INDONESIA', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (92, 'C-3C4-DA-FN-YLBR', 'FORON YELLOWBROWN S-2RFL', 'DYE', '', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (93, 'C-3S7-GL', 'GLYCERINE', 'DYE', 'PT. SINAR SURYA CHEMINDO', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (94, 'C-3G4-PRTP-GCN', 'GLYCERINE', 'DYE', '3B', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (95, 'C-3S7-PRW-GRHYDROZNP', 'GREEN HYDRO ZNP', 'DYE', '', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (96, 'C-3I1-DI-H2O2', 'H 2 O 2', 'DYE', '', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (97, 'C-3T4-DI-H2O2', 'H2O2', 'DYE', '', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (98, 'C-3E3-DA-HR4', 'HARMONY LIGHT RED MS-4', 'DYE', '', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (99, 'C-3E3-DA-HY6', 'HARMONY LIGHT YELLOW MS-6', 'DYE', '', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (100, 'C-3HLT-HEALTBB', 'HEALTHGUARD BB', 'STN', 'HEALTH GUARD CORP.', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (101, 'C-BTN-HYDROWELLDOLL', 'HYDRO WELL DOLL', 'STN', '', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (102, 'C-3S7-PRW-HYDROZN', 'HYDRO ZN', 'DYE', 'PT RUDOLF TRADING INDONESIA', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (103, 'C-2IC-IGNITEX-IF003-BL', 'IGNITEX IF-003 BLACK', 'STN', 'PT.PADI HIJAU BUANA', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (104, 'C-2IC-IGNITEX-IF003', 'IGNITEX IF-003 white', 'STN', 'PT.PADI HIJAU BUANA', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (105, 'C-2IC-IGNITEX-IF004', 'IGNITEX IF-004', 'STN', 'PT.PADI HIJAU BUANA', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (106, 'C-2IC-IGNITEX-IF005', 'IGNITEX IF-005', 'STN', 'PT.PADI HIJAU BUANA', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (107, 'C-3C4-DI-IND-NVS', 'INDOSOL NAVY SF BL', 'DYE', '', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (108, 'C-3C4-DI-IND-SF', 'INDOSOL RUBINE SF', 'DYE', 'PT. CLARICHEM INDONESIA', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (109, 'C-3C4-DI-IND-YLS', 'INDOSOL YELLOW SF 2 RL', 'DYE', 'PT. CLARICHEM INDONESIA', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (110, 'C-KOP-INGENUSMBX', 'INGENUS MBX', 'STN', 'PT KOOPA SPECIALTIES', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (111, 'C-3S9-DA-IN-FL', 'INVALON FL', 'DYE', 'PT.Swisstex Naratama Indonesia', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (112, 'C-3S9-DA-IN-CS', 'INVATEX CS', 'DYE', 'PT.Swisstex Naratama Indonesia', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (113, 'C-KOP-ITOFINISHALOE200', 'ITOFINISH ALOE 200', 'STN', '', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (114, 'C-SKS-STN-ECO-APY', 'JINTEX ECO APY', 'STN', 'PT SINAR ANUGERAH PRATAMATRIMITRA', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (115, 'C-3K1-JWAT500', 'JW AT-500', 'STN', 'PT. KORIN JUNG WOO', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (116, 'C-3K1-JWHISOFTER', 'JW HISOFTER CN 500', 'STN', 'PT. KORIN JUNG WOO', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (117, 'C-3K1-JWSL300', 'JW SL-300', 'DYE', 'PT. KORIN JUNG WOO', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (118, 'C-3L1-SA-KE-708', 'KASESOL ES 708', 'STN', '', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (119, 'C-3L1-SA-KE-9', 'KASESOL ES 9', 'STN', 'PT. LAJU SAKTI JAYA', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (120, 'C-3L1-KIRAKURU DA-12', 'KIRAKURU DA - 12', 'STN', 'PT. LAJU SAKTI JAYA', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (121, 'C-3IS-DA-KPB', 'KP BLUE AWL', 'DYE', '', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (122, 'C-3IS-DA-KPR', 'KP RED AWL', 'DYE', '', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (123, 'C-3D4-SI-LUS-10', 'LANOTEX US 10', 'STN', '', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (124, 'C-3ZSC-LEFASOL CT 16001-1', 'LEFASOL CT 16001-1', 'STN', '', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (125, 'C-3ZSC-LEFASOL CT 16002-1', 'LEFASOL CT 16002-1', 'STN', '', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (126, 'C-3RT-LEMONGRASS', 'LEMON GRASS', 'STN', 'PT RUDOLF TRADING INDONESIA', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (127, 'C-LONS-NAVYBLUE', 'LONS NAVY BLUE ECO 300%', 'DYE', 'PT. ERA WARNA MANDIRI', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (128, 'C-LONS-ORANGE-GL', 'LONS ORANGE-GL', 'DYE', 'PT. ERA WARNA MANDIRI', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (129, 'C-LONS-RED-FB', 'LONS RED FB 200%', 'DYE', 'PT. ERA WARNA MANDIRI', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (130, 'C-LONS-RUBINE-SEGFL', 'LONS RUBINE SEGFL', 'DYE', 'PT. ERA WARNA MANDIRI', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (131, 'C-LONS-TURQBLUE-NP-GL', 'LONS TURQ BLUE NP-GL200%', 'DYE', 'PT. ERA WARNA MANDIRI', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (132, 'C-LONS-YELLOW-M4GL', 'LONS YELLOW M4GL 200%', 'DYE', '', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (133, 'C-3P6-PRD-LONS-BL-LRD', 'LONSPERSE BLACK LRD BS 400%', 'DYE', 'PT. ERA WARNA MANDIRI', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (134, 'C-3P6-PRD-LONS-VIOLETRL', 'LONSPERSE VIOLET RL', 'DYE', '', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (135, 'C-3C4-DA-LRDN', 'LYOCOL RDN', 'DYE', '', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (136, 'C-3S9-PRT-MEGASIFTWIN', 'MEGASOFT WIN', 'STN', 'PT.Swisstex Naratama Indonesia', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (137, 'C-3M4-MT-BL', 'MITZICRON BLUE RDS', 'DYE', 'CV.GEMILANG HARAPAN', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (138, 'C-3C4-MOW-DM60', 'MOWILITH DM 60.ID liq', 'STN', 'PT. CLARICHEM INDONESIA', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (139, 'C-3M4-SI-MYBIND-FB', 'MYBIND FB', 'DYE', 'CV.GEMILANG HARAPAN', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (140, 'C-3M4-SI-MYPRINT-160A', 'MYPRINT 160A', 'STN', 'CV.GEMILANG HARAPAN', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (141, 'C-3M4-SI-MYTRON', 'MYTRON PSM', 'DYE', 'CV.GEMILANG HARAPAN', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (142, 'C-3L1-SA-NEOCL-NK', 'NEOCRYSTAL NK 1500', 'STN', '', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (143, 'C-3L1-SA-HF9189', 'NEOSTECKER HF 9189', 'STN', 'PT. LAJU SAKTI JAYA', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (144, 'C-3L1-SA-NT-HF/920', 'NEOSTECKER HF 920', 'STN', '', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (145, 'C-3L1-SA-HF9432', 'NEOSTECKER HF 9432', 'STN', '', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (146, 'C-3L1-SA-NT-SI-50', 'NEOSTECKER SI-50', 'STN', 'PT. LAJU SAKTI JAYA', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (147, 'C-3L1-SA-NICAFN-CN563', 'NICCA FI-NONE CN 563', 'STN', 'PT. LAJU SAKTI JAYA', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (148, 'C-3L1-SA-NICAFN-P205', 'NICCA FI-NONE P 205', 'STN', 'PT. LAJU SAKTI JAYA', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (149, 'C-3L1-DA-LM', 'NICCA SUNSOLT LM 7', 'DYE', 'PT. LAJU SAKTI JAYA', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (150, 'C-3L1-SA-NS-209', 'NIKKOSOLT 209', 'STN', 'PT. LAJU SAKTI JAYA', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (151, 'C-3L1-NK-FU', 'NK ASSIST FU', 'STN', 'PT. LAJU SAKTI JAYA', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (152, 'C-3L1-NKGUARD-S33', 'NK GUARD S-33', 'STN', '', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (153, 'C-3C4-SI-NUVA2155', 'NUVA N 2155 liq', 'STN', 'PT. CLARICHEM INDONESIA', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (154, 'C-3PL-CF05', 'OBAT COATING CF 05', 'STN', 'PT.PULCRA CHEMICALS INDONESIA', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (155, 'C-3C4-DI-OP-RD', 'OPTISAL RED 7B', 'DYE', '', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (156, 'C-3SOL-OXI-PPES', 'OXIFLAM P-PES', 'STN', '', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (157, 'C-2LL-SI-PC', 'PEARL CONCENTRATE', 'STN', '', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (158, 'C-3C4-SA-PK', 'PEKOFLAM TC 303 P', 'STN', '', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (159, 'C-3PL-PR-M', 'PERENOL 1400M', 'STN', '', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (160, 'C-3R3-ST-MMU', 'PERRUSTOL MMU', 'STN', '', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (161, 'C-3PE-SI-BD-AMINON', 'PETRA AMINON', 'STN', '', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (162, 'C-3D3-PHYROZYLEP92', 'PHYROZYL EP 9 - 2', 'STN', '', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (163, 'C-3L1-DA-PITCHRUN', 'PITCHRUN L1260', 'DYE', '', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (164, 'C-3P7-DA-POLY-DYE-RCA', 'POLYDYE RCA', 'DYE', 'PT. POLY UNION CHEMICALS', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (165, 'C-3M4-SI-PU30A-NEW', 'PU 30A NEW', 'STN', 'CV.GEMILANG HARAPAN', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (166, 'C-3P7-PRP-RW-BLCK', 'R/W BLACK RD CONC', 'STN', 'PT. POLY UNION CHEMICALS', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (167, 'C-3SW-SI-RSR', 'REAPRET SR NEW', 'STN', 'PT SINERGIA WAHANA NUSANTARA', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (168, 'C-3PL-REPELAN NFC0', 'REPELAN NFC0', 'STN', 'PT.PULCRA CHEMICALS INDONESIA', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (169, 'C-3PL-STN-ETP', 'REPELLAN ETP NEW', 'STN', 'PT.PULCRA CHEMICALS INDONESIA', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (170, 'C-3PL-STN-REPELLANNC6L', 'REPELLAN NC6L-NEW', 'STN', 'PT.PULCRA CHEMICALS INDONESIA', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (171, 'C-3PL-STN-REP-NFS', 'REPELLAN NFS', 'STN', 'PT.PULCRA CHEMICALS INDONESIA', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (172, 'C-3PL-STN-XLN', 'REPELLAN XLN', 'STN', 'PT.PULCRA CHEMICALS INDONESIA', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (173, 'C-3R3-RC-ASC', 'RUCO ACID ASC', 'STN', 'PT RUDOLF CHEMICALS INDONESIA', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (174, 'C-3RP-RC-ACR-94', 'RUCO COAT ACR 94 DK', 'STN', '', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (175, 'C-3R3-RUCO-FX', 'RUCO COAT FX 8011', 'STN', '', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (176, 'C-3R3-RUCO-HDS', 'RUCO COAT HDS-C', 'STN', 'PT RUDOLF CHEMICALS INDONESIA', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (177, 'C-3R3-ST-RUCOPHD2', 'RUCO PLAST PHD2-ID', 'STN', '', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (178, 'C-3R3-ST-RB', 'RUCO-CAT RB 20', 'STN', '', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (179, 'C-3R3-RCC-BO3034', 'RUCOCOAT BO 3034-ID', 'STN', '', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (180, 'C-3R3-RCC-BO3035', 'RUCOCOAT BO 3035 ID', 'STN', '', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (181, 'C-3R3-ST-BO3037', 'RUCOCOAT BO 3037-ID', 'STN', 'PT RUDOLF CHEMICALS INDONESIA', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (182, 'C-3R3-ST-RCF', 'RUCOCOAT FO 2000', 'STN', 'PT RUDOLF CHEMICALS INDONESIA', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (183, 'C-3R3-ST-FO4000', 'RUCOCOAT FO 4000-ID', 'STN', '', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (184, 'C-3R3-ST-RC4', 'RUCOCOAT FO 4002', 'STN', 'PT RUDOLF CHEMICALS INDONESIA', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (185, 'C-3R3-ST-RC4003', 'RUCOCOAT FO 4003 ID', 'STN', '', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (186, 'C-3R3-ST-RUCOCOATFRC', 'RUCOCOAT FRC 9107 EVO-ID', 'STN', 'PT RUDOLF CHEMICALS INDONESIA', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (187, 'C-3R3-ST-FX8051', 'RUCOCOAT FX 8051', 'STN', 'PT RUDOLF CHEMICALS INDONESIA', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (188, 'C-3R3-RCC-HD2407', 'RUCOCOAT HD 2407', 'DYE', '', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (189, 'C-3R3-ST-RUCOCOATHDSGC', 'RUCOCOAT HDSG CLEAR DOFF-ID', 'STN', '', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (190, 'C-3R3-ST-RUCOHDSG', 'RUCO-COAT HDSG RW', 'STN', '', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (191, 'C-3R3-ST-RUCOCOATHDSTB', 'RUCOCOAT HDST BLACK NEW ID', 'STN', '', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (192, 'C-3R3-ST-RUCOCOATHDST', 'RUCOCOAT HDST EXTRA-ID', 'STN', '', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (193, 'C-3R3-RC-LM7725', 'RUCO-COAT LM 7725-ID', 'STN', 'PT RUDOLF CHEMICALS INDONESIA', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (194, 'C-3R3-ST-RUCOCOLOR', 'RUCO-COLOR BLACK 9102 TA', 'LTB', 'PT RUDOLF POLYMERS INDONESIA', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (195, 'C-3R3-RUCO-FA8206', 'RUCOCRYL FA 8206', 'STN', 'PT RUDOLF POLYMERS INDONESIA', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (196, 'C-3R3-RUCO-8492', 'RUCOCRYL FA 8492', 'STN', 'PT RUDOLF POLYMERS INDONESIA', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (197, 'C-3RP-ST-RUCOCRYLVA', 'RUCOCRYL VA 1090', 'STN', 'PT RUDOLF POLYMERS INDONESIA', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (198, 'C-3R3-RC-REC', 'RUCODRY ECO PLUS', 'STN', 'PT RUDOLF CHEMICALS INDONESIA', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (199, 'C-3R3-RCF-ECO', 'RUCOFAN ECO', 'STN', '', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (200, 'C-3R3-RCF-GCA', 'RUCOFIN GCA EXTRA-ID', 'STN', '', '2026-12-09 04:18:38', '2026-12-09 04:18:38');
INSERT INTO `chemicals` VALUES (201, 'C-3R3-RC-SIQ', 'RUCOFIN SIQ', 'STN', '', '2026-12-09 04:18:39', '2026-12-09 04:18:39');
INSERT INTO `chemicals` VALUES (202, 'C-3R3-RC-SIQNEW', 'RUCOFIN SIQ NEW', 'STN', '', '2026-12-09 04:18:39', '2026-12-09 04:18:39');
INSERT INTO `chemicals` VALUES (203, 'C-3R3-RCF', 'RUCO-FLAM PSY', 'STN', 'PT RUDOLF CHEMICALS INDONESIA', '2026-12-09 04:18:39', '2026-12-09 04:18:39');
INSERT INTO `chemicals` VALUES (204, 'C-3R3-RC-FWK', 'RUCOGEN FWK 50', 'DYE', 'PT RUDOLF CHEMICALS INDONESIA', '2026-12-09 04:18:39', '2026-12-09 04:18:39');
INSERT INTO `chemicals` VALUES (205, 'C-3R3-RC-AFCN', 'RUCO-GUARD AFCN6-ID', 'STN', 'PT RUDOLF CHEMICALS INDONESIA', '2026-12-09 04:18:39', '2026-12-09 04:18:39');
INSERT INTO `chemicals` VALUES (206, 'C-3C4-SI-RUCOLANUV-RP', 'RUCOLAN UVRP - ID', 'DYE', 'PT RUDOLF CHEMICALS INDONESIA', '2026-12-09 04:18:39', '2026-12-09 04:18:39');
INSERT INTO `chemicals` VALUES (207, 'C-3R3-RCV', 'RUCOLAN VGA', 'DYE', 'PT RUDOLF CHEMICALS INDONESIA', '2026-12-09 04:18:39', '2026-12-09 04:18:39');
INSERT INTO `chemicals` VALUES (208, 'C-3R3-RC-MPN', 'RUCOLIN MPN', 'DYE', 'PT RUDOLF CHEMICALS INDONESIA', '2026-12-09 04:18:39', '2026-12-09 04:18:39');
INSERT INTO `chemicals` VALUES (209, 'C-3R3-RC-EXT', 'RUCOLIN MPN EXTRA', 'DYE', '', '2026-12-09 04:18:39', '2026-12-09 04:18:39');
INSERT INTO `chemicals` VALUES (210, 'C-3R3-RUCOLINKTIE', 'RUCOLINK TIE', 'STN', 'PT RUDOLF CHEMICALS INDONESIA', '2026-12-09 04:18:39', '2026-12-09 04:18:39');
INSERT INTO `chemicals` VALUES (211, 'C-3R3-RUCOLINKTIE-NW', 'RUCOLINK TIE NEW', 'STN', 'PT RUDOLF CHEMICALS INDONESIA', '2026-12-09 04:18:39', '2026-12-09 04:18:39');
INSERT INTO `chemicals` VALUES (212, 'C-3R3-RUCOLINK XCN', 'RUCOLINK XCN', 'STN', 'PT RUDOLF CHEMICALS INDONESIA', '2026-12-09 04:18:39', '2026-12-09 04:18:39');
INSERT INTO `chemicals` VALUES (213, 'C-3R3-RUCOLINK XCR', 'RUCOLINK XCR', 'STN', '', '2026-12-09 04:18:39', '2026-12-09 04:18:39');
INSERT INTO `chemicals` VALUES (214, 'C-3R3-RC-RUCOLIT RALC', 'RUCOLIT RALC-ID', 'DYE', 'PT RUDOLF CHEMICALS INDONESIA', '2026-12-09 04:18:39', '2026-12-09 04:18:39');
INSERT INTO `chemicals` VALUES (215, 'C-3R3-ST-RCLUB', 'RUCO-LUB KMK 400-ID', 'STN', '', '2026-12-09 04:18:39', '2026-12-09 04:18:39');
INSERT INTO `chemicals` VALUES (216, 'C-3R3-SI-RG-EEE', 'RUCO-STAR EEE', 'STN', '', '2026-12-09 04:18:39', '2026-12-09 04:18:39');
INSERT INTO `chemicals` VALUES (217, 'C-3R3-RC-ASY', 'RUCOSTAT ASY NEW', 'STN', 'PT RUDOLF CHEMICALS INDONESIA', '2026-12-09 04:18:39', '2026-12-09 04:18:39');
INSERT INTO `chemicals` VALUES (218, 'C-3R3-ST-RUCOTHERM', 'RUCO-THERM CMB', 'STN', '', '2026-12-09 04:18:39', '2026-12-09 04:18:39');
INSERT INTO `chemicals` VALUES (219, 'C-3R3-RWE-FN', 'RUCOWET FN', 'STN', '', '2026-12-09 04:18:39', '2026-12-09 04:18:39');
INSERT INTO `chemicals` VALUES (220, 'C-3R3-DA-RA', 'RUSTOL ASA-ID', 'DYE', 'PT RUDOLF CHEMICALS INDONESIA', '2026-12-09 04:18:39', '2026-12-09 04:18:39');
INSERT INTO `chemicals` VALUES (221, 'C-3P7-SI-RBR', 'RW BLACK RD', 'STN', 'PT. POLY UNION CHEMICALS', '2026-12-09 04:18:39', '2026-12-09 04:18:39');
INSERT INTO `chemicals` VALUES (222, 'C-3C4-SI-SANITH1414', 'SANITIZED TH 14-14', 'STN', 'PT. CLARICHEM INDONESIA', '2026-12-09 04:18:39', '2026-12-09 04:18:39');
INSERT INTO `chemicals` VALUES (223, 'C-3WL-SN-TOP', 'SANLEV TOP', 'DYE', 'CV WARNA LANGGENG', '2026-12-09 04:18:39', '2026-12-09 04:18:39');
INSERT INTO `chemicals` VALUES (224, 'C-3WL-SDA', 'SANWETT DA', 'DYE', 'CV WARNA LANGGENG', '2026-12-09 04:18:39', '2026-12-09 04:18:39');
INSERT INTO `chemicals` VALUES (225, 'C-3L1-SA-SC-8N', 'SHEARLON C - 8 N', 'STN', '', '2026-12-09 04:18:39', '2026-12-09 04:18:39');
INSERT INTO `chemicals` VALUES (226, 'C-3L1-SA-SP-92', 'SHEARLON P - 92', 'STN', 'PT. LAJU SAKTI JAYA', '2026-12-09 04:18:39', '2026-12-09 04:18:39');
INSERT INTO `chemicals` VALUES (227, 'C-3L1-SA-SN-100', 'SILICONE N - 100', 'STN', '', '2026-12-09 04:18:39', '2026-12-09 04:18:39');
INSERT INTO `chemicals` VALUES (228, 'C-SILSOFTKM', 'SILSOFT KM', 'DYE', 'PT SUPER SUKSES KENCANA', '2026-12-09 04:18:39', '2026-12-09 04:18:39');
INSERT INTO `chemicals` VALUES (229, 'C-3BP-SILVADUR', 'SILVADUR 930', 'STN', 'PT. BIOPOLYTECH INNOVATION', '2026-12-09 04:18:39', '2026-12-09 04:18:39');
INSERT INTO `chemicals` VALUES (230, 'C-3B4-DI-SCN-BLF', 'SIONCRON BLUE FBL 150%', 'DYE', '', '2026-12-09 04:18:39', '2026-12-09 04:18:39');
INSERT INTO `chemicals` VALUES (231, 'C-3S9-PRT-SMARTSOFTSS21', 'SMARTSOFT SS21', 'STN', 'PT.Swisstex Naratama Indonesia', '2026-12-09 04:18:39', '2026-12-09 04:18:39');
INSERT INTO `chemicals` VALUES (232, 'C-3S7-DA-SA', 'SODA ASH', 'DYE', 'PT. SINAR SURYA CHEMINDO', '2026-12-09 04:18:39', '2026-12-09 04:18:39');
INSERT INTO `chemicals` VALUES (233, 'C-3S7-PRW-SA', 'SODA ASH', 'DYE', '', '2026-12-09 04:18:39', '2026-12-09 04:18:39');
INSERT INTO `chemicals` VALUES (234, 'C-3S7-DA-SOD-HYDRO', 'SODIUM HYDROSULPHITE', 'DYE', 'PT. SINAR SURYA CHEMINDO', '2026-12-09 04:18:39', '2026-12-09 04:18:39');
INSERT INTO `chemicals` VALUES (235, 'C-3I1-DY-SD-SL', 'SODIUM SULFAT', 'DYE', 'CV. INDEX TOHO AUGIES', '2026-12-09 04:18:39', '2026-12-09 04:18:39');
INSERT INTO `chemicals` VALUES (236, 'C-3K1-SP100', 'SP 100', 'DYE', 'PT. KORIN JUNG WOO', '2026-12-09 04:18:39', '2026-12-09 04:18:39');
INSERT INTO `chemicals` VALUES (237, 'C-3PL-ST-9', 'STABIFORM FOAM 9', 'STN', 'PT.PULCRA CHEMICALS INDONESIA', '2026-12-09 04:18:39', '2026-12-09 04:18:39');
INSERT INTO `chemicals` VALUES (238, 'C-3L1-SUN-155-GT', 'SUNMARINA 155 GT', 'STN', 'PT. LAJU SAKTI JAYA', '2026-12-09 04:18:39', '2026-12-09 04:18:39');
INSERT INTO `chemicals` VALUES (239, 'C-3L1-DA-SUNBH2011', 'SUNMORL BH-2011', 'DYE', 'PT. LAJU SAKTI JAYA', '2026-12-09 04:18:39', '2026-12-09 04:18:39');
INSERT INTO `chemicals` VALUES (240, 'C-3L1-DA-RM', 'SUNSOLT RM 340 CK', 'DYE', 'PT. LAJU SAKTI JAYA', '2026-12-09 04:18:39', '2026-12-09 04:18:39');
INSERT INTO `chemicals` VALUES (241, 'C-3C4-DI-SPRPBN', 'SUPRACID PBN LIQ', 'DYE', '', '2026-12-09 04:18:39', '2026-12-09 04:18:39');
INSERT INTO `chemicals` VALUES (242, 'C-3C4-PRD-SUPRALENEY4G', 'SUPRALENE YELLOW 4G 200', 'DYE', 'PT. CLARICHEM INDONESIA', '2026-12-09 04:18:39', '2026-12-09 04:18:39');
INSERT INTO `chemicals` VALUES (243, 'C-3C4-DI-FN-SUSPRAPWD', 'SUPRASCOUR FLO PWD', 'DYE', '', '2026-12-09 04:18:39', '2026-12-09 04:18:39');
INSERT INTO `chemicals` VALUES (244, 'C-3SY-SYNERFDP', 'SYNERPERS FDP', 'DYE', 'SYNERGY CHEMICALS', '2026-12-09 04:18:39', '2026-12-09 04:18:39');
INSERT INTO `chemicals` VALUES (245, 'C-3TRP-SYNTHETIC9200', 'SYNTHETIC 9200', 'STN', 'CV. TRIPOLAR JAYA ABADI', '2026-12-09 04:18:39', '2026-12-09 04:18:39');
INSERT INTO `chemicals` VALUES (246, 'C-3L1-TA60', 'TA 60', 'DYE', '', '2026-12-09 04:18:39', '2026-12-09 04:18:39');
INSERT INTO `chemicals` VALUES (247, 'C-3SD-DI-ATL-BLK', 'TAIACRYL BLACK ADRN', 'DYE', 'PT. SARICHEM POLYWARNA', '2026-12-09 04:18:39', '2026-12-09 04:18:39');
INSERT INTO `chemicals` VALUES (248, 'C-3SD-DI-TCL-BLKSWT', 'TAIACRYL BLACK SWT 200%', 'DYE', '', '2026-12-09 04:18:39', '2026-12-09 04:18:39');
INSERT INTO `chemicals` VALUES (249, 'C-3C2-TAS-MED', 'TASTEX MED', 'STN', 'PT. CHEMSTAR INDONESIA Tbk', '2026-12-09 04:18:39', '2026-12-09 04:18:39');
INSERT INTO `chemicals` VALUES (250, 'C-MSS-DI-TG-BL', 'TERACRYL BLUE GXT 200%', 'DYE', 'CV.INDO MAKMUR SENTOSA', '2026-12-09 04:18:39', '2026-12-09 04:18:39');
INSERT INTO `chemicals` VALUES (251, 'C-MSS-DI-TG-BL-SBL', 'TERACRYL BLUE SBL', 'DYE', 'CV.INDO MAKMUR SENTOSA', '2026-12-09 04:18:39', '2026-12-09 04:18:39');
INSERT INTO `chemicals` VALUES (252, 'C-3AB-DI-TB-SEGT', 'TERACRYL BLUE SEGT', 'DYE', '', '2026-12-09 04:18:39', '2026-12-09 04:18:39');
INSERT INTO `chemicals` VALUES (253, 'C-MSS-DI-TG-GRT', 'TERACRYL GOLD YELLOW GRT 200%', 'DYE', 'CV.INDO MAKMUR SENTOSA', '2026-12-09 04:18:39', '2026-12-09 04:18:39');
INSERT INTO `chemicals` VALUES (254, 'C-MSS-DI-TG-RD', 'TERACRYL RED GNT 200%', 'DYE', 'CV.INDO MAKMUR SENTOSA', '2026-12-09 04:18:39', '2026-12-09 04:18:39');
INSERT INTO `chemicals` VALUES (255, 'C-IMS-TERACRYLGOLDYELLGRT', 'TERACYRL GOLD YELLOW GRT 200%', 'DYE', 'CV.INDO MAKMUR SENTOSA', '2026-12-09 04:18:39', '2026-12-09 04:18:39');
INSERT INTO `chemicals` VALUES (256, 'C-3S9-DI-TB-BG', 'TERASIL BLUE BGE', 'DYE', '', '2026-12-09 04:18:39', '2026-12-09 04:18:39');
INSERT INTO `chemicals` VALUES (257, 'C-3S9-DI-TB-LF', 'TERASIL BLUE LF', 'DYE', '', '2026-12-09 04:18:39', '2026-12-09 04:18:39');
INSERT INTO `chemicals` VALUES (258, 'C-3S9-DI-TR-LF', 'TERASIL RED LF', 'DYE', '', '2026-12-09 04:18:39', '2026-12-09 04:18:39');
INSERT INTO `chemicals` VALUES (259, 'C-3S9-DA-TP-HLNFBLK01', 'TERATOP BLACK HLNF-01', 'DYE', '', '2026-12-09 04:18:39', '2026-12-09 04:18:39');
INSERT INTO `chemicals` VALUES (260, 'C-3S9-DA-TP-BLK01', 'TERATOP BLACK LF-01', 'DYE', '', '2026-12-09 04:18:39', '2026-12-09 04:18:39');
INSERT INTO `chemicals` VALUES (261, 'C-3S9-DA-TP-BLUE', 'TERATOP BLUE HLB', 'DYE', 'PT.Swisstex Naratama Indonesia', '2026-12-09 04:18:39', '2026-12-09 04:18:39');
INSERT INTO `chemicals` VALUES (262, 'C-3S9-DA-TPB-BLUE', 'TERATOP BLUE NFB', 'DYE', '', '2026-12-09 04:18:39', '2026-12-09 04:18:39');
INSERT INTO `chemicals` VALUES (263, 'C-3S9-DA-TP-RDHL', 'TERATOP RED HL', 'DYE', 'PT.Swisstex Naratama Indonesia', '2026-12-09 04:18:39', '2026-12-09 04:18:39');
INSERT INTO `chemicals` VALUES (264, 'C-3S9-DA-TP-YL', 'TERATOP YELLOW HLG', 'DYE', 'PT.Swisstex Naratama Indonesia', '2026-12-09 04:18:39', '2026-12-09 04:18:39');
INSERT INTO `chemicals` VALUES (265, 'C-3S9-DA-TER-SP', 'TERAWHITE SC-PD', 'DYE', 'CV.INDO MAKMUR SENTOSA', '2026-12-09 04:18:39', '2026-12-09 04:18:39');
INSERT INTO `chemicals` VALUES (266, 'C-3L1-TEXPORT AB-964', 'TEXPORT AB-964', 'STN', 'PT. LAJU SAKTI JAYA', '2026-12-09 04:18:39', '2026-12-09 04:18:39');
INSERT INTO `chemicals` VALUES (267, 'C-3L1-TEXPORT BG-13', 'TEXPORT BG-13', 'STN', 'PT. LAJU SAKTI JAYA', '2026-12-09 04:18:39', '2026-12-09 04:18:39');
INSERT INTO `chemicals` VALUES (268, 'C-3A5-PRTP-THICKTJA', 'THICKENER TJA', 'STN', 'CV. TRIPOLAR JAYA ABADI', '2026-12-09 04:18:39', '2026-12-09 04:18:39');
INSERT INTO `chemicals` VALUES (269, 'C-3A5-PRTP-THICKTJS', 'THICKENER TJS', 'STN', 'CV. TRIPOLAR JAYA ABADI', '2026-12-09 04:18:39', '2026-12-09 04:18:39');
INSERT INTO `chemicals` VALUES (270, 'C-3TC-SI-TS7902', 'TUNASSOL 7902', 'STN', '', '2026-12-09 04:18:39', '2026-12-09 04:18:39');
INSERT INTO `chemicals` VALUES (271, 'C-3S9-PRT-ULTRATEXSTU', 'ULTRATEX STS-U DRUM 120 KG', 'STN', 'PT.Swisstex Naratama Indonesia', '2026-12-09 04:18:39', '2026-12-09 04:18:39');
INSERT INTO `chemicals` VALUES (272, 'C-ARS-SI-UNIMER', 'UNIMER 5346 HS', 'STN', '', '2026-12-09 04:18:39', '2026-12-09 04:18:39');
INSERT INTO `chemicals` VALUES (273, 'C-3I1-PRTR-UREA', 'UREA', 'BOILER IPAL', 'PT. SINAR SURYA CHEMINDO', '2026-12-09 04:18:39', '2026-12-09 04:18:39');
INSERT INTO `chemicals` VALUES (274, 'C-3R3-VR-PBX', 'VEROLAN PBX', 'DYE', 'PT RUDOLF CHEMICALS INDONESIA', '2026-12-09 04:18:39', '2026-12-09 04:18:39');
INSERT INTO `chemicals` VALUES (275, 'C-PNI-FV-VIGOL', 'VIGOL FV 6010', 'DYE', 'PT. NAGASE IMPOR-EKSPOR INDONESIA', '2026-12-09 04:18:39', '2026-12-09 04:18:39');
INSERT INTO `chemicals` VALUES (276, 'C-3SD-DI-ZD-BLK', 'ZENIX DEEP BLACK PLUS', 'DYE', 'PT. SARICHEM POLYWARNA', '2026-12-09 04:18:39', '2026-12-09 04:18:39');
INSERT INTO `chemicals` VALUES (277, 'AIR', 'AIR', 'ALL', 'SC', '2026-12-09 04:18:39', '2026-12-09 04:18:39');

-- ----------------------------
-- Table structure for migrations
-- ----------------------------
DROP TABLE IF EXISTS `migrations`;
CREATE TABLE `migrations`  (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `version` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `class` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `group` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `namespace` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `time` int NOT NULL,
  `batch` int UNSIGNED NOT NULL,
  PRIMARY KEY (`id`) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 10 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of migrations
-- ----------------------------
INSERT INTO `migrations` VALUES (1, '2026-12-05-045203', 'App\\Database\\Migrations\\CreateUsersTable', 'default', 'App', 1796631242, 1);
INSERT INTO `migrations` VALUES (2, '2026-12-09-021500', 'App\\Database\\Migrations\\CreateAccountingPeriodsTable', 'default', 'App', 1796782650, 2);
INSERT INTO `migrations` VALUES (3, '2026-12-09-023000', 'Modules\\ChemicalMaster\\Database\\Migrations\\CreateChemicalsTable', 'default', 'Modules\\ChemicalMaster', 1796783727, 3);
INSERT INTO `migrations` VALUES (4, '2026-12-09-024000', 'App\\Database\\Migrations\\RenameChemicalCodeToPartNo', 'default', 'App', 1796784613, 4);
INSERT INTO `migrations` VALUES (5, '2026-12-09-140400', 'Modules\\Warehouse\\Database\\Migrations\\CreateChemicalWarehouseTables', 'default', 'Modules\\Warehouse', 1796800174, 5);
INSERT INTO `migrations` VALUES (6, '2026-12-09-142500', 'Modules\\Warehouse\\Database\\Migrations\\CreateChemicalWarehousePeriodBalances', 'default', 'Modules\\Warehouse', 1796801456, 6);
INSERT INTO `migrations` VALUES (7, '2026-12-09-143500', 'Modules\\Warehouse\\Database\\Migrations\\AddPeriodForeignKeyToChemicalStockMovements', 'default', 'Modules\\Warehouse', 1796801603, 7);
INSERT INTO `migrations` VALUES (8, '2026-12-09-144500', 'Modules\\Warehouse\\Database\\Migrations\\AddChemicalStockAllocationAndTransferFields', 'default', 'Modules\\Warehouse', 1796806784, 8);
INSERT INTO `migrations` VALUES (9, '2026-12-09-150000', 'Modules\\Warehouse\\Database\\Migrations\\CreateChemicalWarehouseFormulationAllocations', 'default', 'Modules\\Warehouse', 1796808304, 9);

-- ----------------------------
-- Table structure for users
-- ----------------------------
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users`  (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `full_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  `phone` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  `role` enum('admin','manager','user') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'user',
  `status` enum('active','inactive','suspended') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `last_login` datetime NULL DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE INDEX `username`(`username` ASC) USING BTREE,
  UNIQUE INDEX `email`(`email` ASC) USING BTREE,
  INDEX `idx_username`(`username` ASC) USING BTREE,
  INDEX `idx_email`(`email` ASC) USING BTREE,
  INDEX `idx_role`(`role` ASC) USING BTREE,
  INDEX `idx_status`(`status` ASC) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 4 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of users
-- ----------------------------
INSERT INTO `users` VALUES (1, 'admin', 'admin@erpsystem.com', '$2y$10$vl4XRygAxGv/rHIA2E/94.IGhZQlKRyKWUg9IMV2TpRqtJfXe95ru', 'Administrator', '0812345678', 'admin', 'active', '2026-12-09 01:53:07', '2026-12-07 15:14:02', '2026-12-09 01:53:07');
INSERT INTO `users` VALUES (2, 'manager', 'manager@erpsystem.com', '$2y$10$Ge1X7cSTPtXOu6PyK40KHOZXab3bWIESgIJO2Z9G24OnFP7iKUXz6', 'Manager', '0812345679', 'manager', 'active', NULL, '2026-12-07 15:14:02', '2026-12-07 15:14:02');

SET FOREIGN_KEY_CHECKS = 1;
