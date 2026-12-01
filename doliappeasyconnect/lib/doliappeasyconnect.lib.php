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

/*
 * DoliApp prerequisites checks
 *
 * Every check gives a status:
 * - 'ok':      DoliApp works
 * - 'warning': DoliApp may work, or works with limits
 * - 'ko':      DoliApp can't work
 * - 'info':    Nothing to fix, shown for information
 */

/** Oldest Dolibarr major version DoliApp works with */
const DOLIAPPEASYCONNECT_MIN_DOLIBARR = 18;
/** Newest Dolibarr major version DoliApp was tested with */
const DOLIAPPEASYCONNECT_MAX_TESTED_DOLIBARR = 25;
/** First Dolibarr major version where the login API is off unless API_ENABLE_LOGIN_API is set */
const DOLIAPPEASYCONNECT_ENABLE_LOGIN_API_VERSION = 24;
/** Address read by DoliApp from the connection QR code, the parameters are in the fragment so browsers never send them */
const DOLIAPPEASYCONNECT_QR_BASE_URL = 'https://doliapp.eu/connect';

/**
 * Major version of the running Dolibarr, 24 for "24.0.0-alpha"
 *
 * @return int
 */
function doliappeasyconnectDolibarrMajorVersion(): int
{
	return (int) explode('.', DOL_VERSION)[0];
}

/**
 * Dolibarr address users must type in DoliApp, with its folder when Dolibarr is in one
 *
 * @return string
 */
function doliappeasyconnectServerURL(): string
{
	return rtrim((string) DOL_MAIN_URL_ROOT, '/');
}

/**
 * Check that a phone can reach the Dolibarr address
 *
 * @param	string	$url	Dolibarr address
 * @return	array{status:string,help:string}	Status and translation key of the help message
 */
function doliappeasyconnectCheckServerURL(string $url): array
{
	$scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
	$host = strtolower(trim((string) parse_url($url, PHP_URL_HOST), '[]'));
	$isIP = (filter_var($host, FILTER_VALIDATE_IP) !== false);

	// Addresses of the server itself
	if ($host === '' || $host === 'localhost' || substr($host, -10) === '.localhost' || $host === '::1' || $host === '0.0.0.0' || strpos($host, '127.') === 0) {
		return array('status' => 'ko', 'help' => 'DolibarrUrlCheckLocalhost');
	}
	// Private IP addresses, local network names (.local) and names without a domain only work on the same network
	if (($isIP && filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false)
		|| substr($host, -6) === '.local'
		|| (!$isIP && strpos($host, '.') === false)) {
		return array('status' => 'warning', 'help' => 'DolibarrUrlCheckPrivate');
	}
	if ($scheme !== 'https') {
		return array('status' => 'warning', 'help' => 'DolibarrUrlCheckNoHTTPS');
	}
	return array('status' => 'ok', 'help' => 'DolibarrUrlCheckHelpMessage');
}

/**
 * Check that DoliApp supports the running Dolibarr version
 *
 * @return string	'ko' when too old, 'warning' when newer than tested, 'ok' otherwise
 */
function doliappeasyconnectCheckVersion(): string
{
	$major = doliappeasyconnectDolibarrMajorVersion();
	if ($major < DOLIAPPEASYCONNECT_MIN_DOLIBARR) {
		return 'ko';
	}
	if ($major > DOLIAPPEASYCONNECT_MAX_TESTED_DOLIBARR) {
		return 'warning';
	}
	return 'ok';
}

/**
 * True when the login API is off unless API_ENABLE_LOGIN_API is set (Dolibarr v24 and later),
 * false when it is on unless API_DISABLE_LOGIN_API is set (earlier versions)
 *
 * @return bool
 */
function doliappeasyconnectUsesEnableLoginAPI(): bool
{
	return doliappeasyconnectDolibarrMajorVersion() >= DOLIAPPEASYCONNECT_ENABLE_LOGIN_API_VERSION;
}

/**
 * True when DoliApp can sign in with a username and password
 *
 * @return bool
 */
function doliappeasyconnectIsAPILoginAvailable(): bool
{
	if (!isModEnabled('api')) {
		return false;
	}
	if (doliappeasyconnectUsesEnableLoginAPI()) {
		// Read as a number by Dolibarr: only a non-zero number turns it on
		return getDolGlobalInt('API_ENABLE_LOGIN_API') != 0;
	}
	return !getDolGlobalString('API_DISABLE_LOGIN_API');
}

/**
 * Call the Dolibarr API status route from the server, to check that the web server lets requests reach the API
 *
 * The answers are read like DoliApp does when checking a server address.
 * Success doesn't prove that a phone can reach the server, which may be behind a firewall or only reachable locally.
 *
 * @return array{status:string,value:string,help:string}
 */
function doliappeasyconnectTestAPI(): array
{
	global $langs;

	require_once DOL_DOCUMENT_ROOT.'/core/lib/geturl.lib.php';

	$url = doliappeasyconnectServerURL().'/api/index.php/status';
	// Local addresses allowed (7th parameter = 2), short timeouts (ignored before Dolibarr v19)
	$result = getURLContent($url, 'GET', '', 1, array('Accept: application/json'), array('http', 'https'), 2, -1, 5, 10);

	$code = (int) (isset($result['http_code']) ? $result['http_code'] : 0);
	$content = (string) (isset($result['content']) ? $result['content'] : '');
	$curlErrorNumber = (int) (isset($result['curl_error_no']) ? $result['curl_error_no'] : 0);
	$curlErrorMessage = (string) (isset($result['curl_error_msg']) ? $result['curl_error_msg'] : '');
	$json = json_decode($content, true);
	$farNote = ' '.$langs->transnoentities('ApiTestFarNote');

	if ($curlErrorNumber || $code == 0) {
		// 35, 51, 58, 60: TLS handshake and certificate errors
		if (in_array($curlErrorNumber, array(35, 51, 58, 60)) || preg_match('/ssl|certificate/i', $curlErrorMessage)) {
			return array('status' => 'ko', 'value' => $langs->transnoentities('ApiTestCertificate'), 'help' => $langs->transnoentities('ApiTestCertificateHelp', dol_escape_htmltag($curlErrorMessage)));
		}
		return array('status' => 'warning', 'value' => $langs->transnoentities('ApiTestUnreachable'), 'help' => $langs->transnoentities('ApiTestUnreachableHelp', dol_escape_htmltag($url), dol_escape_htmltag($curlErrorMessage)));
	}

	if ($code == 200 && is_array($json) && isset($json['success'])) {
		return array('status' => 'ok', 'value' => $langs->transnoentities('ApiTestOK'), 'help' => $langs->transnoentities('ApiTestOKHelp').$farNote);
	}
	if (($code == 401 || $code == 403) && is_array($json) && isset($json['error'])) {
		// The API answers and asks for an API key
		return array('status' => 'ok', 'value' => $langs->transnoentities('ApiTestOK'), 'help' => $langs->transnoentities('ApiTestOKHelp').$farNote);
	}
	if ($code == 200) {
		// A disabled API module gives a short translated text, neither JSON nor a full HTML page
		$text = strtolower(trim($content));
		if ($text !== '' && strlen($text) < 1000 && strpos($text, 'api') !== false && strpos($text, '<html') === false && strpos($text, '<!doctype') === false) {
			return array('status' => 'ko', 'value' => $langs->transnoentities('ApiTestModuleDisabled'), 'help' => $langs->transnoentities('DolibarrApiModuleCheckHelpMessage'));
		}
		return array('status' => 'ko', 'value' => $langs->transnoentities('ApiTestNotAPI', $code), 'help' => $langs->transnoentities('ApiTestWebServerHelp', dol_escape_htmltag($url)));
	}
	if ($code == 401 || $code == 403 || $code == 404) {
		return array('status' => 'ko', 'value' => $langs->transnoentities('ApiTestNotAPI', $code), 'help' => $langs->transnoentities('ApiTestWebServerHelp', dol_escape_htmltag($url)));
	}
	if ($code >= 500) {
		return array('status' => 'ko', 'value' => $langs->transnoentities('ApiTestServerError', $code), 'help' => $langs->transnoentities('ApiTestServerErrorHelp'));
	}
	return array('status' => 'warning', 'value' => $langs->transnoentities('ApiTestUnexpected', $code), 'help' => $langs->transnoentities('ApiTestWebServerHelp', dol_escape_htmltag($url)));
}

/**
 * Run the DoliApp prerequisites checks
 *
 * @param	bool		$includeAdminChecks		Also check the API settings, whose values only administrators should see
 * @param	?array{status:string,value:string,help:string}	$apiTest	Result of doliappeasyconnectTestAPI(), null when not run
 * @return	array<string,array{title?:bool,value?:string,status?:string,help?:string}>	Rows keyed by translation key, in display order
 */
function doliappeasyconnectGetChecks(bool $includeAdminChecks = true, ?array $apiTest = null): array
{
	global $langs;

	$langs->load('doliappeasyconnect@doliappeasyconnect');

	$checks = array();

	// Dolibarr server
	$checks['DOLIAPPEASYCONNECT_DOLIBARRSERVERCHECK'] = array('title' => true);

	$url = doliappeasyconnectServerURL();
	$urlCheck = doliappeasyconnectCheckServerURL($url);
	$checks['DOLIAPPEASYCONNECT_DOLIBARRURLCHECK'] = array(
		'value' => $url,
		'status' => $urlCheck['status'],
		'help' => $langs->transnoentities($urlCheck['help']),
	);

	$versionStatus = doliappeasyconnectCheckVersion();
	$versionHelp = $langs->transnoentities('DolibarrVersionCheckHelpMessage', DOLIAPPEASYCONNECT_MIN_DOLIBARR, DOLIAPPEASYCONNECT_MAX_TESTED_DOLIBARR);
	if ($versionStatus == 'warning') {
		$versionHelp .= ' '.$langs->transnoentities('DolibarrVersionNewerThanTested', DOLIAPPEASYCONNECT_MAX_TESTED_DOLIBARR);
	}
	$checks['DOLIAPPEASYCONNECT_DOLIBARRVERSIONCHECK'] = array(
		'value' => DOL_VERSION,
		'status' => $versionStatus,
		'help' => $versionHelp,
	);

	// Dolibarr API
	$checks['DOLIAPPEASYCONNECT_DOLIBARRAPICHECK'] = array('title' => true);

	$apiEnabled = isModEnabled('api');
	$checks['DOLIAPPEASYCONNECT_DOLIBARRAPIMODULECHECK'] = array(
		'value' => $apiEnabled ? $langs->transnoentities('Enabled') : $langs->transnoentities('Disabled'),
		'status' => $apiEnabled ? 'ok' : 'ko',
		'help' => $langs->transnoentities('DolibarrApiModuleCheckHelpMessage'),
	);
	if (!$apiEnabled) {
		return $checks;
	}

	$loginAvailable = doliappeasyconnectIsAPILoginAvailable();
	$checks['DOLIAPPEASYCONNECT_DOLIBARRAPILOGINCHECK'] = array(
		'value' => $loginAvailable ? $langs->transnoentities('Available') : $langs->transnoentities('Disabled'),
		'status' => $loginAvailable ? 'ok' : 'warning',
		'help' => $langs->transnoentities(doliappeasyconnectUsesEnableLoginAPI() ? 'DolibarrApiLoginCheckHelpMessageEnable' : 'DolibarrApiLoginCheckHelpMessage'),
	);

	if ($includeAdminChecks) {
		$checks['DOLIAPPEASYCONNECT_DOLIBARRAPITESTCHECK'] = $apiTest !== null ? $apiTest : array(
			'value' => $langs->transnoentities('ApiTestNotRun'),
			'status' => 'info',
			'help' => $langs->transnoentities('ApiTestNotRunHelp'),
		);

		// API settings
		$checks['DOLIAPPEASYCONNECT_DOLIBARRAPISETTINGSCHECK'] = array('title' => true);

		$restrictedIPs = getDolGlobalString('API_RESTRICT_ON_IP');
		$checks['DOLIAPPEASYCONNECT_APIRESTRICTONIPCHECK'] = array(
			'value' => $restrictedIPs !== '' ? $restrictedIPs : $langs->transnoentities('ApiNoIPRestriction'),
			'status' => $restrictedIPs !== '' ? 'warning' : 'ok',
			'help' => $langs->transnoentities('ApiRestrictOnIPHelpMessage'),
		);

		$onlyLoginAllowed = getDolGlobalString('MAIN_ONLY_LOGIN_ALLOWED');
		$checks['DOLIAPPEASYCONNECT_MAINTENANCELOCKCHECK'] = array(
			'value' => $onlyLoginAllowed !== '' ? str_replace(';', ', ', $onlyLoginAllowed) : $langs->transnoentities('DoliAppNotLocked'),
			'status' => $onlyLoginAllowed !== '' ? 'warning' : 'ok',
			'help' => $langs->transnoentities('MaintenanceLockHelpMessage'),
		);

		$compressionDisabled = (bool) getDolGlobalString('API_DISABLE_COMPRESSION');
		$checks['DOLIAPPEASYCONNECT_APICOMPRESSIONCHECK'] = array(
			'value' => $compressionDisabled ? $langs->transnoentities('Disabled') : $langs->transnoentities('Enabled'),
			'status' => 'info',
			'help' => $langs->transnoentities('ApiCompressionHelpMessage'),
		);
	}

	return $checks;
}

/**
 * Worst status of a list of checks
 *
 * @param	array<string,array{title?:bool,status?:string}>	$checks		Checks from doliappeasyconnectGetChecks()
 * @return	string	'ko', 'warning' or 'ok'
 */
function doliappeasyconnectWorstStatus(array $checks): string
{
	$worst = 'ok';
	foreach ($checks as $check) {
		$status = isset($check['status']) ? $check['status'] : '';
		if ($status == 'ko') {
			return 'ko';
		}
		if ($status == 'warning') {
			$worst = 'warning';
		}
	}
	return $worst;
}

/**
 * CSS classes showing a check status
 *
 * @param	string	$status		'ok', 'warning', 'ko' or 'info'
 * @return	string
 */
function doliappeasyconnectStatusCss(string $status): string
{
	switch ($status) {
		case 'ok':
			return 'minwidth300 doliappeasyconnectCompatibilityOK';
		case 'warning':
			return 'minwidth300 doliappeasyconnectCompatibilityWarning';
		case 'ko':
			return 'minwidth300 doliappeasyconnectCompatibilityKO';
		default:
			return 'minwidth300';
	}
}

/*
 * Connection QR code
 */

/**
 * API key of a user that can be put in the QR code, empty when the user has none or when Dolibarr can't give it back
 *
 * @param	User	$targetUser		User with the API key
 * @return	string
 */
function doliappeasyconnectUserAPIKey(User $targetUser): string
{
	// Keys in the token table are stored hashed and can't be read back
	if (!isModEnabled('api') || getDolGlobalString('API_IN_TOKEN_TABLE')) {
		return '';
	}
	// Decrypted by User::fetch()
	return (string) $targetUser->api_key;
}

/**
 * True when the module can create an API key for a user, false when keys are managed in the token table
 *
 * @return bool
 */
function doliappeasyconnectCanGenerateAPIKey(): bool
{
	return isModEnabled('api') && !getDolGlobalString('API_IN_TOKEN_TABLE');
}

/**
 * Create a new API key for a user, saved the same way as from the user card
 *
 * @param	User	$targetUser		User receiving the key, updated in memory too
 * @param	User	$fuser			User making the change
 * @return	int		>0 if OK, <0 if KO
 */
function doliappeasyconnectGenerateAPIKey(User $targetUser, User $fuser): int
{
	if (!doliappeasyconnectCanGenerateAPIKey()) {
		return -1;
	}

	require_once DOL_DOCUMENT_ROOT.'/core/lib/security2.lib.php';

	$apiKey = getRandomPassword(true);
	$result = $targetUser->setValueFrom('api_key', dolEncrypt($apiKey, '', '', 'dolibarr'), '', null, 'text', '', $fuser);
	if ($result > 0) {
		$targetUser->api_key = $apiKey;
	}
	return $result;
}

/**
 * Make sure a user has an API key for the connection QR code, creating one when the user has none
 *
 * @param	User	$targetUser		User the QR code is for, updated in memory when a key is created
 * @param	User	$fuser			User making the change
 * @return	int		1 if the user already had a key, 2 if a key was created,
 *					0 if no key can be read or created (keys in the token table), <0 on error
 */
function doliappeasyconnectEnsureAPIKey(User $targetUser, User $fuser): int
{
	if (doliappeasyconnectUserAPIKey($targetUser) !== '') {
		return 1;
	}
	if (!doliappeasyconnectCanGenerateAPIKey()) {
		return 0;
	}
	return doliappeasyconnectGenerateAPIKey($targetUser, $fuser) > 0 ? 2 : -1;
}

/**
 * Content of the connection QR code read by DoliApp
 *
 * Format: https://doliapp.eu/connect#server=<address>&apikey=<key>
 * The parameters are in the fragment, which browsers never send to a server, so the key stays private
 * even when the code is opened in a web browser.
 *
 * @param	string	$serverURL	Dolibarr address
 * @param	string	$apiKey		API key of the user
 * @return	string
 */
function doliappeasyconnectQRPayload(string $serverURL, string $apiKey): string
{
	return DOLIAPPEASYCONNECT_QR_BASE_URL.'#server='.rawurlencode($serverURL).'&apikey='.rawurlencode($apiKey);
}

/**
 * Handle the request to show the connection QR code: check the token and create an API key when the user has none
 *
 * @param	User	$targetUser		User the QR code is for, must be the logged in user
 * @return	bool	True when the QR code can be shown
 */
function doliappeasyconnectPrepareQRCode(User $targetUser): bool
{
	global $langs, $user;

	if ($targetUser->id != $user->id || !doliappeasyconnectCheckToken()) {
		return false;
	}

	$result = doliappeasyconnectEnsureAPIKey($targetUser, $user);
	if ($result == 2) {
		setEventMessages($langs->trans('APIKeyGenerated'), null, 'mesgs');
	} elseif ($result < 0) {
		setEventMessages($langs->trans('APIKeyGenerationError'), $targetUser->errors, 'errors');
	}
	return $result > 0;
}

/**
 * QR code as inline SVG, black on white with a quiet zone so it scans with dark themes too
 *
 * Uses the TCPDF barcode library shipped with Dolibarr.
 *
 * @param	string	$payload		Content of the QR code
 * @param	string	$label			Accessible label
 * @param	int		$moduleSize		Size of a QR code square, in pixels
 * @return	string	SVG code, empty on error
 */
function doliappeasyconnectQRCodeSVG(string $payload, string $label, int $moduleSize = 5): string
{
	require_once DOL_DOCUMENT_ROOT.'/includes/tecnickcom/tcpdf/tcpdf_barcodes_2d.php';

	$barcode = new TCPDF2DBarcode($payload, 'QRCODE,M');
	$matrix = $barcode->getBarcodeArray();
	if (empty($matrix['num_rows']) || empty($matrix['num_cols'])) {
		return '';
	}

	$quietZone = 4;
	$width = $matrix['num_cols'] + 2 * $quietZone;
	$height = $matrix['num_rows'] + 2 * $quietZone;
	$path = '';
	for ($row = 0; $row < $matrix['num_rows']; $row++) {
		for ($col = 0; $col < $matrix['num_cols']; $col++) {
			if (!empty($matrix['bcode'][$row][$col])) {
				$path .= 'M'.($col + $quietZone).','.($row + $quietZone).'h1v1h-1z';
			}
		}
	}

	$svg = '<svg xmlns="http://www.w3.org/2000/svg" role="img" aria-label="'.dol_escape_htmltag($label).'" class="doliappeasyconnectQRCode"';
	$svg .= ' viewBox="0 0 '.$width.' '.$height.'" width="'.($width * $moduleSize).'" height="'.($height * $moduleSize).'" shape-rendering="crispEdges">';
	$svg .= '<rect width="'.$width.'" height="'.$height.'" fill="#ffffff"/>';
	$svg .= '<path fill="#000000" d="'.$path.'"/>';
	$svg .= '</svg>';
	return $svg;
}

/**
 * Print the "Connect DoliApp" block with the connection QR code of a user
 *
 * The QR code holds the user's API key: it is only shown to the user, after a click, never to someone else.
 * The click creates an API key when the user has none, see doliappeasyconnectPrepareQRCode().
 *
 * @param	User	$targetUser		User the QR code is for
 * @param	string	$pageURL		Page URL ending with '?' or '&', where 'action=...&token=...' is added
 * @param	bool	$showQR			True to show the QR code, false to show the button revealing it
 * @return	void
 */
function doliappeasyconnectPrintConnectBlock(User $targetUser, string $pageURL, bool $showQR): void
{
	global $langs, $user;

	$langs->load('doliappeasyconnect@doliappeasyconnect');

	print '<div class="doliappeasyconnectConnect center">';
	print '<div class="titre">'.img_picto('', 'phoning_mobile', 'class="pictofixedwidth"').$langs->trans('ConnectDoliAppTitle').'</div>';

	if ($targetUser->id != $user->id) {
		print '<div class="opacitymedium">'.$langs->transnoentities('ConnectDoliAppOnlyOwnCard', dol_escape_htmltag($targetUser->getFullName($langs))).'</div>';
		print '</div>';
		return;
	}

	$apiKey = doliappeasyconnectUserAPIKey($targetUser);

	// No key to read and none can be created: keys are stored hashed in the token table
	if ($apiKey === '' && !doliappeasyconnectCanGenerateAPIKey()) {
		print '<div class="info inline-block">'.$langs->trans('ConnectionQRCodeUnavailable').'</div><br><br>';
		print '<a class="butAction" href="'.DOL_URL_ROOT.'/user/card.php?id='.((int) $targetUser->id).'">'.$langs->trans('OpenUserCardForAPIKey').'</a>';
		print '</div>';
		return;
	}

	if (!$showQR || $apiKey === '') {
		print '<div class="opacitymedium">'.$langs->trans('ConnectDoliAppIntro').'</div>';
		if ($apiKey === '') {
			print '<div class="opacitymedium">'.$langs->trans('ConnectDoliAppIntroNewKey').'</div>';
		}
		print '<br>';
		print dolGetButtonAction($langs->trans('ShowConnectionQRCode'), '', 'default', $pageURL.'action=showqr&token='.newToken(), 'action-show-qr');
		print '</div>';
		return;
	}

	$payload = doliappeasyconnectQRPayload(doliappeasyconnectServerURL(), $apiKey);

	print '<div class="warning inline-block">'.img_warning('', '', 'pictowarning pictofixedwidth').$langs->trans('ConnectionQRCodeWarning').'</div><br>';
	print '<div class="doliappeasyconnectQRCodeContainer">'.doliappeasyconnectQRCodeSVG($payload, $langs->transnoentities('ConnectDoliAppTitle')).'</div>';
	print '<div class="opacitymedium">'.$langs->trans('ConnectionQRCodeHowTo').'</div><br>';
	print dolGetButtonAction($langs->trans('HideConnectionQRCode'), '', 'default', preg_replace('/[?&]$/', '', $pageURL), 'action-hide-qr');
	print '</div>';
}

/**
 * True when the token in the request is the one of the previous page, to protect actions sent by links
 *
 * @return bool
 */
function doliappeasyconnectCheckToken(): bool
{
	$token = GETPOST('token', 'alpha');
	return $token !== '' && $token === currentToken();
}