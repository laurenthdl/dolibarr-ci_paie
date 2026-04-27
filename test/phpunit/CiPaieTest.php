<?php
/* Copyright (C) 2025 - LAURENTHDL <contact@laurenthdl.com>
 * PHPUnit tests for PharmaciePaie module
 */

require_once dirname(__FILE__).'/bootstrap.php';

use PHPUnit\Framework\TestCase;

/**
 * Class PharmaPaieTest
 */
class PharmaPaieTest extends TestCase
{
    protected $db;
    protected $user;
    protected $fiche;

    protected function setUp(): void
    {
        global $conf;

        if (!isset($conf)) {
            $conf = new stdClass();
            $conf->global = new stdClass();
        }
        if (!isset($conf->global->PHARMACIE_PAIE_CNPS_EMPLOYEE_RATE)) {
            $conf->global->PHARMACIE_PAIE_CNPS_EMPLOYEE_RATE = 6.3;
        }
        if (!isset($conf->global->PHARMACIE_PAIE_CNPS_EMPLOYER_RATE_MIN)) {
            $conf->global->PHARMACIE_PAIE_CNPS_EMPLOYER_RATE_MIN = 16.5;
        }
        if (!isset($conf->global->PHARMACIE_PAIE_CMU_AMOUNT)) {
            $conf->global->PHARMACIE_PAIE_CMU_AMOUNT = 1000;
        }
        if (!isset($conf->global->PHARMACIE_PAIE_CMU_EMPLOYER_SHARE)) {
            $conf->global->PHARMACIE_PAIE_CMU_EMPLOYER_SHARE = 50;
        }

        $this->db = new DoliDB();
        $this->user = new User($this->db);
    }

    public function testFicheCreation()
    {
        global $conf;

        $this->fiche = new PharmaPaieFiche($this->db);
        $this->fiche->fk_user = 1;
        $this->fiche->month = 1;
        $this->fiche->year = 2024;
        $this->fiche->salaire_base = 500000;
        $this->fiche->date_debut = '2024-01-01';
        $this->fiche->date_fin = '2024-01-31';

        $this->assertEquals(PharmaPaieFiche::STATUS_DRAFT, $this->fiche->status);
        $this->assertEquals(500000, $this->fiche->salaire_base);

        $brut = $this->fiche->calculateBrut();
        $this->assertEquals(500000, $brut);
    }

    public function testCnpsCalculation()
    {
        global $conf;
        $this->fiche = new PharmaPaieFiche($this->db);
        $this->fiche->salaire_base = 500000;
        $this->fiche->total_brut = 500000;

        $result = $this->fiche->calculateCnps();

        $this->assertEquals(31500, $result['employee_share']);
        $this->assertEquals(82500, $result['employer_share']);
        $this->assertEquals(6.3, $result['employee_rate']);
        $this->assertEquals(16.5, $result['employer_rate']);
    }

    public function testItsProgressiveCalculation()
    {
        $calculator = new PharmaPaieItsCalculator($this->db);

        // ITS sur salaire brut direct (sans déduction CNPS dans ce test unitaire)
        // 500 000 FCFA : 0% sur 300k + 10% sur 200k = 20 000
        $its = $calculator->calculate(500000);
        $this->assertEquals(20000, $its);

        // 1 200 000 : 0% sur 300k + 10% sur 200k + 15% sur 500k + 20% sur 200k = 20k + 75k + 40k = 135k
        $its = $calculator->calculate(1200000);
        $this->assertEquals(135000, $its);
    }

    public function testCmuCalculation()
    {
        $this->fiche = new PharmaPaieFiche($this->db);
        $result = $this->fiche->calculateCmu();

        $this->assertEquals(500, $result['employee_share']);
        $this->assertEquals(500, $result['employer_share']);
        $this->assertEquals(1000, $result['total']);
    }

    public function testNetCalculation()
    {
        global $conf;
        $this->fiche = new PharmaPaieFiche($this->db);
        $this->fiche->salaire_base = 500000;
        $this->fiche->total_brut = 500000;

        $cnps = $this->fiche->calculateCnps();
        // ITS est calculé sur base ITS = brut - CNPS employé = 500000 - 31500 = 468500
        // ITS sur 468500 : 0% sur 300k + 10% sur 168500 = 16850
        $its = $this->fiche->calculateIts();
        $cmu = $this->fiche->calculateCmu();

        $net = $this->fiche->calculateNet();
        // brut - cnps_employee - its - cmu_employee
        // 500000 - 31500 - 16850 - 500 = 451150
        $this->assertEquals(451150, $net);
    }

    public function testItsHigherSalary()
    {
        $calculator = new PharmaPaieItsCalculator($this->db);
        $its = $calculator->calculate(6000000);
        $this->assertGreaterThan(0, $its);
    }

    public function testBdcCreation()
    {
        $bdc = new PharmaPaieBdc($this->db);
        $bdc->month = 1;
        $bdc->year = 2024;

        $this->assertEquals(1, $bdc->month);
        $this->assertEquals(2024, $bdc->year);
        $this->assertEquals(PharmaPaieBdc::STATUS_DRAFT, $bdc->status);
    }

    public function testAnnualItsCreation()
    {
        $annual = new PharmaPaieAnnualIts($this->db);
        $annual->year = 2024;

        $this->assertEquals(2024, $annual->year);
        $this->assertEquals(PharmaPaieAnnualIts::STATUS_DRAFT, $annual->status);
    }

    public function testItsZeroIncome()
    {
        $calculator = new PharmaPaieItsCalculator($this->db);
        $its = $calculator->calculate(0);
        $this->assertEquals(0, $its);
    }

    public function testItsBracketBoundary()
    {
        $calculator = new PharmaPaieItsCalculator($this->db);

        // Exactly at bracket boundary 300000
        $its = $calculator->calculate(300000);
        $this->assertEquals(0, $its);

        // Just above
        $its = $calculator->calculate(300001);
        $this->assertGreaterThan(0, $its);
    }

    public function testStatusConstants()
    {
        $this->assertEquals(0, PharmaPaieFiche::STATUS_DRAFT);
        $this->assertEquals(1, PharmaPaieFiche::STATUS_VALIDATED);
        $this->assertEquals(2, PharmaPaieFiche::STATUS_PAID);
    }
}
