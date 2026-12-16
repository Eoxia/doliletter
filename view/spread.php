<?php
/* Copyright (C) 2022-2025 EVARISK <technique@evarisk.com>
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
 * \file    view/control/control_list.php
 * \ingroup digiquali
 * \brief   List page for control
 */

// Load DigiQuali environment
if (file_exists('../doliletter.main.inc.php')) {
    require_once __DIR__ . '/../doliletter.main.inc.php';
} elseif (file_exists('../../doliletter.main.inc.php')) {
    require_once __DIR__ . '/../../doliletter.main.inc.php';
} else {
    die('Include of doliletter main fails');
}

// Load Dolibarr libraries
if (isModEnabled('categorie')) {
    require_once DOL_DOCUMENT_ROOT . '/categories/class/categorie.class.php';
}

// Global variables definitions
global $conf, $db, $hookmanager, $langs, $user;

// Load translation files required by the page
saturne_load_langs(['doliletter@doliletter']);

// Get parameters
$action     = GETPOSTISSET('action') ? GETPOST('action', 'aZ09') : 'view'; // The action 'add', 'create', 'edit', 'update', 'view', ...
$massaction = GETPOST('massaction', 'alpha');                                        // The bulk action (combo box choice into lists)
$fromType   = GETPOST('fromtype', 'alpha');                                          // Element type
$fromId     = GETPOSTINT('fromid');                                                        // Element id

// Get list parameters
$toselect                                   = [];
[$confirm, $contextpage, $optioncss, $mode] = ['', '', '', ''];
$listParameters                             = saturne_load_list_parameters(basename(dirname(__FILE__)));
foreach ($listParameters as $listParameterKey => $listParameter) {
    $$listParameterKey = $listParameter;
}

// Get pagination parameters
[$limit, $page, $offset] = [0, 0, 0];
[$sortfield, $sortorder] = ['', ''];
$paginationParameters    = saturne_load_pagination_parameters();
foreach ($paginationParameters as $paginationParameterKey => $paginationParameter) {
    $$paginationParameterKey = $paginationParameter;
}

// Initialize technical objects
dol_include_once('/doliletter/class/doliletterdocuments/signinsheetdocument.class.php');
dol_include_once('/doliletter/class/doliletterattendancesheet.class.php');
dol_include_once('/saturne/class/saturnesignature.class.php');
dol_include_once('/doliletter/lib/doliletter_spread.lib.php');

$document    = new SigninSheetDocument($db);
$object      = new DoliletterAttendanceSheet($db, 'doliletter');
$extrafields = new ExtraFields($db);
$signatory   = new SaturneSignature($db);
$tmpUser     = new User($db);
if (isModEnabled('categorie')) {
    $categorie = new Categorie($db);
}

$upload_dir = $conf->doliletter->multidir_output[isset($conf->entity) ? $conf->entity : 1];

// Initialize view objects
$form = new Form($db);

$hookmanager->initHooks([$contextpage]); // Note that conf->hooks_modules contains array

$object->fetch(0, '', " AND object_type = '" . $db->escape($fromType) . "' AND fk_object = " . ((int) $fromId));

// Extra fields
require_once DOL_DOCUMENT_ROOT . '/core/tpl/extrafields_list_array_fields.tpl.php';

$arrayfields    = dol_sort_array($arrayfields, 'position');

$objectsMetadata  = doliletter_spread_get_objects_metadata();

// Diffused object, whose spread is shown
$spreadObject = null;
if (!empty($fromType) && isset($objectsMetadata[$fromType]['object']) && $objectsMetadata[$fromType]['object']->fetch($fromId) > 0) {
    $spreadObject = $objectsMetadata[$fromType]['object'];
}

// Permissions : the rights of the documents tab (view/spread_documents.php)
$permissiontoread   = $user->hasRight('doliletter', 'read') || $user->hasRight('doliletter', 'lire');
$permissiontoadd    = $user->hasRight('doliletter', 'spread', 'write');
$permissiontodelete = $user->hasRight('doliletter', 'spread', 'write');

// Security check
saturne_check_access($permissiontoread && is_object($spreadObject));

/*
 * Actions
 */

$parameters = ['arrayfields' => &$arrayfields];
$resHook    = $hookmanager->executeHooks('doActions', $parameters, $object, $action); // Note that $action and $object may have been modified by some hooks
if ($resHook < 0) {
    setEventMessages($hookmanager->error, $hookmanager->errors, 'errors');
}

if (empty($resHook)) {

    require_once dol_buildpath('/saturne/core/tpl/documents/documents_action.tpl.php');

}

/*
 * View
 */

if ($mode == 'pwa') {
    $conf->dol_hide_topmenu  = 1;
    $conf->dol_hide_leftmenu = 1;
}

$title = $langs->trans('Signatories');
saturne_header(0,'', $title, $helpUrl ?? '', '', 0, 0, [], [], '', 'mod-' . $object->module . '-' . $object->element . ' page-list bodyforlist');

$spreadTab = 'spread';
require __DIR__ . '/../core/tpl/spread/spread_banner.tpl.php';

$moreUrlParameters = '&fromtype=' . $fromType . '&fromid=' . $fromId . '&mode=' . $mode;

print '<div class="fichecenter">';

$backtocard = dol_buildpath('/' . $moduleNameLowerCase . '/view/' . $object->element . '/' . $object->element . '_card.php', 1) . '?id=' . $object->id;

$parameters = ['backtocard' => $backtocard];
$reshook    = $hookmanager->executeHooks('saturneAttendantsBackToCard', $parameters, $object); // Note that $action and $object may have been modified by some hooks
if ($reshook > 0) {
    $backtocard = $hookmanager->resPrint;
}

print '</div>';

print '<div class="spread-table-container">';

$modulePart = 'doliletter:SigninSheet';
$objref     = dol_sanitizeFileName($object->ref);
$dirFiles   = 'signinsheet' . '/' . $objref;
$fileDir    = $upload_dir . '/' . $dirFiles;

$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'
    || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
$host = $_SERVER['HTTP_HOST'];
$requestUri = $_SERVER['REQUEST_URI'];
$urlSource = $protocol . $host . $requestUri;

$signatories = $signatory->fetchSignatory('', $object->id ?? 0, $object->element);
if ($signatories <= 0) {
    $signatories = [];
} elseif (is_array($signatories)) {
    $signatories = current($signatories);
}

print '<div class="fichecenter">';

print '<div class="div-table-responsive-no-min">';
print '<table class="centpercent noborder">';

print '<tr class="liste_titre">';
print '<td class="minwidth300 widthcentpercentminusx"><span class="fas fa-user infobox-adherent"></span> ' . $langs->trans('User') . '</td>';
print '<td class="">' . $langs->trans('SpreadSignatoryAddedOn') . '</td>';
print '<td class="center">' . $langs->trans('Status') . '</td>';
print '<td class="center">' . $langs->trans('Attendance') . '</td>';
print '<td class="center">' . $langs->trans('SpreadIndividualLink') . '</td>';
print '</tr>';

// Presence of a signatory: the same three states as the PDF and ODT attendance sheets, a late person is not reported absent
$presences = [
    SaturneSignature::ATTENDANCE_PRESENT => ['icon' => 'fa-check', 'css' => 'present', 'label' => 'Present'],
    SaturneSignature::ATTENDANCE_DELAY   => ['icon' => 'fa-clock', 'css' => 'delay', 'label' => 'Delay'],
    SaturneSignature::ATTENDANCE_ABSENT  => ['icon' => 'fa-times', 'css' => 'absent', 'label' => 'Absent'],
];

foreach ($signatories as $signatory) {
    $isExternalSignatory = ($signatory->element_type == DOLILETTER_SPREAD_EXTERNAL_ELEMENT_TYPE);
    // Rows with neither a user nor a public registration are placeholders waiting for a user to be picked
    if (empty($signatory->element_id) && !$isExternalSignatory) {
        continue;
    }
    print '<tr class="oddeven">';
    print '<td>';
    if ($isExternalSignatory) {
        print '<span class="fas fa-user-tag paddingright" title="' . dol_escape_htmltag($langs->trans('SpreadExternalSignatory')) . '"></span>';
        print dol_escape_htmltag(doliletter_spread_get_signatory_name($signatory));
        $externalContact = trim($signatory->email . (dol_strlen($signatory->phone) ? ' - ' . $signatory->phone : ''));
        if (dol_strlen($externalContact)) {
            print '<br><span class="opacitymedium small">' . dol_escape_htmltag($externalContact) . '</span>';
        }
    } elseif (!empty($signatory->element_id)) {
        $tmpUser->fetch($signatory->element_id);
        print $tmpUser->getNomUrl(1);
    } else {
        print '-';
    }
    print '</td>';

    print '<td>' . dol_print_date($signatory->date_creation, 'dayhour', 'tzuserrel') . '</td>';

    if ($signatory->status == SaturneSignature::STATUS_SIGNED) {
        print '<td class="center"><span class="badge badge-status4 badge-status" title="' . dol_escape_htmltag($langs->trans('SpreadStatusSigned')) . '">' . $langs->trans('SpreadStatusSigned') . '</span></td>';
    } else {
        print '<td class="center"><span class="badge badge-status1 badge-status" title="' . dol_escape_htmltag($langs->trans('SpreadSignatoryPending')) . '">' . $langs->trans('SpreadStatusPending') . '</span></td>';
    }

    $presence = $presences[(int) $signatory->attendance] ?? $presences[SaturneSignature::ATTENDANCE_ABSENT];
    print '<td class="center">';
    print '<span class="fas ' . $presence['icon'] . ' doliletter-presence doliletter-presence--' . $presence['css'] . '" title="' . dol_escape_htmltag($langs->trans($presence['label'])) . '"></span>';
    print '</td>';

    // Direct link to this signatory's own public page (signature + certification photos)
    print '<td class="center nowraponall">';
    if (dol_strlen($signatory->signature_url)) {
        $individualUrl = dol_buildpath('/doliletter/public/spread/add_spread.php', 1) . '?id=' . $fromId . '&object_type=' . $fromType . '&sign=' . urlencode($signatory->signature_url);
        $isSigned = ($signatory->status == SaturneSignature::STATUS_SIGNED);
        print '<a href="' . $individualUrl . '" target="_blank" title="' . dol_escape_htmltag($individualUrl) . '">';
        print '<div class="wpeo-button button-blue doliletter-signature-link"><i class="fas' . ($isSigned ? ' fa-eye' : ' fa-signature') . '"></i></div>';
        print '</a>';
    } else {
        print '-';
    }
    print '</td>';
    print '</tr>';
}

print '</table>';
print '</div>';

print '<div class="fichehalfleft">';
print saturne_show_documents($modulePart, $dirFiles, $fileDir, $urlSource, $permissiontoadd, $permissiontodelete, '', 1, 0, 0, 0, 0, '', '', $langs->defaultlang, 0, $object, 0, 'remove_file', !empty($signatories), $langs->trans('ThereIsNoSignatoryError'));
print '</div>';

print '<div class="fichehalfright">';
// List of actions on element
require_once DOL_DOCUMENT_ROOT . '/core/class/html.formactions.class.php';
$formActions = new FormActions($db);
// No "see all" link here: saturne_agenda.php expects {module}/class/{object_type}.class.php and
// a matching lib, which do not exist for the attendance sheet (class is doliletterattendancesheet).
$moreHtmlCenter = '';
$formActions->showactions($object, $object->element . '@' . $object->module, 0, 1, '', 10, '', $moreHtmlCenter);
print '</div>';

print '</div>';

print '</div>';

// End of page
llxFooter();
$db->close();