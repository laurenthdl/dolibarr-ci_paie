<?php
/* Copyright (C) 2025 - LAURENTHDL <contact@laurenthdl.com>
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 */

/**
 * \file       htdocs/custom/ci_paie/core/triggers/interface_99_modCiPaie_CiPaieTriggers.class.php
 * \ingroup    pharmaciepaie
 * \brief      Trigger file for PharmaciePaie module
 */

if (!class_exists('DolibarrTriggers')) {
    require_once DOL_DOCUMENT_ROOT.'/core/triggers/dolibarrtriggers.class.php';
}

/**
 * Class InterfacePharmaciePaieTriggers
 */
class InterfacePharmaciePaieTriggers extends DolibarrTriggers
{
    /**
     * @var string Family of trigger
     */
    public $family = 'pharmaciepaie';

    /**
     * @var string Description of trigger
     */
    public $description = "Triggers for PharmaciePaie module";

    /**
     * @var string Version of trigger
     */
    public $version = self::VERSION_DOLIBARR;

    /**
     * @var string Image filename for trigger
     */
    public $picto = 'payment';

    /**
     * Function called when a Dolibarr business event is triggered.
     *
     * @param string       $action Event action code
     * @param Object       $object Object
     * @param User         $user   Object user
     * @param Translate    $langs  Object langs
     * @param Conf         $conf   Object conf
     * @return int                  <0 if KO, 0 if no action, >0 if OK
     */
    public function runTrigger($action, $object, User $user, Translate $langs, Conf $conf)
    {
        if (empty($conf->pharmaciepaie->enabled)) {
            return 0;
        }

        dol_syslog("Trigger '" . $this->name . "' for action '" . $action . "' launched by " . __FILE__, LOG_DEBUG);

        if ($action == 'PHARMAPAIE_FICHE_VALIDATE') {
            $this->db->begin();

            $error = 0;

            // Update or create BDC CNPS for the month
            $bdc = new CiPaieBdc($this->db);
            $result = $bdc->fetch(0, '');

            // Check if BDC already exists for this month/year
            $sql = "SELECT rowid FROM ".MAIN_DB_PREFIX."pharma_paie_bdc";
            $sql .= " WHERE month = ".((int) $object->month);
            $sql .= " AND year = ".((int) $object->year);
            $sql .= " AND entity = ".((int) $conf->entity);

            $resql = $this->db->query($sql);
            if ($resql) {
                if ($this->db->num_rows($resql)) {
                    $obj = $this->db->fetch_object($resql);
                    $bdc->fetch($obj->rowid);
                }
                $this->db->free($resql);
            }

            if (!empty($bdc->id)) {
                // Recalculate BDC from all validated pay slips
                $sql = "SELECT SUM(total_brut) as total_wages,";
                $sql .= " SUM(total_cotisation_employee) as total_cnps_employee,";
                $sql .= " SUM(total_cotisation_employer) as total_cnps_employer,";
                $sql .= " SUM(cmu_amount) as total_cmu,";
                $sql .= " COUNT(rowid) as number_employees";
                $sql .= " FROM ".MAIN_DB_PREFIX."pharma_paie_fiche";
                $sql .= " WHERE month = ".((int) $object->month);
                $sql .= " AND year = ".((int) $object->year);
                $sql .= " AND status >= ".CiPaieFiche::STATUS_VALIDATED;
                $sql .= " AND entity = ".((int) $conf->entity);

                $resql = $this->db->query($sql);
                if ($resql) {
                    $obj = $this->db->fetch_object($resql);
                    $bdc->total_wages = (float) $obj->total_wages;
                    $bdc->total_cnps_employee = (float) $obj->total_cnps_employee;
                    $bdc->total_cnps_employer = (float) $obj->total_cnps_employer;
                    $bdc->total_cmu = (float) $obj->total_cmu;
                    $bdc->number_employees = (int) $obj->number_employees;
                    $this->db->free($resql);

                    $result = $bdc->update($user, true);
                    if ($result < 0) {
                        $error++;
                    }
                }
            } else {
                $result = $bdc->createFromMonth($user, $object->month, $object->year);
                if ($result < 0) {
                    $error++;
                }
            }

            // Update or create annual ITS for the year
            $annualIts = new CiPaieAnnualIts($this->db);
            $result = $annualIts->fetch(0, $object->year);

            if ($result > 0) {
                // Recalculate annual ITS
                $sql = "SELECT SUM(total_brut) as total_salaries,";
                $sql .= " SUM(its_amount) as total_its,";
                $sql .= " COUNT(DISTINCT fk_user) as total_employees";
                $sql .= " FROM ".MAIN_DB_PREFIX."pharma_paie_fiche";
                $sql .= " WHERE year = ".((int) $object->year);
                $sql .= " AND status >= ".CiPaieFiche::STATUS_VALIDATED;
                $sql .= " AND entity = ".((int) $conf->entity);

                $resql = $this->db->query($sql);
                if ($resql) {
                    $obj = $this->db->fetch_object($resql);
                    $annualIts->total_salaries = (float) $obj->total_salaries;
                    $annualIts->total_its = (float) $obj->total_its;
                    $annualIts->total_employees = (int) $obj->total_employees;
                    $this->db->free($resql);

                    $result = $annualIts->update($user, true);
                    if ($result < 0) {
                        $error++;
                    }
                }
            } else {
                $result = $annualIts->createFromYear($user, $object->year);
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

        return 0;
    }
}
