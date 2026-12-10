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
 * \file    view/spread/spread_list.php
 * \ingroup doliletter
 * \brief   List page for control
 */

// Load DoliLetter environment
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

// load DoliLetter libraries
dol_include_once('/doliletter/class/doliletterattendancesheet.class.php');

// Global variables definitions
global $conf, $db, $hookmanager, $langs, $user;

// Load translation files required by the page
saturne_load_langs();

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
$object      = new DoliletterAttendanceSheet($db, 'doliletter');
$extrafields = new ExtraFields($db);
if (isModEnabled('categorie')) {
    $categorie = new Categorie($db);
}

// Initialize view objects
$form = new Form($db);

$hookmanager->initHooks([$contextpage]); // Note that conf->hooks_modules contains array

// Fetch optionals attributes and labels
$extrafields->fetch_name_optionals_label($object->table_element);
$search_array_options = $extrafields->getOptionalsFromPost($object->table_element, '', 'search_');

if (isModEnabled('categorie')) {
    $searchCategories = GETPOST('search_category_' . $object->element . '_list', 'array');
}

// Default sort order (if not yet defined by previous GETPOST)
if (!$sortfield) {
    reset($object->fields);   // Reset is required to avoid key() to return null
    $sortfield = 't.date_creation'; // Set here default search field. By default, date_creation
}
if (!$sortorder) {
    $sortorder = 'DESC';
}

// Definition of custom fields for columns
$nbLinkableElements = 0;
$objectPosition     = 21;
$excludeFields      = [];
$objectsMetadata    = saturne_get_objects_metadata();
foreach($objectsMetadata as $objectMetadata) {
    if (empty($objectMetadata['conf'])) {
        continue;
    }

    if (empty($fromType) || $fromType == $objectMetadata['link_name']) {
        $object->fields[$objectMetadata['post_name']] = [
            'type'        => 'integer:' . $objectMetadata['class_name'] . ':' . $objectMetadata['class_path'],
            'label'       => $langs->trans($objectMetadata['langs']),
            'enabled'     => 1,
            'position'    => $objectPosition,
            'visible'     => 2,
            'csslist'     => 'minwidth150 maxwidth200',
            'disablesort' => 1
        ];

        $objectPosition++;
        $nbLinkableElements++;
        $excludeFields[] = $objectMetadata['post_name'];
    }
}

$signatoriesInDictionary                = saturne_fetch_dictionary('c_' . $object->element . '_attendants_role');
$conf->cache['signatoriesInDictionary'] = $signatoriesInDictionary;
if (is_array($signatoriesInDictionary) && !empty($signatoriesInDictionary)) {
    $customFieldsPosition = 111;
    foreach ($signatoriesInDictionary as $signatoryInDictionary) {
        $object->fields[$signatoryInDictionary->ref] = ['label' => $signatoryInDictionary->ref, 'enabled' => 1, 'position' => $customFieldsPosition++, 'visible' => 2, 'css' => 'minwidth300 maxwidth500 widthcentpercentminusxx right'];
        $excludeFields[]                             = $signatoryInDictionary->ref;
    }
}

$object->fields['number_of_users'] = ['label' => 'NumberOfPersons',      'enabled' => 1, 'position' => 66,  'visible' => 2, 'csslist' => 'center'];
$object->fields['label']           = ['label' => 'Label',                'enabled' => 1, 'position' => 11,  'visible' => 2, 'csslist' => 'minwidth300 maxwidth500'];
$object->fields['public_url']      = ['label' => 'PublicUrl',            'enabled' => 1, 'position' => 121, 'visible' => 2, 'csslist' => 'minwidth300 maxwidth500'];

$excludeFields = array_merge($excludeFields, ['number_of_users', 'label', 'public_url']);

// Initialize array of search criterias
$searchAll = trim(GETPOST('search_all'));
$search    = [];
// Status filter: a multiselect, so that the default set (every status but archived) is posted back as
// such. A single select showed only the last value of [0, 1, 2], "Expired", and every submit of the list
// (search, sort, mass action confirmation) then filtered on it and dropped the checked lines
$object->fields['status']['searchmulti'] = 1;
$search['status'] = saturne_get_status_search_filter([0, 1, 2]);
foreach ($object->fields as $key => $val) {
    if ($key != 'status' && GETPOST('search_' . $key, 'alpha') !== '') {
        $search[$key] = GETPOST('search_' . $key, 'alpha');
    }
    if (isset($val['type']) && in_array($val['type'], ['date', 'datetime', 'timestamp'])) {
        $search[$key . '_dtstart'] = dol_mktime(0, 0, 0, GETPOSTINT('search_' . $key . '_dtstartmonth'), GETPOSTINT('search_' . $key . '_dtstartday'), GETPOSTINT('search_' . $key . '_dtstartyear'));
        $search[$key . '_dtend']   = dol_mktime(23, 59, 59, GETPOSTINT('search_' . $key . '_dtendmonth'), GETPOSTINT('search_' . $key . '_dtendday'), GETPOSTINT('search_' . $key . '_dtendyear'));
    }
}

if (!empty($fromType)) {
    $search[$objectsMetadata[$fromType]['post_name']] = $fromId;
    switch ($fromType) {
        case 'fk_sheet':
            $search['fk_sheet'] = $fromId;
            break;
        case 'user':
            $search['fk_user_controller'] = $fromId;
            break;
    }
}

// List of fields to search into when doing a "search in all"
$fieldsToSearchAll = [];
foreach ($object->fields as $key => $val) {
    if (!empty($val['searchall'])) {
        $fieldsToSearchAll['t.' . $key] = $val['label'];
    }
}

// Definition of array of fields for columns
foreach ($object->fields as $key => $val) {
    if (!empty($val['visible'])) {
        $visible = (int) dol_eval($val['visible']);
        $arrayfields['t.' . $key] = [
            'label'    => $val['label'],
            'checked'  => (($visible < 0 || (!isset($val['showinpwa']) && $mode == 'pwa')) ? 0 : 1),
            'enabled'  => ($visible != 3 && dol_eval($val['enabled'])),
            'position' => $val['position'],
            'help'     => $val['help'] ?? '',
        ];
    }
}

// Extra fields
require_once DOL_DOCUMENT_ROOT . '/core/tpl/extrafields_list_array_fields.tpl.php';

$object->fields = dol_sort_array($object->fields, 'position');
$arrayfields    = dol_sort_array($arrayfields, 'position');

// Permissions: the attendance sheet has no read/write/delete rights of its own, so the list
// follows the module read right and the right to manage the users of a spread. The mass
// actions (archive, delete) are offered and run only with the latter.
$permissiontoread   = $user->hasRight('doliletter', 'lire');
$permissiontoadd    = $user->hasRight('doliletter', 'spread', 'write');
$permissiontodelete = $user->hasRight('doliletter', 'spread', 'write');


// Security check
saturne_check_access($permissiontoread, $object);

/*
 * Actions
 */

$parameters = ['arrayfields' => &$arrayfields];
$resHook    = $hookmanager->executeHooks('doActions', $parameters, $object, $action); // Note that $action and $object may have been modified by some hooks
if ($resHook < 0) {
    setEventMessages($hookmanager->error, $hookmanager->errors, 'errors');
}

if (empty($resHook)) {
    // Selection of new fields
    require_once DOL_DOCUMENT_ROOT . '/core/actions_changeselectedfields.inc.php';

    // Purge search criteria
    if (GETPOST('button_removefilter_x', 'alpha') || GETPOST('button_removefilter.x', 'alpha') || GETPOST('button_removefilter', 'alpha')) { // All tests are required to be compatible with all browsers
        foreach ($object->fields as $key => $val) {
            $search[$key] = '';
            if (isset($val['type']) && in_array($val['type'], ['date', 'datetime', 'timestamp'])) {
                $search[$key.'_dtstart'] = '';
                $search[$key.'_dtend']   = '';
            }
        }
        $searchAll            = '';
        $toselect             = [];
        $search_array_options = [];
        $searchCategories     = [];
    }
    if (GETPOST('button_removefilter_x', 'alpha') || GETPOST('button_removefilter.x', 'alpha') || GETPOST('button_removefilter', 'alpha')
        || GETPOST('button_search_x', 'alpha') || GETPOST('button_search.x', 'alpha') || GETPOST('button_search', 'alpha')) {
        $massaction = ''; // Protection to avoid mass action if we force a new search during a mass action confirmation
    }

    if (!GETPOST('confirmmassaction', 'alpha') && $massaction != 'presend' && $massaction != 'confirm_presend') {
        $massaction = '';
    }

    // Mass actions
    $objectclass = 'DoliletterAttendanceSheet';
    $objectlabel = 'DoliletterAttendanceSheet';
    $uploaddir   = $conf->doliletter->dir_output;

    require_once DOL_DOCUMENT_ROOT . '/core/actions_massactions.inc.php';

    // Mass actions archive
    require_once dol_buildpath('/saturne/core/tpl/actions/list_massactions.tpl.php');
}

/*
 * View
 */

if ($mode == 'pwa') {
    $conf->dol_hide_topmenu  = 1;
    $conf->dol_hide_leftmenu = 1;
}

$title = $langs->trans(ucfirst($object->element) . 'List');
saturne_header(0,'', $title, $helpUrl ?? '', '', 0, 0, [], [], '', 'mod-' . $object->module . '-' . $object->element . ' page-list bodyforlist');

if (!empty($fromType)) {
    $objectsMetadata[$fromType]['object']->fetch($fromId);
    saturne_get_fiche_head($objectsMetadata[$fromType]['object'], $object->element, $langs->trans(ucfirst($object->element)));
    $linkBack = '<a href="' . dol_buildpath($fromType . '/list.php?restore_lastsearch_values=1', 1) . '">' . $langs->trans('BackToList') . '</a>';
    saturne_banner_tab($objectsMetadata[$fromType]['object'], 'fromtype=' . $fromType . '&fromid', $linkBack, 1, 'rowid', ($fromType == 'productlot' ? 'batch' : 'ref'));

    $moreUrlParameters = '&fromtype=' . $fromType . '&fromid=' . $fromId . '&mode=' . $mode;
}

// A spread is created from the "Spread" tab of the object it spreads, there is no card to create one from the list
$createUrl = false;


require_once dol_buildpath('/saturne/core/tpl/list/objectfields_list_build_sql_select.tpl.php');
require_once dol_buildpath('/saturne/core/tpl/list/objectfields_list_header.tpl.php');
require_once dol_buildpath('/saturne/core/tpl/list/objectfields_list_search_input.tpl.php');
require_once dol_buildpath('/saturne/core/tpl/list/objectfields_list_search_title.tpl.php');
require_once dol_buildpath('/saturne/core/tpl/list/objectfields_list_loop_object.tpl.php');
require_once dol_buildpath('/saturne/core/tpl/list/objectfields_list_footer.tpl.php');


// End of page
llxFooter();
$db->close();
