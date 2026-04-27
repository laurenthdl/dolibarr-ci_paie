<?php
/* Copyright (C) 2025 - LAURENTHDL <contact@laurenthdl.com>
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 */

/**
 * \file       htdocs/custom/ci_paie/class/cipaiebdc.class.php
 * \ingroup    pharmaciepaie
 * \brief      CRUD class for BDC CNPS
 */

if (!class_exists('CommonObject')) {
    include_once DOL_DOCUMENT_ROOT.'/core/class/commonobject.class.php';
}

/**
 * Class CiPaieBdc
 */
class CiPaieBdc extends CommonObject
{
    /**
     * @var string ID to identify managed object
     */
    public $element = 'cipaiebdc';

    /**
     * @var string Name of table without prefix where object is stored
     */
    public $table_element = 'pharma_paie_bdc';

    /**
     * @var int Does object support multicompany module ?
     */
    public $ismultientitymanaged = 1;

    /**
     * @var int Does object support extrafields ?
     */
    public $isextrafieldmanaged = 0;

    /**
     * Status draft
     */
    const STATUS_DRAFT = 0;

    /**
     * Status validated
     */
    const STATUS_VALIDATED = 1;

    public $picto = 'payment';

    public $ref;
    public $month;
    public $year;
    public $total_wages;
    public $total_cnps_employee;
    public $total_cnps_employer;
    public $total_cmu;
    public $number_employees;
    public $xml_file;
    public $status;
    public $date_declaration;
    public $fk_user_creat;
    public $fk_user_modif;
    public $datec;
    public $tms;

    /**
     * Constructor
     *
     * @param DoliDB $db Database handler
     */
    public function __construct($db)
    {
        $this->db = $db;

        $this->total_wages = 0;
        $this->total_cnps_employee = 0;
        $this->total_cnps_employer = 0;
        $this->total_cmu = 0;
        $this->number_employees = 0;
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
        $sql .= "month,";
        $sql .= "year,";
        $sql .= "total_wages,";
        $sql .= "total_cnps_employee,";
        $sql .= "total_cnps_employer,";
        $sql .= "total_cmu,";
        $sql .= "number_employees,";
        $sql .= "xml_file,";
        $sql .= "status,";
        $sql .= "date_declaration,";
        $sql .= "fk_user_creat,";
        $sql .= "fk_user_modif,";
        $sql .= "datec";
        $sql .= ") VALUES (";
        $sql .= " ".((int) $conf->entity).",";
        $sql .= " '".$this->db->escape($this->ref)."',";
        $sql .= " ".((int) $this->month).",";
        $sql .= " ".((int) $this->year).",";
        $sql .= " ".((float) $this->total_wages).",";
        $sql .= " ".((float) $this->total_cnps_employee).",";
        $sql .= " ".((float) $this->total_cnps_employer).",";
        $sql .= " ".((float) $this->total_cmu).",";
        $sql .= " ".((int) $this->number_employees).",";
        $sql .= " ".($this->xml_file ? "'".$this->db->escape($this->xml_file)."'" : "null").",";
        $sql .= " ".((int) $this->status).",";
        $sql .= " ".($this->date_declaration ? "'".$this->db->idate($this->date_declaration)."'" : "null").",";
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
                $result = $this->call_trigger('PHARMAPAIE_BDC_CREATE', $user);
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
        $sql = "SELECT t.rowid, t.entity, t.ref, t.month, t.year,";
        $sql .= " t.total_wages, t.total_cnps_employee, t.total_cnps_employer,";
        $sql .= " t.total_cmu, t.number_employees, t.xml_file, t.status,";
        $sql .= " t.date_declaration, t.fk_user_creat, t.fk_user_modif, t.datec, t.tms";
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
                $this->month = $obj->month;
                $this->year = $obj->year;
                $this->total_wages = $obj->total_wages;
                $this->total_cnps_employee = $obj->total_cnps_employee;
                $this->total_cnps_employer = $obj->total_cnps_employer;
                $this->total_cmu = $obj->total_cmu;
                $this->number_employees = $obj->number_employees;
                $this->xml_file = $obj->xml_file;
                $this->status = $obj->status;
                $this->date_declaration = $this->db->jdate($obj->date_declaration);
                $this->fk_user_creat = $obj->fk_user_creat;
                $this->fk_user_modif = $obj->fk_user_modif;
                $this->datec = $this->db->jdate($obj->datec);
                $this->tms = $this->db->jdate($obj->tms);

                $this->db->free($resql);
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
        $sql .= " month = ".((int) $this->month).",";
        $sql .= " year = ".((int) $this->year).",";
        $sql .= " total_wages = ".((float) $this->total_wages).",";
        $sql .= " total_cnps_employee = ".((float) $this->total_cnps_employee).",";
        $sql .= " total_cnps_employer = ".((float) $this->total_cnps_employer).",";
        $sql .= " total_cmu = ".((float) $this->total_cmu).",";
        $sql .= " number_employees = ".((int) $this->number_employees).",";
        $sql .= " xml_file = ".($this->xml_file ? "'".$this->db->escape($this->xml_file)."'" : "null").",";
        $sql .= " status = ".((int) $this->status).",";
        $sql .= " date_declaration = ".($this->date_declaration ? "'".$this->db->idate($this->date_declaration)."'" : "null").",";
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
            $result = $this->call_trigger('PHARMAPAIE_BDC_MODIFY', $user);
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

        $sql = "DELETE FROM ".MAIN_DB_PREFIX.$this->table_element;
        $sql .= " WHERE rowid = ".((int) $this->id);

        dol_syslog(get_class($this)."::delete", LOG_DEBUG);
        $resql = $this->db->query($sql);
        if (!$resql) {
            $error++;
            $this->errors[] = "Error " . $this->db->lasterror();
        }

        if (!$error && !$notrigger) {
            $result = $this->call_trigger('PHARMAPAIE_BDC_DELETE', $user);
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

        $sql = "SELECT MAX(CAST(SUBSTRING(ref FROM 4) AS SIGNED)) as max";
        $sql .= " FROM ".MAIN_DB_PREFIX.$this->table_element;
        $sql .= " WHERE ref LIKE 'BDC%'";
        $sql .= " AND entity = ".((int) $conf->entity);

        $resql = $this->db->query($sql);
        if ($resql) {
            $obj = $this->db->fetch_object($resql);
            $max = (int) $obj->max;
        } else {
            $max = 0;
        }
        $max++;

        return "BDC" . str_pad($max, 4, "0", STR_PAD_LEFT);
    }

    /**
     * Create BDC from month/year by aggregating validated pay slips
     *
     * @param User $user  User creating
     * @param int  $month Month
     * @param int  $year  Year
     * @return int         <0 if KO, Id of created object if OK
     */
    public function createFromMonth(User $user, $month, $year)
    {
        global $conf;

        $error = 0;

        $sql = "SELECT SUM(total_brut) as total_wages,";
        $sql .= " SUM(total_cotisation_employee) as total_cnps_employee,";
        $sql .= " SUM(total_cotisation_employer) as total_cnps_employer,";
        $sql .= " SUM(cmu_amount) as total_cmu,";
        $sql .= " COUNT(rowid) as number_employees";
        $sql .= " FROM ".MAIN_DB_PREFIX."pharma_paie_fiche";
        $sql .= " WHERE month = ".((int) $month);
        $sql .= " AND year = ".((int) $year);
        $sql .= " AND status >= ".CiPaieFiche::STATUS_VALIDATED;
        $sql .= " AND entity = ".((int) $conf->entity);

        dol_syslog(get_class($this)."::createFromMonth", LOG_DEBUG);
        $resql = $this->db->query($sql);
        if (!$resql) {
            $this->errors[] = "Error " . $this->db->lasterror();
            return -1;
        }

        $obj = $this->db->fetch_object($resql);
        $this->db->free($resql);

        $this->month = $month;
        $this->year = $year;
        $this->total_wages = (float) $obj->total_wages;
        $this->total_cnps_employee = (float) $obj->total_cnps_employee;
        $this->total_cnps_employer = (float) $obj->total_cnps_employer;
        $this->total_cmu = (float) $obj->total_cmu;
        $this->number_employees = (int) $obj->number_employees;
        $this->status = self::STATUS_DRAFT;

        $result = $this->create($user);
        if ($result < 0) {
            return -1;
        }

        return $this->id;
    }

    /**
     * Generate XML for CNPS declaration
     *
     * @param User $user User generating
     * @return string      File path or empty string on error
     */
    public function generateXmlCnps(User $user)
    {
        global $conf;

        if (empty($this->id)) {
            $this->error = 'ObjectNotLoaded';
            return '';
        }

        $filename = dol_sanitizeFileName($this->ref . '_CNPS.xml');
        $filedir = $conf->pharmaciepaie->dir_output . '/bdc';

        if (!file_exists($filedir)) {
            dol_mkdir($filedir);
        }

        $filepath = $filedir . '/' . $filename;

        $xml = new SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?><DeclarationCNPS/>');
        $xml->addChild('Reference', $this->ref);
        $xml->addChild('Mois', str_pad($this->month, 2, '0', STR_PAD_LEFT));
        $xml->addChild('Annee', $this->year);
        $xml->addChild('TotalSalaires', price2num($this->total_wages, 'MT'));
        $xml->addChild('TotalCNPSEmploye', price2num($this->total_cnps_employee, 'MT'));
        $xml->addChild('TotalCNPSEmployeur', price2num($this->total_cnps_employer, 'MT'));
        $xml->addChild('TotalCMU', price2num($this->total_cmu, 'MT'));
        $xml->addChild('NombreEmployes', $this->number_employees);
        $xml->addChild('DateDeclaration', dol_print_date(dol_now(), '%Y-%m-%d'));

        // Add individual employee details
        $sql = "SELECT f.ref, f.total_brut, f.total_cotisation_employee, f.total_cotisation_employer, f.cmu_amount";
        $sql .= " FROM ".MAIN_DB_PREFIX."pharma_paie_fiche as f";
        $sql .= " WHERE f.month = ".((int) $this->month);
        $sql .= " AND f.year = ".((int) $this->year);
        $sql .= " AND f.status >= ".CiPaieFiche::STATUS_VALIDATED;
        $sql .= " AND f.entity = ".((int) $conf->entity);

        $resql = $this->db->query($sql);
        if ($resql) {
            $employees = $xml->addChild('Employes');
            while ($obj = $this->db->fetch_object($resql)) {
                $emp = $employees->addChild('Employe');
                $emp->addChild('Reference', $obj->ref);
                $emp->addChild('SalaireBrut', price2num($obj->total_brut, 'MT'));
                $emp->addChild('CNPSEmploye', price2num($obj->total_cotisation_employee, 'MT'));
                $emp->addChild('CNPSEmployeur', price2num($obj->total_cotisation_employer, 'MT'));
                $emp->addChild('CMU', price2num($obj->cmu_amount, 'MT'));
            }
            $this->db->free($resql);
        }

        $dom = dom_import_simplexml($xml)->ownerDocument;
        $dom->formatOutput = true;
        $dom->save($filepath);

        if (file_exists($filepath)) {
            $this->xml_file = $filepath;
            $this->update($user, true);
            return $filepath;
        }

        return '';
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
        } else {
            $statusType = 'status0';
            $statusLabel = 'Unknown';
            $statusLabelShort = 'Unknown';
        }

        return dolGetStatus($statusLabel, $statusLabelShort, '', $statusType, $mode);
    }
}
