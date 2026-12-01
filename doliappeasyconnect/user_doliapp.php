<?php
/* Copyright (C) 2025       William Mead    <william@m34d.com>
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
 *	\file       doliappeasyconnect/user_doliapp.php
 *	\ingroup    doliappeasyconnect
 *	\brief      DoliApp tab of the user card: prerequisites summary and connection QR code
 */

// Load Dolibarr environment
$res = 0;
// Try main.inc.php into web root known defined into CONTEXT_DOCUMENT_ROOT (not always defined)
if (!$res && !empty($_SERVER["CONTEXT_DOCUMENT_ROOT"])) {
	$res = @include $_SERVER["CONTEXT_DOCUMENT_ROOT"]."/main.inc.php";
}
// Try main.inc.php into web root detected using web root calculated from SCRIPT_FILENAME
$tmp = empty($_SERVER['SCRIPT_FILENAME']) ? '' : $_SERVER['SCRIPT_FILENAME'];
$tmp2 = realpath(__FILE__);
$i = strlen($tmp) - 1;
$j = strlen($tmp2) - 1;
while ($i > 0 && $j > 0 && isset($tmp[$i]) && isset($tmp2[$j]) && $tmp[$i] == $tmp2[$j]) {
	$i--;
	$j--;
}
if (!$res && $i > 0 && file_exists(substr($tmp, 0, ($i + 1))."/main.inc.php")) {
	$res = @include substr($tmp, 0, ($i + 1))."/main.inc.php";
}
if (!$res && $i > 0 && file_exists(dirname(substr($tmp, 0, ($i + 1)))."/main.inc.php")) {
	$res = @include dirname(substr($tmp, 0, ($i + 1)))."/main.inc.php";
}
// Try main.inc.php using relative path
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

require_once DOL_DOCUMENT_ROOT.'/core/lib/usergroups.lib.php';
require_once DOL_DOCUMENT_ROOT.'/user/class/user.class.php';
dol_include_once('/doliappeasyconnect/lib/doliappeasyconnect.lib.php');

/**
 * @var Conf $conf
 * @var DoliDB $db
 * @var HookManager $hookmanager
 * @var Translate $langs
 * @var User $user
 */

// Load translation files required by the page
$langs->loadLangs(array('users', 'admin', 'doliappeasyconnect@doliappeasyconnect'));

$action = GETPOST('action', 'aZ09');
$id = (int) GETPOST('id', 'int');

// Security check, same as the core user tabs: own card, or permission to read users
$socid = 0;
if ($user->socid > 0) {
	$socid = $user->socid;
}
$feature2 = (($socid && $user->hasRight('user', 'self', 'creer')) ? '' : 'user');
$result = restrictedArea($user, 'user', $id, 'user&user', $feature2);

$object = new User($db);
if ($id <= 0 || $object->fetch($id) <= 0) {
	accessforbidden();
}

// The QR code holds the user's API key: only the user can show it or create a key
$isOwnCard = ($object->id == $user->id);
$pageURL = $_SERVER['PHP_SELF'].'?id='.((int) $object->id).'&';


/*
 * Actions
 */

$showQR = false;
if ($isOwnCard && $action == 'showqr') {
	$showQR = doliappeasyconnectCheckToken();
} elseif ($isOwnCard && $action == 'generateapikey') {
	if (!doliappeasyconnectCheckToken()) {
		setEventMessages($langs->trans('DoliAppEasyConnectBadToken'), null, 'errors');
		header('Location: '.$_SERVER['PHP_SELF'].'?id='.((int) $object->id));
		exit;
	}
	if (doliappeasyconnectGenerateAPIKey($object, $user) > 0) {
		setEventMessages($langs->trans('APIKeyGenerated'), null, 'mesgs');
		header('Location: '.$pageURL.'action=showqr&token='.newToken());
	} else {
		setEventMessages($langs->trans('APIKeyGenerationError'), $object->errors, 'errors');
		header('Location: '.$_SERVER['PHP_SELF'].'?id='.((int) $object->id));
	}
	exit;
}


/*
 * View
 */

$title = $object->getFullName($langs).' - '.$langs->trans('DoliAppUserTabTitle');
llxHeader('', $title, '', '', 0, 0, '', '', '', 'mod-doliappeasyconnect page-user-doliapp');

$head = user_prepare_head($object);
print dol_get_fiche_head($head, 'doliapp', $langs->trans('User'), -1, 'user');

$linkback = '';
if ($user->hasRight('user', 'user', 'lire') || $user->admin) {
	$linkback = '<a href="'.DOL_URL_ROOT.'/user/list.php?restore_lastsearch_values=1">'.$langs->trans('BackToList').'</a>';
}
dol_banner_tab($object, 'id', $linkback, $user->hasRight('user', 'user', 'lire') || $user->admin);

print '<div class="fichecenter">';
print '<div class="underbanner clearboth"></div>';

// Prerequisites summary, without the API settings that only administrators should see
$checks = doliappeasyconnectGetChecks(false);
$statusLabels = array(
	'ok' => $langs->trans('DoliAppStatusOK'),
	'warning' => $langs->trans('DoliAppStatusWarning'),
	'ko' => $langs->trans('DoliAppStatusKO'),
);

$form = new Form($db);

print '<br>';
print '<div class="div-table-responsive-no-min">';
print '<table class="noborder centpercent">';
foreach ($checks as $checkKey => $check) {
	if (!empty($check['title'])) {
		print '<tr class="liste_titre"><td colspan="3">'.$langs->trans($checkKey).'</td></tr>';
		continue;
	}
	$status = $check['status'];
	print '<tr class="oddeven">';
	print '<td class="titlefield">'.$form->textwithpicto($langs->trans($checkKey), $check['help']).'</td>';
	print '<td>'.dol_escape_htmltag($check['value']).'</td>';
	print '<td class="right">';
	if (isset($statusLabels[$status])) {
		print '<span class="doliappeasyconnectStatus '.preg_replace('/^minwidth300 /', '', doliappeasyconnectStatusCss($status)).'">'.$statusLabels[$status].'</span>';
	}
	print '</td>';
	print '</tr>';
}
print '</table>';
print '</div>';

if ($user->admin) {
	print '<div class="right"><a href="'.dol_buildpath('/doliappeasyconnect/admin/setup.php', 1).'">'.$langs->trans('DoliAppUserTabAllChecks').'</a></div>';
}

print '<br>';

// Connection QR code
if (isModEnabled('api')) {
	doliappeasyconnectPrintConnectBlock($object, $pageURL, $showQR);
}

print '</div>';

print dol_get_fiche_end();

// End of page
llxFooter();
$db->close();
