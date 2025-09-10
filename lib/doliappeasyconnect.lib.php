<?php
/* Copyright (C) 2025		SuperAdmin
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program.  If not, see <https://www.gnu.org/licenses/>.
 */

/**
 * \file    doliappeasyconnect/lib/doliappeasyconnect.lib.php
 * \ingroup doliappeasyconnect
 * \brief   Library files with common functions for DoliAppEasyConnect
 */

/**
 * Prepare admin pages header
 *
 * @return array<array{string,string,string}>
 */
function doliappeasyconnectAdminPrepareHead()
{
	global $langs, $conf;

	// global $db;
	// $extrafields = new ExtraFields($db);
	// $extrafields->fetch_name_optionals_label('myobject');

	$langs->load("doliappeasyconnect@doliappeasyconnect");

	$h = 0;
	$head = array();

	$head[$h][0] = dol_buildpath("/doliappeasyconnect/admin/setup.php", 1);
	$head[$h][1] = $langs->trans("Prerequisites");
	$head[$h][2] = 'doliappChecks';
	$h++;

	/*
	$head[$h][0] = dol_buildpath("/doliappeasyconnect/admin/myobject_extrafields.php", 1);
	$head[$h][1] = $langs->trans("ExtraFields");
	$nbExtrafields = (isset($extrafields->attributes['myobject']['label']) && is_countable($extrafields->attributes['myobject']['label'])) ? count($extrafields->attributes['myobject']['label']) : 0;
	if ($nbExtrafields > 0) {
		$head[$h][1] .= '<span class="badge marginleftonlyshort">' . $nbExtrafields . '</span>';
	}
	$head[$h][2] = 'myobject_extrafields';
	$h++;

	$head[$h][0] = dol_buildpath("/doliappeasyconnect/admin/myobjectline_extrafields.php", 1);
	$head[$h][1] = $langs->trans("ExtraFieldsLines");
	$nbExtrafields = (isset($extrafields->attributes['myobjectline']['label']) && is_countable($extrafields->attributes['myobjectline']['label'])) ? count($extrafields->attributes['myobject']['label']) : 0;
	if ($nbExtrafields > 0) {
		$head[$h][1] .= '<span class="badge marginleftonlyshort">' . $nbExtrafields . '</span>';
	}
	$head[$h][2] = 'myobject_extrafieldsline';
	$h++;
	*/

	$head[$h][0] = dol_buildpath("/doliappeasyconnect/admin/about.php", 1);
	$head[$h][1] = $langs->trans("About");
	$head[$h][2] = 'about';
	$h++;

	// Show more tabs from modules
	// Entries must be declared in modules descriptor with line
	//$this->tabs = array(
	//	'entity:+tabname:Title:@doliappeasyconnect:/doliappeasyconnect/mypage.php?id=__ID__'
	//); // to add new tab
	//$this->tabs = array(
	//	'entity:-tabname:Title:@doliappeasyconnect:/doliappeasyconnect/mypage.php?id=__ID__'
	//); // to remove a tab
	complete_head_from_modules($conf, $langs, null, $head, $h, 'doliappeasyconnect@doliappeasyconnect');

	complete_head_from_modules($conf, $langs, null, $head, $h, 'doliappeasyconnect@doliappeasyconnect', 'remove');

	return $head;
}

function checkDolibarrURLCompatibleDoliApp(): bool
{
	return true;
}

function checkDolibarrVersionCompatibleDoliApp(): bool
{
	$DolibarrMinCompatibleDoliApp = false;
	$DolibarrMaxCompatibleDoliApp = false;

	if (version_compare(DOL_VERSION, '18.0', '>=')) {
		$DolibarrMinCompatibleDoliApp = true;
	}
	if (version_compare(DOL_VERSION, '23.0', '<=')) {
		$DolibarrMaxCompatibleDoliApp = true;
	}
	return $DolibarrMinCompatibleDoliApp && $DolibarrMaxCompatibleDoliApp;
}

function checkDolibarrAPIEnabled(): bool
{
	if (isModEnabled('api')) {
		return true;
	}
	return false;
}