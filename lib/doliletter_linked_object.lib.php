<?php
/* Copyright (C) 2026 EVARISK <technique@evarisk.com>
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
 * \file    lib/doliletter_linked_object.lib.php
 * \ingroup doliletter
 * \brief   Library files with functions for the objects DoliLetter may spread
 */

dol_include_once('/saturne/lib/object.lib.php');
dol_include_once('/saturne/lib/linked_object.lib.php');

// Configuration constant prefix driving the spread of every object.
if (!defined('DOLILETTER_SPREAD_LINK_CONST_PREFIX')) {
    define('DOLILETTER_SPREAD_LINK_CONST_PREFIX', 'DOLILETTER_SPREAD_LINK_');
}

// DoliLetter objects are never spread: the attendance sheet is the spread itself.
if (!defined('DOLILETTER_SPREAD_LINK_EXCLUDED_PREFIX')) {
    define('DOLILETTER_SPREAD_LINK_EXCLUDED_PREFIX', 'doliletter_');
}

// A spread carries no extrafield, so the usage counter of the shared admin template is the
// number of attendance sheets instead.
if (!defined('DOLILETTER_SPREAD_LINK_USAGE_KEY')) {
    define('DOLILETTER_SPREAD_LINK_USAGE_KEY', 'spread');
}

/**
 * Get the objects a spread may be attached to
 *
 * @return array<string, array<string, mixed>> Subset of saturne_get_objects_metadata()
 */
function doliletter_get_spreadable_objects(): array
{
    global $conf;

    if (!function_exists('saturne_get_objects_metadata') || !function_exists('saturne_filter_linkable_objects')) {
        return [];
    }

    if (empty($conf->cache['doliletterObjectsMetadata'])) {
        $conf->cache['doliletterObjectsMetadata'] = saturne_get_objects_metadata();
    }

    $linkableObjects = saturne_filter_linkable_objects(
        $conf->cache['doliletterObjectsMetadata'],
        [DOLILETTER_SPREAD_LINK_EXCLUDED_PREFIX]
    );

    return array_filter($linkableObjects, 'doliletter_object_has_card');
}

/**
 * Tell whether an object has a card whose tabs can carry the spread tabs
 *
 * The spread pages draw the head of their object with saturne_get_fiche_head(), which calls the
 * {element}_prepare_head() or {element}PrepareHead() function of the object lib. An object of a
 * module with neither, such as a Digirisk risk assessment only shown inside its risk, has no card:
 * its spread tabs would show nowhere. Dolibarr core objects all have a card, under head functions
 * whose names do not always follow that rule (facture_prepare_head() for the invoice), so they are
 * kept, except the ones declared without any lib, such as the stock movement.
 *
 * @param  array<string, mixed> $objectMetadata Entry of saturne_get_objects_metadata()
 * @return bool                                 True if the object has a card with tabs
 */
function doliletter_object_has_card(array $objectMetadata): bool
{
    $libPath = (string) ($objectMetadata['lib_path'] ?? '');
    if ($libPath === '') {
        return false;
    }

    if (strpos($libPath, 'core/lib/') === 0) {
        return true;
    }

    $libFile = dol_buildpath('/' . $libPath);
    if (!file_exists($libFile)) {
        return false;
    }
    require_once $libFile;

    // A tab type may name the module of its object after an @, ex. bom@mrp
    $element = explode('@', (string) ($objectMetadata['tab_type'] ?? ''))[0];

    return function_exists($element . '_prepare_head') || function_exists($element . 'PrepareHead');
}

/**
 * Get the object types whose spread is enabled
 *
 * @return string[] List of enabled object types
 */
function doliletter_get_enabled_spread_object_types(): array
{
    if (!function_exists('saturne_get_enabled_linked_object_types')) {
        return [];
    }

    return saturne_get_enabled_linked_object_types(doliletter_get_spreadable_objects(), DOLILETTER_SPREAD_LINK_CONST_PREFIX);
}

/**
 * Measure how much each spreadable object is used
 *
 * Both counters hold the same number of attendance sheets : the shared admin template reads the
 * first one for the usage column and the second one to size the confirmation shown before a
 * spread is switched off.
 *
 * @return array<string, array{links: int, extrafields: array<string, int>}> objectType => usage counters
 */
function doliletter_get_spread_usage(): array
{
    global $db;

    $usage            = [];
    $objectTypeByLink = [];

    foreach (doliletter_get_spreadable_objects() as $objectType => $objectMetadata) {
        $usage[$objectType] = ['links' => 0, 'extrafields' => [DOLILETTER_SPREAD_LINK_USAGE_KEY => 0]];

        // An attendance sheet stores the link name of its object, the metadata key is only used
        // by the objects contributed through the Saturne metadata hook.
        $objectTypeByLink[$objectMetadata['link_name']] = $objectType;
        $objectTypeByLink[$objectType]                  = $objectType;
    }

    $sql  = 'SELECT object_type, COUNT(*) as nb FROM ' . MAIN_DB_PREFIX . 'doliletter_attendance_sheet';
    $sql .= ' WHERE entity IN (' . getEntity('doliletter_attendance_sheet') . ')';
    $sql .= ' AND status >= 0'; // A deleted spread no longer counts
    $sql .= ' GROUP BY object_type';

    $resql = $db->query($sql);
    if ($resql) {
        while ($obj = $db->fetch_object($resql)) {
            if (!isset($objectTypeByLink[$obj->object_type])) {
                continue;
            }

            $objectType = $objectTypeByLink[$obj->object_type];

            $usage[$objectType]['links']                                        += (int) $obj->nb;
            $usage[$objectType]['extrafields'][DOLILETTER_SPREAD_LINK_USAGE_KEY] += (int) $obj->nb;
        }
        $db->free($resql);
    }

    return $usage;
}

/**
 * Align the tabs and hooks on the enabled spreads
 *
 * Idempotent : replaying it converges to the same state whatever the starting point.
 * Must be called from a web request, see saturne_refresh_module_registrations().
 *
 * @return array{tabs: int, hooks: int, errors: int} Synchronisation report
 */
function doliletter_sync_spread_objects(): array
{
    if (!function_exists('saturne_refresh_module_registrations')) {
        return ['tabs' => 0, 'hooks' => 0, 'errors' => 1];
    }

    return saturne_refresh_module_registrations('doliletter', 'modDoliLetter');
}

/**
 * Enable the spread of every object that has no explicit choice yet
 *
 * Played once, so an existing installation keeps the Diffusion tab everywhere it had it and the
 * administrator is the one who trims the list. A spread explicitly disabled stays disabled.
 *
 * @return string[] List of object types enabled by this call
 */
function doliletter_run_spread_backward(): array
{
    global $conf, $db;

    $enabledObjectTypes = [];

    foreach (array_keys(doliletter_get_spreadable_objects()) as $objectType) {
        $constName = DOLILETTER_SPREAD_LINK_CONST_PREFIX . strtoupper($objectType);

        if (getDolGlobalString($constName) !== '') {
            continue;
        }

        dolibarr_set_const($db, $constName, 1, 'integer', 0, '', $conf->entity);
        $enabledObjectTypes[] = $objectType;
    }

    return $enabledObjectTypes;
}

/**
 * Get the tab type under which the card of an object shows the spread tabs
 *
 * It must be the type the head function of the card passes to complete_head_from_modules(), or the
 * tabs never show. The tab_type of the Saturne metadata gives it for most Dolibarr objects, except
 * the few listed below. An object of a module shows them under {tab_type}@{module}, the module being
 * the folder that holds the lib of the object: the key of the object does not always start with it
 * (call_list of ReedCRM), and the class name is not always the element (CommandeFournisseur).
 *
 * @param  string               $objectType     Key of the object in saturne_get_objects_metadata()
 * @param  array<string, mixed> $objectMetadata Entry of saturne_get_objects_metadata()
 * @return string                               Tab type, ex. supplier_order or risk@digiriskdolibarr
 */
function doliletter_get_spread_tab_type(string $objectType, array $objectMetadata): string
{
    // Dolibarr cards whose head function does not use the tab_type of the Saturne metadata
    $dolibarrTabTypes = ['bom' => 'bom', 'ficheinter' => 'intervention', 'supplier_order' => 'supplier_order'];
    if (isset($dolibarrTabTypes[$objectType])) {
        return $dolibarrTabTypes[$objectType];
    }

    $tabType = (string) ($objectMetadata['tab_type'] ?? '');
    if (strpos($tabType, '@') !== false) {
        return $tabType;
    }

    // A Dolibarr folder holding a lib, such as core/ or bom/, has no module descriptor
    $libPath = (string) ($objectMetadata['lib_path'] ?? '');
    if (preg_match('~([^/]+)/lib/[^/]+$~', $libPath, $matches) !== 1) {
        return $tabType;
    }
    if (!is_dir(dol_buildpath('/' . $matches[1] . '/core/modules'))) {
        return $tabType;
    }

    return $tabType . '@' . $matches[1];
}
