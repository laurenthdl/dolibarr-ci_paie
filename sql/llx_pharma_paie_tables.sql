-- ============================================================================
-- Table for pay slips (fiches de paie)
-- ============================================================================
CREATE TABLE IF NOT EXISTS llx_ci_paie_fiche (
    rowid INTEGER AUTO_INCREMENT PRIMARY KEY,
    entity INTEGER DEFAULT 1 NOT NULL,
    ref VARCHAR(128) NOT NULL,
    fk_user INTEGER NOT NULL,
    month INTEGER NOT NULL,
    year INTEGER NOT NULL,
    date_debut DATE,
    date_fin DATE,
    salaire_base DECIMAL(24,8) DEFAULT 0,
    total_brut DECIMAL(24,8) DEFAULT 0,
    total_cotisation_employee DECIMAL(24,8) DEFAULT 0,
    total_cotisation_employer DECIMAL(24,8) DEFAULT 0,
    its_base DECIMAL(24,8) DEFAULT 0,
    its_amount DECIMAL(24,8) DEFAULT 0,
    cmu_amount DECIMAL(24,8) DEFAULT 0,
    cmu_employer DECIMAL(24,8) DEFAULT 0,
    net_a_payer DECIMAL(24,8) DEFAULT 0,
    status INTEGER DEFAULT 0,
    date_paiement DATE,
    fk_user_creat INTEGER NOT NULL,
    fk_user_modif INTEGER,
    datec DATETIME,
    tms TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    import_key VARCHAR(14)
) ENGINE=innodb;

ALTER TABLE llx_ci_paie_fiche ADD UNIQUE INDEX uk_pharma_paie_fiche_ref (ref, entity);
ALTER TABLE llx_ci_paie_fiche ADD INDEX idx_pharma_paie_fiche_user (fk_user);
ALTER TABLE llx_ci_paie_fiche ADD INDEX idx_pharma_paie_fiche_month_year (month, year);
ALTER TABLE llx_ci_paie_fiche ADD INDEX idx_pharma_paie_fiche_status (status);

-- ============================================================================
-- Table for pay slip lines (lignes de fiche de paie)
-- ============================================================================
CREATE TABLE IF NOT EXISTS llx_ci_paie_fiche_line (
    rowid INTEGER AUTO_INCREMENT PRIMARY KEY,
    fk_fiche INTEGER NOT NULL,
    code VARCHAR(32) NOT NULL,
    label VARCHAR(255),
    amount DECIMAL(24,8) DEFAULT 0,
    employee_share DECIMAL(24,8) DEFAULT 0,
    employer_share DECIMAL(24,8) DEFAULT 0,
    taux DECIMAL(8,4) DEFAULT 0,
    type VARCHAR(32) DEFAULT '',
    import_key VARCHAR(14)
) ENGINE=innodb;

ALTER TABLE llx_ci_paie_fiche_line ADD INDEX idx_pharma_paie_fiche_line_fiche (fk_fiche);
ALTER TABLE llx_ci_paie_fiche_line ADD INDEX idx_pharma_paie_fiche_line_code (code);

-- ============================================================================
-- Table for BDC CNPS (Bordereau de Declaration des Cotisations)
-- ============================================================================
CREATE TABLE IF NOT EXISTS llx_ci_paie_bdc (
    rowid INTEGER AUTO_INCREMENT PRIMARY KEY,
    entity INTEGER DEFAULT 1 NOT NULL,
    ref VARCHAR(128) NOT NULL,
    month INTEGER NOT NULL,
    year INTEGER NOT NULL,
    total_wages DECIMAL(24,8) DEFAULT 0,
    total_cnps_employee DECIMAL(24,8) DEFAULT 0,
    total_cnps_employer DECIMAL(24,8) DEFAULT 0,
    total_cmu DECIMAL(24,8) DEFAULT 0,
    number_employees INTEGER DEFAULT 0,
    xml_file VARCHAR(255),
    status INTEGER DEFAULT 0,
    date_declaration DATE,
    fk_user_creat INTEGER NOT NULL,
    fk_user_modif INTEGER,
    datec DATETIME,
    tms TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=innodb;

ALTER TABLE llx_ci_paie_bdc ADD UNIQUE INDEX uk_pharma_paie_bdc_ref (ref, entity);
ALTER TABLE llx_ci_paie_bdc ADD INDEX idx_pharma_paie_bdc_month_year (month, year);
ALTER TABLE llx_ci_paie_bdc ADD INDEX idx_pharma_paie_bdc_status (status);

-- ============================================================================
-- Table for annual ITS declarations (Imp sur les Traitements et Salaires)
-- ============================================================================
CREATE TABLE IF NOT EXISTS llx_ci_paie_annual_its (
    rowid INTEGER AUTO_INCREMENT PRIMARY KEY,
    entity INTEGER DEFAULT 1 NOT NULL,
    year INTEGER NOT NULL,
    total_salaries DECIMAL(24,8) DEFAULT 0,
    total_its DECIMAL(24,8) DEFAULT 0,
    total_employees INTEGER DEFAULT 0,
    xml_file VARCHAR(255),
    status INTEGER DEFAULT 0,
    date_declaration DATE,
    fk_user_creat INTEGER NOT NULL,
    fk_user_modif INTEGER,
    datec DATETIME,
    tms TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=innodb;

ALTER TABLE llx_ci_paie_annual_its ADD UNIQUE INDEX uk_pharma_paie_annual_its_year (year, entity);
ALTER TABLE llx_ci_paie_annual_its ADD INDEX idx_pharma_paie_annual_its_status (status);

-- ============================================================================
-- Table for ITS tax brackets (tranches ITS progressif)
-- ============================================================================
CREATE TABLE IF NOT EXISTS llx_ci_paie_its_bracket (
    rowid INTEGER AUTO_INCREMENT PRIMARY KEY,
    entity INTEGER DEFAULT 1 NOT NULL,
    bracket_from DECIMAL(24,8) DEFAULT 0 NOT NULL,
    bracket_to DECIMAL(24,8) DEFAULT 0 NOT NULL,
    rate DECIMAL(8,4) DEFAULT 0 NOT NULL,
    active INTEGER DEFAULT 1
) ENGINE=innodb;

ALTER TABLE llx_ci_paie_its_bracket ADD INDEX idx_pharma_paie_its_bracket_active (active);

-- ============================================================================
-- Insert default ITS brackets for Ivory Coast (2024)
-- ============================================================================
INSERT INTO llx_ci_paie_its_bracket (entity, bracket_from, bracket_to, rate, active) VALUES
(1, 0, 300000, 0, 1),
(1, 300000, 500000, 10, 1),
(1, 500000, 1000000, 15, 1),
(1, 1000000, 1500000, 20, 1),
(1, 1500000, 2000000, 25, 1),
(1, 2000000, 3000000, 30, 1),
(1, 3000000, 5000000, 35, 1),
(1, 5000000, 1000000000000, 60, 1);
