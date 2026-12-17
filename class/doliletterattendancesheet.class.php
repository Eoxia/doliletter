<?php
/* Copyright (C) 2025 EVARISK <technique@evarisk.com>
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
 * \file    class/doliletterattendancesheet.class.php
 * \ingroup doliletter
 * \brief   This file is a CRUD class file for SaturneAttendanceSheet (Create/Read/Update/Delete).
 */

// Load Saturne libraries.
dol_include_once('/saturne/class/saturneobject.class.php');

/**
 * Class for SaturneAttendanceSheet.
 */
class DoliletterAttendanceSheet extends SaturneObject
{
    /**
     * @var DoliDB Database handler.
     */
    public $db;

	/**
	 * @var string Module name.
	 */
	public $module = 'doliletter';

	/**
	 * @var string Element type of object.
	 */
	public $element = 'doliletter_attendance_sheet';

	/**
	 * @var string Name of table without prefix where object is stored. This is also the key used for extrafields management.
	 */
	public $table_element = 'doliletter_attendance_sheet';

	/**
	 * @var int Does this object support multicompany module ?
	 * 0 = No test on entity, 1 = Test with field entity, 'field@table' = Test with link by field@table.
	 */
	public $ismultientitymanaged = 1;

	/**
	 * @var int Does object support extrafields ? 0 = No, 1 = Yes. A spread has no extrafields table: joining it made fetchAll() fail.
	 */
	public $isextrafieldmanaged = 0;

    /**
     * @var string Last output from end job execution.
     */
    public $output = '';

	/**
	 * @var string Name of icon for certificate. Must be a 'fa-xxx' fontawesome code (or 'fa-xxx_fa_color_size') or 'certificate@saturne' if picto is file 'img/object_certificate.png'.
	 */
	public string $picto = 'fontawesome_fa-bullhorn_fas_#63ACC9';

    public const STATUS_DELETED   = -1;
    public const STATUS_DRAFT     = 0;
    public const STATUS_VALIDATED = 1;
    public const STATUS_LOCKED    = 2;
    public const STATUS_ARCHIVED  = 3;
    public const STATUS_EXPIRED   = 4;

    /**
     *  'type' field format:
     *  	'integer', 'integer:ObjectClass:PathToClass[:AddCreateButtonOrNot[:Filter[:Sortfield]]]',
     *  	'select' (list of values are in 'options'),
     *  	'sellist:TableName:LabelFieldName[:KeyFieldName[:KeyFieldParent[:Filter[:Sortfield]]]]',
     *  	'chkbxlst:...',
     *  	'varchar(x)',
     *  	'text', 'text:none', 'html',
     *   	'double(24,8)', 'real', 'price',
     *  	'date', 'datetime', 'timestamp', 'duration',
     *  	'boolean', 'checkbox', 'radio', 'array',
     *  	'mail', 'phone', 'url', 'password', 'ip'
     *		Note: Filter can be a string like "(t.ref:like:'SO-%') or (t.date_creation:<:'20160101') or (t.nature:is:NULL)"
     *  'label' the translation key.
     *  'picto' is code of a picto to show before value in forms
     *  'enabled' is a condition when the field must be managed (Example: 1 or '$conf->global->MY_SETUP_PARAM' or '!empty($conf->multicurrency->enabled)' ...)
     *  'position' is the sort order of field.
     *  'notnull' is set to 1 if not null in database. Set to -1 if we must set data to null if empty '' or 0.
     *  'visible' says if field is visible in list (Examples: 0=Not visible, 1=Visible on list and create/update/view forms, 2=Visible on list only, 3=Visible on create/update/view form only (not list), 4=Visible on list and update/view form only (not create). 5=Visible on list and view only (not create/not update). Using a negative value means field is not shown by default on list but can be selected for viewing)
     *  'noteditable' says if field is not editable (1 or 0)
     *  'default' is a default value for creation (can still be overwroted by the Setup of Default Values if field is editable in creation form). Note: If default is set to '(PROV)' and field is 'ref', the default value will be set to '(PROVid)' where id is rowid when a new record is created.
     *  'index' if we want an index in database.
     *  'foreignkey'=>'tablename.field' if the field is a foreign key (it is recommanded to name the field fk_...).
     *  'searchall' is 1 if we want to search in this field when making a search from the quick search button.
     *  'isameasure' must be set to 1 or 2 if field can be used for measure. Field type must be summable like integer or double(24,8). Use 1 in most cases, or 2 if you don't want to see the column total into list (for example for percentage)
     *  'css' and 'cssview' and 'csslist' is the CSS style to use on field. 'css' is used in creation and update. 'cssview' is used in view mode. 'csslist' is used for columns in lists. For example: 'css'=>'minwidth300 maxwidth500 widthcentpercentminusx', 'cssview'=>'wordbreak', 'csslist'=>'tdoverflowmax200'
     *  'help' is a 'TranslationString' to use to show a tooltip on field. You can also use 'TranslationString:keyfortooltiponlick' for a tooltip on click.
     *  'showoncombobox' if value of the field must be visible into the label of the combobox that list record
     *  'disabled' is 1 if we want to have the field locked by a 'disabled' attribute. In most cases, this is never set into the definition of $fields into class, but is set dynamically by some part of code.
     *  'arrayofkeyval' to set a list of values if type is a list of predefined values. For example: array("0"=>"Draft","1"=>"Active","-1"=>"Cancel"). Note that type can be 'integer' or 'varchar'
     *  'autofocusoncreate' to have field having the focus on a create form. Only 1 field should have this property set to 1.
     *  'comment' is not used. You can store here any text of your choice. It is not used by application.
     *	'validate' is 1 if you need to validate with $this->validateField()
     *  'copytoclipboard' is 1 or 2 to allow to add a picto to copy value into clipboard (1=picto after label, 2=picto after value)
     *
     *  Note: To have value dynamic, you can set value to 0 in definition and edit the value on the fly into the constructor.
     */

	/**
	 * @var array  Array with all fields and their property. Do not use it as a static var. It may be modified by constructor.
	 */
	public $fields = [
        'rowid'             => ['type' => 'integer',      'label' => 'TechnicalID',      'enabled' => 1, 'position' => 1,   'notnull' => 1, 'visible' => 0, 'noteditable' => 1, 'index' => 1, 'comment' => 'Id'],
        'ref'               => ['type' => 'varchar(128)', 'label' => 'Ref',              'enabled' => 1, 'position' => 10,  'notnull' => 1, 'visible' => 4, 'noteditable' => 1, 'default' => '(PROV)', 'index' => 1, 'searchall' => 1, 'showoncombobox' => 1, 'validate' => 1, 'comment' => 'Reference of object'],
        'ref_ext'           => ['type' => 'varchar(128)', 'label' => 'RefExt',           'enabled' => 1, 'position' => 20,  'notnull' => 0, 'visible' => 0],
        'entity'            => ['type' => 'integer',      'label' => 'Entity',           'enabled' => 1, 'position' => 30,  'notnull' => 1, 'visible' => 0, 'index' => 1],
        'date_creation'     => ['type' => 'datetime',     'label' => 'DateCreation',     'enabled' => 1, 'position' => 40,  'notnull' => 1, 'visible' => 0],
        'tms'               => ['type' => 'timestamp',    'label' => 'DateModification', 'enabled' => 1, 'position' => 50,  'notnull' => 1, 'visible' => 0],
        'status'            => ['type' => 'smallint',     'label' => 'Status',           'enabled' => 1, 'position' => 240, 'notnull' => 1, 'visible' => 2, 'default' => 0, 'index' => 1, 'validate' => 1, 'arrayofkeyval' => [0 => 'StatusDraft', 1 => 'ValidatePendingSignature', 2 => 'Expired', 3 => 'Archived']],
        'note_public'       => ['type' => 'text',         'label' => 'NotePublic',       'enabled' => 1, 'position' => 100, 'notnull' => 0, 'visible' => 2, 'css' => 'minwidth300 maxwidth500 widthcentpercentminusx', 'cssview' => 'wordbreak'],
        'note_private'      => ['type' => 'text',         'label' => 'NotePrivate',      'enabled' => 1, 'position' => 110, 'notnull' => 0, 'visible' => 0, 'css' => 'minwidth300 maxwidth500 widthcentpercentminusx', 'cssview' => 'wordbreak'],
        'object_type'       => ['type' => 'varchar(64)',  'label' => 'ObjectType',       'enabled' => 1, 'position' => 23, 'notnull' => 1, 'visible' => 1],
        'fk_object'         => ['type' => 'integer',      'label' => 'ObjectID',         'enabled' => 1, 'position' => 210, 'notnull' => 0, 'visible' => 0],
        'fk_user_creat'     => ['type' => 'integer:User:user/class/user.class.php',            'label' => 'UserAuthor', 'picto' => 'user',    'enabled' => 1,                         'position' => 220, 'notnull' => 1, 'visible' => 0, 'foreignkey' => 'user.rowid'],
    ];

    /**
     * @var int ID.
     */
    public int $rowid;

    /**
     * @var string Ref.
     */
    public $ref;

    /**
     * @var string Ref ext.
     */
    public $ref_ext;

    /**
     * @var int Entity.
     */
    public $entity;

    /**
     * @var int|string Creation date.
     */
    public $date_creation;

    /**
     * @var int|string Timestamp.
     */
    public $tms;

    /**
     * @var string public note.
     */
    public $note_public;

    /**
     * @var string private note.
     */
    public $note_private;

    /**
     * @var int Status.
     */
    public $status;

    /**
     * @var string type of object.
     */
    public string $object_type;

    /**
     * @var ?int ID of object.
     */
    public ?int $fk_object = null;

    /**
     * @var int ID of user who created the object.
     */
    public $fk_user_creat;

    /**
     * Constructor.
     *
     * @param DoliDB $db                  Database handler.
     * @param string $moduleNameLowerCase Module name.
     * @param string $objectType          Object element type.
     */
    public function __construct(DoliDB $db, string $moduleNameLowerCase = 'doliletter', string $objectType = 'doliletter_attendance_sheet')
    {
        parent::__construct($db, $moduleNameLowerCase, $objectType);
    }

    /**
     * Load object in memory from the database
     *
     * The sheet of a spread is looked for by the object it diffuses, with neither ID nor ref: a deleted sheet
     * is not found that way, or its spread would stay open to signature.
     *
     * @param  int|string  $id            ID object
     * @param  string|null $ref           Ref
     * @param  string      $moreWhere     More SQL filters (' AND ...')
     * @param  int         $noExtraFields 0 = Default to load extrafields, 1 = No extrafields
     * @param  int         $noLines       0 = Default to load lines, 1 = No lines
     * @return int                        0 < if KO, 0 if not found, > 0 if OK
     */
    public function fetch($id, ?string $ref = '', string $moreWhere = '', int $noExtraFields = 0, int $noLines = 0): int
    {
        if (empty($id) && empty($ref) && dol_strlen($moreWhere) > 0) {
            $moreWhere .= ' AND t.status > ' . self::STATUS_DELETED;
        }

        return parent::fetch($id, $ref, $moreWhere, $noExtraFields, $noLines);
    }

    public function getNomUrl(int $withpicto = 0, string $option = '', int $notooltip = 0, string $morecss = '', int $save_lastsearch_value = -1, int $addLabel = 0): string
    {
        global $action, $conf, $hookmanager, $langs;

		if (!empty($conf->dol_no_mouse_hover)) {
			$notooltip = 1; // Force disable tooltips
		}

		$result = '';

		$label = img_picto('', $this->picto) . ' <u>' . $langs->trans(ucfirst($this->element)) . '</u>';
		if (isset($this->status)) {
			$label .= ' ' . $this->getLibStatut(5);
		}
		$label .= '<br>';
		$label .= '<b>' . $langs->trans('Ref') . ' : </b> ' . $this->ref;
        if (property_exists($this, 'label')) {
            $label .= '<br><b>' . $langs->transnoentities('Label') . ' : </b> ' . $this->label;
        }

		$url = dol_buildpath('/doliletter/view/spread.php', 1) . '?fromid=' . $this->fk_object . '&fromtype=' . $this->object_type;

		if ($option != 'nolink') {
			// Add param to save lastsearch_values or not
			$add_save_lastsearch_values = ($save_lastsearch_value == 1 ? 1 : 0);
			if ($save_lastsearch_value == -1 && preg_match('/list\.php/', $_SERVER['PHP_SELF'])) {
				$add_save_lastsearch_values = 1;
			}
			if ($add_save_lastsearch_values) {
				$url .= '&save_lastsearch_values=1';
			}
		}

		$linkclose = '';
		if (empty($notooltip)) {
			if (!empty($conf->global->MAIN_OPTIMIZEFORTEXTBROWSER)) {
				$label = $langs->trans('Show' . ucfirst($this->element));
				$linkclose .= ' alt="' . dol_escape_htmltag($label, 1) . '"';
			}
			$linkclose .= ' title="' . dol_escape_htmltag($label, 1) . '"';
			$linkclose .= ' class="classfortooltip' . ($morecss ? ' ' . $morecss : '') . '"';
		} else {
			$linkclose = ($morecss ? ' class="' . $morecss . '"' : '');
		}

		if ($option == 'nolink') {
			$linkstart = '<span';
		} else {
			$linkstart = '<a href="' . $url . '"';
		}
        if ($option == 'blank') {
            $linkstart .= 'target=_blank';
        }
		$linkstart .= $linkclose . '>';
		if ($option == 'nolink' || empty($url)) {
			$linkend = '</span>';
		} else {
			$linkend = '</a>';
		}

        $result .= $linkstart;

        if ($withpicto > 0) {
            $result .= img_picto('', $this->picto) . ' ';
        }

        if ($withpicto != 2) {
			$result .= $this->ref;
		}

		$result .= $linkend;

        if ($withpicto != 2) {
            if ($withpicto == 3) {
                $addLabel = 1;
            }
            $result .= (($addLabel && property_exists($this, 'label')) ? '<span class="opacitymedium"> - <span contenteditable="true" data-field="label">' . dol_trunc($this->label, ($addLabel > 1 ? $addLabel : 0)) . '</span></span>' : '');
        }

		$hookmanager->initHooks([$this->element . 'dao']);
		$parameters = ['id' => $this->id, 'getnomurl' => $result];
		$reshook = $hookmanager->executeHooks('getNomUrl', $parameters, $this, $action); // Note that $action and $object may have been modified by some hooks.
		if ($reshook > 0) {
			$result = $hookmanager->resPrint;
		} else {
			$result .= $hookmanager->resPrint;
		}

		return $result;
    }

    public function load_dashboard(): array
    {
        global $user, $langs;

        dol_include_once('/saturne/class/saturnesignature.class.php');
        dol_include_once('/doliletter/lib/doliletter_spread.lib.php');

        $confName        = dol_strtoupper($this->module) . '_DASHBOARD_CONFIG';
        $dashboardConfig = property_exists($user->conf, $confName) ? json_decode($user->conf->$confName) : null;
        $array           = ['graphs' => [], 'lists' => [], 'disabledGraphs' => []];

        $listOfSpreads = $this->fetchAll('DESC', 'date_creation', 0, 0, ['customsql' => 't.status > ' . self::STATUS_DELETED]);
        if (!is_array($listOfSpreads)) {
            $listOfSpreads = [];
        }

        $signatory     = new SaturneSignature($this->db);
        $signatories   = $signatory->fetchAll('', '', 0, 0, ['customsql' => "t.object_type = '" . $this->db->escape($this->element) . "' AND t.status > 0"]);
        if (!is_array($signatories)) {
            $signatories = [];
        }
        // The people of a deleted spread are still in the signature table. fetchAll() is declared as returning SaturneObject
        $signatories = array_filter($signatories, function ($signatory) use ($listOfSpreads) {
            return $signatory instanceof SaturneSignature && isset($listOfSpreads[$signatory->fk_object]) && doliletter_spread_signatory_has_identity($signatory);
        });

        if (empty($dashboardConfig->graphs->LastSpreadList->hide)) {
            $array['lists'][] = $this->getLastSpreadList(array_slice($listOfSpreads, 0, 3), $signatories);
        } else {
            $array['disabledGraphs']['LastSpreadList'] = $langs->transnoentities('3LastSpreadList');
        }

        $array['widgets'] = [
            'accident' => [
                'title'      => $langs->transnoentities('Statistics'),
                'picto'      => 'fas fa-chart-pie',
                'pictoColor' => '#F39B1F',
                'label'      => [$langs->trans('NuberOfSpreads'), $langs->trans('NuberOfPersonsSpreaded')],
                'content'    => [count($listOfSpreads), count($signatories)],
                'widgetName' => $langs->transnoentities('Statistics')
            ]
        ];

        return $array;
    }

    public function getLastSpreadList($listOfSpreads, $signatories): array
    {
        global $langs;

        dol_include_once('/saturne/lib/saturne.lib.php');
        dol_include_once('/doliletter/lib/doliletter_spread.lib.php');

        $objectsMetadata    = doliletter_spread_get_objects_metadata();

        // Graph Title parameters
        $array['title'] = $langs->transnoentities('3LastSpreadList');
        $array['name']  = '3LastSpreadList';
        $array['picto'] = $this->picto;

        // Graph parameters
        $array['type']   = 'list';
        $array['labels'] = ['Ref', 'Label', 'Object', 'NumberOfPersons'];

        $array['noFullSize'] = 1;

        $arrayLastSpreadList = [];

        $numberOfPersons = [];
        foreach ($signatories as $signatory) {
            if (empty($numberOfPersons[$signatory->fk_object])) {
                $numberOfPersons[$signatory->fk_object] = 1;
            } else {
                $numberOfPersons[$signatory->fk_object]++;
            }
        }
        foreach ($listOfSpreads as $spread) {
            $arrayLastSpreadList[] = [
                'Ref'             => ['value' => $spread->getNomUrl(1, '', 1, '', -1, 2)],
                'Libelle'         => ['value' => dol_escape_htmltag(doliletter_spread_get_object_label($objectsMetadata, $spread->object_type, (int) $spread->fk_object))],
                'Object'          => ['value' => $langs->trans($objectsMetadata[$spread->object_type]['langs'] ?? $spread->object_type)],
                'NumberOfPersons' => ['value' => (empty($numberOfPersons[$spread->id]) ? 0 : $numberOfPersons[$spread->id])],
           ];
        }

        $array['data'] = $arrayLastSpreadList;

        return $array;
    }

}
