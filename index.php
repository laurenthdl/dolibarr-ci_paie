<?php
/* Copyright (C) 2025 - LAURENTHDL <contact@laurenthdl.com>
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 */

/**
 * \file       htdocs/custom/ci_paie/index.php
 * \ingroup    pharmaciepaie
 * \brief      Home page for PharmaciePaie module
 */

// Load Dolibarr environment
$res = 0;
if (!$res && file_exists("../main.inc.php")) {
    $res = @include "../main.inc.php";
}
if (!$res && file_exists("../../main.inc.php")) {
    $res = @include "../../main.inc.php";
}
if (!$res && file_exists("../../../main.inc.php")) {
    $res = @include "../../../main.inc.php";
}
if (!$res) {
    die("Include of main fails");
}

require_once DOL_DOCUMENT_ROOT.'/custom/ci_paie/class/cipaiefiche.class.php';
require_once DOL_DOCUMENT_ROOT.'/custom/ci_paie/class/cipaiebdc.class.php';
require_once DOL_DOCUMENT_ROOT.'/custom/ci_paie/class/cipaieannualits.class.php';

// Load translation files required by the page
$langs->loadLangs(array("ci_paie@ci_paie"));

// Get parameters
$action = GETPOST('action', 'aZ09');

// Permissions
$canread = $user->rights->pharmaciepaie->fiche->read;

if (!$canread) {
    accessforbidden();
}

/*
 * Actions
 */

/*
 * View
 */

$title = $langs->trans("ModulePharmaciePaieName");

llxHeader('', $title);

print load_fiche_titre($title, '', 'payment');

print '<div class="fichecenter">';
print '<div class="fichethirdleft">';

/*
 * Summary
 */
$sql = "SELECT COUNT(rowid) as nb, status";
$sql .= " FROM ".MAIN_DB_PREFIX."pharma_paie_fiche";
$sql .= " WHERE entity = ".((int) $conf->entity);
$sql .= " GROUP BY status";

$resql = $db->query($sql);
if ($resql) {
    $nbDraft = 0;
    $nbValidated = 0;
    $nbPaid = 0;

    while ($obj = $db->fetch_object($resql)) {
        if ($obj->status == CiPaieFiche::STATUS_DRAFT) {
            $nbDraft = $obj->nb;
        } elseif ($obj->status == CiPaieFiche::STATUS_VALIDATED) {
            $nbValidated = $obj->nb;
        } elseif ($obj->status == CiPaieFiche::STATUS_PAID) {
            $nbPaid = $obj->nb;
        }
    }
    $db->free($resql);
}

print '<div class="div-table-responsive-no-min">';
print '<table class="noborder centpercent">';
print '<tr class="liste_titre">';
print '<td colspan="2">'.$langs->trans("FichesDePaie").'</td>';
print '</tr>';
print '<tr class="oddeven">';
print '<td>'.$langs->trans("StatusDraft").'</td>';
print '<td class="right">'.($nbDraft ? $nbDraft : 0).'</td>';
print '</tr>';
print '<tr class="oddeven">';
print '<td>'.$langs->trans("StatusValidated").'</td>';
print '<td class="right">'.($nbValidated ? $nbValidated : 0).'</td>';
print '</tr>';
print '<tr class="oddeven">';
print '<td>'.$langs->trans("StatusPaid").'</td>';
print '<td class="right">'.($nbPaid ? $nbPaid : 0).'</td>';
print '</tr>';
print '</table>';
print '</div>';

print '</div>';
print '<div class="fichetwothirdright">';

/*
 * Latest pay slips
 */
$sql = "SELECT f.rowid, f.ref, f.fk_user, f.month, f.year, f.total_brut, f.net_a_payer, f.status, f.datec";
$sql .= " FROM ".MAIN_DB_PREFIX."pharma_paie_fiche as f";
$sql .= " WHERE f.entity = ".((int) $conf->entity);
$sql .= " ORDER BY f.datec DESC";
$sql .= " LIMIT 10";

$resql = $db->query($sql);
if ($resql) {
    $num = $db->num_rows($resql);

    print '<div class="div-table-responsive-no-min">';
    print '<table class="noborder centpercent">';
    print '<tr class="liste_titre">';
    print '<td>'.$langs->trans("Ref").'</td>';
    print '<td>'.$langs->trans("Month").'</td>';
    print '<td>'.$langs->trans("Year").'</td>';
    print '<td class="right">'.$langs->trans("TotalBrut").'</td>';
    print '<td class="right">'.$langs->trans("NetAPayer").'</td>';
    print '<td class="right">'.$langs->trans("Status").'</td>';
    print '</tr>';

    if ($num > 0) {
        $i = 0;
        while ($i < $num) {
            $obj = $db->fetch_object($resql);
            $fiche = new CiPaieFiche($db);
            $fiche->id = $obj->rowid;
            $fiche->ref = $obj->ref;
            $fiche->status = $obj->status;

            print '<tr class="oddeven">';
            print '<td>'.$fiche->getNomUrl(1).'</td>';
            print '<td>'.$obj->month.'</td>';
            print '<td>'.$obj->year.'</td>';
            print '<td class="right">'.price($obj->total_brut).'</td>';
            print '<td class="right">'.price($obj->net_a_payer).'</td>';
            print '<td class="right">'.$fiche->getLibStatut(3).'</td>';
            print '</tr>';
            $i++;
        }
    } else {
        print '<tr class="oddeven"><td colspan="6" class="opacitymedium">'.$langs->trans("NoRecordFound").'</td></tr>';
    }

    print '</table>';
    print '</div>';

    $db->free($resql);
}

print '</div>';
print '</div>';

// End of page
llxFooter();
$db->close();
