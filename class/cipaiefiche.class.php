<?php
/* Copyright (C) 2025 - LAURENTHDL <contact@laurenthdl.com>
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 */

/**
 * \file       htdocs/custom/ci_paie/class/cipaiefiche.class.php
 * \ingroup    pharmaciepaie
 * \brief      CRUD class for pay slip
 */

if (!class_exists('CommonObject')) {
    include_once DOL_DOCUMENT_ROOT.'/core/class/commonobject.class.php';
}

/**
 * Class CiPaieFiche
 */
class CiPaieFiche extends CommonObject
{
    /**
     * @var string ID to identify managed object
     */
    public $element = 'cipaiefiche';

    /**
     * @var string Name of table without prefix where object is stored
     */
    public $table_element = 'pharma_paie_fiche';

    /**
     * @var int Does object support multicompany module ?
     */
    public $ismultientitymanaged = 1;

    /**
     * @var int Does object support extrafields ?
     */
    public $isextrafieldmanaged = 1;

    /**
     * Status draft
     */
    const STATUS_DRAFT = 0;

    /**
     * Status validated
     */
    const STATUS_VALIDATED = 1;

    /**
     * Status paid
     */
    const STATUS_PAID = 2;

    public $picto = 'payment';

    public $ref;
    public $fk_user;
    public $month;
    public $year;
    public $date_debut;
    public $date_fin;
    public $salaire_base;
    public $total_brut;
    public $total_cotisation_employee;
    public $total_cotisation_employer;
    public $its_base;
    public $its_amount;
    public $cmu_amount;
    public $cmu_employer;
    public $net_a_payer;
    public $status;
    public $date_paiement;
    public $fk_user_creat;
    public $fk_user_modif;
    public $datec;
    public $tms;

    /**
     * @var CiPaieFicheLine[] Lines
     */
    public $lines = array();

    /**
     * Constructor
     *
     * @param DoliDB $db Database handler
     */
    public function __construct($db)
    {
        $this->db = $db;

        $this->salaire_base = 0;
        $this->total_brut = 0;
        $this->total_cotisation_employee = 0;
        $this->total_cotisation_employer = 0;
        $this->its_base = 0;
        $this->its_amount = 0;
        $this->cmu_amount = 0;
        $this->cmu_employer = 0;
        $this->net_a_payer = 0;
        $this->status = self::STATUS_DRAFT;
    }

    /**
     * Create object into database
     *
     * @param User $user      User that creates
     * @param bool $notrigger false=launch triggers after, true=disable triggers
     * @return int             <0 if KO, Id of created object if OK
     */
    public function create(User $user, $notrigger = false)
    {
        global $conf;

        $error = 0;
        $now = dol_now();

        if (empty($this->ref)) {
            $this->ref = '(PROV)';
        }

        $this->db->begin();

        $sql = "INSERT INTO ".MAIN_DB_PREFIX.$this->table_element." (";
        $sql .= "entity,";
        $sql .= "ref,";
        $sql .= "fk_user,";
        $sql .= "month,";
        $sql .= "year,";
        $sql .= "date_debut,";
        $sql .= "date_fin,";
        $sql .= "salaire_base,";
        $sql .= "total_brut,";
        $sql .= "total_cotisation_employee,";
        $sql .= "total_cotisation_employer,";
        $sql .= "its_base,";
        $sql .= "its_amount,";
        $sql .= "cmu_amount,";
        $sql .= "cmu_employer,";
        $sql .= "net_a_payer,";
        $sql .= "status,";
        $sql .= "date_paiement,";
        $sql .= "fk_user_creat,";
        $sql .= "fk_user_modif,";
        $sql .= "datec";
        $sql .= ") VALUES (";
        $sql .= " ".((int) $conf->entity).",";
        $sql .= " '".$this->db->escape($this->ref)."',";
        $sql .= " ".((int) $this->fk_user).",";
        $sql .= " ".((int) $this->month).",";
        $sql .= " ".((int) $this->year).",";
        $sql .= " ".($this->date_debut ? "'".$this->db->idate($this->date_debut)."'" : "null").",";
        $sql .= " ".($this->date_fin ? "'".$this->db->idate($this->date_fin)."'" : "null").",";
        $sql .= " ".((float) $this->salaire_base).",";
        $sql .= " ".((float) $this->total_brut).",";
        $sql .= " ".((float) $this->total_cotisation_employee).",";
        $sql .= " ".((float) $this->total_cotisation_employer).",";
        $sql .= " ".((float) $this->its_base).",";
        $sql .= " ".((float) $this->its_amount).",";
        $sql .= " ".((float) $this->cmu_amount).",";
        $sql .= " ".((float) $this->cmu_employer).",";
        $sql .= " ".((float) $this->net_a_payer).",";
        $sql .= " ".((int) $this->status).",";
        $sql .= " ".($this->date_paiement ? "'".$this->db->idate($this->date_paiement)."'" : "null").",";
        $sql .= " ".((int) $user->id).",";
        $sql .= " ".((int) $user->id).",";
        $sql .= " '".$this->db->idate($now)."'";
        $sql .= ")";

        dol_syslog(get_class($this)."::create", LOG_DEBUG);
        $resql = $this->db->query($sql);
        if (!$resql) {
            $error++;
            $this->errors[] = "Error " . $this->db->lasterror();
        }

        if (!$error) {
            $this->id = $this->db->last_insert_id(MAIN_DB_PREFIX.$this->table_element);

            if ($this->ref == '(PROV)') {
                $this->ref = $this->getNextNumRef($user);
                $sql = "UPDATE ".MAIN_DB_PREFIX.$this->table_element." SET ref = '".$this->db->escape($this->ref)."' WHERE rowid = ".((int) $this->id);
                $this->db->query($sql);
            }

            if (!$notrigger) {
                $result = $this->call_trigger('PHARMAPAIE_FICHE_CREATE', $user);
                if ($result < 0) {
                    $error++;
                }
            }
        }

        if (!$error) {
            $this->db->commit();
            return $this->id;
        } else {
            $this->db->rollback();
            return -1 * $error;
        }
    }

    /**
     * Load object in memory from the database
     *
     * @param int    $id  Id object
     * @param string $ref Ref
     * @return int         <0 if KO, 0 if not found, >0 if OK
     */
    public function fetch($id, $ref = null)
    {
        $sql = "SELECT t.rowid, t.entity, t.ref, t.fk_user, t.month, t.year,";
        $sql .= " t.date_debut, t.date_fin, t.salaire_base, t.total_brut,";
        $sql .= " t.total_cotisation_employee, t.total_cotisation_employer,";
        $sql .= " t.its_base, t.its_amount, t.cmu_amount, t.cmu_employer,";
        $sql .= " t.net_a_payer, t.status, t.date_paiement,";
        $sql .= " t.fk_user_creat, t.fk_user_modif, t.datec, t.tms";
        $sql .= " FROM ".MAIN_DB_PREFIX.$this->table_element." as t";
        if ($id) {
            $sql .= " WHERE t.rowid = ".((int) $id);
        } else {
            $sql .= " WHERE t.ref = '".$this->db->escape($ref)."'";
        }

        dol_syslog(get_class($this)."::fetch", LOG_DEBUG);
        $resql = $this->db->query($sql);
        if ($resql) {
            if ($this->db->num_rows($resql)) {
                $obj = $this->db->fetch_object($resql);

                $this->id = $obj->rowid;
                $this->entity = $obj->entity;
                $this->ref = $obj->ref;
                $this->fk_user = $obj->fk_user;
                $this->month = $obj->month;
                $this->year = $obj->year;
                $this->date_debut = $this->db->jdate($obj->date_debut);
                $this->date_fin = $this->db->jdate($obj->date_fin);
                $this->salaire_base = $obj->salaire_base;
                $this->total_brut = $obj->total_brut;
                $this->total_cotisation_employee = $obj->total_cotisation_employee;
                $this->total_cotisation_employer = $obj->total_cotisation_employer;
                $this->its_base = $obj->its_base;
                $this->its_amount = $obj->its_amount;
                $this->cmu_amount = $obj->cmu_amount;
                $this->cmu_employer = $obj->cmu_employer;
                $this->net_a_payer = $obj->net_a_payer;
                $this->status = $obj->status;
                $this->date_paiement = $this->db->jdate($obj->date_paiement);
                $this->fk_user_creat = $obj->fk_user_creat;
                $this->fk_user_modif = $obj->fk_user_modif;
                $this->datec = $this->db->jdate($obj->datec);
                $this->tms = $this->db->jdate($obj->tms);

                $this->db->free($resql);
                $this->fetchLines();
                return $this->id;
            }
            $this->db->free($resql);
            return 0;
        } else {
            $this->error = "Error " . $this->db->lasterror();
            return -1;
        }
    }

    /**
     * Load lines
     *
     * @return int <0 if KO, >0 if OK
     */
    public function fetchLines()
    {
        $this->lines = array();

        $sql = "SELECT l.rowid, l.fk_fiche, l.code, l.label, l.amount,";
        $sql .= " l.employee_share, l.employer_share, l.taux, l.type, l.import_key";
        $sql .= " FROM ".MAIN_DB_PREFIX."pharma_paie_fiche_line as l";
        $sql .= " WHERE l.fk_fiche = ".((int) $this->id);

        dol_syslog(get_class($this)."::fetchLines", LOG_DEBUG);
        $resql = $this->db->query($sql);
        if ($resql) {
            $num = $this->db->num_rows($resql);
            $i = 0;
            while ($i < $num) {
                $obj = $this->db->fetch_object($resql);

                $line = new CiPaieFicheLine($this->db);
                $line->id = $obj->rowid;
                $line->fk_fiche = $obj->fk_fiche;
                $line->code = $obj->code;
                $line->label = $obj->label;
                $line->amount = $obj->amount;
                $line->employee_share = $obj->employee_share;
                $line->employer_share = $obj->employer_share;
                $line->taux = $obj->taux;
                $line->type = $obj->type;
                $line->import_key = $obj->import_key;

                $this->lines[] = $line;
                $i++;
            }
            $this->db->free($resql);
            return $num;
        } else {
            $this->error = "Error " . $this->db->lasterror();
            return -1;
        }
    }

    /**
     * Update object into database
     *
     * @param User $user      User that modifies
     * @param bool $notrigger false=launch triggers after, true=disable triggers
     * @return int             <0 if KO, >0 if OK
     */
    public function update(User $user, $notrigger = false)
    {
        $error = 0;

        $sql = "UPDATE ".MAIN_DB_PREFIX.$this->table_element." SET";
        $sql .= " ref = '".$this->db->escape($this->ref)."',";
        $sql .= " fk_user = ".((int) $this->fk_user).",";
        $sql .= " month = ".((int) $this->month).",";
        $sql .= " year = ".((int) $this->year).",";
        $sql .= " date_debut = ".($this->date_debut ? "'".$this->db->idate($this->date_debut)."'" : "null").",";
        $sql .= " date_fin = ".($this->date_fin ? "'".$this->db->idate($this->date_fin)."'" : "null").",";
        $sql .= " salaire_base = ".((float) $this->salaire_base).",";
        $sql .= " total_brut = ".((float) $this->total_brut).",";
        $sql .= " total_cotisation_employee = ".((float) $this->total_cotisation_employee).",";
        $sql .= " total_cotisation_employer = ".((float) $this->total_cotisation_employer).",";
        $sql .= " its_base = ".((float) $this->its_base).",";
        $sql .= " its_amount = ".((float) $this->its_amount).",";
        $sql .= " cmu_amount = ".((float) $this->cmu_amount).",";
        $sql .= " cmu_employer = ".((float) $this->cmu_employer).",";
        $sql .= " net_a_payer = ".((float) $this->net_a_payer).",";
        $sql .= " status = ".((int) $this->status).",";
        $sql .= " date_paiement = ".($this->date_paiement ? "'".$this->db->idate($this->date_paiement)."'" : "null").",";
        $sql .= " fk_user_modif = ".((int) $user->id)."";
        $sql .= " WHERE rowid = ".((int) $this->id);

        $this->db->begin();

        dol_syslog(get_class($this)."::update", LOG_DEBUG);
        $resql = $this->db->query($sql);
        if (!$resql) {
            $error++;
            $this->errors[] = "Error " . $this->db->lasterror();
        }

        if (!$error && !$notrigger) {
            $result = $this->call_trigger('PHARMAPAIE_FICHE_MODIFY', $user);
            if ($result < 0) {
                $error++;
            }
        }

        if (!$error) {
            $this->db->commit();
            return 1;
        } else {
            $this->db->rollback();
            return -1 * $error;
        }
    }

    /**
     * Delete object in database
     *
     * @param User $user      User that deletes
     * @param bool $notrigger false=launch triggers after, true=disable triggers
     * @return int             <0 if KO, >0 if OK
     */
    public function delete(User $user, $notrigger = false)
    {
        $error = 0;

        $this->db->begin();

        $sql = "DELETE FROM ".MAIN_DB_PREFIX."pharma_paie_fiche_line";
        $sql .= " WHERE fk_fiche = ".((int) $this->id);
        $this->db->query($sql);

        $sql = "DELETE FROM ".MAIN_DB_PREFIX.$this->table_element;
        $sql .= " WHERE rowid = ".((int) $this->id);

        dol_syslog(get_class($this)."::delete", LOG_DEBUG);
        $resql = $this->db->query($sql);
        if (!$resql) {
            $error++;
            $this->errors[] = "Error " . $this->db->lasterror();
        }

        if (!$error && !$notrigger) {
            $result = $this->call_trigger('PHARMAPAIE_FICHE_DELETE', $user);
            if ($result < 0) {
                $error++;
            }
        }

        if (!$error) {
            $this->db->commit();
            return 1;
        } else {
            $this->db->rollback();
            return -1 * $error;
        }
    }

    /**
     * Get next NumRef
     *
     * @param User $user User object
     * @return string
     */
    public function getNextNumRef()
    {
        global $conf;

        $sql = "SELECT MAX(CAST(SUBSTRING(ref FROM 5) AS SIGNED)) as max";
        $sql .= " FROM ".MAIN_DB_PREFIX.$this->table_element;
        $sql .= " WHERE ref LIKE 'FPAY%'";
        $sql .= " AND entity = ".((int) $conf->entity);

        $resql = $this->db->query($sql);
        if ($resql) {
            $obj = $this->db->fetch_object($resql);
            $max = (int) $obj->max;
        } else {
            $max = 0;
        }
        $max++;

        return "FPAY" . str_pad($max, 4, "0", STR_PAD_LEFT);
    }

    /**
     * Calculate total gross salary
     *
     * @return float
     */
    public function calculateBrut()
    {
        $this->total_brut = $this->salaire_base;

        foreach ($this->lines as $line) {
            if ($line->type == 'gain') {
                $this->total_brut += $line->amount;
            } elseif ($line->type == 'deduction') {
                $this->total_brut -= $line->amount;
            }
        }

        $this->total_brut = max(0, round($this->total_brut, 2));
        return $this->total_brut;
    }

    /**
     * Calculate CNPS contributions
     *
     * @return array Array with employee_share, employer_share
     */
    public function calculateCnps()
    {
        global $conf;

        $employee_rate = (float) $conf->global->CI_PAIE_CNPS_EMPLOYEE_RATE;
        $employer_rate_min = (float) $conf->global->CI_PAIE_CNPS_EMPLOYER_RATE_MIN;
        $employer_rate_max = (float) $conf->global->CI_PAIE_CNPS_EMPLOYER_RATE_MAX;

        $employee_share = $this->total_brut * ($employee_rate / 100);
        $employer_share = $this->total_brut * ($employer_rate_min / 100);

        $this->total_cotisation_employee = round($employee_share, 2);
        $this->total_cotisation_employer = round($employer_share, 2);

        return array(
            'employee_share' => $this->total_cotisation_employee,
            'employer_share' => $this->total_cotisation_employer,
            'employee_rate' => $employee_rate,
            'employer_rate' => $employer_rate_min
        );
    }

    /**
     * Calculate ITS (tax)
     *
     * @return float ITS amount
     */
    public function calculateIts()
    {
        $calculator = new CiPaieItsCalculator($this->db);

        // ITS base is total brut minus CNPS employee contribution
        $this->its_base = max(0, $this->total_brut - $this->total_cotisation_employee);
        $this->its_amount = $calculator->calculate($this->its_base);

        return $this->its_amount;
    }

    /**
     * Calculate CMU
     *
     * @return array Array with total, employer_share
     */
    public function calculateCmu()
    {
        global $conf;

        $cmu_total = (float) $conf->global->CI_PAIE_CMU_AMOUNT;
        $employer_share_percent = (float) $conf->global->CI_PAIE_CMU_EMPLOYER_SHARE;

        $this->cmu_amount = $cmu_total;
        $this->cmu_employer = round($cmu_total * ($employer_share_percent / 100), 2);

        return array(
            'total' => $this->cmu_amount,
            'employer_share' => $this->cmu_employer,
            'employee_share' => $this->cmu_amount - $this->cmu_employer
        );
    }

    /**
     * Calculate net to pay
     *
     * @return float Net amount
     */
    public function calculateNet()
    {
        $this->calculateBrut();
        $this->calculateCnps();
        $this->calculateIts();
        $this->calculateCmu();

        $total_deductions = $this->total_cotisation_employee + $this->its_amount + ($this->cmu_amount - $this->cmu_employer);

        // Add other deduction lines
        foreach ($this->lines as $line) {
            if ($line->type == 'deduction_line') {
                $total_deductions += $line->amount;
            }
        }

        $this->net_a_payer = max(0, round($this->total_brut - $total_deductions, 2));

        return $this->net_a_payer;
    }

    /**
     * Generate accounting entries for the payslip (OHADA compliant)
     *
     * @return array Array of accounting entries
     */
    public function generateAccountingEntries()
    {
        $entries = [];

        // 1. Salary expense (Debit 6611)
        $entries[] = [
            'account' => '6611',
            'label' => 'Salaires et appointements',
            'debit' => $this->total_brut,
            'credit' => 0
        ];

        // 2. Employer social charges (Debit 6312)
        $employer_charges = $this->total_cotisation_employer + $this->cmu_employer;
        $entries[] = [
            'account' => '6312',
            'label' => 'Charges sociales sur rémunérations',
            'debit' => $employer_charges,
            'credit' => 0
        ];

        // 3. Net salary to pay (Credit 422)
        $entries[] = [
            'account' => '422',
            'label' => 'Salaires nets à payer',
            'debit' => 0,
            'credit' => $this->net_a_payer
        ];

        // 4. CNPS employee share (Credit 4312)
        $entries[] = [
            'account' => '4312',
            'label' => 'CNPS à reverser - part salarié',
            'debit' => 0,
            'credit' => $this->total_cotisation_employee
        ];

        // 5. CNPS employer share (Credit 4313)
        $entries[] = [
            'account' => '4313',
            'label' => 'CNPS à reverser - part employeur',
            'debit' => 0,
            'credit' => $this->total_cotisation_employer
        ];

        // 6. CMU total (Credit 434)
        $entries[] = [
            'account' => '434',
            'label' => 'CMU à reverser',
            'debit' => 0,
            'credit' => $this->cmu_amount
        ];

        // 7. ITS (Credit 4421)
        $entries[] = [
            'account' => '4421',
            'label' => 'ITS à payer',
            'debit' => 0,
            'credit' => $this->its_amount
        ];

        return $entries;
    }

    /**
     * Verify accounting balance (debit = credit)
     *
     * @return bool True if balanced
     */
    public function verifyAccountingBalance()
    {
        $entries = $this->generateAccountingEntries();
        $total_debit = 0;
        $total_credit = 0;

        foreach ($entries as $entry) {
            $total_debit += $entry['debit'];
            $total_credit += $entry['credit'];
        }

        return abs($total_debit - $total_credit) < 0.01;
    }

    /**
     * Validate pay slip
     *
     * @param User $user User validating
     * @return int        <0 if KO, >0 if OK
     */
    public function validate(User $user)
    {
        $this->db->begin();

        $this->calculateNet();

        $this->status = self::STATUS_VALIDATED;

        $error = 0;
        $result = $this->update($user, true);
        if ($result < 0) {
            $error++;
        }

        if (!$error) {
            $result = $this->call_trigger('PHARMAPAIE_FICHE_VALIDATE', $user);
            if ($result < 0) {
                $error++;
            }
        }

        if (!$error) {
            $this->db->commit();
            return 1;
        } else {
            $this->db->rollback();
            return -1;
        }
    }

    /**
     * Set pay slip as paid
     *
     * @param User $user User
     * @param string $date_paiement Payment date
     * @return int <0 if KO, >0 if OK
     */
    public function setPaid(User $user, $date_paiement = '')
    {
        if (empty($date_paiement)) {
            $date_paiement = dol_now();
        }

        $this->status = self::STATUS_PAID;
        $this->date_paiement = $date_paiement;

        return $this->update($user);
    }

    /**
     * Generate PDF bulletin
     *
     * @param User $user User generating
     * @return string      File path or empty string on error
     */
    public function generatePdfBulletin(User $user)
    {
        global $conf, $langs;

        $langs->load("ci_paie@ci_paie");

        if (empty($this->id)) {
            $this->error = 'ObjectNotLoaded';
            return '';
        }

        if (!class_exists('CommonDocGenerator')) {
            include_once DOL_DOCUMENT_ROOT.'/core/class/commondocgenerator.class.php';
        }

        $filename = dol_sanitizeFileName($this->ref . '.pdf');
        $filedir = $conf->pharmaciepaie->dir_output . '/fiche';

        if (!file_exists($filedir)) {
            dol_mkdir($filedir);
        }

        $filepath = $filedir . '/' . $filename;

        // For this module, we'll use a simple PDF generation
        // In a real implementation, you would create a dedicated PDF class
        // Here we return the path where the PDF should be generated
        // The actual PDF generation would require a dedicated doc model

        return $filepath;
    }

    /**
     * Return status label
     *
     * @param int $mode 0=long label, 1=short label, 2=Picto + short label, 3=Picto, 4=Picto + long label
     * @return string
     */
    public function getLibStatut($mode = 0)
    {
        return $this->LibStatut($this->status, $mode);
    }

    /**
     * Return status label
     *
     * @param int $status Status id
     * @param int $mode   0=long label, 1=short label, 2=Picto + short label, 3=Picto, 4=Picto + long label
     * @return string
     */
    public function LibStatut($status, $mode = 0)
    {
        global $langs;
        $langs->load("ci_paie@ci_paie");

        if ($status == self::STATUS_DRAFT) {
            $statusType = 'status0';
            $statusLabel = $langs->trans('StatusDraft');
            $statusLabelShort = $langs->trans('StatusDraft');
        } elseif ($status == self::STATUS_VALIDATED) {
            $statusType = 'status1';
            $statusLabel = $langs->trans('StatusValidated');
            $statusLabelShort = $langs->trans('StatusValidated');
        } elseif ($status == self::STATUS_PAID) {
            $statusType = 'status6';
            $statusLabel = $langs->trans('StatusPaid');
            $statusLabelShort = $langs->trans('StatusPaid');
        } else {
            $statusType = 'status0';
            $statusLabel = 'Unknown';
            $statusLabelShort = 'Unknown';
        }

        return dolGetStatus($statusLabel, $statusLabelShort, '', $statusType, $mode);
    }
}
