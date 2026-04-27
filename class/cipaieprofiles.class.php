<?php
/* Copyright (C) 2025 - LAURENTHDL <contact@laurenthdl.com>
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 */

/**
 * \file       htdocs/custom/ci_paie/class/cipaieprofiles.class.php
 * \ingroup    cipaie
 * \brief      Predefined payroll profiles for pharmacy personnel in Côte d'Ivoire
 */

/**
 * Class CiPaieProfiles
 *
 * Defines default payroll configurations per job profile.
 * Each profile contains the list of payroll lines (gains, deductions, charges)
 * that are automatically suggested when creating a payslip.
 */
class CiPaieProfiles
{
    /**
     * @var DoliDB Database handler
     */
    public $db;

    /**
     * Available job profiles
     */
    const PROFILE_PHARMACIEN_TITULAIRE = 'PHARMACIEN_TITULAIRE';
    const PROFILE_PHARMACIEN_ADJOINT   = 'PHARMACIEN_ADJOINT';
    const PROFILE_PREPARATEUR          = 'PREPARATEUR';
    const PROFILE_CAISSIER             = 'C AISSIER';
    const PROFILE_AGENT_SECURITE       = 'AGENT_SECURITE';
    const PROFILE_AGENT_ENTRETIEN      = 'AGENT_ENTRETIEN';
    const PROFILE_STAGIAIRE            = 'STAGIAIRE';

    /**
     * Constructor
     *
     * @param DoliDB $db Database handler
     */
    public function __construct($db)
    {
        $this->db = $db;
    }

    /**
     * Get all available profiles
     *
     * @return array Profile code => label
     */
    public static function getProfiles()
    {
        global $langs;
        $langs->load("ci_paie@ci_paie");

        return [
            self::PROFILE_PHARMACIEN_TITULAIRE => $langs->trans('ProfilePharmacienTitulaire'),
            self::PROFILE_PHARMACIEN_ADJOINT   => $langs->trans('ProfilePharmacienAdjoint'),
            self::PROFILE_PREPARATEUR          => $langs->trans('ProfilePreparateur'),
            self::PROFILE_CAISSIER             => $langs->trans('ProfileCaissier'),
            self::PROFILE_AGENT_SECURITE       => $langs->trans('ProfileAgentSecurite'),
            self::PROFILE_AGENT_ENTRETIEN      => $langs->trans('ProfileAgentEntretien'),
            self::PROFILE_STAGIAIRE            => $langs->trans('ProfileStagiaire'),
        ];
    }

    /**
     * Get default payroll lines for a given profile
     *
     * Each line is an associative array with keys:
     *   code, label, type (gain|deduction|tier|charge), amount, employer_share, taux
     *
     * @param string $profileCode Profile constant
     * @return array
     */
    public static function getDefaultLinesForProfile($profileCode)
    {
        global $conf;

        $lines = [];

        switch ($profileCode) {
            case self::PROFILE_PHARMACIEN_TITULAIRE:
                $lines = [
                    ['code' => 'SALBASE',               'label' => 'Salaire de base',                     'type' => 'gain',     'amount' => 0, 'employer_share' => 0, 'taux' => 0],
                    ['code' => 'PRIME_ANCIENNETE',      'label' => 'Prime d\'ancienneté',                  'type' => 'gain',     'amount' => 0, 'employer_share' => 0, 'taux' => 0],
                    ['code' => 'PRIME_RESPONSABILITE',  'label' => 'Prime de responsabilité',             'type' => 'gain',     'amount' => 0, 'employer_share' => 0, 'taux' => 0],
                    ['code' => 'INDEMNITE_TRANSPORT',   'label' => 'Indemnité de transport',              'type' => 'gain',     'amount' => 0, 'employer_share' => 0, 'taux' => 0],
                    ['code' => 'AVANTAGE_NATURE_VOITURE','label' => 'Avantage en nature – Véhicule',      'type' => 'charge',   'amount' => 0, 'employer_share' => 0, 'taux' => 0],
                    ['code' => 'AVANTAGE_NATURE_LOGEMENT','label' => 'Avantage en nature – Logement',     'type' => 'charge',   'amount' => 0, 'employer_share' => 0, 'taux' => 0],
                    ['code' => 'AVNAT_DEDUCTION',       'label' => 'Déduction avantage en nature',        'type' => 'deduction','amount' => 0, 'employer_share' => 0, 'taux' => 0],
                    ['code' => 'CNPS_EMPLOYEE',         'label' => 'CNPS – part salarié',                 'type' => 'tier',     'amount' => 0, 'employer_share' => 0, 'taux' => 6.3],
                    ['code' => 'CNPS_EMPLOYER',         'label' => 'CNPS – part employeur',               'type' => 'tier',     'amount' => 0, 'employer_share' => 0, 'taux' => 16.5],
                    ['code' => 'CMU_EMPLOYEE',          'label' => 'CMU – part salarié',                  'type' => 'tier',     'amount' => 0, 'employer_share' => 0, 'taux' => 0],
                    ['code' => 'CMU_EMPLOYER',          'label' => 'CMU – part employeur',                'type' => 'tier',     'amount' => 0, 'employer_share' => 0, 'taux' => 0],
                    ['code' => 'ITS',                   'label' => 'ITS – Impôt sur les traitements',     'type' => 'tier',     'amount' => 0, 'employer_share' => 0, 'taux' => 0],
                ];
                break;

            case self::PROFILE_PHARMACIEN_ADJOINT:
                $lines = [
                    ['code' => 'SALBASE',               'label' => 'Salaire de base',                     'type' => 'gain',     'amount' => 0, 'employer_share' => 0, 'taux' => 0],
                    ['code' => 'PRIME_ANCIENNETE',      'label' => 'Prime d\'ancienneté',                  'type' => 'gain',     'amount' => 0, 'employer_share' => 0, 'taux' => 0],
                    ['code' => 'PRIME_RISQUE',          'label' => 'Prime de risque (garde/nuit)',        'type' => 'gain',     'amount' => 0, 'employer_share' => 0, 'taux' => 0],
                    ['code' => 'INDEMNITE_TRANSPORT',   'label' => 'Indemnité de transport',              'type' => 'gain',     'amount' => 0, 'employer_share' => 0, 'taux' => 0],
                    ['code' => 'CNPS_EMPLOYEE',         'label' => 'CNPS – part salarié',                 'type' => 'tier',     'amount' => 0, 'employer_share' => 0, 'taux' => 6.3],
                    ['code' => 'CNPS_EMPLOYER',         'label' => 'CNPS – part employeur',               'type' => 'tier',     'amount' => 0, 'employer_share' => 0, 'taux' => 16.5],
                    ['code' => 'CMU_EMPLOYEE',          'label' => 'CMU – part salarié',                  'type' => 'tier',     'amount' => 0, 'employer_share' => 0, 'taux' => 0],
                    ['code' => 'CMU_EMPLOYER',          'label' => 'CMU – part employeur',                'type' => 'tier',     'amount' => 0, 'employer_share' => 0, 'taux' => 0],
                    ['code' => 'ITS',                   'label' => 'ITS – Impôt sur les traitements',     'type' => 'tier',     'amount' => 0, 'employer_share' => 0, 'taux' => 0],
                ];
                break;

            case self::PROFILE_PREPARATEUR:
                $lines = [
                    ['code' => 'SALBASE',               'label' => 'Salaire de base',                     'type' => 'gain',     'amount' => 0, 'employer_share' => 0, 'taux' => 0],
                    ['code' => 'PRIME_PANIER',          'label' => 'Prime de panier',                     'type' => 'gain',     'amount' => 0, 'employer_share' => 0, 'taux' => 0],
                    ['code' => 'INDEMNITE_TRANSPORT',   'label' => 'Indemnité de transport',              'type' => 'gain',     'amount' => 0, 'employer_share' => 0, 'taux' => 0],
                    ['code' => 'CNPS_EMPLOYEE',         'label' => 'CNPS – part salarié',                 'type' => 'tier',     'amount' => 0, 'employer_share' => 0, 'taux' => 6.3],
                    ['code' => 'CNPS_EMPLOYER',         'label' => 'CNPS – part employeur',               'type' => 'tier',     'amount' => 0, 'employer_share' => 0, 'taux' => 16.5],
                    ['code' => 'CMU_EMPLOYEE',          'label' => 'CMU – part salarié',                  'type' => 'tier',     'amount' => 0, 'employer_share' => 0, 'taux' => 0],
                    ['code' => 'CMU_EMPLOYER',          'label' => 'CMU – part employeur',                'type' => 'tier',     'amount' => 0, 'employer_share' => 0, 'taux' => 0],
                    ['code' => 'ITS',                   'label' => 'ITS – Impôt sur les traitements',     'type' => 'tier',     'amount' => 0, 'employer_share' => 0, 'taux' => 0],
                ];
                break;

            case self::PROFILE_CAISSIER:
                $lines = [
                    ['code' => 'SALBASE',               'label' => 'Salaire de base',                     'type' => 'gain',     'amount' => 0, 'employer_share' => 0, 'taux' => 0],
                    ['code' => 'PRIME_PANIER',          'label' => 'Prime de panier',                     'type' => 'gain',     'amount' => 0, 'employer_share' => 0, 'taux' => 0],
                    ['code' => 'CNPS_EMPLOYEE',         'label' => 'CNPS – part salarié',                 'type' => 'tier',     'amount' => 0, 'employer_share' => 0, 'taux' => 6.3],
                    ['code' => 'CNPS_EMPLOYER',         'label' => 'CNPS – part employeur',               'type' => 'tier',     'amount' => 0, 'employer_share' => 0, 'taux' => 16.5],
                    ['code' => 'CMU_EMPLOYEE',          'label' => 'CMU – part salarié',                  'type' => 'tier',     'amount' => 0, 'employer_share' => 0, 'taux' => 0],
                    ['code' => 'CMU_EMPLOYER',          'label' => 'CMU – part employeur',                'type' => 'tier',     'amount' => 0, 'employer_share' => 0, 'taux' => 0],
                    ['code' => 'ITS',                   'label' => 'ITS – Impôt sur les traitements',     'type' => 'tier',     'amount' => 0, 'employer_share' => 0, 'taux' => 0],
                ];
                break;

            case self::PROFILE_AGENT_SECURITE:
            case self::PROFILE_AGENT_ENTRETIEN:
                $lines = [
                    ['code' => 'SALBASE',               'label' => 'Salaire de base',                     'type' => 'gain',     'amount' => 0, 'employer_share' => 0, 'taux' => 0],
                    ['code' => 'CNPS_EMPLOYEE',         'label' => 'CNPS – part salarié',                 'type' => 'tier',     'amount' => 0, 'employer_share' => 0, 'taux' => 6.3],
                    ['code' => 'CNPS_EMPLOYER',         'label' => 'CNPS – part employeur',               'type' => 'tier',     'amount' => 0, 'employer_share' => 0, 'taux' => 16.5],
                    ['code' => 'CMU_EMPLOYEE',          'label' => 'CMU – part salarié',                  'type' => 'tier',     'amount' => 0, 'employer_share' => 0, 'taux' => 0],
                    ['code' => 'CMU_EMPLOYER',          'label' => 'CMU – part employeur',                'type' => 'tier',     'amount' => 0, 'employer_share' => 0, 'taux' => 0],
                    ['code' => 'ITS',                   'label' => 'ITS – Impôt sur les traitements',     'type' => 'tier',     'amount' => 0, 'employer_share' => 0, 'taux' => 0],
                ];
                break;

            case self::PROFILE_STAGIAIRE:
                $lines = [
                    ['code' => 'SALBASE',               'label' => 'Indemnité de stage',                  'type' => 'gain',     'amount' => 0, 'employer_share' => 0, 'taux' => 0],
                    ['code' => 'CNPS_EMPLOYEE',         'label' => 'CNPS – part salarié',                 'type' => 'tier',     'amount' => 0, 'employer_share' => 0, 'taux' => 6.3],
                    ['code' => 'CNPS_EMPLOYER',         'label' => 'CNPS – part employeur',               'type' => 'tier',     'amount' => 0, 'employer_share' => 0, 'taux' => 16.5],
                    ['code' => 'CMU_EMPLOYEE',          'label' => 'CMU – part salarié',                  'type' => 'tier',     'amount' => 0, 'employer_share' => 0, 'taux' => 0],
                    ['code' => 'CMU_EMPLOYER',          'label' => 'CMU – part employeur',                'type' => 'tier',     'amount' => 0, 'employer_share' => 0, 'taux' => 0],
                ];
                break;
        }

        return $lines;
    }

    /**
     * Calculate seniority bonus (prime d'ancienneté)
     * CI regulation: 1% per year, capped at 15-25 years depending on collective agreement
     *
     * @param float $baseSalary   Base salary
     * @param int   $yearsWorked  Years of service
     * @param float $ratePerYear  Rate per year (%)
     * @param int   $maxYears     Maximum years counted
     * @return float
     */
    public static function calculateSeniorityBonus($baseSalary, $yearsWorked, $ratePerYear = 1.0, $maxYears = 15)
    {
        $effectiveYears = min((int) $yearsWorked, (int) $maxYears);
        return round($baseSalary * ($effectiveYears * $ratePerYear / 100), 2);
    }

    /**
     * Get default base salary by profile (indicative, to be customized per pharmacy)
     *
     * @param string $profileCode Profile code
     * @return float Suggested base salary in FCFA
     */
    public static function getSuggestedBaseSalary($profileCode)
    {
        $salaries = [
            self::PROFILE_PHARMACIEN_TITULAIRE => 1500000,
            self::PROFILE_PHARMACIEN_ADJOINT   => 800000,
            self::PROFILE_PREPARATEUR          => 350000,
            self::PROFILE_CAISSIER             => 250000,
            self::PROFILE_AGENT_SECURITE       => 180000,
            self::PROFILE_AGENT_ENTRETIEN      => 150000,
            self::PROFILE_STAGIAIRE            => 50000,
        ];

        return $salaries[$profileCode] ?? 200000;
    }

    /**
     * Apply a profile to a new payslip, pre-filling all default lines
     *
     * @param CiPaieFiche $fiche       Payslip object
     * @param string      $profileCode Profile to apply
     * @param User        $user        User creating the payslip
     * @return int 0 if OK, <0 if KO
     */
    public function applyProfileToPayslip($fiche, $profileCode, User $user)
    {
        global $conf;

        $lines = self::getDefaultLinesForProfile($profileCode);

        foreach ($lines as $lineData) {
            $line = new CiPaieFicheLine($this->db);
            $line->fk_fiche    = $fiche->id;
            $line->code        = $lineData['code'];
            $line->label       = $lineData['label'];
            $line->type        = $lineData['type'];
            $line->amount      = $lineData['amount'];
            $line->employee_share = $lineData['amount'];
            $line->employer_share = $lineData['employer_share'];
            $line->taux        = $lineData['taux'];

            // Special calculations
            if ($line->code == 'SALBASE') {
                $line->amount = $fiche->salaire_base;
                $line->employee_share = $fiche->salaire_base;
            }

            if ($line->code == 'PRIME_ANCIENNETE') {
                // Calculate based on user seniority (custom extrafield pharma_anciennete)
                $years = 0;
                $userObj = new User($this->db);
                if ($userObj->fetch($fiche->fk_user) > 0 && !empty($userObj->array_options['options_pharma_anciennete'])) {
                    $years = (int) $userObj->array_options['options_pharma_anciennete'];
                }
                $bonus = self::calculateSeniorityBonus($fiche->salaire_base, $years);
                $line->amount = $bonus;
                $line->employee_share = $bonus;
            }

            if ($line->code == 'CMU_EMPLOYEE' || $line->code == 'CMU_EMPLOYER') {
                $cmuTotal = (float) getDolGlobalInt('CI_PAIE_CMU_AMOUNT', 1000);
                $employerPct = (float) getDolGlobalInt('CI_PAIE_CMU_EMPLOYER_SHARE', 50);
                if ($line->code == 'CMU_EMPLOYEE') {
                    $line->amount = round($cmuTotal * (100 - $employerPct) / 100, 2);
                } else {
                    $line->amount = round($cmuTotal * $employerPct / 100, 2);
                    $line->employer_share = $line->amount;
                }
                $line->employee_share = $line->amount;
            }

            $line->create($user);
            $fiche->lines[] = $line;
        }

        return 0;
    }
}
