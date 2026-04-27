<?php
/* Copyright (C) 2025 - LAURENTHDL <contact@laurenthdl.com>
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 */

/**
 * \file       htdocs/custom/ci_paie/class/cipaieannualits.class.php
 * \ingroup    pharmaciepaie
 * \brief      CRUD class for annual ITS declaration
 */

if (!class_exists('CommonObject')) {
    include_once DOL_DOCUMENT_ROOT.'/core/class/commonobject.class.php';
}

/**
 * Class CiPaieAnnualIts
 */
class CiPaieAnnualIts extends CommonObject
{
    /**
     * @var string ID to identify managed object
     */
    public $element = 'cipaieannualits';

    /**
     * @var string Name of table without prefix where object is stored
     */
    public $table_element = 'pharma_paie_annual_its';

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

    public $year;
    public $total_salaries;
    public $total_its;
    public $total_employees;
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

        $this->total_salaries = 0;
        $this->total_its = 0;
        $this->total_employees = 0;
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

        $this->db->begin();

        $sql = "INSERT INTO ".MAIN_DB_PREFIX.$this->table_element." (";
        $sql .= "entity,";
        $sql .= "year,";
        $sql .= "total_salaries,";
        $sql .= "total_its,";
        $sql .= "total_employees,";
        $sql .= "xml_file,";
        $sql .= "status,";
        $sql .= "date_declaration,";
        $sql .= "fk_user_creat,";
        $sql .= "fk_user_modif,";
        $sql .= "datec";
        $sql .= ") VALUES (";
        $sql .= " ".((int) $conf->entity).",";
        $sql .= " ".((int) $this->year).",";
        $sql .= " ".((float) $this->total_salaries).",";
        $sql .= " ".((float) $this->total_its).",";
        $sql .= " ".((int) $this->total_employees).",";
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

            if (!$notrigger) {
                $result = $this->call_trigger('PHARMAPAIE_ITS_CREATE', $user);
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
     * @param int $id  Id object
     * @param int $year Year
     * @return int      <0 if KO, 0 if not found, >0 if OK
     */
    public function fetch($id = 0, $year = 0)
    {
        global $conf;

        $sql = "SELECT t.rowid, t.entity, t.year, t.total_salaries, t.total_its,";
        $sql .= " t.total_employees, t.xml_file, t.status,";
        $sql .= " t.date_declaration, t.fk_user_creat, t.fk_user_modif, t.datec, t.tms";
        $sql .= " FROM ".MAIN_DB_PREFIX.$this->table_element." as t";
        if ($id) {
            $sql .= " WHERE t.rowid = ".((int) $id);
        } else {
            $sql .= " WHERE t.year = ".((int) $year);
            $sql .= " AND t.entity = ".((int) $conf->entity);
        }

        dol_syslog(get_class($this)."::fetch", LOG_DEBUG);
        $resql = $this->db->query($sql);
        if ($resql) {
            if ($this->db->num_rows($resql)) {
                $obj = $this->db->fetch_object($resql);

                $this->id = $obj->rowid;
                $this->entity = $obj->entity;
                $this->year = $obj->year;
                $this->total_salaries = $obj->total_salaries;
                $this->total_its = $obj->total_its;
                $this->total_employees = $obj->total_employees;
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
        $sql .= " year = ".((int) $this->year).",";
        $sql .= " total_salaries = ".((float) $this->total_salaries).",";
        $sql .= " total_its = ".((float) $this->total_its).",";
        $sql .= " total_employees = ".((int) $this->total_employees).",";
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
            $result = $this->call_trigger('PHARMAPAIE_ITS_MODIFY', $user);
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
            $result = $this->call_trigger('PHARMAPAIE_ITS_DELETE', $user);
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
     * Create annual ITS declaration from year by aggregating validated pay slips
     *
     * @param User $user User creating
     * @param int  $year Year
     * @return int         <0 if KO, Id of created object if OK
     */
    public function createFromYear(User $user, $year)
    {
        global $conf;

        $error = 0;

        $sql = "SELECT SUM(total_brut) as total_salaries,";
        $sql .= " SUM(its_amount) as total_its,";
        $sql .= " COUNT(DISTINCT fk_user) as total_employees";
        $sql .= " FROM ".MAIN_DB_PREFIX."pharma_paie_fiche";
        $sql .= " WHERE year = ".((int) $year);
        $sql .= " AND status >= ".CiPaieFiche::STATUS_VALIDATED;
        $sql .= " AND entity = ".((int) $conf->entity);

        dol_syslog(get_class($this)."::createFromYear", LOG_DEBUG);
        $resql = $this->db->query($sql);
        if (!$resql) {
            $this->errors[] = "Error " . $this->db->lasterror();
            return -1;
        }

        $obj = $this->db->fetch_object($resql);
        $this->db->free($resql);

        $this->year = $year;
        $this->total_salaries = (float) $obj->total_salaries;
        $this->total_its = (float) $obj->total_its;
        $this->total_employees = (int) $obj->total_employees;
        $this->status = self::STATUS_DRAFT;

        $result = $this->create($user);
        if ($result < 0) {
            return -1;
        }

        return $this->id;
    }

    /**
     * Generate XML for DGI (ITS annual declaration)
     *
     * @param User $user User generating
     * @return string      File path or empty string on error
     */
    public function generateXmlDgi(User $user)
    {
        global $conf;

        if (empty($this->id)) {
            $this->error = 'ObjectNotLoaded';
            return '';
        }

        $filename = dol_sanitizeFileName('ITS_' . $this->year . '.xml');
        $filedir = $conf->pharmaciepaie->dir_output . '/its';

        if (!file_exists($filedir)) {
            dol_mkdir($filedir);
        }

        $filepath = $filedir . '/' . $filename;

        $xml = new SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?><DeclarationITS/>');
        $xml->addChild('AnneeFiscale', $this->year);
        $xml->addChild('TotalSalaires', price2num($this->total_salaries, 'MT'));
        $xml->addChild('TotalITS', price2num($this->total_its, 'MT'));
        $xml->addChild('NombreEmployes', $this->total_employees);
        $xml->addChild('DateDeclaration', dol_print_date(dol_now(), '%Y-%m-%d'));

        // Add individual employee ITS details
        $sql = "SELECT f.fk_user, u.lastname, u.firstname, SUM(f.total_brut) as total_brut, SUM(f.its_amount) as total_its";
        $sql .= " FROM ".MAIN_DB_PREFIX."pharma_paie_fiche as f";
        $sql .= " LEFT JOIN ".MAIN_DB_PREFIX."user as u ON u.rowid = f.fk_user";
        $sql .= " WHERE f.year = ".((int) $this->year);
        $sql .= " AND f.status >= ".CiPaieFiche::STATUS_VALIDATED;
        $sql .= " AND f.entity = ".((int) $conf->entity);
        $sql .= " GROUP BY f.fk_user, u.lastname, u.firstname";

        $resql = $this->db->query($sql);
        if ($resql) {
            $employees = $xml->addChild('Employes');
            while ($obj = $this->db->fetch_object($resql)) {
                $emp = $employees->addChild('Employe');
                $emp->addChild('Nom', $obj->lastname);
                $emp->addChild('Prenom', $obj->firstname);
                $emp->addChild('SalaireBrutAnnuel', price2num($obj->total_brut, 'MT'));
                $emp->addChild('ITSAnnuel', price2num($obj->total_its, 'MT'));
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
