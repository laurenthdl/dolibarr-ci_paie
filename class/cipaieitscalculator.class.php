<?php
/* Copyright (C) 2025 - LAURENTHDL <contact@laurenthdl.com>
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 */

/**
 * \file       htdocs/custom/ci_paie/class/cipaieitscalculator.class.php
 * \ingroup    pharmaciepaie
 * \brief      ITS progressive tax calculator
 */

/**
 * Class CiPaieItsCalculator
 */
class CiPaieItsCalculator
{
    /**
     * @var DoliDB Database handler
     */
    public $db;

    /**
     * @var array Tax brackets
     */
    public $brackets = array();

    /**
     * Constructor
     *
     * @param DoliDB $db Database handler
     */
    public function __construct($db)
    {
        $this->db = $db;
        $this->loadBrackets();
    }

    /**
     * Load active ITS brackets from database
     *
     * @return int <0 if KO, >0 if OK
     */
    public function loadBrackets()
    {
        global $conf;

        $this->brackets = array();

        $sql = "SELECT bracket_from, bracket_to, rate";
        $sql .= " FROM ".MAIN_DB_PREFIX."pharma_paie_its_bracket";
        $sql .= " WHERE active = 1";
        $sql .= " AND entity = ".((int) $conf->entity);
        $sql .= " ORDER BY bracket_from ASC";

        dol_syslog(get_class($this)."::loadBrackets", LOG_DEBUG);
        $resql = $this->db->query($sql);
        if ($resql) {
            $num = $this->db->num_rows($resql);
            $i = 0;
            while ($i < $num) {
                $obj = $this->db->fetch_object($resql);
                $this->brackets[] = array(
                    'from' => (float) $obj->bracket_from,
                    'to' => (float) $obj->bracket_to,
                    'rate' => (float) $obj->rate
                );
                $i++;
            }
            $this->db->free($resql);
            return $num;
        } else {
            return -1;
        }
    }

    /**
     * Calculate ITS for a given taxable income using progressive brackets
     *
     * @param float $taxable_income Taxable income (base ITS)
     * @return float                 ITS amount
     */
    public function calculate($taxable_income)
    {
        $total_tax = 0;
        $remaining = $taxable_income;

        if (empty($this->brackets)) {
            // Default fallback brackets for Ivory Coast if none in DB
            $this->brackets = array(
                array('from' => 0, 'to' => 300000, 'rate' => 0),
                array('from' => 300000, 'to' => 500000, 'rate' => 10),
                array('from' => 500000, 'to' => 1000000, 'rate' => 15),
                array('from' => 1000000, 'to' => 1500000, 'rate' => 20),
                array('from' => 1500000, 'to' => 2000000, 'rate' => 25),
                array('from' => 2000000, 'to' => 3000000, 'rate' => 30),
                array('from' => 3000000, 'to' => 5000000, 'rate' => 35),
                array('from' => 5000000, 'to' => 1000000000000, 'rate' => 60),
            );
        }

        foreach ($this->brackets as $bracket) {
            if ($remaining <= 0) {
                break;
            }

            $bracket_size = $bracket['to'] - $bracket['from'];

            if ($remaining > $bracket_size) {
                $taxable_in_bracket = $bracket_size;
            } else {
                $taxable_in_bracket = $remaining;
            }

            $tax_for_bracket = $taxable_in_bracket * ($bracket['rate'] / 100);
            $total_tax += $tax_for_bracket;
            $remaining -= $taxable_in_bracket;
        }

        return round($total_tax, 2);
    }

    /**
     * Get tax brackets detail for a given income
     *
     * @param float $taxable_income Taxable income
     * @return array                 Array of bracket details with tax for each
     */
    public function getBracketDetails($taxable_income)
    {
        $details = array();
        $remaining = $taxable_income;

        foreach ($this->brackets as $bracket) {
            if ($remaining <= 0) {
                break;
            }

            $bracket_size = $bracket['to'] - $bracket['from'];

            if ($remaining > $bracket_size) {
                $taxable_in_bracket = $bracket_size;
            } else {
                $taxable_in_bracket = $remaining;
            }

            $tax_for_bracket = $taxable_in_bracket * ($bracket['rate'] / 100);

            $details[] = array(
                'from' => $bracket['from'],
                'to' => $bracket['to'],
                'rate' => $bracket['rate'],
                'taxable_amount' => $taxable_in_bracket,
                'tax' => round($tax_for_bracket, 2)
            );

            $remaining -= $taxable_in_bracket;
        }

        return $details;
    }
}
