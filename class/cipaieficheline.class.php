<?php
/* Copyright (C) 2025 - LAURENTHDL <contact@laurenthdl.com>
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 */

/**
 * \file       htdocs/custom/ci_paie/class/cipaieficheline.class.php
 * \ingroup    pharmaciepaie
 * \brief      CRUD class for pay slip line
 */

if (!class_exists('CommonObjectLine')) {
    include_once DOL_DOCUMENT_ROOT.'/core/class/commonobjectline.class.php';
}

/**
 * Class CiPaieFicheLine
 */
class CiPaieFicheLine extends CommonObjectLine
{
    /**
     * @var string ID to identify managed object
     */
    public $element = 'cipaieficheline';

    /**
     * @var string Name of table without prefix where object is stored
     */
    public $table_element = 'pharma_paie_fiche_line';

    public $fk_fiche;
    public $code;
    public $label;
    public $amount;
    public $employee_share;
    public $employer_share;
    public $taux;
    public $type;
    public $import_key;

    /**
     * Constructor
     *
     * @param DoliDB $db Database handler
     */
    public function __construct($db)
    {
        $this->db = $db;

        $this->amount = 0;
        $this->employee_share = 0;
        $this->employer_share = 0;
        $this->taux = 0;
    }

    /**
     * Create pay slip line into database
     *
     * @param User $user      User that creates
     * @param bool $notrigger false=launch triggers after, true=disable triggers
     * @return int             <0 if KO, Id of created object if OK
     */
    public function create(User $user, $notrigger = false)
    {
        $error = 0;

        $sql = "INSERT INTO ".MAIN_DB_PREFIX.$this->table_element." (";
        $sql .= "fk_fiche,";
        $sql .= "code,";
        $sql .= "label,";
        $sql .= "amount,";
        $sql .= "employee_share,";
        $sql .= "employer_share,";
        $sql .= "taux,";
        $sql .= "type,";
        $sql .= "import_key";
        $sql .= ") VALUES (";
        $sql .= " ".((int) $this->fk_fiche).",";
        $sql .= " '".$this->db->escape($this->code)."',";
        $sql .= " '".$this->db->escape($this->label)."',";
        $sql .= " ".((float) $this->amount).",";
        $sql .= " ".((float) $this->employee_share).",";
        $sql .= " ".((float) $this->employer_share).",";
        $sql .= " ".((float) $this->taux).",";
        $sql .= " '".$this->db->escape($this->type)."',";
        $sql .= " ".($this->import_key ? "'".$this->db->escape($this->import_key)."'" : "null");
        $sql .= ")";

        dol_syslog(get_class($this)."::create", LOG_DEBUG);
        $resql = $this->db->query($sql);
        if (!$resql) {
            $error++;
            $this->errors[] = "Error " . $this->db->lasterror();
        }

        if (!$error) {
            $this->id = $this->db->last_insert_id(MAIN_DB_PREFIX.$this->table_element);
            return $this->id;
        }

        return -1 * $error;
    }

    /**
     * Load object in memory from the database
     *
     * @param int $id Id object
     * @return int     <0 if KO, 0 if not found, >0 if OK
     */
    public function fetch($id)
    {
        $sql = "SELECT t.rowid, t.fk_fiche, t.code, t.label, t.amount,";
        $sql .= " t.employee_share, t.employer_share, t.taux, t.type, t.import_key";
        $sql .= " FROM ".MAIN_DB_PREFIX.$this->table_element." as t";
        $sql .= " WHERE t.rowid = ".((int) $id);

        dol_syslog(get_class($this)."::fetch", LOG_DEBUG);
        $resql = $this->db->query($sql);
        if ($resql) {
            if ($this->db->num_rows($resql)) {
                $obj = $this->db->fetch_object($resql);

                $this->id = $obj->rowid;
                $this->fk_fiche = $obj->fk_fiche;
                $this->code = $obj->code;
                $this->label = $obj->label;
                $this->amount = $obj->amount;
                $this->employee_share = $obj->employee_share;
                $this->employer_share = $obj->employer_share;
                $this->taux = $obj->taux;
                $this->type = $obj->type;
                $this->import_key = $obj->import_key;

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
        $sql .= " fk_fiche = ".((int) $this->fk_fiche).",";
        $sql .= " code = '".$this->db->escape($this->code)."',";
        $sql .= " label = '".$this->db->escape($this->label)."',";
        $sql .= " amount = ".((float) $this->amount).",";
        $sql .= " employee_share = ".((float) $this->employee_share).",";
        $sql .= " employer_share = ".((float) $this->employer_share).",";
        $sql .= " taux = ".((float) $this->taux).",";
        $sql .= " type = '".$this->db->escape($this->type)."'";
        $sql .= " WHERE rowid = ".((int) $this->id);

        dol_syslog(get_class($this)."::update", LOG_DEBUG);
        $resql = $this->db->query($sql);
        if (!$resql) {
            $error++;
            $this->errors[] = "Error " . $this->db->lasterror();
        }

        if (!$error) {
            return 1;
        } else {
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
        $sql = "DELETE FROM ".MAIN_DB_PREFIX.$this->table_element;
        $sql .= " WHERE rowid = ".((int) $this->id);

        dol_syslog(get_class($this)."::delete", LOG_DEBUG);
        $resql = $this->db->query($sql);
        if (!$resql) {
            $this->errors[] = "Error " . $this->db->lasterror();
            return -1;
        }

        return 1;
    }
}
