<?php
/* Copyright (C) 2026 DoliLetter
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
 * \file       core/modules/doliletter/doliletterdocuments/signinsheetdocument/pdf_signinsheetdocument_standard.modules.php
 * \ingroup    doliletter
 * \brief      File with class to generate attendance sheet PDF
 */

require_once DOL_DOCUMENT_ROOT.'/core/lib/pdf.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/date.lib.php';

dol_include_once('/saturne/core/modules/saturne/modules_saturne.php');
dol_include_once('/saturne/class/saturnesignature.class.php');
dol_include_once('/doliletter/class/doliletterspreadsignature.class.php');
dol_include_once('/doliletter/lib/doliletter_spread.lib.php');

/**
 * Class to generate attendance sheet PDF
 */
class pdf_signinsheetdocument_FE_Doliletter extends SaturneDocumentModel
{
    /**
     * @var int Page count
     */
    public $page_count;
	public $db;
	public $name;
	public $description;
	public $type;
	public $phpmin = array(7, 4);
	public $version = 'dolibarr';
	public $page_largeur;
	public $page_hauteur;
	public $format;
	public $marge_gauche;
	public $marge_droite;
	public $marge_haute;
	public $marge_basse;

    // Saturne ODT bypass properties to avoid PHP 8.2 warnings
    public $custom_info = false;
    public $custom_scandir = '';
    public $custom_name = '';

	public function __construct($db)
	{
		global $conf, $langs;

		$this->db = $db;
		$this->name = "FE_Doliletter";
		$this->description = $langs->trans('DocModelFE_DoliletterDesc');
		$this->type = 'pdf';
		$this->update_main_doc_field = 1;

		$this->format = array(210, 297);
		$this->marge_gauche = isset($conf->global->MAIN_PDF_MARGIN_LEFT) ? $conf->global->MAIN_PDF_MARGIN_LEFT : 10;
		$this->marge_droite = isset($conf->global->MAIN_PDF_MARGIN_RIGHT) ? $conf->global->MAIN_PDF_MARGIN_RIGHT : 10;
		$this->marge_haute = isset($conf->global->MAIN_PDF_MARGIN_TOP) ? $conf->global->MAIN_PDF_MARGIN_TOP : 10;
		$this->marge_basse = isset($conf->global->MAIN_PDF_MARGIN_BOTTOM) ? $conf->global->MAIN_PDF_MARGIN_BOTTOM : 10;

		$this->page_largeur = $this->format[0];
		$this->page_hauteur = $this->format[1];
	}

    /**
     * Return description of document model
     *
     * @param  Translate $langs Lang object to use for output
     * @return string           Description
     */
    public function info(Translate $langs): string
    {
        return $this->description;
    }

	public function write_file(SaturneDocuments $objectDocument, Translate $outputLangs, string $srcTemplatePath, int $hideDetails = 0, int $hideDesc = 0, int $hideRef = 0, array $moreParam = []): int
	{
		global $user, $langs, $conf, $mysoc, $db, $hookmanager;

        $moreParam = self::getMoreParam($objectDocument, $moreParam);

        $object = $moreParam['object'];
        if (empty($object->ref)) $object->ref = 'SPECIMEN';
        if (empty($object->id)) $object->id = 0;

        $outputlangs = $outputLangs;
        $srctemplatepath = $srcTemplatePath;
        $hidedetails = $hideDetails;
        $hidedesc = $hideDesc;
        $hideref = $hideRef;

		if (!is_object($outputlangs)) {
			$outputlangs = $langs;
		}
		$outputlangs->load("main");
		$outputlangs->load("companies");
		$outputlangs->load("bills");
		$outputlangs->load("other");
		$outputlangs->load("products");
		$outputlangs->load("doliletter@doliletter");
		// Attendance and its values (Present, Delay, Absent) are the keys of the Saturne signatures
		$outputlangs->load("signature@saturne");
		// The proofs name the blocks of a Digirisk object (risks, types of work) by a Digirisk key
		if (isModEnabled('digiriskdolibarr')) {
			$outputlangs->load("digiriskdolibarr@digiriskdolibarr");
		}

		$isSpecimen = empty($object->ref) || $object->ref === 'SPECIMEN';
		if ($isSpecimen) {
			$dir = $conf->doliletter->dir_output . "/signinsheet/public_specimen";
			$filename = "SPECIMEN.pdf";
		} else {
			$dir = $conf->doliletter->dir_output . "/signinsheet/" . dol_sanitizeFileName($object->ref);
			$filename = dol_sanitizeFileName($object->ref) . ".pdf";
		}
		
		if (!file_exists($dir)) dol_mkdir($dir);

		$file = $dir . "/" . $filename;

		$pdf = pdf_getInstance($this->format);
		$default_font_size = pdf_getPDFFontSize($outputlangs);
		$pdf->SetFont(pdf_getPDFFont($outputlangs));
		$pdf->SetCreator("Dolibarr");
		$pdf->SetAuthor($outputlangs->convToOutputCharset($user->getFullName($outputlangs)));
		$pdf->SetTitle($outputlangs->convToOutputCharset($object->ref));
		$pdf->SetSubject($outputlangs->convToOutputCharset($object->ref));
		$pdf->SetKeywords($object->ref);
		$pdf->SetAutoPageBreak(1, 0);

		$pdf->AddPage();
        
        $posy = $this->_pagehead($pdf, $object, $outputlangs);

		$pdf->SetFont('', '', $default_font_size);
		
		// Signatures Data
		// Spread signature: it keeps the `json` column, where the proof of each signature lives
		$signatory = new DoliletterSpreadSignature($this->db);
		$signatories = $signatory->fetchAll('', '', 0, 0, ['customsql' => "t.object_type = 'doliletter_attendance_sheet' AND t.fk_object = " . ((int) $object->id)]);
		if (!is_array($signatories)) $signatories = [];
		// fetchAll() is declared as returning SaturneObject: keep the spread signatures it built
		$signatories = array_filter($signatories, function ($sig) {
			return $sig instanceof DoliletterSpreadSignature;
		});

		// Version of the document each person signed. The document of a prevention plan is generated
		// again at each change: when it changed between two signatures, the versions are numbered and
		// each line says which one it signed.
		$documentVersions = [];
		foreach ($signatories as $sig) {
			$proof   = !empty($sig->signature) ? doliletter_spread_get_signature_proof($sig) : [];
			$version = doliletter_spread_get_documents_version($proof['documents'] ?? []);
			if (dol_strlen($version) && !isset($documentVersions[$version])) {
				$documentVersions[$version] = (int) ($proof['documents'][0]['date'] ?? 0);
			}
		}
		asort($documentVersions);
		$documentVersions = array_flip(array_keys($documentVersions));

		if (!empty($documentVersions)) {
			$pdf->SetFillColor(240, 248, 255);
			$pdf->SetXY($this->marge_gauche, $posy);
			$pdf->SetFont('', 'B', $default_font_size);
			$pdf->Cell(0, 6, $outputlangs->transnoentities(count($documentVersions) > 1 ? 'SigninSheetSignedDocumentVersions' : 'SigninSheetSignedDocumentVersion'), 0, 1, 'L', 1);
			$pdf->SetFont('', '', $default_font_size);
			foreach ($documentVersions as $version => $versionIndex) {
				$pdf->SetX($this->marge_gauche);
				$pdf->MultiCell(0, 5, (count($documentVersions) > 1 ? $outputlangs->transnoentities('SigninSheetVersionNumber', (string) ($versionIndex + 1)) . ' : ' : '') . $version, 0, 'L', true);
			}
			$posy = $pdf->GetY() + 5;
		}

		$pdf->SetXY($this->marge_gauche, $posy);
		$pdf->SetFillColor(240, 240, 240);

        // Motif
        if (!empty($object->label)) {
            $pdf->MultiCell(0, 8, $outputlangs->transnoentities('SigninSheetPurpose') . ' ' . $object->label, 0, 'L');
            $posy = $pdf->GetY() + 2;
        }

		$posy = $this->printTableHeader($pdf, $outputlangs, $posy);
		$rowHeight = 20;

		$proofFontSize = $default_font_size - 2;
		$cellPaddings  = $pdf->getCellPaddings();

		foreach ($signatories as $sig) {
			// Proof printed under the line: measured first, the line and its proof stay on the same page
			$proofText   = $this->signatureProof($sig, $documentVersions, $object, $outputlangs);
			$proofHeight = 0;
			if (dol_strlen($proofText)) {
				$pdf->SetFont('', '', $proofFontSize);
				$pdf->setCellPaddings(2, 1, 2, 1);
				$proofHeight = $pdf->getStringHeight($this->page_largeur - $this->marge_gauche - $this->marge_droite, $proofText);
				$pdf->setCellPaddings($cellPaddings['L'], $cellPaddings['T'], $cellPaddings['R'], $cellPaddings['B']);
				$pdf->SetFont('', '', $default_font_size);
			}

			if ($posy + $rowHeight + $proofHeight > $this->page_hauteur - $this->marge_basse - 20) {
				// Each page gets its footer, not only the last one
				$this->_pagefoot($pdf, $object, $outputlangs);
				$pdf->AddPage();
				$posy = $this->_pagehead($pdf, $object, $outputlangs);

				// Redraw Table Header
				$posy = $this->printTableHeader($pdf, $outputlangs, $posy);
			}

			$pdf->SetXY($this->marge_gauche, $posy);
			$pdf->Cell(15, $rowHeight, (string) $sig->id, 1, 0, 'C');
			$pdf->Cell(35, $rowHeight, $sig->lastname, 1, 0, 'C');
			$pdf->Cell(35, $rowHeight, $sig->firstname, 1, 0, 'C');
			
			$presenceKeys = [SaturneSignature::ATTENDANCE_PRESENT => 'Present', SaturneSignature::ATTENDANCE_DELAY => 'Delay', SaturneSignature::ATTENDANCE_ABSENT => 'Absent'];
			$presence     = $outputlangs->transnoentities($presenceKeys[(int) $sig->attendance] ?? 'Absent');
			$pdf->Cell(30, $rowHeight, $presence, 1, 0, 'C');
			
			// Signature cell
			$pdf->Cell(40, $rowHeight, '', 1, 0, 'C');
			if (!empty($sig->signature)) {
                // Determine if signature is base64
                if (preg_match('/^data:image\/(\w+);base64,/', $sig->signature, $type)) {
                    $data = substr($sig->signature, strpos($sig->signature, ',') + 1);
                    $data = base64_decode($data);
                    $img_file = sys_get_temp_dir() . '/sig_' . $sig->id . '.png';
                    file_put_contents($img_file, $data);
                    $pdf->Image($img_file, $this->marge_gauche + 115 + 5, $posy + 2, 30, 16);
                    unlink($img_file);
                }
			}

			// Date
			$dateStr = !empty($sig->signature_date) ? dol_print_date($sig->signature_date, 'dayhour', 'tzuserrel') : '';
			$pdf->Cell(35, $rowHeight, $dateStr, 1, 1, 'C');

			$posy += $rowHeight;

			if ($proofHeight > 0) {
				$pdf->SetXY($this->marge_gauche, $posy);
				$pdf->SetFillColor(248, 248, 248);
				$pdf->SetTextColor(60, 60, 60);
				$pdf->SetFont('', '', $proofFontSize);
				$pdf->setCellPaddings(2, 1, 2, 1);
				$pdf->MultiCell(0, 0, $proofText, 'LRB', 'L', true, 1);
				$pdf->setCellPaddings($cellPaddings['L'], $cellPaddings['T'], $cellPaddings['R'], $cellPaddings['B']);
				$pdf->SetTextColor(0, 0, 0);
				$pdf->SetFont('', '', $default_font_size);

				$posy = $pdf->GetY();
			}
		}

		$this->_pagefoot($pdf, $object, $outputlangs);

		$pdf->Output($file, 'F');
		
		if (!empty($conf->global->MAIN_UMASK)) {
			@chmod($file, octdec($conf->global->MAIN_UMASK));
		}
		
		$this->result = ['fullpath' => $file];
		
		return 1;
	}

    /**
     * Proof printed under the line of a person who signed: the version of the document they signed, the
     * documents put forward that were missing on the disk at that time, and the boxes they ticked (blocks
     * taken note of, answers to the requested documents).
     *
     * @param  DoliletterSpreadSignature $sig              Signatory
     * @param  array                     $documentVersions Version => index, as numbered in the versions block
     * @param  DoliletterAttendanceSheet $object           Attendance sheet
     * @param  Translate                 $outputlangs      Lang object to use for output
     * @return string                                      Proof, empty for a person who did not sign
     */
    protected function signatureProof($sig, array $documentVersions, $object, Translate $outputlangs): string
    {
        if (empty($sig->signature)) {
            return '';
        }

        $proofLines = [];
        $proof      = doliletter_spread_get_signature_proof($sig);

        // Signed before the proof was recorded: only the number of blocks ticked is known. A person who
        // answered nothing signed a spread with nothing to tick (a ticket...): there is nothing to say.
        if (empty($proof)) {
            if (empty(doliletter_spread_get_signatory_data($sig))) {
                return '';
            }

            $proofLines[] = $outputlangs->transnoentities('SigninSheetVersionNotRecorded');

            $acknowledged = doliletter_spread_get_acknowledged_risks($sig);
            if (!empty($acknowledged)) {
                $blocksKey    = ($object->object_type === 'digiriskdolibarr_firepermit') ? 'MobileFPWorkTypes' : 'MobilePPRisks';
                $proofLines[] = $outputlangs->transnoentities('SigninSheetBlocksReadCount', $outputlangs->transnoentities($blocksKey), (string) count($acknowledged));
            }

            return implode("\n", $proofLines);
        }

        $version = doliletter_spread_get_documents_version($proof['documents'] ?? []);
        if (count($documentVersions) > 1 && isset($documentVersions[$version])) {
            $proofLines[] = $outputlangs->transnoentities('SigninSheetSignedVersion', (string) ($documentVersions[$version] + 1));
        }

        // Document put forward but missing on the disk when signing: not a signed version, said apart
        $missingLine = doliletter_spread_get_missing_documents_line($proof, $outputlangs);
        if (dol_strlen($missingLine)) {
            $proofLines[] = $missingLine;
        }

        if (!empty($proof['blocks_total'])) {
            $blocksRead   = (array) ($proof['blocks_read'] ?? []);
            $proofLines[] = $outputlangs->transnoentities('SpreadSignatoryBlocksRead', $outputlangs->transnoentities($proof['blocks'] ?? ''), (string) count($blocksRead), (string) $proof['blocks_total'])
                . (!empty($blocksRead) ? ' (' . implode(', ', $blocksRead) . ')' : '');
        }

        $answerLabels   = ['not_concerned' => 'SpreadNotConcerned', 'provided' => 'SpreadCertProvided', 'not_provided' => 'SpreadCertNotProvided'];
        $certifications = [];
        foreach ((array) ($proof['certifications'] ?? []) as $certification) {
            $certifications[] = $certification['label'] . ' (' . $outputlangs->transnoentities($answerLabels[$certification['answer']] ?? $certification['answer']) . ')';
        }
        if (!empty($certifications)) {
            $proofLines[] = $outputlangs->transnoentities('SigninSheetRequestedDocuments', implode(', ', $certifications));
        }

        return implode("\n", $proofLines);
    }

	protected function _pagehead(&$pdf, $object, $outputlangs)
	{
		global $conf, $mysoc;

		$default_font_size = pdf_getPDFFontSize($outputlangs);

		// Logo
		if (!empty($mysoc->logo)) {
			$logo = $conf->mycompany->dir_output . '/logos/' . $mysoc->logo;
			if (is_readable($logo)) {
				$pdf->Image($logo, $this->marge_gauche, $this->marge_haute, 40);
			}
		}

		// Title, centred on the page: the cell started at 80 mm, past the logo, and the text was centred on
		// what was left on the right. The logo, 40 mm wide on the left, stays clear of the centred text.
		$pdf->SetXY($this->marge_gauche, $this->marge_haute + 5);
		$pdf->SetFont('', 'B', 18);
		$pdf->SetTextColor(31, 56, 100);
		$pdf->Cell(0, 10, dol_strtoupper($outputlangs->transnoentities('SigninSheetDocument')), 0, 1, 'C');

		$pdf->SetTextColor(0, 0, 0);
		$pdf->SetFont('', '', $default_font_size);

		if ($pdf->PageNo() > 1) {
			return $this->marge_haute + 20;
		}

		// Company Box
		$posy = $this->marge_haute + 30;
		$pdf->SetXY($this->marge_gauche, $posy);
		$pdf->SetFillColor(245, 245, 245);
		$pdf->Rect($this->marge_gauche, $posy, $this->page_largeur - $this->marge_gauche - $this->marge_droite, 25, 'F');

		$pdf->SetXY($this->marge_gauche + 5, $posy + 2);
		$pdf->SetFont('', 'B', $default_font_size);
		$pdf->Cell(30, 5, $outputlangs->transnoentities('Company') . ' :', 0, 0, 'L');
		$pdf->SetFont('', '', $default_font_size);
		$pdf->Cell(60, 5, $mysoc->name, 0, 0, 'L');

		// Second professional id, the SIRET of a French company, under the label of its country (the ODT model
		// prints the same one): the first one, the SIREN, was printed under a "Siret" label
		$pdf->SetFont('', 'B', $default_font_size);
		$pdf->Cell(20, 5, $outputlangs->transcountrynoentities('ProfId2Short', $mysoc->country_code) . ' :', 0, 0, 'L');
		$pdf->SetFont('', '', $default_font_size);
		$pdf->Cell(40, 5, $mysoc->idprof2, 0, 1, 'L');

		$pdf->SetXY($this->marge_gauche + 5, $posy + 8);
		$pdf->SetFont('', 'B', $default_font_size);
		$pdf->Cell(30, 5, $outputlangs->transnoentities('Address') . ' :', 0, 0, 'L');
		$pdf->SetFont('', '', $default_font_size);
		$pdf->Cell(60, 5, $mysoc->address, 0, 1, 'L');

		$pdf->SetXY($this->marge_gauche + 5, $posy + 14);
		$pdf->SetFont('', 'B', $default_font_size);
		$pdf->Cell(30, 5, $outputlangs->transnoentities('Email') . ' :', 0, 0, 'L');
		$pdf->SetFont('', '', $default_font_size);
		$pdf->Cell(60, 5, $mysoc->email, 0, 0, 'L');

		$pdf->SetFont('', 'B', $default_font_size);
		$pdf->Cell(20, 5, $outputlangs->transnoentities('PhoneShort') . ' :', 0, 0, 'L');
		$pdf->SetFont('', '', $default_font_size);
		$pdf->Cell(40, 5, $mysoc->phone, 0, 1, 'L');

		$pdf->SetXY($this->marge_gauche + 5, $posy + 20);
		$pdf->SetFont('', 'B', $default_font_size);
		$pdf->Cell(30, 5, $outputlangs->transnoentities('WebSite') . ' :', 0, 0, 'L');
		$pdf->SetFont('', '', $default_font_size);
		$pdf->Cell(60, 5, $mysoc->url, 0, 1, 'L');

		// Public Note Box
		$posy += 30;
		if (!empty($object->note_public)) {
			$pdf->SetFillColor(240, 248, 255);
			$pdf->SetXY($this->marge_gauche, $posy);
			$pdf->SetFont('', 'B', $default_font_size);
			$pdf->Cell(0, 6, dol_strtoupper($outputlangs->transnoentities('SigninSheetPublicNote')), 0, 1, 'L', 1);
			$pdf->SetFont('', '', $default_font_size);
			$pdf->SetXY($this->marge_gauche, $posy + 6);
			$pdf->MultiCell(0, 5, dol_htmlcleanlastbr($object->note_public), 0, 'L', 1);
            $posy = $pdf->GetY();
		}
        
        return $posy + 10;
	}

	protected function _pagefoot(&$pdf, $object, $outputlangs)
	{
		$default_font_size = pdf_getPDFFontSize($outputlangs);
		$pdf->SetXY($this->marge_gauche, -20);
		$pdf->SetFont('', '', $default_font_size - 1);
		$pdf->Cell(0, 5, $outputlangs->transnoentities('SigninSheetGeneratedElectronically'), 0, 1, 'L');
		$pdf->SetXY($this->marge_gauche, -15);
		$pdf->Cell(0, 5, $outputlangs->transnoentities('Reference') . ' : ' . $object->ref, 0, 0, 'C');
		$pdf->SetXY($this->marge_gauche, -15);
		$pdf->Cell(0, 5, $outputlangs->transnoentities('Page') . ' ' . $pdf->PageNo(), 0, 0, 'R');
	}

	/**
	 * Print the header row of the table of signatories, on the first page and again on each new page
	 *
	 * @param  TCPDF     $pdf         PDF being built
	 * @param  Translate $outputlangs Lang object to use for output
	 * @param  float     $posy        Y position of the row
	 * @return float                  Y position under the row
	 */
	protected function printTableHeader(&$pdf, Translate $outputlangs, $posy)
	{
		$default_font_size = pdf_getPDFFontSize($outputlangs);

		$pdf->SetXY($this->marge_gauche, $posy);
		$pdf->SetFillColor(63, 114, 134);
		$pdf->SetTextColor(255, 255, 255);
		$pdf->SetFont('', 'B', $default_font_size);
		$pdf->Cell(15, 10, $outputlangs->transnoentities('Ref'), 1, 0, 'C', true);
		$pdf->Cell(35, 10, $outputlangs->transnoentities('Lastname'), 1, 0, 'C', true);
		$pdf->Cell(35, 10, $outputlangs->transnoentities('Firstname'), 1, 0, 'C', true);
		$pdf->Cell(30, 10, $outputlangs->transnoentities('Attendance'), 1, 0, 'C', true);
		$pdf->Cell(40, 10, $outputlangs->transnoentities('Signature'), 1, 0, 'C', true);
		$pdf->Cell(35, 10, $outputlangs->transnoentities('SignatureDate'), 1, 1, 'C', true);

		$pdf->SetTextColor(0, 0, 0);
		$pdf->SetFont('', '', $default_font_size);

		return $pdf->GetY();
	}
}
