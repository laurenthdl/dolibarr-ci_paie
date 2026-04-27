<?php
/* Copyright (C) 2025 - LAURENTHDL <contact@laurenthdl.com>
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 */

/**
 * \defgroup   pharmaciepaie     Module PharmaciePaie
 * \brief      PharmaciePaie module descriptor.
 *
 * \file       htdocs/custom/ci_paie/core/modules/modCiPaie.class.php
 * \ingroup    pharmaciepaie
 * \brief      Description and activation file for the module PharmaciePaie
 */

include_once DOL_DOCUMENT_ROOT.'/core/modules/DolibarrModules.class.php';

/**
 * Description and activation class for module PharmaciePaie
 */
class modCiPaie extends DolibarrModules
{
	/**
	 * Constructor. Define names, constants, directories, boxes, permissions
	 *
	 * @param DoliDB $db Database handler
	 */
	public function __construct($db)
	{
		global $langs, $conf;

		$this->db = $db;

		$this->numero = 500004;
		$this->rights_class = 'pharmaciepaie';
		$this->family = "hr";
		$this->module_position = '90';
		$this->name = preg_replace('/^mod/i', '', get_class($this));
		$this->description = "Gestion de la paie pour la Cote d'Ivoire";
		$this->descriptionlong = "Module de gestion de la paie conforme a la legislation ivoirienne (CNPS, ITS, CMU)";
		$this->editor_name = 'Pharmacie Ivoire';
		$this->editor_url = 'https://www.pharmacieivoire.ci';
		$this->version = '1.0.0';
		$this->const_name = 'MAIN_MODULE_'.strtoupper($this->name);
		$this->picto = 'payment';

		$this->module_parts = array(
			'triggers' => 1,
			'login' => 0,
			'substitutions' => 0,
			'menus' => 1,
			'css' => array(),
			'js' => array(),
			'hooks' => array()
		);

		$this->dirs = array("/ci_paie/temp");

		$this->config_page_url = array("setup.php@ci_paie");

		$this->depends = array("modUser", "modBanque");
		$this->requiredby = array();
		$this->conflictwith = array();
		$this->langfiles = array("ci_paie@ci_paie");
		$this->phpmin = array(7, 0);
		$this->need_dolibarr_version = array(15, -3);

		$this->const = array(
			0 => array(
				'CI_PAIE_CNPS_EMPLOYEE_RATE',
				'chaine',
				'6.3',
				'Taux CNPS employe (%)',
				0,
				'current'
			),
			1 => array(
				'CI_PAIE_CNPS_EMPLOYER_RATE_MIN',
				'chaine',
				'16.5',
				'Taux CNPS employeur minimum (%)',
				0,
				'current'
			),
			2 => array(
				'CI_PAIE_CNPS_EMPLOYER_RATE_MAX',
				'chaine',
				'19.5',
				'Taux CNPS employeur maximum (%)',
				0,
				'current'
			),
			3 => array(
				'CI_PAIE_CMU_AMOUNT',
				'chaine',
				'1000',
				'Montant CMU (FCFA)',
				0,
				'current'
			),
			4 => array(
				'CI_PAIE_CMU_EMPLOYER_SHARE',
				'chaine',
				'50',
				'Part employeur CMU (%)',
				0,
				'current'
			),
		);

		$this->tabs = array();

		$this->dictionaries = array();

		$this->boxes = array(
			0 => array(
				'file' => 'box_pharmaciepaie@ci_paie',
				'note' => '',
				'enabledbydefaulton' => 'Home'
			)
		);

		$this->rights = array();
		$this->rights_class = 'pharmaciepaie';
		$r = 0;

		$this->rights[$r][0] = 5000041;
		$this->rights[$r][1] = 'Lire les fiches de paie';
		$this->rights[$r][3] = 0;
		$this->rights[$r][4] = 'fiche';
		$this->rights[$r][5] = 'read';
		$r++;

		$this->rights[$r][0] = 5000042;
		$this->rights[$r][1] = 'Creer/modifier les fiches de paie';
		$this->rights[$r][3] = 0;
		$this->rights[$r][4] = 'fiche';
		$this->rights[$r][5] = 'write';
		$r++;

		$this->rights[$r][0] = 5000043;
		$this->rights[$r][1] = 'Supprimer les fiches de paie';
		$this->rights[$r][3] = 0;
		$this->rights[$r][4] = 'fiche';
		$this->rights[$r][5] = 'delete';
		$r++;

		$this->rights[$r][0] = 5000044;
		$this->rights[$r][1] = 'Valider les fiches de paie';
		$this->rights[$r][3] = 0;
		$this->rights[$r][4] = 'fiche';
		$this->rights[$r][5] = 'validate';
		$r++;

		$this->rights[$r][0] = 5000045;
		$this->rights[$r][1] = 'Lire les BDC CNPS';
		$this->rights[$r][3] = 0;
		$this->rights[$r][4] = 'bdc';
		$this->rights[$r][5] = 'read';
		$r++;

		$this->rights[$r][0] = 5000046;
		$this->rights[$r][1] = 'Lire les declarations ITS annuelles';
		$this->rights[$r][3] = 0;
		$this->rights[$r][4] = 'its';
		$this->rights[$r][5] = 'read';
		$r++;

		$this->rights[$r][0] = 5000047;
		$this->rights[$r][1] = 'Administrer le module paie';
		$this->rights[$r][3] = 0;
		$this->rights[$r][4] = 'setup';
		$this->rights[$r][5] = 'read';
		$r++;

		$this->menu = array();
		$r = 0;

		$this->menu[$r] = array(
			'fk_menu' => 'fk_mainmenu=hr',
			'type' => 'left',
			'titre' => 'PharmaciePaie',
			'prefix' => img_picto('', $this->picto, 'class="paddingright pictofixedwidth valignmiddle"'),
			'mainmenu' => 'hr',
			'leftmenu' => 'pharmaciepaie',
			'url' => '/custom/ci_paie/index.php',
			'langs' => 'ci_paie@ci_paie',
			'position' => 100,
			'enabled' => '$conf->pharmaciepaie->enabled',
			'perms' => '$user->rights->pharmaciepaie->fiche->read',
			'target' => '',
			'user' => 2
		);
		$r++;

		$this->menu[$r] = array(
			'fk_menu' => 'fk_mainmenu=hr,fk_leftmenu=pharmaciepaie',
			'type' => 'left',
			'titre' => 'FichesDePaie',
			'mainmenu' => 'hr',
			'leftmenu' => 'pharmaciepaie_fiches',
			'url' => '/custom/ci_paie/index.php',
			'langs' => 'ci_paie@ci_paie',
			'position' => 101,
			'enabled' => '$conf->pharmaciepaie->enabled',
			'perms' => '$user->rights->pharmaciepaie->fiche->read',
			'target' => '',
			'user' => 2
		);
		$r++;

		$this->menu[$r] = array(
			'fk_menu' => 'fk_mainmenu=hr,fk_leftmenu=pharmaciepaie',
			'type' => 'left',
			'titre' => 'BdcCnps',
			'mainmenu' => 'hr',
			'leftmenu' => 'pharmaciepaie_bdc',
			'url' => '/custom/ci_paie/bdc_list.php',
			'langs' => 'ci_paie@ci_paie',
			'position' => 102,
			'enabled' => '$conf->pharmaciepaie->enabled',
			'perms' => '$user->rights->pharmaciepaie->bdc->read',
			'target' => '',
			'user' => 2
		);
		$r++;

		$this->menu[$r] = array(
			'fk_menu' => 'fk_mainmenu=hr,fk_leftmenu=pharmaciepaie',
			'type' => 'left',
			'titre' => 'ItsAnnuel',
			'mainmenu' => 'hr',
			'leftmenu' => 'pharmaciepaie_its',
			'url' => '/custom/ci_paie/its_list.php',
			'langs' => 'ci_paie@ci_paie',
			'position' => 103,
			'enabled' => '$conf->pharmaciepaie->enabled',
			'perms' => '$user->rights->pharmaciepaie->its->read',
			'target' => '',
			'user' => 2
		);
		$r++;
	}

	/**
	 * Function called when module is enabled.
	 *
	 * @param string $options Options when enabling module
	 * @return int 1 if OK, 0 if KO
	 */
	public function init($options = '')
	{
		global $conf, $langs;

		$sql = array();

		$result = $this->_load_tables('/ci_paie/sql/');

		return $this->_init($sql, $options);
	}

	/**
	 * Function called when module is disabled.
	 *
	 * @param string $options Options when disabling module
	 * @return int 1 if OK, 0 if KO
	 */
	public function remove($options = '')
	{
		$sql = array();

		return $this->_remove($sql, $options);
	}
}
