<?php
/* Copyright (C) 2025 - LAURENTHDL <contact@laurenthdl.com>
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 */

/**
 * \file       htdocs/custom/ci_paie/admin/setup.php
 * \ingroup    pharmaciepaie
 * \brief      Setup page for PharmaciePaie module
 */

// Load Dolibarr environment
$res = 0;
if (!$res && file_exists("../../main.inc.php")) {
    $res = @include "../../main.inc.php";
}
if (!$res && file_exists("../../../main.inc.php")) {
    $res = @include "../../../main.inc.php";
}
if (!$res && file_exists("../../../../main.inc.php")) {
    $res = @include "../../../../main.inc.php";
}
if (!$res) {
    die("Include of main fails");
}

global $langs, $user, $conf, $db;

// Libraries
require_once DOL_DOCUMENT_ROOT."/core/lib/admin.lib.php";
require_once DOL_DOCUMENT_ROOT."/core/lib/functions2.lib.php";
require_once DOL_DOCUMENT_ROOT."/custom/ci_paie/class/cipaieitscalculator.class.php";

// Translations
$langs->loadLangs(array("admin", "ci_paie@ci_paie"));

// Access control
if (!$user->admin && !$user->rights->pharmaciepaie->setup->read) {
    accessforbidden();
}

// Parameters
$action = GETPOST('action', 'alpha');
$value = GETPOST('value', 'alpha');
$label = GETPOST('label', 'alpha');
$scandir = GETPOST('scan_dir', 'alpha');
$type = 'pharmaciepaie';

/*
 * Actions
 */
if ($action == 'update') {
    $error = 0;

    $cnps_employee = GETPOST('CI_PAIE_CNPS_EMPLOYEE_RATE', 'alpha');
    $cnps_employer_min = GETPOST('CI_PAIE_CNPS_EMPLOYER_RATE_MIN', 'alpha');
    $cnps_employer_max = GETPOST('CI_PAIE_CNPS_EMPLOYER_RATE_MAX', 'alpha');
    $cmu_amount = GETPOST('CI_PAIE_CMU_AMOUNT', 'alpha');
    $cmu_employer = GETPOST('CI_PAIE_CMU_EMPLOYER_SHARE', 'alpha');

    if (dolibarr_set_const($db, 'CI_PAIE_CNPS_EMPLOYEE_RATE', $cnps_employee, 'chaine', 0, '', $conf->entity) < 0) {
        $error++;
    }
    if (dolibarr_set_const($db, 'CI_PAIE_CNPS_EMPLOYER_RATE_MIN', $cnps_employer_min, 'chaine', 0, '', $conf->entity) < 0) {
        $error++;
    }
    if (dolibarr_set_const($db, 'CI_PAIE_CNPS_EMPLOYER_RATE_MAX', $cnps_employer_max, 'chaine', 0, '', $conf->entity) < 0) {
        $error++;
    }
    if (dolibarr_set_const($db, 'CI_PAIE_CMU_AMOUNT', $cmu_amount, 'chaine', 0, '', $conf->entity) < 0) {
        $error++;
    }
    if (dolibarr_set_const($db, 'CI_PAIE_CMU_EMPLOYER_SHARE', $cmu_employer, 'chaine', 0, '', $conf->entity) < 0) {
        $error++;
    }

    if (!$error) {
        setEventMessages($langs->trans("SetupSaved"), null, 'mesgs');
    } else {
        setEventMessages($langs->trans("Error"), null, 'errors');
    }
}

if ($action == 'add_bracket') {
    $bracket_from = GETPOST('bracket_from', 'int');
    $bracket_to = GETPOST('bracket_to', 'int');
    $rate = GETPOST('rate', 'alpha');

    $sql = "INSERT INTO ".MAIN_DB_PREFIX."pharma_paie_its_bracket (entity, bracket_from, bracket_to, rate, active)";
    $sql .= " VALUES (".$conf->entity.", ".((float) $bracket_from).", ".((float) $bracket_to).", ".((float) $rate).", 1)";

    $resql = $db->query($sql);
    if ($resql) {
        setEventMessages($langs->trans("SetupSaved"), null, 'mesgs');
    } else {
        setEventMessages($langs->trans("Error"), null, 'errors');
    }
}

if ($action == 'delete_bracket') {
    $bracket_id = GETPOST('bracket_id', 'int');
    $sql = "DELETE FROM ".MAIN_DB_PREFIX."pharma_paie_its_bracket WHERE rowid = ".((int) $bracket_id);
    $resql = $db->query($sql);
    if ($resql) {
        setEventMessages($langs->trans("RecordDeleted"), null, 'mesgs');
    } else {
        setEventMessages($langs->trans("Error"), null, 'errors');
    }
}

/*
 * View
 */
$help_url = '';

llxHeader('', $langs->trans("PharmaciePaieSetup"), $help_url);

// Subheader
$linkback = '<a href="'.DOL_URL_ROOT.'/admin/modules.php?restore_lastsearch_values=1">'.$langs->trans("BackToModuleList").'</a>';
print load_fiche_titre($langs->trans("PharmaciePaieSetup"), $linkback, 'title_setup');

// Configuration header
$head = array();
$h = 0;
$head[$h][0] = $_SERVER["PHP_SELF"];
$head[$h][1] = $langs->trans("Setup");
$head[$h][2] = 'setup';
$h++;

print dol_get_fiche_head($head, 'setup', '', -1, '');

/*
 * CNPS Configuration
 */
print '<form action="'.$_SERVER["PHP_SELF"].'" method="POST">';
print '<input type="hidden" name="token" value="'.newToken().'">';
print '<input type="hidden" name="action" value="update">';

print load_fiche_titre($langs->trans("CnpsSetup"), '', '');

print '<table class="noborder centpercent">';
print '<tr class="liste_titre">';
print '<td>'.$langs->trans("Parameter").'</td>';
print '<td>'.$langs->trans("Value").'</td>';
print '</tr>';

// CNPS Employee rate
print '<tr class="oddeven">';
print '<td>'.$langs->trans("CnpsEmployeeRate").'</td>';
print '<td><input type="text" name="CI_PAIE_CNPS_EMPLOYEE_RATE" value="'.(isset($conf->global->CI_PAIE_CNPS_EMPLOYEE_RATE) ? $conf->global->CI_PAIE_CNPS_EMPLOYEE_RATE : '6.3').'" size="5"> %</td>';
print '</tr>';

// CNPS Employer rate min
print '<tr class="oddeven">';
print '<td>'.$langs->trans("CnpsEmployerRateMin").'</td>';
print '<td><input type="text" name="CI_PAIE_CNPS_EMPLOYER_RATE_MIN" value="'.(isset($conf->global->CI_PAIE_CNPS_EMPLOYER_RATE_MIN) ? $conf->global->CI_PAIE_CNPS_EMPLOYER_RATE_MIN : '16.5').'" size="5"> %</td>';
print '</tr>';

// CNPS Employer rate max
print '<tr class="oddeven">';
print '<td>'.$langs->trans("CnpsEmployerRateMax").'</td>';
print '<td><input type="text" name="CI_PAIE_CNPS_EMPLOYER_RATE_MAX" value="'.(isset($conf->global->CI_PAIE_CNPS_EMPLOYER_RATE_MAX) ? $conf->global->CI_PAIE_CNPS_EMPLOYER_RATE_MAX : '19.5').'" size="5"> %</td>';
print '</tr>';

print '</table>';

print load_fiche_titre($langs->trans("CmuSetup"), '', '');

print '<table class="noborder centpercent">';
print '<tr class="liste_titre">';
print '<td>'.$langs->trans("Parameter").'</td>';
print '<td>'.$langs->trans("Value").'</td>';
print '</tr>';

// CMU Amount
print '<tr class="oddeven">';
print '<td>'.$langs->trans("CmuAmount").'</td>';
print '<td><input type="text" name="CI_PAIE_CMU_AMOUNT" value="'.(isset($conf->global->CI_PAIE_CMU_AMOUNT) ? $conf->global->CI_PAIE_CMU_AMOUNT : '1000').'" size="10"> FCFA</td>';
print '</tr>';

// CMU Employer share
print '<tr class="oddeven">';
print '<td>'.$langs->trans("CmuEmployerShare").'</td>';
print '<td><input type="text" name="CI_PAIE_CMU_EMPLOYER_SHARE" value="'.(isset($conf->global->CI_PAIE_CMU_EMPLOYER_SHARE) ? $conf->global->CI_PAIE_CMU_EMPLOYER_SHARE : '50').'" size="5"> %</td>';
print '</tr>';

print '</table>';

print '<br><div class="center">';
print '<input class="button" type="submit" value="'.$langs->trans("Save").'">';
print '</div>';

print '</form>';

/*
 * ITS Brackets Configuration
 */
print load_fiche_titre($langs->trans("ItsSetup"), '', '');

print '<table class="noborder centpercent">';
print '<tr class="liste_titre">';
print '<td>'.$langs->trans("BracketFrom").'</td>';
print '<td>'.$langs->trans("BracketTo").'</td>';
print '<td>'.$langs->trans("Rate").'</td>';
print '<td></td>';
print '</tr>';

$sql = "SELECT rowid, bracket_from, bracket_to, rate";
$sql .= " FROM ".MAIN_DB_PREFIX."pharma_paie_its_bracket";
$sql .= " WHERE active = 1 AND entity = ".((int) $conf->entity);
$sql .= " ORDER BY bracket_from ASC";

$resql = $db->query($sql);
if ($resql) {
    while ($obj = $db->fetch_object($resql)) {
        print '<tr class="oddeven">';
        print '<td>'.price($obj->bracket_from).'</td>';
        print '<td>'.price($obj->bracket_to).'</td>';
        print '<td>'.$obj->rate.' %</td>';
        print '<td class="right">';
        print '<a href="'.$_SERVER["PHP_SELF"].'?action=delete_bracket&token='.newToken().'&bracket_id='.$obj->rowid.'">'.img_delete().'</a>';
        print '</td>';
        print '</tr>';
    }
    $db->free($resql);
}

print '</table>';

print '<form action="'.$_SERVER["PHP_SELF"].'" method="POST">';
print '<input type="hidden" name="token" value="'.newToken().'">';
print '<input type="hidden" name="action" value="add_bracket">';

print '<table class="noborder centpercent">';
print '<tr class="liste_titre">';
print '<td colspan="3">'.$langs->trans("NewBracket").'</td>';
print '</tr>';
print '<tr class="oddeven">';
print '<td><input type="text" name="bracket_from" placeholder="'.dol_escape_htmltag($langs->trans("BracketFrom")).'" size="15"></td>';
print '<td><input type="text" name="bracket_to" placeholder="'.dol_escape_htmltag($langs->trans("BracketTo")).'" size="15"></td>';
print '<td><input type="text" name="rate" placeholder="'.dol_escape_htmltag($langs->trans("Rate")).'" size="5"> %</td>';
print '</tr>';
print '</table>';

print '<br><div class="center">';
print '<input class="button" type="submit" value="'.$langs->trans("Add").'">';
print '</div>';

print '</form>';

print dol_get_fiche_end();

// ──────────────────────────────────────────
// PROFILES DE PERSONNEL PHARMACIE
// ──────────────────────────────────────────
print load_fiche_titre($langs->trans("ProfilesSetup"), '', '');

dol_include_once('/ci_paie/class/cipaieprofiles.class.php');
$profiles = CiPaieProfiles::getProfiles();

print '<table class="noborder centpercent">';
print '<tr class="liste_titre">';
print '<td>'.$langs->trans("Profile").'</td>';
print '<td>'.$langs->trans("SuggestedSalary").'</td>';
print '<td>'.$langs->trans("Lines").'</td>';
print '</tr>';

foreach ($profiles as $code => $label) {
    $lines = CiPaieProfiles::getDefaultLinesForProfile($code);
    $suggestedSalary = price(CiPaieProfiles::getSuggestedBaseSalary($code), 0, '', 1, -1, -1, 'XOF');

    print '<tr class="oddeven">';
    print '<td><strong>'.$label.'</strong><br><span class="opacitymedium">'.$code.'</span></td>';
    print '<td>'.$suggestedSalary.'</td>';
    print '<td>';
    foreach ($lines as $line) {
        $typeClass = ($line['type'] == 'gain') ? 'badge badge-status4' : (($line['type'] == 'tier') ? 'badge badge-status8' : 'badge');
        print '<span class="'.$typeClass.'" style="margin-right:4px;">'.$line['label'].'</span>';
    }
    print '</td>';
    print '</tr>';
}

print '</table>';

print '<br>';
print info_admin($langs->trans("ProfilesAreAppliedWhenCreatingPayslip"));

// ──────────────────────────────────────────
// AVANTAGES EN NATURE CONFIGURATION
// ──────────────────────────────────────────
print load_fiche_titre($langs->trans("AvantageNature"), '', '');

$avantagesNature = [
    'AVANTAGE_NATURE_VOITURE'      => $langs->trans("AvantageNatureVoiture"),
    'AVANTAGE_NATURE_LOGEMENT'     => $langs->trans("AvantageNatureLogement"),
    'AVANTAGE_NATURE_ALIMENTATION' => $langs->trans("AvantageNatureAlimentation"),
    'AVANTAGE_NATURE_EAU_ELEC'     => $langs->trans("AvantageNatureEauElec"),
    'AVANTAGE_NATURE_SCOLARITE'    => $langs->trans("AvantageNatureScolarite"),
    'AVANTAGE_NATURE_HABILLEMENT'  => $langs->trans("AvantageNatureHabillement"),
];

print '<table class="noborder centpercent">';
print '<tr class="liste_titre">';
print '<td>'.$langs->trans("AvantageNature").'</td>';
print '<td>'.$langs->trans("Amount").' (FCFA)</td>';
print '<td>'.$langs->trans("Account").'</td>';
print '</tr>';

foreach ($avantagesNature as $code => $label) {
    $amount = getDolGlobalInt('CI_PAIE_'.strtoupper($code).'_AMOUNT', 0);
    $account = getDolGlobalString('CI_PAIE_'.strtoupper($code).'_ACCOUNT', '6478');

    print '<tr class="oddeven">';
    print '<td>'.$label.'</td>';
    print '<td>'.price($amount, 0, '', 1, -1, -1, 'XOF').'</td>';
    print '<td>'.$account.'</td>';
    print '</tr>';
}

print '</table>';

// End of page
llxFooter();
$db->close();
