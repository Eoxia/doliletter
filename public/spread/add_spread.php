<?php
/* Copyright (C) 2023 EVARISK <technique@evarisk.com>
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
 *  \file       public/spread/add_spread.php
 *  \ingroup    saturne
 */

if (!defined('NOTOKENRENEWAL')) {
    define('NOTOKENRENEWAL', 1);
}
if (!defined('NOREQUIREMENU')) {
    define('NOREQUIREMENU', 1);
}
if (!defined('NOREQUIREHTML')) {
    define('NOREQUIREHTML', 1);
}
if (!defined('NOLOGIN')) { // This means this output page does not require to be logged
    define('NOLOGIN', 1);
}
if (!defined('NOCSRFCHECK')) { // We accept to go on this page from external website
    define('NOCSRFCHECK', 1);
}
if (!defined('NOIPCHECK')) { // Do not check IP defined into conf $dolibarr_main_restrict_ip
    define('NOIPCHECK', 1);
}
if (!defined('NOBROWSERNOTIF')) {
    define('NOBROWSERNOTIF', 1);
}

// Load Saturne environment
if (file_exists('../../../saturne/saturne.main.inc.php')) {
    require_once __DIR__ . '/../../../saturne/saturne.main.inc.php';
} elseif (file_exists('../../../saturne.main.inc.php')) {
    require_once __DIR__ . '/../../../../saturne/saturne.main.inc.php';
} else {
    die('Include of saturne main fails: install Saturne next to this module (same parent folder, usually custom/; if this module is a symbolic link, next to its target)');
}

// A visitor of this page is not logged in, so the session lacks the timezone of their browser that the login
// stores: dates printed with 'tzuserrel' would fall back to MAIN_DOLIBARR_USER_TIMEZONE, else UTC. The page
// script posts it once (window.saturne.utils.ensureTimezoneInSession) then reloads. An unknown name is kept
// empty, which still ends the reloads
if ($_SERVER['REQUEST_METHOD'] === 'POST' && GETPOSTISSET('tz')) {
    $browserTimezone = GETPOST('tz', 'alphanohtml');
    try {
        new DateTimeZone($browserTimezone);
    } catch (Exception $e) {
        $browserTimezone = '';
    }
    $_SESSION['dol_tz_string'] = $browserTimezone;
    exit;
}

// Get module parameters
// The Saturne media block posts its own module_name with the photo and document uploads; it must
// not be taken as this page's module context (the upload handlers read it into their own variable).
$moduleName   = (in_array(GETPOST('action', 'aZ09'), ['uploadPhoto', 'uploadFile', 'deleteFile'], true) || GETPOST('subaction', 'alpha') == 'uploadPhoto') ? '' : GETPOST('module_name', 'alpha');
$objectType   = GETPOST('object_type', 'alpha');
$documentType = GETPOST('document_type', 'alpha');

$moduleNameLowerCase = strtolower($moduleName);

// Libraries
if (isModEnabled('societe')) {
    require_once DOL_DOCUMENT_ROOT . '/core/class/html.formcompany.class.php';
    require_once DOL_DOCUMENT_ROOT . '/contact/class/contact.class.php';
}

require_once DOL_DOCUMENT_ROOT . '/ecm/class/ecmfiles.class.php';
require_once DOL_DOCUMENT_ROOT . '/core/class/link.class.php';

dol_include_once('/saturne/class/saturnesignature.class.php');
dol_include_once('/saturne/class/saturnemail.class.php');
dol_include_once('/saturne/lib/medias.lib.php');
dol_include_once('/doliletter/class/doliletterattendancesheet.class.php');
dol_include_once('/doliletter/class/doliletterspreadsignature.class.php');
dol_include_once('/doliletter/lib/doliletter_spread.lib.php');
// Global variables definitions
global $conf, $db, $hookmanager, $langs, $user, $modulepart;

if (!isset($_SESSION['dol_login'])) {
    $user->loadDefaultValues();
} else {
    $user->fetch('', $_SESSION['dol_login'], '', 1);
    $user->loadRights();
}

$permissiontoadd           = $user->hasRight('doliletter', 'spread', 'write');
$permissiontoshowsignature = $user->hasRight('doliletter', 'spreadsignature', 'read');
$isLogged                  = !empty($_SESSION['dol_login']);
$publicRegisterEnabled     = getDolGlobalInt('DOLILETTER_SPREAD_PUBLIC_REGISTER') > 0;
// Same rights as document.php asks for to serve a file of DoliLetter
$permissiontoreadsigninsheet = $isLogged && ($user->hasRight('doliletter', 'lire') || $user->hasRight('doliletter', 'read'));

// Load translation files required by the page
// companies holds the Firstname / Lastname / Phone labels of the public registration form
saturne_load_langs(['doliletter@doliletter', 'companies', 'errors', 'signature@saturne']);

// Get parameters
$id                 = GETPOST('id', 'int');
$ref                = GETPOST('ref', 'alpha');
$action             = GETPOST('action', 'aZ09');
$contextpage        = GETPOST('contextpage', 'aZ') ? GETPOST('contextpage', 'aZ') : $objectType . 'signature'; // To manage different context of search
$cancel             = GETPOST('cancel', 'aZ09');
$backtopage         = GETPOST('backtopage', 'alpha');
$attendantTableMode = (GETPOSTISSET('attendant_table_mode') ? GETPOST('attendant_table_mode', 'alpha') : 'advanced');
$subaction          = GETPOST('subaction', 'alpha');

$sign               = GETPOST('sign', 'alpha');

// Initialize technical objects
$className       = ucfirst($objectType);
// Spread signature: same object as the Saturne one, plus the `json` column holding the signatory answers
$signatory       = new DoliletterSpreadSignature($db);
$saturneMail     = new SaturneMail($db, $moduleNameLowerCase, $objectType);
$usertmp         = new User($db);
$attendanceSheet = new DoliletterAttendanceSheet($db, $moduleNameLowerCase);
$form            = new Form($db);
$ecmFiles        = new EcmFiles($db);
if (isModEnabled('societe')) {
    $thirdparty = new Societe($db);
    $contact    = new Contact($db);
}

$objectsMetadata    = doliletter_spread_get_objects_metadata();

// A module contributing its objects through the Saturne metadata hook only does so on the pages
// whose hook context it declares, and this one has none. Without the metadata the diffused object
// cannot be resolved, and going any further would be a fatal error on a public page.
if (!isset($objectsMetadata[$objectType]['object'])) {
    accessforbidden($langs->transnoentities('ErrorSpreadObjectTypeUnknown'), 0, 0, 1);
}

$attendanceSheet->fetch(0, '', " AND object_type = '" . $db->escape($objectType) . "' AND fk_object = " . ((int) $id));

// The link of a deleted spread is closed, only a user managing the spread can open a new one by adding a person to it
if (empty($attendanceSheet->id) && !($isLogged && $permissiontoadd) && doliletter_spread_is_deleted($objectType, (int) $id)) {
    $conf->dol_hide_topmenu  = 1;
    $conf->dol_hide_leftmenu = 1;

    saturne_header(0, '', $langs->trans('Spread'), '', '', 0, 0, [], [], '', 'page-public-card');

    // The hidden field gives the reason to the script of a page opened before the deletion, which reads it in the answers
    print '<div class="public-card__container">';
    print '<div class="warning">' . $langs->trans('ErrorSpreadDeleted') . '</div>';
    print '<input type="hidden" id="error" value="' . dol_escape_htmltag($langs->transnoentities('ErrorSpreadDeleted')) . '">';
    print '</div>';

    llxFooter('', 'public');
    exit;
}

$objectsMetadata[$objectType]['object']->fetch($id);
$objectRef   = $objectsMetadata[$objectType]['object']->ref;
$objectLabel = $objectsMetadata[$objectType]['object']->{$objectsMetadata[$objectType]['label_field']} ?? '';

// Digirisk objects filled in from the mobile interfaces publish the same things: the blocks the
// attendees must read (risks for a prevention plan, types of work for a fire permit) with their
// protections and their site photos, plus the certifications each attendee has to provide.
// Loaded before the actions: signing is refused while a mandatory certification has no answer.
$isPreventionPlan     = ($objectType === 'digiriskdolibarr_preventionplan');
$isFirePermit         = ($objectType === 'digiriskdolibarr_firepermit');
$isDigiriskRiskObject = ($isPreventionPlan || $isFirePermit);
$ppElement            = $isFirePermit ? 'firepermit' : 'preventionplan';
$ppRisks              = [];
$ppProtections        = [];
$ppCertifications     = [];
$ppOrphanProtections  = [];
$ppRecapProtections   = [];
$certificationOptions = [];
$ppCertBaseDir        = '';
$ppCertSubDir         = '';
$ppUploadBase         = '';
$ppTexts              = [];
if ($isDigiriskRiskObject) {
    saturne_load_langs(['digiriskdolibarr@digiriskdolibarr']);
    dol_include_once('/digiriskdolibarr/class/' . $ppElement . '.class.php');
    dol_include_once('/digiriskdolibarr/class/riskanalysis/risk.class.php');
    dol_include_once('/digiriskdolibarr/lib/digiriskdolibarr_mobile.lib.php');

    $ppObject             = $objectsMetadata[$objectType]['object'];
    $certificationOptions = digiriskGetCertificationOptions();

    // Un plan de prevention parle de risques, un permis de feu de types de travaux : les libelles
    // sont resolus ici pour que l'affichage public reste le meme d'un objet a l'autre
    $ppTexts = $isFirePermit
        ? ['blocks' => 'MobileFPWorkTypes', 'photos' => 'SpreadWorkTypePhotos', 'acknowledge' => 'SpreadWorkTypeAcknowledgeText', 'recap' => 'SpreadRecapWorkTypes', 'toRead' => 'SpreadWorkTypesToRead', 'remaining' => 'SpreadWorkTypesRemaining', 'objectName' => 'FirePermit',     'stepRead' => 'SpreadStepReadFirePermit',     'stepBlocksRead' => 'SpreadStepWorkTypesRead', 'stepBlocksToRead' => 'SpreadStepWorkTypesToRead']
        : ['blocks' => 'MobilePPRisks',     'photos' => 'SpreadRiskPhotos',     'acknowledge' => 'SpreadRiskAcknowledgeText',     'recap' => 'SpreadRecapRisks',     'toRead' => 'SpreadRisksToRead',     'remaining' => 'SpreadRisksRemaining',     'objectName' => 'PreventionPlan', 'stepRead' => 'SpreadStepReadPreventionPlan', 'stepBlocksRead' => 'SpreadStepRisksRead',     'stepBlocksToRead' => 'SpreadStepRisksToRead'];

    // Protections + certifications from the extrafields
    $ppObject->fetch_optionals();
    $ppProtections    = !empty($ppObject->array_options['options_mobile_protections'])   ? json_decode($ppObject->array_options['options_mobile_protections'], true)   : [];
    $ppCertifications = !empty($ppObject->array_options['options_mobile_certifications']) ? json_decode($ppObject->array_options['options_mobile_certifications'], true) : [];
    if (!is_array($ppProtections)) {
        $ppProtections = [];
    }

    // Map protection position -> signalisation picto/name
    $signalisationFile = dol_buildpath('/digiriskdolibarr/js/json/signalisationCategories.json', 0);
    $ppProtectionMap   = [];
    if (file_exists($signalisationFile)) {
        foreach ((json_decode(file_get_contents($signalisationFile), true) ?: []) as $signalisationCategory) {
            $ppProtectionMap[$signalisationCategory['position']] = $signalisationCategory;
        }
    }

    // Lines of the object, each carrying the protections that apply to it and the photos taken on
    // site from the mobile interface
    $ppLine  = $isFirePermit ? new FirePermitLine($db) : new PreventionPlanLine($db);
    $ppRisk  = new Risk($db);
    $ppLines = $ppLine->fetchAll('', '', 0, 0, ['fk_' . $ppElement => $ppObject->id]);
    if (is_array($ppLines)) {
        foreach ($ppLines as $ppLineItem) {
            $thumb        = $isFirePermit ? $ppRisk->getFirePermitDangerCategory($ppLineItem) : $ppRisk->getDangerCategory($ppLineItem);
            $riskCategory = (int) $ppLineItem->category;

            $riskProtections = [];
            foreach ($ppProtections as $ppProtectionItem) {
                if (!isset($ppProtectionItem['risk_category']) || (int) $ppProtectionItem['risk_category'] !== $riskCategory || !isset($ppProtectionMap[$ppProtectionItem['position']])) {
                    continue;
                }
                $riskProtections[] = [
                    'thumb'   => dol_buildpath('/digiriskdolibarr/img/' . $ppProtectionMap[$ppProtectionItem['position']]['name_thumbnail'], 1),
                    'name'    => $ppProtectionMap[$ppProtectionItem['position']]['name'],
                    'comment' => $ppProtectionItem['comment'] ?? '',
                ];
            }

            // Public page: the photos go through the Saturne image wrapper, document.php would
            // ask the anonymous visitor to log in
            $riskPhotos    = [];
            $riskPhotoDir  = digiriskMobileRiskPhotoDir($ppElement, $ppObject->ref, $riskCategory);
            $riskPhotoPath = $ppElement . '/' . dol_sanitizeFileName($ppObject->ref) . '/risks/' . $riskCategory . '/';
            if (dol_is_dir($riskPhotoDir)) {
                foreach (dol_dir_list($riskPhotoDir, 'files', 0, '', '(\.meta|_preview.*\.png)$', 'name') as $riskPhotoFile) {
                    $riskPhotos[] = dol_buildpath('/saturne/utils/viewimage.php', 1) . '?modulepart=digiriskdolibarr&entity=' . $conf->entity . '&file=' . urlencode($riskPhotoPath . $riskPhotoFile['name']);
                }
            }

            $ppRisks[] = [
                'category'    => $riskCategory,
                'thumb'       => ($thumb != -1) ? dol_buildpath('/digiriskdolibarr/img/' . ($isFirePermit ? 'typeDeTravaux' : 'categorieDangers') . '/' . $thumb . '.png', 1) : '',
                'name'        => $isFirePermit ? $ppRisk->getFirePermitDangerCategoryName($ppLineItem) : $ppRisk->getDangerCategoryName($ppLineItem),
                'comment'     => $ppLineItem->description,
                // Le materiel employe est ce qui fait le travail par point chaud : il se lit avec le type de travaux
                'equipment'   => $isFirePermit ? (string) $ppLineItem->used_equipment : '',
                'protections' => $riskProtections,
                'photos'      => $riskPhotos,
            ];
        }
    }

    // Protections no block of the page carries (plans created before they were attached to a risk):
    // they would silently disappear from the public page. Category 0 is a risk like any other
    // (chute de plain-pied, ponceuse), so the test is against the categories shown, not empty()
    $ppRiskCategories    = array_column($ppRisks, 'category');
    $ppOrphanProtections = [];
    foreach ($ppProtections as $ppProtectionItem) {
        $ppProtectionCarried = isset($ppProtectionItem['risk_category']) && in_array((int) $ppProtectionItem['risk_category'], $ppRiskCategories, true);
        if (!$ppProtectionCarried && isset($ppProtectionMap[$ppProtectionItem['position']])) {
            $ppOrphanProtections[] = [
                'thumb'   => dol_buildpath('/digiriskdolibarr/img/' . $ppProtectionMap[$ppProtectionItem['position']]['name_thumbnail'], 1),
                'name'    => $ppProtectionMap[$ppProtectionItem['position']]['name'],
                'comment' => $ppProtectionItem['comment'] ?? '',
            ];
        }
    }

    // Recapitulatif de fin de page : les moyens de prevention du plan, une seule fois chacun, un
    // meme moyen revenant sur plusieurs risques
    foreach ($ppRisks as $ppRiskItem) {
        foreach ($ppRiskItem['protections'] as $ppRiskProtection) {
            $ppRecapProtections[$ppRiskProtection['name']] = $ppRiskProtection;
        }
    }
    foreach ($ppOrphanProtections as $ppOrphanProtection) {
        $ppRecapProtections[$ppOrphanProtection['name']] = $ppOrphanProtection;
    }

    // Base directory of uploaded certification photos, same resolution as saturne_render_media_block()
    $ppUploadBase  = !empty($conf->digiriskdolibarr->dir_output) ? $conf->digiriskdolibarr->dir_output : $conf->ecm->dir_output . '/digiriskdolibarr';
    $ppCertSubDir  = $ppElement . '/' . dol_sanitizeFileName($ppObject->ref) . '/certifications';
    $ppCertBaseDir = $ppUploadBase . '/' . $ppCertSubDir;
}

// Signatory the ?sign= token points to, resolved before the actions so a visitor can only answer for themselves.
// Looked for among the people of this spread only: the signatures of every Saturne module share one table
$signTokenSignatoryId = 0;
if (!empty($sign) && $attendanceSheet->id > 0) {
    $tokenSignatory = new SaturneSignature($db);
    $tokenSignatory->fetch(0, '', " AND t.signature_url = '" . $db->escape($sign) . "' AND t.object_type = '" . $db->escape($attendanceSheet->element) . "' AND t.fk_object = " . ((int) $attendanceSheet->id));
    $signTokenSignatoryId = ($tokenSignatory->id > 0) ? (int) $tokenSignatory->id : 0;
}

// A user managing the spread adds, changes and removes its people, and has them sign from the attendee table
$isSpreadManager = $isLogged && $permissiontoadd;

// The signature is only created once the person is known: the user chosen for an internal signatory,
// the identity filled in for an external one. Created at the first click, an empty signature showed
// as "Unknown" in the list of signatories and stayed there when the addition was given up.
if ($action == 'add_spread_user') {
    // Offered by the attendee table only, which the page shows to the users managing the spread
    if (!$isSpreadManager) {
        echo '<input type="hidden" id="error" value="' . dol_escape_htmltag($langs->transnoentities('ErrorNotAllowed')) . '">';
        exit;
    }

    $type = GETPOST('type', 'aZ09');

    // One person at a time: the add buttons are greyed out while someone has not signed yet, and the
    // server holds to it as well (a double click or a second tab added several people at once)
    if ($attendanceSheet->id > 0) {
        // Signatories grouped by role
        $spreadSignatories = $signatory->fetchSignatory('', $attendanceSheet->id, $attendanceSheet->element);
        foreach ((is_array($spreadSignatories) ? $spreadSignatories : []) as $roleSignatories) {
            foreach ($roleSignatories as $spreadSignatory) {
                if (empty($spreadSignatory->signature)) {
                    echo '<input type="hidden" id="error" value="' . dol_escape_htmltag($langs->transnoentities('SpreadValidatePendingSignatureFirst')) . '">';
                    exit;
                }
            }
        }
    }

    $tmpSignatory = new SaturneSignature($db, $moduleNameLowerCase, $attendanceSheet->element);
    if ($type === 'external') {
        $tmpSignatory->element_id   = 0;
        $tmpSignatory->element_type = DOLILETTER_SPREAD_EXTERNAL_ELEMENT_TYPE;
        $tmpSignatory->firstname    = GETPOST('first_name', 'alphanohtml');
        $tmpSignatory->lastname     = GETPOST('last_name', 'alphanohtml');
        $tmpSignatory->email        = GETPOST('email', 'alphanohtml');
        $tmpSignatory->phone        = GETPOST('phone', 'alphanohtml');

        $extFieldsConfig = doliletter_spread_get_ext_fields_config();
        $requiredFields  = [];
        if ($extFieldsConfig['FIRSTNAME']['mandatory']) $requiredFields['Firstname'] = $tmpSignatory->firstname;
        if ($extFieldsConfig['LASTNAME']['mandatory']) $requiredFields['Lastname'] = $tmpSignatory->lastname;
        if ($extFieldsConfig['EMAIL']['mandatory']) $requiredFields['Email'] = $tmpSignatory->email;
        if ($extFieldsConfig['PHONE']['mandatory']) $requiredFields['Phone'] = $tmpSignatory->phone;

        foreach ($requiredFields as $requiredLabel => $requiredValue) {
            if (dol_strlen(trim($requiredValue)) == 0) {
                echo '<input type="hidden" id="error" value="' . dol_escape_htmltag($langs->transnoentities('ErrorFieldRequired', $langs->transnoentities($requiredLabel))) . '">';
                exit;
            }
        }
        if (!doliletter_spread_signatory_has_identity($tmpSignatory)) {
            echo '<input type="hidden" id="error" value="' . dol_escape_htmltag($langs->transnoentities('ErrorSpreadSignatoryIdentityMissing')) . '">';
            exit;
        }
        if (!empty($tmpSignatory->email) && !filter_var($tmpSignatory->email, FILTER_VALIDATE_EMAIL)) {
            echo '<input type="hidden" id="error" value="' . dol_escape_htmltag($langs->transnoentities('ErrorBadEMail', $tmpSignatory->email)) . '">';
            exit;
        }
        if (!doliletter_spread_is_valid_phone((string) $tmpSignatory->phone)) {
            echo '<input type="hidden" id="error" value="' . dol_escape_htmltag($langs->transnoentities('ErrorSpreadBadPhone')) . '">';
            exit;
        }
    } else {
        $tmpUser = new User($db);
        if (GETPOSTINT('user_id') <= 0 || $tmpUser->fetch(GETPOSTINT('user_id')) <= 0) {
            echo '<input type="hidden" id="error" value="' . dol_escape_htmltag($langs->transnoentities('ErrorFieldRequired', $langs->transnoentities('User'))) . '">';
            exit;
        }

        $tmpSignatory->element_id   = $tmpUser->id;
        $tmpSignatory->element_type = 'user';
        $tmpSignatory->firstname    = $tmpUser->firstname;
        $tmpSignatory->lastname     = $tmpUser->lastname;
    }

    $result = doliletter_spread_ensure_attendance_sheet($attendanceSheet, $objectsMetadata, $objectType, $id, $user);
    if ($result < 0) {
        echo '<input type="hidden" id="error" value="' . dol_escape_htmltag(doliletter_spread_get_object_error($attendanceSheet, $langs)) . '">';
        exit;
    }

    $tmpSignatory->role          = '';
    $tmpSignatory->object_type   = $attendanceSheet->element;
    $tmpSignatory->fk_object     = $attendanceSheet->id;
    $tmpSignatory->module_name   = $moduleNameLowerCase;
    $tmpSignatory->status        = $tmpSignatory::STATUS_PENDING_SIGNATURE;
    $tmpSignatory->signature_url = generate_random_id();

    $result = $tmpSignatory->create($user);
    if ($result < 0) {
        echo '<input type="hidden" id="error" value="' . dol_escape_htmltag(doliletter_spread_get_object_error($tmpSignatory, $langs)) . '">';
        exit;
    }

    $attendanceSheet->context = ['user' => doliletter_spread_get_signatory_name($tmpSignatory), 'old_user' => ''];
    $attendanceSheet->call_trigger('SPREAD_ADD_USER', $user);

    $action = '';
}

// Free registration from the public page: anybody holding the link declares themselves with their
// identity only, no Dolibarr user and no login involved.
if ($action == 'register_public_signatory') {
    if (!$publicRegisterEnabled) {
        echo '<input type="hidden" id="error" value="' . $langs->transnoentities('ErrorNotAllowed') . '">';
        exit;
    }

    $data      = json_decode(file_get_contents('php://input'), true);
    $firstname = dol_string_nohtmltag(trim($data['firstname'] ?? ''));
    $lastname  = dol_string_nohtmltag(trim($data['lastname'] ?? ''));
    $email     = dol_string_nohtmltag(trim($data['email'] ?? ''));
    $phone     = dol_string_nohtmltag(trim($data['phone'] ?? ''));
    // Random id of the uploads made before registering ('tmp_' . uniqid()): it names a folder moved below,
    // anything else is ignored
    $tmpSignatoryId = (string) ($data['tmp_signatory_id'] ?? '');
    if (!preg_match('/^tmp_[A-Za-z0-9_]+$/', $tmpSignatoryId)) {
        $tmpSignatoryId = '';
    }
    $notConcernedCodes = $data['not_concerned_codes'] ?? [];

    $extFieldsConfig = doliletter_spread_get_ext_fields_config();
    $requiredFields  = [];
    if ($extFieldsConfig['FIRSTNAME']['mandatory']) $requiredFields['Firstname'] = $firstname;
    if ($extFieldsConfig['LASTNAME']['mandatory']) $requiredFields['Lastname'] = $lastname;
    if ($extFieldsConfig['EMAIL']['mandatory']) $requiredFields['Email'] = $email;
    if ($extFieldsConfig['PHONE']['mandatory']) $requiredFields['Phone'] = $phone;

    foreach ($requiredFields as $requiredLabel => $requiredValue) {
        if (dol_strlen($requiredValue) == 0) {
            echo '<input type="hidden" id="error" value="' . $langs->transnoentities('ErrorFieldRequired', $langs->transnoentities($requiredLabel)) . '">';
            exit;
        }
    }

    // With no mandatory field configured, an empty form registered a signatory nobody can identify
    if (dol_strlen($firstname . $lastname . $email . $phone) == 0) {
        echo '<input type="hidden" id="error" value="' . dol_escape_htmltag($langs->transnoentities('SpreadPublicRegisterIdentityMissing')) . '">';
        exit;
    }

    if ($extFieldsConfig['EMAIL']['visible'] &&!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo '<input type="hidden" id="error" value="' . $langs->transnoentities('ErrorBadEMail', dol_escape_htmltag($email)) . '">';
        exit;
    }
    if (!doliletter_spread_is_valid_phone($phone)) {
        echo '<input type="hidden" id="error" value="' . dol_escape_htmltag($langs->transnoentities('ErrorSpreadBadPhone')) . '">';
        exit;
    }

    $result = doliletter_spread_ensure_attendance_sheet($attendanceSheet, $objectsMetadata, $objectType, $id, $user);
    if ($result < 0) {
        // A bare "Error" leaves both the visitor and the support with nothing to go on
        echo '<input type="hidden" id="error" value="' . dol_escape_htmltag($langs->transnoentities('ErrorSpreadRegisterFailed', doliletter_spread_get_object_error($attendanceSheet, $langs))) . '">';
        exit;
    }

    // A DoliletterSpreadSignature saves the `json` column, where the "not concerned" answers live
    $tmpSignatory = new DoliletterSpreadSignature($db, $moduleNameLowerCase, $attendanceSheet->element);

    // Someone coming back with the same email lands on their own page again instead of piling up duplicates
    // But ONLY if an email was actually provided, otherwise we'd match the first person who didn't give an email!
    $alreadyRegistered = [];
    if (!empty($email)) {
        $alreadyRegistered = $tmpSignatory->fetchAll('', '', 1, 0, ['customsql' => 'fk_object = ' . ((int) $attendanceSheet->id) . " AND object_type = '" . $db->escape($attendanceSheet->element) . "' AND email = '" . $db->escape($email) . "'"]);
    }
    if (is_array($alreadyRegistered) && !empty($alreadyRegistered)) {
        $tmpSignatory = current($alreadyRegistered);
        // An email alone does not prove who is typing it: the link of someone who already signed, which
        // shows their answers and documents, is not handed out again
        if (!empty($tmpSignatory->signature)) {
            echo '<input type="hidden" id="error" value="' . dol_escape_htmltag($langs->transnoentities('SpreadEmailAlreadySigned')) . '">';
            exit;
        }
    } else {
        $tmpSignatory->element_id    = 0;
        $tmpSignatory->element_type  = DOLILETTER_SPREAD_EXTERNAL_ELEMENT_TYPE;
        $tmpSignatory->role          = '';
        $tmpSignatory->firstname     = $firstname;
        $tmpSignatory->lastname      = $lastname;
        $tmpSignatory->email         = $email;
        $tmpSignatory->phone         = $phone;
        $tmpSignatory->object_type   = $attendanceSheet->element;
        $tmpSignatory->fk_object     = $attendanceSheet->id;
        $tmpSignatory->module_name   = $moduleNameLowerCase;
        $tmpSignatory->status        = $tmpSignatory::STATUS_PENDING_SIGNATURE;
        $tmpSignatory->signature_url = generate_random_id();

        $result = $tmpSignatory->create($user);
        if ($result < 0) {
            echo '<input type="hidden" id="error" value="' . dol_escape_htmltag($langs->transnoentities('ErrorSpreadRegisterFailed', doliletter_spread_get_object_error($tmpSignatory, $langs))) . '">';
            exit;
        }

        // Handle temporary Saturne uploads (from stateless registration)
        if ($tmpSignatoryId && str_starts_with($tmpSignatoryId, 'tmp_') && $isDigiriskRiskObject) {
            require_once DOL_DOCUMENT_ROOT . '/core/lib/files.lib.php';
            
            // Apply the "not concerned" answers given before registering, where the spread reads them
            // (they were written to an extrafield signatures do not save, and were lost)
            $requestedCertCodes = array_column(is_array($ppCertifications) ? $ppCertifications : [], 'code');
            foreach ((is_array($notConcernedCodes) ? $notConcernedCodes : []) as $notConcernedCode) {
                if (in_array($notConcernedCode, $requestedCertCodes, true)) {
                    doliletter_spread_set_not_concerned_certification($tmpSignatory, (string) $notConcernedCode, true, $user);
                }
            }

            // Rename temporary upload directory if it exists
            $tmpDir = doliletter_spread_get_certification_dir($ppCertBaseDir, $tmpSignatoryId, '');
            // The folder path ends with '/tmp_xxx/'. We want to move 'tmp_xxx' to '\$tmpSignatory->id'
            $tmpDirBase = rtrim($tmpDir, '/');
            if (dol_is_dir($tmpDirBase)) {
                $realDirBase = doliletter_spread_get_certification_dir($ppCertBaseDir, $tmpSignatory->id, '');
                $realDirBase = rtrim($realDirBase, '/');
                
                // Create parent directories if they don't exist
                dol_mkdir(dirname($realDirBase));
                
                // Rename tmp to real ID
                dol_move_dir($tmpDirBase, $realDirBase);
            }
        }

        $attendanceSheet->context = ['user' => $firstname . ' ' . $lastname, 'old_user' => ''];
        $attendanceSheet->call_trigger('SPREAD_ADD_USER', $user);
    }

    $registerUrl = dol_buildpath('/doliletter/public/spread/add_spread.php', 1) . '?id=' . $id . '&object_type=' . $objectType . '&sign=' . urlencode($tmpSignatory->signature_url);

    echo '<input type="hidden" id="redirect" value="' . dol_escape_htmltag($registerUrl) . '">';
    exit;
}

// The three actions below are offered by the attendee table only, which the page shows to the users managing
// the spread, and on people who have not signed yet: a given signature is never removed or renamed from here
if ($action == 'remove_spread_user') {
    $signatory_id = GETPOSTINT('signatory_id');

    $signatory->fetch($signatory_id);
    if ($isSpreadManager && doliletter_spread_signatory_belongs($signatory, $attendanceSheet) && empty($signatory->signature)) {
        $result = $signatory->delete($user);
    }
    $action = '';
}

if ($action == 'update_spread_user') {
    $signatory_id = GETPOSTINT('signatory_id');
    $signatory->fetch($signatory_id);
    $tmpUser = new User($db);
    if ($isSpreadManager && doliletter_spread_signatory_belongs($signatory, $attendanceSheet) && empty($signatory->signature) && $tmpUser->fetch(GETPOSTINT('user_id')) > 0) {
        $attendanceSheet->context = [
            'user' => $tmpUser->firstname . ' ' . $tmpUser->lastname,
            'old_user' => $signatory->element_id ? $signatory->firstname . ' ' . $signatory->lastname : ''
        ];
        $attendanceSheet->call_trigger('SPREAD_ADD_USER', $user);

        $signatory->element_id   = GETPOSTINT('user_id');
        $signatory->element_type = 'user';

        $signatory->firstname = $tmpUser->firstname;
        $signatory->lastname  = $tmpUser->lastname;

        $signatory->update($user);
    }
    $action = '';
}

if ($action == 'update_spread_user_external') {
    $signatory_id = GETPOSTINT('signatory_id');
    $signatory->fetch($signatory_id);
    if ($isSpreadManager && doliletter_spread_signatory_belongs($signatory, $attendanceSheet) && empty($signatory->signature) && $signatory->element_type == DOLILETTER_SPREAD_EXTERNAL_ELEMENT_TYPE) {
        $signatory->firstname = GETPOST('first_name', 'alphanohtml');
        $signatory->lastname = GETPOST('last_name', 'alphanohtml');
        $signatory->email = GETPOST('email', 'alphanohtml');
        // Saved on every keystroke: a number still being typed (or with letters) keeps the last valid one
        if (doliletter_spread_is_valid_phone(GETPOST('phone', 'alphanohtml'))) {
            $signatory->phone = GETPOST('phone', 'alphanohtml');
        }
        $signatory->update($user);
    }
    $action = '';
}

// Declare a mandatory document as not applicable, so it no longer has to be uploaded
if ($action == 'set_cert_not_concerned') {
    $data         = json_decode(file_get_contents('php://input'), true);
    $signatoryId  = (int) ($data['signatory_id'] ?? 0);
    $certCode     = dol_string_nohtmltag(trim($data['cert_code'] ?? ''));
    $notConcerned = !empty($data['not_concerned']);

    $tmpSignatory = new DoliletterSpreadSignature($db);
    $tmpSignatory->fetch($signatoryId);

    // Without a session the ?sign= token is the only proof of identity: answer for yourself only
    if (!doliletter_spread_can_answer_for($tmpSignatory, $attendanceSheet, $isSpreadManager, $signTokenSignatoryId) || dol_strlen($certCode) == 0) {
        echo '<input type="hidden" id="error" value="' . $langs->transnoentities('ErrorNotAllowed') . '">';
        exit;
    }

    $result = doliletter_spread_set_not_concerned_certification($tmpSignatory, $certCode, $notConcerned, $user);
    if ($result < 0) {
        echo '<input type="hidden" id="error" value="' . dol_escape_htmltag(doliletter_spread_public_error('DLS-01', 'ErrorSpreadSubjectCertification', doliletter_spread_get_object_error($tmpSignatory, $langs), __FILE__, __LINE__, $langs)) . '">';
        exit;
    }

    echo '<input type="hidden" id="success" value="' . $langs->transnoentities('RecordSaved') . '">';
    exit;
}

// Record that the visitor has taken note of one risk, its protections and its photos
if ($action == 'acknowledge_risk') {
    $data         = json_decode(file_get_contents('php://input'), true);
    $signatoryId  = (int) ($data['signatory_id'] ?? 0);
    $riskCategory = (int) ($data['risk_category'] ?? 0);

    $tmpSignatory = new DoliletterSpreadSignature($db);
    $tmpSignatory->fetch($signatoryId);

    // Without a session the ?sign= token is the only proof of identity: answer for yourself only
    $isKnownRisk = in_array($riskCategory, array_map('intval', array_column($ppRisks, 'category')), true);

    if (!doliletter_spread_can_answer_for($tmpSignatory, $attendanceSheet, $isSpreadManager, $signTokenSignatoryId) || !$isKnownRisk) {
        echo '<input type="hidden" id="error" value="' . $langs->transnoentities('ErrorNotAllowed') . '">';
        exit;
    }

    if (doliletter_spread_acknowledge_risk($tmpSignatory, $riskCategory, $user) < 0) {
        echo '<input type="hidden" id="error" value="' . dol_escape_htmltag(doliletter_spread_public_error('DLS-02', 'ErrorSpreadSubjectRiskAck', doliletter_spread_get_object_error($tmpSignatory, $langs), __FILE__, __LINE__, $langs)) . '">';
        exit;
    }

    echo '<input type="hidden" id="success" value="' . $langs->transnoentities('RecordSaved') . '">';
    exit;
}

if ($action == 'validate_signature') {
    $signatory_id = GETPOSTINT('signatory_id');
    $signatory->fetch($signatory_id);

    // The person of the ?sign= link signs for themselves; without a link, only the attendee table signs, on
    // the device of a user managing the spread. Never another spread's signatory, or another module's
    if (!doliletter_spread_can_answer_for($signatory, $attendanceSheet, $isSpreadManager, $signTokenSignatoryId)) {
        echo '<input type="hidden" id="error" value="' . dol_escape_htmltag($langs->transnoentities('ErrorNotAllowed')) . '">';
        exit;
    }
    // A signature is final: signing again would replace it, and the proof taken with it
    if (!empty($signatory->signature) || $signatory->status == $signatory::STATUS_SIGNED) {
        echo '<input type="hidden" id="error" value="' . dol_escape_htmltag($langs->transnoentities('SpreadSignatoryAlreadySigned')) . '">';
        exit;
    }

    if ($signatory->id > 0) {
        $data = json_decode(file_get_contents('php://input'), true);

        // Risks read on the page and sent with the signature: a visitor signing from the attendee
        // table has no ?sign= link, nothing could be recorded while they were ticking the blocks
        if ($isDigiriskRiskObject && !empty($ppRisks) && !empty($data['acknowledged_risks']) && is_array($data['acknowledged_risks'])) {
            $knownRiskCategories = array_map('intval', array_column($ppRisks, 'category'));
            foreach ($data['acknowledged_risks'] as $acknowledgedRisk) {
                if (in_array((int) $acknowledgedRisk, $knownRiskCategories, true)) {
                    doliletter_spread_acknowledge_risk($signatory, (int) $acknowledgedRisk, $user);
                }
            }
        }

        // Every risk must have been acknowledged before signing
        if ($isDigiriskRiskObject && !empty($ppRisks)) {
            $pendingRisks = doliletter_spread_get_pending_risks($ppRisks, doliletter_spread_get_acknowledged_risks($signatory));
            if (!empty($pendingRisks)) {
                echo '<input type="hidden" id="error" value="' . dol_escape_htmltag($langs->transnoentities('ErrorRisksNotAcknowledged', implode(', ', array_column($pendingRisks, 'name')))) . '">';
                exit;
            }
        }

        // Mandatory documents must be either uploaded or declared not applicable before signing
        $certificationStates = [];
        if ($isDigiriskRiskObject && !empty($ppCertifications)) {
            $certificationStates   = doliletter_spread_get_certification_states($ppCertifications, $certificationOptions, $ppCertBaseDir, $signatory->id, doliletter_spread_get_not_concerned_certifications($signatory));
            $pendingCertifications = doliletter_spread_get_pending_certifications($certificationStates);
            if (!empty($pendingCertifications)) {
                echo '<input type="hidden" id="error" value="' . dol_escape_htmltag($langs->transnoentities('ErrorMandatoryCertificationsMissing', implode(', ', array_column($pendingCertifications, 'label')))) . '">';
                exit;
            }
        }

        $signature = $data['signature'] ?? '';

        if (!empty($signature)) {
            // Proof printed on the attendance sheet: version of the document read and boxes ticked,
            // taken now because the document of a prevention plan is generated again at each change
            $signatoryData                    = doliletter_spread_get_signatory_data($signatory);
            $signatoryData['signature_proof'] = doliletter_spread_build_signature_proof(
                doliletter_spread_get_featured_documents($db, $objectsMetadata[$objectType]['table_element'], (int) $id),
                $ppRisks,
                doliletter_spread_get_acknowledged_risks($signatory),
                $certificationStates,
                $ppTexts['blocks'] ?? ''
            );
            $signatory->json = json_encode($signatoryData);

            $signatory->signature      = $signature;
            $signatory->status         = $signatory::STATUS_SIGNED;
            $signatory->signature_date = dol_now();
            // Keep signature_url unchanged: the ?sign= link must stay valid so the signatory
            // still lands on their own single-person page (signed state) after signing.
            $signatory->update($user);

            // The PDF attendance sheet follows the signatures: a failure is logged, the signature stays
            doliletter_spread_generate_signin_sheet($attendanceSheet, $user, $langs);

            // The module of the spread object can follow the signatures too: Digirisk prints the people
            // who signed in the document of a prevention plan or a fire permit and generates it again
            $attendanceSheet->context = ['user' => doliletter_spread_get_signatory_name($signatory), 'signatory_id' => $signatory->id];
            $attendanceSheet->call_trigger('SPREAD_SIGN', $user);
        }
    }
    $action = '';
}

if ($action == 'save_public_note') {
    // The note of the attendance sheet is the managers' one: the page only shows its editor to them
    if ($isSpreadManager && $attendanceSheet->id > 0) {
        $data = json_decode(file_get_contents('php://input'), true);
        $note = $data['note_public'] ?? '';

        $attendanceSheet->note_public = $note;
        $attendanceSheet->update($user);
    }
    $action = '';
}


// Photo upload posted by the Saturne media block — same contract as saturne/admin/media.php.
// Note: the media JS posts its own "module_name", which would otherwise clobber this page's
// $moduleName/$moduleNameLowerCase, so it is read into a dedicated variable here.
if (($action == 'uploadPhoto' || $subaction == 'uploadPhoto') && !empty($conf->global->MAIN_UPLOAD_DOC)) {
    require_once DOL_DOCUMENT_ROOT . '/core/lib/files.lib.php';

    $mediaModuleName = dol_strtolower(GETPOST('module_name', 'alpha'));
    $mediaSubDir     = GETPOST('sub_dir', 'alpha');

    // The only photos this page takes are those of a certification asked to a person of the object spread
    // here (Digirisk media block), by that person or a user managing the spread: no other module or folder
    $photoSignatory = ($mediaModuleName === 'digiriskdolibarr' && !empty($ppCertSubDir)) ? doliletter_spread_get_cert_folder_signatory($mediaSubDir, $ppCertSubDir, false) : '';

    if (doliletter_spread_can_write_cert_folder($db, $photoSignatory, $attendanceSheet, $isSpreadManager, $signTokenSignatoryId)) {
        $uploadDir = $ppUploadBase . '/' . $mediaSubDir;

        if (!dol_is_dir($uploadDir)) {
            dol_mkdir($uploadDir);
        }

        // Validate that every uploaded file is a real image via MIME type
        $uploadedFiles = isset($_FILES['userfile']) ? $_FILES['userfile'] : [];
        $invalidFile   = false;
        if (!empty($uploadedFiles['tmp_name'])) {
            $tmpNames = is_array($uploadedFiles['tmp_name']) ? $uploadedFiles['tmp_name'] : [$uploadedFiles['tmp_name']];
            foreach ($tmpNames as $tmpName) {
                if (empty($tmpName)) {
                    continue;
                }
                $finfo    = new finfo(FILEINFO_MIME_TYPE);
                $mimeType = $finfo->file($tmpName);
                if (strpos($mimeType, 'image/') !== 0) {
                    $invalidFile = true;
                    break;
                }
            }
        }

        if (!$invalidFile) {
            $allowOverwrite = GETPOSTINT('overwrite') ? 1 : 0;
            dol_add_file_process($uploadDir, $allowOverwrite, 1, 'userfile', '', null, '', 1);
        }
    }
    $action = '';
}

// Document (a certification received as a PDF...) posted or removed by the files part of the Saturne
// media block of a certification. Tighter than the photos: only the documents folder of a
// certification of the object spread here is writable, and only PDF files are accepted.
if (($action == 'uploadFile' || $action == 'deleteFile') && !empty($ppCertSubDir)) {
    require_once DOL_DOCUMENT_ROOT . '/core/lib/files.lib.php';

    // <signatory id or tmp_ id of a registration in progress>/<certification code>/documents, written by that
    // person or a user managing the spread only
    $docSubDir       = GETPOST('sub_dir', 'alpha');
    $docSubPrefix    = $ppCertSubDir . '/';
    $docSignatory    = doliletter_spread_get_cert_folder_signatory($docSubDir, $ppCertSubDir, true);
    if (doliletter_spread_can_write_cert_folder($db, $docSignatory, $attendanceSheet, $isSpreadManager, $signTokenSignatoryId)) {
        $docDir = $ppCertBaseDir . '/' . substr($docSubDir, strlen($docSubPrefix));

        if ($action == 'uploadFile' && getDolGlobalInt('MAIN_UPLOAD_DOC')) {
            if (!dol_is_dir($docDir)) {
                dol_mkdir($docDir);
            }

            // PDF only, checked on the name and on the real content: this page serves its files back
            // through the Saturne image wrapper, which opens images and PDF but no office document
            $uploadedFiles    = isset($_FILES['userfile']) ? $_FILES['userfile'] : [];
            $uploadedNames    = !empty($uploadedFiles['name']) ? (array) $uploadedFiles['name'] : [];
            $uploadedTmpNames = !empty($uploadedFiles['tmp_name']) ? (array) $uploadedFiles['tmp_name'] : [];
            $invalidDocument  = empty($uploadedTmpNames);
            foreach ($uploadedTmpNames as $uploadedIndex => $uploadedTmpName) {
                if (empty($uploadedTmpName)) {
                    continue;
                }
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                if (dol_strtolower(pathinfo((string) ($uploadedNames[$uploadedIndex] ?? ''), PATHINFO_EXTENSION)) !== 'pdf'
                    || $finfo->file($uploadedTmpName) !== 'application/pdf') {
                    $invalidDocument = true;
                    break;
                }
            }

            if (!$invalidDocument) {
                dol_add_file_process($docDir, 0, 1, 'userfile', '', null, '', 0);
            }
        } elseif ($action == 'deleteFile') {
            $docName = dol_sanitizeFileName(GETPOST('filename', 'alphanohtml'));
            if (dol_strlen($docName) && dol_is_file($docDir . '/' . $docName)) {
                dol_delete_file($docDir . '/' . $docName);
            }
        }
    }
    $action = '';
}

// Signature the quick signature hands to send_email below, the only one it may mail without a manager
$quickSignSignatoryId = 0;
if ($action == 'send_quick_sign_email') {
    if (empty($conf->global->DOLILETTER_SPREAD_QUICK_SIGN)) {
        echo '<input type="hidden" id="error" value="' . $langs->transnoentities('ErrorNotAllowed') . '">';
        exit;
    }
    $data = json_decode(file_get_contents('php://input'), true);

    if (empty($data['email']) || !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        echo '<input type="hidden" id="error" value="' . $langs->transnoentities('ErrorFieldRequired', $langs->transnoentities('Email')) . '">';
        exit;
    }

    $tmpUser = new User($db);
    $tmpUser->fetch(0, '', '', 0, -1, $data['email']);
    if ($tmpUser->id <= 0) {
        echo '<input type="hidden" id="error" value="' . $langs->transnoentities('ErrorUserNotFound') . '">';
        exit;
    }

    // The signature goes on the attendance sheet of the spread, which a first quick signature creates: without
    // it the signature belonged to no spread
    $result = doliletter_spread_ensure_attendance_sheet($attendanceSheet, $objectsMetadata, $objectType, (int) $id, $user);
    if ($result < 0) {
        echo '<input type="hidden" id="error" value="' . dol_escape_htmltag(doliletter_spread_public_error('DLS-03', 'ErrorSpreadSubjectQuickSign', doliletter_spread_get_object_error($attendanceSheet, $langs), __FILE__, __LINE__, $langs)) . '">';
        exit;
    }

    // Asked again, the link of the same signature is sent again: one signature per user, and no mail once signed
    $tmpSignatory   = new SaturneSignature($db, $moduleNameLowerCase, $attendanceSheet->element);
    $userSignatures = $tmpSignatory->fetchAll('', '', 1, 0, ['customsql' => 'fk_object = ' . ((int) $attendanceSheet->id) . " AND object_type = '" . $db->escape($attendanceSheet->element) . "' AND element_type = 'user' AND element_id = " . ((int) $tmpUser->id)]);
    if (is_array($userSignatures) && !empty($userSignatures)) {
        $tmpSignatory = current($userSignatures);
        if (!empty($tmpSignatory->signature)) {
            echo '<input type="hidden" id="error" value="' . dol_escape_htmltag($langs->transnoentities('SpreadEmailAlreadySigned')) . '">';
            exit;
        }
        $quickSignSignatoryId = (int) $tmpSignatory->id;
    } else {
        $tmpSignatory->element_id     = $tmpUser->id;
        $tmpSignatory->firstname      = $tmpUser->firstname;
        $tmpSignatory->lastname       = $tmpUser->lastname;
        $tmpSignatory->element_type   = 'user';
        $tmpSignatory->role           = '';
        $tmpSignatory->object_type    = $attendanceSheet->element;
        $tmpSignatory->fk_object      = $attendanceSheet->id;
        $tmpSignatory->module_name    = $moduleNameLowerCase;
        $tmpSignatory->status         = $tmpSignatory::STATUS_PENDING_SIGNATURE;
        $tmpSignatory->signature_url  = generate_random_id();

        $result = $tmpSignatory->create($user);
        if ($result < 0) {
            echo '<input type="hidden" id="error" value="' . dol_escape_htmltag(doliletter_spread_public_error('DLS-03', 'ErrorSpreadSubjectQuickSign', doliletter_spread_get_object_error($tmpSignatory, $langs), __FILE__, __LINE__, $langs)) . '">';
            exit;
        }
        $quickSignSignatoryId = $result;
    }

    $action = 'send_email';
}

if ($action == 'send_email') {
    // A link goes to the address of its own person only, who has not signed yet (sending it puts the signature
    // back to pending). Asked from the attendee table by a user managing the spread, or by the quick signature
    // above for the signature it found or created for the user who typed their address
    $signatory_id = $quickSignSignatoryId > 0 ? $quickSignSignatoryId : GETPOSTINT('signatory_id');
    $signatory->fetch($signatory_id);
    if (!($isSpreadManager || $quickSignSignatoryId > 0) || !doliletter_spread_signatory_belongs($signatory, $attendanceSheet) || !empty($signatory->signature)) {
        echo '<input type="hidden" id="error" value="' . dol_escape_htmltag($langs->transnoentities('ErrorNotAllowed')) . '">';
        exit;
    }

    if ($signatory->id > 0) {
        require_once DOL_DOCUMENT_ROOT . '/core/class/CMailFile.class.php';

        $objectsMetadata[$objectType]['object']->fetch($id);

        $tmpUser = new User($db);
        $tmpUser->fetch($signatory->element_id);

        $from = $conf->global->MAIN_MAIL_EMAIL_FROM;

        // Make substitution in email content
        $substitutionarray                              = getCommonSubstitutionArray($langs, 0, null, $objectsMetadata[$objectType]['object']);
        $substitutionarray['__OBJECT_ELEMENT__']        = dol_strtolower($langs->transnoentities(ucfirst($objectsMetadata[$objectType]['object']->element)));
        $substitutionarray['__REF__']                   = $objectsMetadata[$objectType]['object']->ref;
        $signatoryLink                                  = dol_buildpath('/doliletter/public/spread/add_spread.php', 3) . '?sign=' . $signatory->signature_url . '&id=' . $objectsMetadata[$objectType]['object']->id . '&object_type=' . $objectType;
        $substitutionarray['__SATURNE_SIGNATORY_URL__'] = '<a href=' . $signatoryLink . ' target="_blank">' . $langs->transnoentities('SignatureEmailURL') . '</a>';
        $parameters                                     = ['mode' => 'formemail'];
        complete_substitutions_array($substitutionarray, $langs, $objectsMetadata[$objectType]['object'], $parameters);

        $result  = $saturneMail->fetch(getDolGlobalInt('DOLILETTER_EMAIL_TEMPLATE_SPREAD'));
        $subject = $result > 0 ? $saturneMail->topic : $langs->transnoentities('EmailSpreadTopic');
        $message = $result > 0 ? $saturneMail->content : $langs->transnoentities('EmailSpreadContent');
        // A signatory registered from the public page has no Dolibarr user: their email is on the signature itself
        $sendto  = !empty($tmpUser->email) ? $tmpUser->email : $signatory->email;

        $subject = make_substitutions($subject, $substitutionarray);
        $message = make_substitutions($message, $substitutionarray);

        // Create form object
        // Send mail (substitutionarray must be done just before this)
        // Chaque issue repond quelque chose : une construction en echec et une messagerie non
        // configuree laissaient la page se recharger sans rien dire, et personne ne savait si le
        // lien de signature etait parti.
        $mailfile = new CMailFile($subject, $sendto, $from, $message, [], [], [], '', '', 0, -1, '', '', '', '', 'mail');
        if ($mailfile->error) {
            echo '<input type="hidden" id="error" value="' . dol_escape_htmltag(doliletter_spread_public_error('DLS-04', 'ErrorSpreadSubjectEmail', $mailfile->error, __FILE__, __LINE__, $langs)) . '">';
            exit;
        }

        if (!dol_strlen(getDolGlobalString('MAIN_MAIL_SMTPS_ID')) && getDolGlobalInt('SATURNE_USE_ALL_EMAIL_MODE') <= 0) {
            echo '<input type="hidden" id="error" value="' . dol_escape_htmltag(doliletter_spread_public_error('DLS-05', 'ErrorSpreadSubjectEmail', $langs->transnoentities('ErrorSpreadMailNotConfigured'), __FILE__, __LINE__, $langs)) . '">';
            exit;
        }

        if ($mailfile->sendfile()) {
            $signatory->last_email_sent_date = dol_now();
            $signatory->update($user, true);
            $signatory->setPending($user, false);
            echo '<input type="hidden" id="success" value="' . $langs->transnoentities('SendEmailAt', dol_escape_htmltag($sendto)) . '">';
            exit;
        }

        echo '<input type="hidden" id="error" value="' . dol_escape_htmltag(doliletter_spread_public_error('DLS-06', 'ErrorSpreadSubjectEmail', $langs->transnoentities('ErrorFailedToSendMail', $from, $sendto) . ($mailfile->error ? ' - ' . $mailfile->error : ''), __FILE__, __LINE__, $langs)) . '">';
        exit;
    }
}

if ($action == 'login') {
    $url  = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http");
    $url .= "://".$_SERVER['HTTP_HOST'] . $_SERVER["PHP_SELF"] . '?' . http_build_query(array_filter($_GET, fn($item) => $item !== 'login'));
    setcookie(
        "doliletter_login_backtopage",
        $url,
        time() + (60 * 5),
        "/",
        "",
    );
    header("Location: " . dol_buildpath('', 3));
}

// PDF attendance sheet downloaded from the list of signatories. Generated again first: it is otherwise
// only refreshed at each signature, a signatory added or removed since would be missing or still on it.
if ($action == 'download_signin_sheet') {
    if (!$permissiontoreadsigninsheet || $attendanceSheet->id <= 0) {
        accessforbidden('', 0, 0, 1);
    }

    $signinSheetFile = doliletter_spread_get_signin_sheet_file($attendanceSheet);
    if (doliletter_spread_generate_signin_sheet($attendanceSheet, $user, $langs) <= 0 && !dol_is_file($conf->doliletter->dir_output . '/' . $signinSheetFile)) {
        accessforbidden($langs->transnoentities('ErrorSpreadSigninSheetNotGenerated'), 0, 0, 1);
    }

    header('Location: ' . DOL_URL_ROOT . '/document.php?modulepart=doliletter&entity=' . $conf->entity . '&file=' . urlencode($signinSheetFile));
    exit;
}

// Shared files of the spread object only, filtered in SQL: the whole instance may share thousands of
// files, and reading the extra fields of each one exhausted the memory of the public page
$linkedFiles        = [];
$spreadTableElement = $objectsMetadata[$objectType]['table_element'] ?? '';
if (dol_strlen($spreadTableElement) > 0 && $id > 0) {
    $ecmFiles->fetchAll('', '', 0, 0, "(t.share:isnot:null) AND (t.src_object_type:=:'" . $spreadTableElement . "') AND (t.src_object_id:=:" . ((int) $id) . ')');
    if (is_array($ecmFiles->lines)) {
        foreach ($ecmFiles->lines as $ecmFilesLine) {
            // A file missing on the disk is left out of both lists below, featured documents and other
            // attached files: all they offer goes through document.php, which would only answer an error.
            // fetchAll() only gives EcmFilesLine, which the core types as CommonObject|stdClass
            if (!($ecmFilesLine instanceof EcmFilesLine) || !doliletter_spread_ecm_file_is_on_disk($ecmFilesLine)) {
                continue;
            }
            $ecmFilesLine->table_element = $ecmFiles->table_element;
            $ecmFilesLine->fetch_optionals();
            $linkedFiles[] = $ecmFilesLine;
        }
    }
}
$linkedFilesFavorite = array_filter($linkedFiles, function ($ecmFilesLine) {
    return $ecmFilesLine->array_options['options_favorite'] == 1;
});
$linkedFiles = array_filter($linkedFiles, function ($ecmFilesLine) {
    return $ecmFilesLine->array_options['options_favorite'] != 1;
});

$link  = new Link($db);
$linkedLinks = [];
$link->fetchAll($linkedLinks, $objectType, $id);
array_walk($linkedLinks, fn ($linkedItem) => $linkedItem->fetch_optionals());
$linkedLinksFavorite = array_filter($linkedLinks, function ($linkedItem) {
    return $linkedItem->array_options['options_favorite'] == 1;
});
$linkedLinks = array_filter($linkedLinks, function ($linkedItem) {
    return $linkedItem->array_options['options_favorite'] != 1;
});
// A YouTube link offered as a link is played in the page too, in a smaller player than a featured one
$linkedVideos = array_filter($linkedLinks, function ($linkedItem) {
    return doliletter_spread_get_youtube_embed_url((string) $linkedItem->url) !== '';
});
$linkedLinks = array_diff_key($linkedLinks, $linkedVideos);


$signSignatory     = null;
$directSignatoryId = 0;
if (!empty($sign) && $signTokenSignatoryId > 0) {
    // Same signature as the one resolved before the actions: a person of this spread only
    $tmpSignatory = new DoliletterSpreadSignature($db);
    $directSignatoryId = $tmpSignatory->fetch($signTokenSignatoryId);
    if ($tmpSignatory->id > 0) {
        $signSignatory = $tmpSignatory; // Single-person view: only this signatory's signature + certification photos
    }
    if (!empty($tmpSignatory->signature)) {
        $directSignatoryId = 0;
    }
}

$signatories = $signatory->fetchSignatory('', $attendanceSheet->id ?? 0, $attendanceSheet->element);
if ($signatories <= 0) {
    $signatories = [];
} elseif (is_array($signatories)) {
    $signatories = current($signatories);
}

// Sort signatories by signature date DESC, then unsigned
uasort($signatories, function($a, $b) {
    $aHasSigned = !empty($a->signature);
    $bHasSigned = !empty($b->signature);
    
    if ($aHasSigned && $bHasSigned) {
        return $b->signature_date <=> $a->signature_date;
    } elseif ($aHasSigned) {
        return -1;
    } elseif ($bHasSigned) {
        return 1;
    } else {
        return $b->id <=> $a->id;
    }
});

// Certification answers of each signatory: uploaded photo or "not concerned" declaration
$ppCertificationStates   = [];
$ppPendingCertifications = [];
if ($isDigiriskRiskObject && !empty($ppCertifications)) {
    $certificationSignatories = $signatories;
    if (!empty($signSignatory)) {
        $certificationSignatories[$signSignatory->id] = $signSignatory;
    }

    foreach ($certificationSignatories as $certificationSignatory) {
        $ppCertificationStates[$certificationSignatory->id] = doliletter_spread_get_certification_states($ppCertifications, $certificationOptions, $ppCertBaseDir, $certificationSignatory->id, doliletter_spread_get_not_concerned_certifications($certificationSignatory));
    }

    if (!empty($signSignatory)) {
        $ppPendingCertifications = doliletter_spread_get_pending_certifications($ppCertificationStates[$signSignatory->id]);
    }
}

// The answers and documents of each person of the list are for whoever may read the object in Dolibarr
// only: the links go through document.php, which checks that same right again
$permissiontoreadsignatorydetails = $isLogged && $isDigiriskRiskObject && $user->hasRight('digiriskdolibarr', $ppElement, 'read');

// PDF attendance sheet offered in the list of signatories, to whoever document.php will serve it to
$signinSheetDownloadUrl = ($permissiontoreadsigninsheet && $attendanceSheet->id > 0) ? dol_buildpath('/doliletter/public/spread/add_spread.php', 1) . '?id=' . $id . '&object_type=' . urlencode($objectType) . '&action=download_signin_sheet' : '';

// Risks the identified visitor has already taken note of, so a reload does not undo their reading
$ppAcknowledgedRisks = (!empty($signSignatory)) ? doliletter_spread_get_acknowledged_risks($signSignatory) : [];
$ppPendingRisks      = ($isDigiriskRiskObject && !empty($signSignatory)) ? doliletter_spread_get_pending_risks($ppRisks, $ppAcknowledgedRisks) : [];

// Signature workflow shown at the top of the page: who signs, reading of the object, then validation and
// signature. Only for someone who can go through it: the person of a ?sign= link, a user allowed to add
// signatories, an anonymous visitor allowed to register or to ask for their link.
$spreadSteps     = [];
$spreadStepsMode = '';
if (!empty($signSignatory)) {
    $spreadStepsMode = 'sign';
} elseif (empty($sign) && $permissiontoadd) {
    $spreadStepsMode = 'manager';
} elseif (empty($sign) && !$isLogged && ($publicRegisterEnabled || getDolGlobalInt('DOLILETTER_SPREAD_QUICK_SIGN'))) {
    $spreadStepsMode = 'register';
}

if (!empty($spreadStepsMode)) {
    // Person the steps are about. For a user adding signatories, the first one left to sign: the
    // bottom sign button opens that one (same order as the list, oldest first)
    $stepSignatory = $signSignatory;
    if ($spreadStepsMode == 'manager') {
        foreach ($signatories as $signatoryItem) {
            if (empty($signatoryItem->signature) && (empty($stepSignatory) || $signatoryItem->id < $stepSignatory->id)) {
                $stepSignatory = $signatoryItem;
            }
        }
    }

    $stepSigned                = ($spreadStepsMode == 'sign' && !empty($signSignatory->signature));
    $stepName                  = !empty($stepSignatory) ? (doliletter_spread_get_signatory_name($stepSignatory) ?: ($stepSignatory->email ?: (string) $stepSignatory->phone)) : '';
    $stepPendingCertifications = !empty($stepSignatory) ? doliletter_spread_get_pending_certifications($ppCertificationStates[$stepSignatory->id] ?? []) : [];
    // Risks acknowledged so far: only recorded for the person of a link, the other modes start from none
    $stepRisksRead             = ($spreadStepsMode == 'sign') ? count($ppRisks) - count($ppPendingRisks) : 0;

    // A signature is final, even if the object received a risk or asked for a document since
    $stepStates = $stepSigned ? ['who' => 'done', 'read' => 'done', 'sign' => 'done'] : doliletter_spread_get_step_states([
        'who'  => !empty($stepSignatory) && doliletter_spread_signatory_has_identity($stepSignatory) && empty($stepPendingCertifications),
        'read' => empty($ppRisks) || ($spreadStepsMode == 'sign' && empty($ppPendingRisks)),
        'sign' => false,
    ]);

    if ($spreadStepsMode == 'register') {
        $stepWhoStatus = $langs->transnoentities($publicRegisterEnabled ? 'SpreadStepWhoRegister' : 'SpreadStepWhoQuickSign');
    } elseif (empty($stepSignatory)) {
        $stepWhoStatus = $langs->transnoentities('SpreadStepWhoAdd');
    } elseif (!empty($stepPendingCertifications) && !$stepSigned) {
        $stepWhoStatus = $langs->transnoentities('SpreadStepDocumentsToProvide', (string) count($stepPendingCertifications));
    } elseif (!doliletter_spread_signatory_has_identity($stepSignatory)) {
        $stepWhoStatus = $langs->transnoentities('SpreadStepWhoIncomplete');
    } else {
        $stepWhoStatus = $stepName;
    }

    // Before registering, what is ticked is not recorded: the count would come back to zero on the
    // personal page, the number of blocks to read is all there is to announce
    $stepReadStatus = '';
    if (!empty($ppRisks)) {
        $stepReadStatus = ($spreadStepsMode == 'register') ? $langs->transnoentities($ppTexts['stepBlocksToRead'], (string) count($ppRisks)) : $langs->transnoentities($ppTexts['stepBlocksRead'], (string) $stepRisksRead, (string) count($ppRisks));
    }

    if ($stepSigned) {
        $stepSignStatus = $langs->transnoentities('SpreadStepSignedOn', dol_print_date($signSignatory->signature_date, 'dayhour', 'tzuserrel'));
    } else {
        $stepSignStatus = ($stepStates['sign'] == 'current') ? $langs->transnoentities('SpreadStepToSign') : '';
    }

    $spreadSteps = [
        'mode'   => $spreadStepsMode,
        'signed' => $stepSigned,
        'name'   => $stepName,
        'steps'  => [
            'who'  => ['label' => $langs->transnoentities('SpreadStepWho'), 'status' => $stepWhoStatus, 'state' => $stepStates['who']],
            'read' => ['label' => $langs->transnoentities($ppTexts['stepRead'] ?? 'SpreadStepReadDocument'), 'status' => $stepReadStatus, 'state' => $stepStates['read']],
            'sign' => ['label' => $langs->transnoentities('SpreadStepSign'), 'status' => $stepSignStatus, 'state' => $stepStates['sign']],
        ],
        // Texts the page script needs to follow the progress without reloading
        'texts'  => [
            'whoAdd'        => $langs->transnoentities('SpreadStepWhoAdd'),
            'whoIncomplete' => $langs->transnoentities('SpreadStepWhoIncomplete'),
            'documents'     => $langs->transnoentities('SpreadStepDocumentsToProvide', '%s'),
            'read'          => !empty($ppTexts['stepBlocksRead']) ? $langs->transnoentities($ppTexts['stepBlocksRead'], '%s', '%s') : '',
            'toSign'        => $langs->transnoentities('SpreadStepToSign'),
        ],
    ];
}

/*
 * View
 */

$title  = $langs->trans('Signature');
$moreJS = ['/saturne/js/includes/signature-pad.min.js'];

$conf->dol_hide_topmenu  = 1;
$conf->dol_hide_leftmenu = 1;

saturne_header(0, '', $title, '', '', 0, 0, $moreJS, [], '', 'page-public-card'); ?>

<script>
    // The dates of the page follow the timezone of the visitor's browser: posted once, see the top of the page
    $(document).ready(function() {
        window.saturne.utils.timezoneDefined = <?php echo isset($_SESSION['dol_tz_string']) ? 'true' : 'false'; ?>;
        window.saturne.utils.ensureTimezoneInSession();
    });
</script>

<?php
require_once __DIR__ . '/../../core/tpl/spread/public_spread_view.tpl.php';

// Photo editor modal required by the Saturne media blocks (mediaBlock.js -> saturne.photoEditor.openFile)
if ($isDigiriskRiskObject) {
    include dol_buildpath('/saturne/core/tpl/medias/photo_editor_modal.tpl.php');
}

llxFooter('', 'public');
$db->close();
