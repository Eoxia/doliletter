<?php

// Spread config: external fields
$extFieldsConfig = doliletter_spread_get_ext_fields_config();

$confExtFirstnameMandatory = $extFieldsConfig['FIRSTNAME']['mandatory'];
$confExtFirstnameVisible   = $extFieldsConfig['FIRSTNAME']['visible'];

$confExtLastnameMandatory = $extFieldsConfig['LASTNAME']['mandatory'];
$confExtLastnameVisible   = $extFieldsConfig['LASTNAME']['visible'];

$confExtEmailMandatory = $extFieldsConfig['EMAIL']['mandatory'];
$confExtEmailVisible   = $extFieldsConfig['EMAIL']['visible'];

$confExtPhoneMandatory = $extFieldsConfig['PHONE']['mandatory'];
$confExtPhoneVisible   = $extFieldsConfig['PHONE']['visible'];

/* Copyright (C) 2021-2024 EVARISK <technique@evarisk.com>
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
 * \file    core/tpl/signature/public_signature_view.tpl.php
 * \ingroup saturne
 * \brief   Template page for public signature view
 */

/**
 * The following vars must be defined :
 * Global     : $conf, $langs
 * Parameters : $objectType
 * Objects    : $object, $$signatories
 * Variable   : $moduleNameLowerCase, $moreParams
 */

// Initialize Form object for user selection
require_once DOL_DOCUMENT_ROOT.'/core/class/html.form.class.php';
$tmpUser = new User($db);
$form    = new Form($db);

// Logo de l'entreprise : la page arrive par un lien brut, sans rien qui dise de qui elle vient.
// Le wrapper public de Saturne sert l'image sans session, contrairement a viewimage.php natif.
$spreadLogoFile = '';
if (!empty($mysoc->logo_squarred_small)) {
    $spreadLogoFile = 'logos/thumbs/' . $mysoc->logo_squarred_small;
} elseif (!empty($mysoc->logo_squarred)) {
    $spreadLogoFile = 'logos/thumbs/' . $mysoc->logo_squarred;
} elseif (!empty($mysoc->logo_small)) {
    $spreadLogoFile = 'logos/thumbs/' . $mysoc->logo_small;
} elseif (!empty($mysoc->logo)) {
    $spreadLogoFile = 'logos/' . $mysoc->logo;
}
$spreadLogoUrl = dol_strlen($spreadLogoFile)
    ? dol_buildpath('/saturne/utils/viewimage.php', 1) . '?modulepart=mycompany&entity=' . $conf->entity . '&file=' . urlencode($spreadLogoFile)
    : '';

// Retours vers l'application, reserves aux personnes connectees : un visiteur anonyme n'aurait
// qu'un ecran de connexion au bout du lien
$spreadCardUrl   = '';
$spreadMobileUrl = '';
if ($isLogged && !empty($objectsMetadata[$objectType]['create_url'])) {
    // Un plan de prevention ou un permis de feu verrouille ne se modifie plus
    $isLocked = (!empty($isDigiriskRiskObject) && isset($ppObject) && $ppObject->status == $ppObject::STATUS_LOCKED);

    if (!$isLocked) {
        $spreadCardUrl = dol_buildpath(str_replace('?action=create', '', $objectsMetadata[$objectType]['create_url']), 1) . '?id=' . $id;

        if (!empty($isDigiriskRiskObject)) {
            $spreadMobileUrl = dol_buildpath('/digiriskdolibarr/view/' . $ppElement . '/' . $ppElement . '_mobile_create.php', 1) . '?id=' . $id;
        }
    }
}
?>

<style>
body {
    background: #f5f5f5;
    font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
}

.public-card__container {
    max-width: 900px;
    margin: 20px auto;
    padding: 0;
    background: transparent;
}

/* Saturne pose width:100% + padding:2em sur ce conteneur, sans box-sizing et avec une
   specificite superieure a la regle ci-dessus : sur mobile il deborde et rogne tout ce qu'il
   contient (photos des risques, champs du formulaire d'inscription) */
.page-public-card .public-card__container {
    box-sizing: border-box;
    overflow-x: hidden;
}

.public-card__header {
    background: transparent;
    margin-bottom: 16px;
    overflow: visible;
}

.public-card__content {
    padding: 0;
}

.object-title-section {
    padding: 20px 0px;
    background: transparent;
    border-bottom: 2px solid #e5e5e5;
    font-size: 18px;
    font-weight: 500;
    color: #333;
    border-radius: 8px 8px 0 0;
}

.public-note-section {
    background: transparent;
    border-radius: 8px;
}

.public-note-header h3 {
    margin: 0 0 12px 0;
    color: #333;
    font-size: 14px;
    font-weight: 500;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.public-note-textarea {
    width: 100%;
    min-height: 60px;
    padding: 12px;
    border: 1px solid #d1d5db;
    border-radius: 6px;
    resize: vertical;
    font-family: inherit;
    font-size: 14px;
    box-sizing: border-box;
    background: white;
}

.public-note-textarea:focus {
    outline: none;
    border-color: #3b82f6;
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
}

.public-note-actions {
    margin-top: 12px;
    text-align: right;
}

.user-list-container {
    background: transparent;
}

.user-signature-item {
    background: transparent;
    border: 1px solid #e5e5e5;
    border-radius: 6px;
    margin-bottom: 8px;
    padding: 16px;
    transition: all 0.2s ease;
}

.user-signature-item:hover {
    border-color: #d1d5db;
    box-shadow: 0 1px 3px rgba(0,0,0,0.05);
}

.user-signature-item.signature-validated {
    border-color: #10b981;
    border-width: 2px;
}

.user-signature-item.signature-not-validated {
    border-color: #9ca3af;
    border-width: 2px;
}

.form-element label {
    display: block;
    margin-bottom: 6px;
    font-size: 12px;
    font-weight: 500;
    color: #666;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.input-with-actions {
    display: flex;
    align-items: center;
    gap: 12px;
}

.user-status {
    flex: 1;
    min-width: 250px;
}

.user-status select,
.user-status .select2-container {
    width: 100% !important;
}

.signature-status {
    display: flex;
    flex-direction: row;
    align-items: center;
    gap: 4px;
    min-width: 120px;
    width: 120px;
    text-align: center;
    justify-content: center;
}

.signature-status span:last-child {
    font-size: 11px;
    color: #666;
    line-height: 1.2;
    white-space: nowrap;
}

.signature-status i {
    font-size: 14px;
}

.signature-status .badge {
    margin-right: 2px;
}

.linked-files-section {
    background: transparent;
    margin: 16px 0;
}

/* Lien YouTube : la video se lit dans la page (public_spread_youtube_video.tpl.php), a la largeur de la
   page pour une video a lire, en vignettes pour une video proposee en lien */
.spread-video {
    margin: 0 0 16px;
    background: #fff;
    border-radius: 8px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
    overflow: hidden;
}

.spread-video__frame {
    position: relative;
    aspect-ratio: 16 / 9;
    background: #000;
}

.spread-video__frame iframe {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    border: 0;
}

.spread-video__label {
    display: flex;
    align-items: center;
    gap: 8px;
    margin: 0;
    padding: 10px 14px;
    font-size: 14px;
    font-weight: 600;
    color: #0f172a;
    overflow-wrap: anywhere;
}

.spread-video__label .fa-youtube {
    font-size: 18px;
    color: #ff0000;
}

.spread-videos {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(min(100%, 360px), 1fr));
    gap: 16px;
    margin: 16px 0;
}

.spread-videos .spread-video {
    margin: 0;
}

.linked-files-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 12px;
}

.file-box {
    display: flex;
    align-items: center;
    flex-direction: column;
    padding: 12px;
    border: 1px solid #e5e5e5;
    border-radius: 6px;
    background: transparent;
    gap: 12px;
    transition: all 0.2s ease;
    width: 100%;
}

.file-box:hover {
    border-color: #d1d5db;
    box-shadow: 0 1px 3px rgba(0,0,0,0.05);
}

.file-icon {
    font-size: 16px;
    width: 40px;
    height: 40px;
    display: flex;
    align-items: center;
    justify-content: center;
    text-align: center;
    color: #666;
    background: #f8f9fa;
    border-radius: 6px;
    border: 1px solid #e5e5e5;
}

.file-content {
    display: flex;
    align-items: center;
    gap: 8px;
}

.file-actions-container {
    display: flex;
    align-items: center;
    gap: 8px;
}

.file-content .wpeo-button i {
    color: white !important;
}

.file-name {
    font-weight: 400;
    margin-bottom: 6px;
    font-size: 13px;
    color: #333;
    word-break: break-word;
    line-height: 1.3;
    text-align: center;
    width: 100%;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    max-width: 200px;
}

.modal-spread {
    display: none;
    position: fixed;
    z-index: 9999;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0,0,0,0.4);
}

.modal-spread-content {
    background-color: white;
    margin: 5% auto;
    padding: 0;
    border-radius: 8px;
    width: 90%;
    max-width: 600px;
    max-height: 90vh;
    overflow: hidden;
    box-shadow: 0 4px 20px rgba(0,0,0,0.15);
    border: 1px solid #e5e5e5;
}

.modal-spread-header {
    padding: 16px 20px;
    border-bottom: 1px solid #e5e5e5;
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: transparent;
}

.modal-spread-header h3 {
    margin: 0;
    color: #333;
    font-size: 16px;
    font-weight: 500;
}

.close-modal-spread {
    cursor: pointer;
    font-size: 24px;
    font-weight: bold;
    color: #666;
    transition: color 0.2s ease;
    line-height: 1;
    padding: 4px;
    border-radius: 2px;
}

.close-modal-spread:hover {
    color: #ef4444;
}

.modal-spread-body {
    padding: 20px;
    background: white;
}

.signature-element {
    position: relative;
    display: flex;
    justify-content: center;
    align-items: center;
}

.canvas-signature {
    border: 2px dashed #d1d5db;
    border-radius: 6px;
    cursor: crosshair;
    background: white;
}

/* Single-person view (?sign= link), whatever the object: these rules used to live in the prevention plan
   template only. Without a CSS size, the canvas showed at the size of its bitmap, which Saturne sets to
   its width times the pixel ratio: three times the screen on a phone, and the strokes landed off it */
.pp-single-person { margin-top: 16px; }
.pp-inline-signature { margin: 12px 0; padding: 14px; background: #fff; border: 1px solid #e5e5e5; border-radius: 8px; }
.pp-inline-signature__title { display: flex; align-items: center; gap: 8px; font-size: 14px; font-weight: 600; color: #333; margin-bottom: 10px; }
.pp-inline-signature__title i { color: #3b82f6; }
.pp-inline-signature .signature-element { position: relative; display: block; }
.pp-inline-canvas { display: block; box-sizing: border-box; width: 100%; height: 200px; touch-action: none; }
.pp-inline-signature__actions { margin-top: 10px; text-align: right; }
.pp-invalid-link { display: flex; align-items: center; gap: 8px; margin: 16px 0; padding: 14px; font-size: 14px; font-weight: 600; color: #b91c1c; background: #fef2f2; border: 1px solid #fecaca; border-radius: 8px; }

.signature-erase {
    position: absolute;
    top: 8px;
    right: 8px;
    background: #ef4444 !important;
    border-color: #ef4444 !important;
    padding: 6px !important;
    border-radius: 4px;
    display: flex;
    justify-content: center;
    align-items: center;
    cursor: pointer;
    transition: all 0.2s ease;
}

.signature-erase:active {
    transform: scale(0.95);
}

.signature-erase i,
.remove-user-btn i {
    color: white !important;
}

.modal-spread-footer {
    padding: 16px 20px;
    border-top: 1px solid #e5e5e5;
    display: flex;
    justify-content: flex-end;
    gap: 8px;
    background: transparent;
}

.modal-spread-footer .wpeo-button {
    font-size: 14px;
    padding: 8px 16px;
}

@media (max-width: 768px) {
    .public-card__container {
        margin: 10px;
        overflow-x: hidden;
    }

    .user-signature-item {
        padding: 8px;
    }

    .input-with-actions {
        display: flex;
        flex-wrap: wrap;
        align-items: flex-start;
        gap: 4px;
    }

    .user-status {
        flex: 1;
        min-width: 140px;
        max-width: calc(100% - 140px);
        order: 1;
    }

    .user-status select,
    .user-status .select2-container {
        width: 100% !important;
    }

    .input-with-actions .wpeo-button {
        order: 2;
        flex-shrink: 0;
        flex: 0 0 auto;
        min-width: 35px;
        padding: 8px !important;
        font-size: 12px;
    }

    .signature-status {
        order: 3;
        width: 100%;
        margin-top: 8px;
        display: flex !important;
        flex-direction: row !important;
        justify-content: flex-start !important;
        align-items: center !important;
        gap: 8px !important;
        min-width: auto !important;
        text-align: left !important;
    }
    
    .linked-files-grid {
        grid-template-columns: 1fr;
    }

    .file-box {
        flex-direction: row;
        width: 100%;
        max-width: 100%;
        justify-content: flex-start;
        align-items: center;
        gap: 12px;
        padding: 16px;
        box-sizing: border-box;
        overflow: hidden;
    }

    .file-name {
        flex: 1;
        margin-bottom: 0;
        text-align: left;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        max-width: calc(100% - 120px);
        margin-left: 0;
        margin-right: 0;
        order: 2;
        min-width: 0;
    }

    .file-content {
        flex-shrink: 0;
        order: 3;
        width: 40px;
    }

    .file-actions-container {
        display: contents;
    }

    .file-icon {
        flex-shrink: 0;
        order: 1;
        width: 40px;
        height: 40px;
    }
}

.login-message {
    text-align: center;
    padding: 20px;
    background: #f8f9fa;
    border: 1px solid #dee2e6;
    border-radius: 8px;
    margin-top: 20px;
}

.login-message p {
    margin: 0;
    color: #6c757d;
    font-size: 16px;
}

.external-signatory {
    display: flex;
    flex-direction: column;
    gap: 2px;
}

.external-signatory__name {
    font-size: 14px;
    font-weight: 600;
    color: #333;
}

.external-signatory__contact {
    font-size: 12px;
    color: #666;
}

/* Phone number the server would refuse, flagged before the round trip */
input.spread-phone--invalid,
.public-register__field input.spread-phone--invalid,
.public-register__field input.spread-phone--invalid:focus {
    border-color: #dc2626;
    box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.1);
}

.quick-sign {
    background: white;
    border: 1px solid #e5e5e5;
    border-radius: 8px;
    padding: 20px;
    margin: 20px 0;
    box-shadow: 0 1px 3px rgba(0,0,0,0.05);
}

.quick-sign h3 {
    margin: 0 0 12px 0;
    color: #333;
    font-size: 16px;
    font-weight: 500;
    display: flex;
    align-items: center;
    gap: 8px;
}

.quick-sign p {
    margin: 0 0 16px 0;
    color: #666;
    font-size: 14px;
    line-height: 1.5;
}

.quick-sign-form {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.quick-sign-email-group {
    display: flex;
    gap: 8px;
    align-items: flex-end;
}

.quick-sign-email-field {
    flex: 1;
}

.quick-sign-email-field label {
    display: block;
    margin-bottom: 6px;
    font-size: 12px;
    font-weight: 500;
    color: #666;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.quick-sign-email-field input {
    width: 100%;
    padding: 10px 12px;
    border: 1px solid #d1d5db;
    border-radius: 6px;
    font-family: inherit;
    font-size: 14px;
    box-sizing: border-box;
    background: white;
}

.quick-sign-email-field input:focus {
    outline: none;
    border-color: #3b82f6;
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
}

.quick-sign-send-btn {
    flex-shrink: 0;
    min-width: 100px;
}

@media (max-width: 768px) {
    .quick-sign-email-group {
        flex-direction: column;
        align-items: stretch;
    }

    .quick-sign-send-btn {
        min-width: auto;
    }
}

/* En-tete : la page arrive par un lien brut, le logo et la raison sociale disent de qui elle vient */
/* Trois colonnes, les deux laterales de meme largeur : l'intitule reste au centre de la carte
   quels que soient la longueur du nom de la societe et la presence des boutons */
.spread-brand {
    display: grid;
    grid-template-columns: minmax(0, 1fr) auto minmax(0, 1fr);
    grid-template-areas: "identity title actions";
    align-items: center;
    gap: 12px;
    padding-bottom: 14px;
    border-bottom: 1px solid #e5e5e5;
}

.spread-brand__identity {
    grid-area: identity;
    display: flex;
    align-items: center;
    gap: 12px;
    min-width: 0;
}

.spread-brand__title {
    grid-area: title;
    text-align: center;
    font-weight: bold;
    font-size: 1.2em;
    color: #4a55d1;
    text-transform: uppercase;
}

/* Sur telephone, pas la place pour trois colonnes : l'intitule passe sur sa propre ligne */
@media (max-width: 600px) {
    .spread-brand {
        grid-template-columns: minmax(0, 1fr) auto;
        grid-template-areas:
            "identity actions"
            "title title";
    }
}

/* Ecran de succes d'un plan de prevention ou d'un permis de feu signe : la grande coche a gauche, le titre
   et l'objet a droite. Le texte peut retrecir (min-width: 0) et couper un mot trop long : sans cela, la
   colonne garde la largeur de son plus long mot et sort de la carte */
.success-screen {
    position: relative;
    background: white;
    border-radius: 12px;
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.05);
    padding: 50px 40px;
    margin-top: 40px;
    border: 1px solid #f1f5f9;
    font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
}

.success-screen__header {
    display: flex;
    align-items: flex-start;
    margin-bottom: 30px;
}

.success-screen__icon {
    position: relative;
    flex-shrink: 0;
    margin-right: 30px;
    margin-left: 10px;
}

.success-screen__text {
    flex: 1;
    min-width: 0;
    text-align: left;
    overflow-wrap: anywhere;
}

.success-screen__title {
    font-size: 32px;
    color: #0f172a;
    margin: 0 0 12px 0;
    font-weight: 700;
    font-family: inherit;
}

.success-screen__object {
    display: flex;
    align-items: center;
    font-size: 18px;
    color: #475569;
    margin-bottom: 12px;
}

/* Sur telephone, 100 px de coche et 40 px de marges a cote du titre ne laissent qu'environ 150 px au texte :
   la coche passe au-dessus, le titre et l'objet se centrent dessous, la carte se resserre */
@media (max-width: 600px) {
    .success-screen {
        padding: 30px 20px;
        margin-top: 24px;
    }

    .success-screen__header {
        flex-direction: column;
        align-items: center;
    }

    .success-screen__icon {
        margin: 0 0 20px 0;
    }

    .success-screen__text {
        text-align: center;
    }

    .success-screen__title {
        font-size: 24px;
    }

    .success-screen__object {
        justify-content: center;
        font-size: 16px;
    }
}

.spread-brand__logo {
    flex-shrink: 0;
    max-height: 44px;
    max-width: 140px;
    object-fit: contain;
}

.spread-brand__name {
    font-size: 15px;
    font-weight: 600;
    color: #334155;
}

.spread-brand__actions {
    grid-area: actions;
    justify-self: end;
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}

/* Boutons sans libelle : la cible tactile doit rester tenable au doigt, d'ou le carre de 38px */
.spread-back-link {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex: 0 0 auto;
    width: 38px;
    height: 38px;
    font-size: 15px;
    color: #334155;
    text-decoration: none;
    background: #fff;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
}

.spread-back-link:hover {
    color: #0f172a;
    border-color: #94a3b8;
}

/* Qui d'autre a pris connaissance du document : c'est le sujet meme de la diffusion */
.spread-signatories {
    margin-top: 16px;
    padding: 16px;
    background: #fff;
    border-radius: 8px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
}

.spread-signatories__header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    flex-wrap: wrap;
    padding-bottom: 10px;
    border-bottom: 1px solid #e5e5e5;
}

.spread-signatories__title {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 14px;
    font-weight: 700;
    color: #334155;
}

.spread-signatories__title i {
    color: #3b82f6;
}

.spread-signatories__count {
    font-size: 12px;
    font-weight: 600;
    color: #64748b;
}

/* Download of the PDF attendance sheet. The text colour is set on every state of the link: the link
   colour of the theme otherwise wins and leaves a dark blue text on the blue button */
.spread-signatories a.spread-signatories__download,
.spread-signatories a.spread-signatories__download:visited,
.spread-signatories a.spread-signatories__download:hover,
.spread-signatories a.spread-signatories__download:focus {
    color: #fff;
    text-decoration: none;
}

.spread-signatories a.spread-signatories__download {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 12px;
    font-size: 13px;
    font-weight: 600;
    background: #3b82f6;
    border-radius: 6px;
    box-shadow: 0 2px 4px rgba(59, 130, 246, 0.2);
    transition: background 0.15s;
}

.spread-signatories a.spread-signatories__download:hover,
.spread-signatories a.spread-signatories__download:focus {
    background: #2563eb;
}

.spread-signatories__empty {
    padding-top: 12px;
    font-size: 13px;
    color: #64748b;
}

.spread-signatories__list {
    list-style: none;
    margin: 0;
    padding: 0;
}

.spread-signatories__item {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px 0;
    font-size: 13px;
    color: #475569;
    border-bottom: 1px solid #f1f5f9;
}

.spread-signatories__item:last-child {
    border-bottom: none;
}

.spread-signatories__item i {
    flex-shrink: 0;
    color: #cbd5e1;
}

.spread-signatories__item--signed i {
    color: #16a34a;
}

.spread-signatories__name {
    flex: 1 1 auto;
    min-width: 0;
    font-weight: 600;
    color: #334155;
    overflow-wrap: anywhere;
}

.spread-signatories__status {
    flex-shrink: 0;
    font-size: 12px;
    color: #64748b;
}

/* Answers of one person, folded under their line: only rendered for a user allowed to read the object */
.spread-signatory-details {
    flex: 1 0 100%;
    font-size: 13px;
}

.spread-signatory-details__toggle {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 12px;
    font-weight: 600;
    color: #2563eb;
    cursor: pointer;
}

.spread-signatories__item .spread-signatory-details__toggle i {
    color: #2563eb;
}

.spread-signatory-details__chevron {
    font-size: 10px;
    transition: transform 0.15s;
}

.spread-signatory-details[open] .spread-signatory-details__chevron {
    transform: rotate(180deg);
}

.spread-signatory-details__count {
    padding: 0 7px;
    font-size: 11px;
    line-height: 18px;
    color: #fff;
    background: #2563eb;
    border-radius: 9px;
}

.spread-signatory-details__body {
    display: flex;
    flex-direction: column;
    gap: 10px;
    margin-top: 8px;
    padding: 10px 12px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 6px;
}

.spread-signatory-details__line {
    display: flex;
    flex-wrap: wrap;
    gap: 6px 15px;
    color: #475569;
}

.spread-signatories__item .spread-signatory-details__body i {
    color: #64748b;
}

.spread-signatory-details__cert-label {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 6px;
    font-weight: 600;
    color: #334155;
}

.spread-signatory-details__state {
    padding: 1px 8px;
    font-size: 11px;
    font-weight: 600;
    border-radius: 10px;
}

.spread-signatory-details__state--provided {
    color: #166534;
    background: #dcfce7;
}

.spread-signatory-details__state--missing {
    color: #991b1b;
    background: #fee2e2;
}

.spread-signatory-details__state--none,
.spread-signatory-details__state--not-concerned {
    color: #475569;
    background: #e2e8f0;
}

.spread-signatory-details__files {
    margin: 6px 0 0;
    padding: 0 0 0 22px;
    list-style: none;
}

.spread-signatory-details__files a {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    max-width: 100%;
    color: #2563eb;
    overflow-wrap: anywhere;
}

/* Photos side by side, the other documents keep one line each */
.spread-signatory-details__files .spread-signatory-details__photo {
    display: inline-block;
    margin: 0 8px 8px 0;
    vertical-align: top;
}

.spread-signatory-details__photo img {
    display: block;
    width: 120px;
    height: 90px;
    object-fit: cover;
    border: 1px solid #e5e7eb;
    border-radius: 6px;
}

/* Deux carres de 38px tiennent a cote du logo meme sur un telephone : plus besoin de les passer
   sur une ligne a eux comme le faisaient les boutons avec libelle */
</style>

<?php
$isSignedPreventionPlan = (!empty($isDigiriskRiskObject) && !empty($signSignatory) && $signSignatory->status == DoliletterSpreadSignature::STATUS_SIGNED);

// Le type de l'objet diffuse vient des metadonnees Saturne (tache, document unique...), qui chargent
// aussi la langue de l'objet. Saturne remplit toujours 'langs', vide quand l'objet n'en declare pas :
// la classe de l'objet prend alors le relais
$spreadObjectType = $langs->transnoentities(!empty($objectsMetadata[$objectType]['langs']) ? $objectsMetadata[$objectType]['langs'] : ucfirst($objectsMetadata[$objectType]['object']->element));

// Le libelle de l'objet suit ce qui est diffuse : plan de prevention ou permis de feu, sinon le type
// de l'objet. Sans lui, les phrases d'accueil s'arretaient sur « ce : » pour tout autre objet
$spreadObjectName = dol_strtolower(!empty($ppTexts['objectName']) ? $langs->transnoentities($ppTexts['objectName']) : $spreadObjectType);

// Un objet sans libelle (le document unique n'en a pas) se nomme par sa reference
$spreadObjectTitle = !empty($objectLabel) ? $objectLabel : $objectRef;
?>
<div class="public-card__container" data-public-interface="true">

    <div class="public-card__header">
        <div class="public-card__content">
            <div class="spread-brand">
                <div class="spread-brand__identity">
                    <?php if (dol_strlen($spreadLogoUrl)) { ?>
                    <img class="spread-brand__logo" src="<?php echo $spreadLogoUrl; ?>" alt="<?php echo dol_escape_htmltag($mysoc->name); ?>">
                    <?php } ?>
                    <span class="spread-brand__name"><?php echo dol_escape_htmltag($mysoc->name); ?></span>
                </div>

                <span class="spread-brand__title">
                    <?php echo dol_escape_htmltag($spreadObjectType); ?>
                </span>

                <?php if (dol_strlen($spreadCardUrl) || dol_strlen($spreadMobileUrl)) { ?>
                <!-- Deux icones sans texte : le crayon pour modifier le plan, la fleche pour
                     revenir dans Dolibarr. Sans libelle visible, l'intitule doit rester porte par
                     title et aria-label, sinon le bouton ne dit plus rien au survol ni au lecteur
                     d'ecran -->
                <div class="spread-brand__actions">
                    <?php if (dol_strlen($spreadMobileUrl)) {
                        $spreadEditLabel = $langs->trans('SpreadEditPlan');
                    ?>
                    <a class="spread-back-link" href="<?php echo $spreadMobileUrl; ?>" title="<?php echo dol_escape_htmltag($spreadEditLabel); ?>" aria-label="<?php echo dol_escape_htmltag($spreadEditLabel); ?>">
                        <i class="fas fa-edit"></i>
                    </a>
                    <?php } ?>
                    <?php if (dol_strlen($spreadCardUrl)) {
                        $spreadBackLabel = $langs->trans('SpreadBackToDolibarr');
                    ?>
                    <a class="spread-back-link" href="<?php echo $spreadCardUrl; ?>" title="<?php echo dol_escape_htmltag($spreadBackLabel); ?>" aria-label="<?php echo dol_escape_htmltag($spreadBackLabel); ?>">
                        <i class="fas fa-arrow-left"></i>
                    </a>
                    <?php } ?>
                </div>
                <?php } ?>
            </div>

            <?php if (!($isSignedPreventionPlan && empty(GETPOST('hide_success')))) { ?>
            <div class="object-title-section">
                <?php
                // Un visiteur anonyme n'a rien a faire d'un lien vers la fiche : il n'y accede pas
                echo ($isLogged ? $objectsMetadata[$objectType]['object']->getNomUrl(1) : dol_escape_htmltag($objectRef)) . (!empty($objectLabel) ? ' - ' . dol_escape_htmltag($objectLabel) : '');
                ?>
            </div>
            <?php } ?>

            <?php require __DIR__ . '/public_spread_steps.tpl.php'; ?>



            <?php $registerUrl = dol_buildpath('/doliletter/public/spread/add_spread.php', 1) . '?id=' . $id . '&object_type=' . $objectType; ?>
            <?php if ($isSignedPreventionPlan && empty(GETPOST('hide_success'))) { ?>
        <!-- SUCCESS SCREEN -->
        <div class="success-screen">
            <a href="javascript:void(0)" onclick="window.location.href = window.location.href + (window.location.href.indexOf('?') > -1 ? '&' : '?') + 'hide_success=1'; return false;" style="position: absolute; top: 20px; right: 25px; color: #64748b; font-size: 20px; text-decoration: none;"><i class="fas fa-times"></i></a>

            <div class="success-screen__header">
                <!-- Huge Check Icon on the left -->
                <div class="success-screen__icon">
                    <div style="display: inline-flex; align-items: center; justify-content: center; width: 100px; height: 100px; background-color: #22c55e; border-radius: 50%; color: white; font-size: 50px; box-shadow: 0 10px 20px rgba(34, 197, 94, 0.3);">
                        <i class="fas fa-check"></i>
                    </div>
                    <!-- sparkles -->
                    <div style="position: absolute; top: 15px; left: -20px; width: 12px; height: 4px; background: #22c55e; border-radius: 2px; transform: rotate(-30deg);"></div>
                    <div style="position: absolute; top: 35px; left: -30px; width: 10px; height: 3px; background: #22c55e; border-radius: 2px; transform: rotate(-15deg);"></div>
                    <div style="position: absolute; top: 15px; right: -20px; width: 12px; height: 4px; background: #22c55e; border-radius: 2px; transform: rotate(30deg);"></div>
                    <div style="position: absolute; top: 35px; right: -30px; width: 10px; height: 3px; background: #22c55e; border-radius: 2px; transform: rotate(15deg);"></div>
                </div>
                
                <!-- Title and Desc on the right -->
                <div class="success-screen__text">
                    <h1 class="success-screen__title"><?php echo $langs->trans('SpreadObjectSignedTitle', dol_ucfirst($spreadObjectName)); ?></h1>
                    <div class="success-screen__object">
                        <i class="far fa-file-alt" style="margin-right: 12px; font-size: 22px; color: #94a3b8;"></i>
                        <?php echo dol_escape_htmltag($objectRef . (!empty($objectLabel) ? ' - ' . $objectLabel : '')); ?>
                    </div>
                    <p style="font-size: 15px; color: #475569; margin: 0; line-height: 1.6; max-width: 600px;">
                        <?php echo $langs->trans('SpreadObjectSignedText', $spreadObjectName); ?>
                    </p>
                </div>
            </div>

            <!-- Stats row -->
            <div style="display: flex; flex-wrap: wrap; justify-content: space-between; border: 1px solid #e2e8f0; border-radius: 12px; margin-bottom: 30px; padding: 25px 0; background: #ffffff; box-shadow: 0 2px 10px rgba(0,0,0,0.01);">
                
                <!-- 1: Référence -->
                <div style="flex: 1; min-width: 150px; border-right: 1px solid #f1f5f9; padding: 0 15px; text-align: center;">
                    <div style="width: 45px; height: 45px; background: #f0fdf4; border-radius: 50%; color: #16a34a; font-size: 20px; display: inline-flex; align-items: center; justify-content: center; margin-bottom: 12px;">
                        <i class="fas fa-file-signature"></i>
                    </div>
                    <div style="font-size: 12px; font-weight: 700; color: #166534; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 8px;"><?php echo $langs->trans('SpreadSuccessReference'); ?></div>
                    <div style="font-size: 15px; color: #0f172a; font-weight: 600; white-space: nowrap;"><?php echo dol_escape_htmltag($objectRef); ?></div>
                </div>

                <!-- 2: Intervenant -->
                <div style="flex: 1; min-width: 150px; border-right: 1px solid #f1f5f9; padding: 0 15px; text-align: center;">
                    <div style="width: 45px; height: 45px; background: #f0fdf4; border-radius: 50%; color: #16a34a; font-size: 20px; display: inline-flex; align-items: center; justify-content: center; margin-bottom: 12px;">
                        <i class="fas fa-user"></i>
                    </div>
                    <div style="font-size: 12px; font-weight: 700; color: #166534; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 8px;"><?php echo $langs->trans('SpreadSuccessAttendee'); ?></div>
                    <div style="font-size: 15px; color: #0f172a; font-weight: 600; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; max-width: 100%;"><?php echo dol_escape_htmltag($signSignatory->firstname . ' ' . $signSignatory->lastname); ?></div>
                </div>

                <!-- 3: Date de signature -->
                <div style="flex: 1; min-width: 150px; border-right: 1px solid #f1f5f9; padding: 0 15px; text-align: center;">
                    <div style="width: 45px; height: 45px; background: #f0fdf4; border-radius: 50%; color: #16a34a; font-size: 20px; display: inline-flex; align-items: center; justify-content: center; margin-bottom: 12px;">
                        <i class="far fa-calendar-alt"></i>
                    </div>
                    <div style="font-size: 12px; font-weight: 700; color: #166534; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 8px;"><?php echo $langs->trans('SignatureDate'); ?></div>
                    <div style="font-size: 15px; color: #0f172a; font-weight: 600; white-space: nowrap;"><?php echo $langs->trans('SpreadDateAtHour', dol_print_date($signSignatory->signature_date, 'day', 'tzuserrel'), dol_print_date($signSignatory->signature_date, 'hour', 'tzuserrel')); ?></div>
                </div>

                <!-- 4: Statut -->
                <div style="flex: 1; min-width: 150px; padding: 0 15px; text-align: center;">
                    <div style="width: 45px; height: 45px; background: #f0fdf4; border-radius: 50%; color: #16a34a; font-size: 20px; display: inline-flex; align-items: center; justify-content: center; margin-bottom: 12px;">
                        <i class="fas fa-check-square"></i>
                    </div>
                    <div style="font-size: 12px; font-weight: 700; color: #166534; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 8px;"><?php echo $langs->trans('SpreadSuccessStatus'); ?></div>
                    <div style="display: inline-block; background: #dcfce7; color: #166534; padding: 6px 16px; border-radius: 20px; font-size: 14px; font-weight: 600;"><i class="fas fa-check" style="margin-right:6px;"></i><?php echo $langs->trans('Signed'); ?></div>
                </div>

            </div>

            <!-- Etapes suivantes -->
            <div style="text-align: left; margin-bottom: 30px;">
                <div style="display: flex; align-items: center; color: #2563eb; font-weight: 700; font-size: 13px; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 15px;">
                    <div style="width: 20px; height: 20px; background: #2563eb; color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 12px; margin-right: 8px;">
                        <i class="fas fa-info"></i>
                    </div>
                    <?php echo $langs->trans('SpreadNextStepsTitle'); ?>
                </div>
                
                <div style="display: flex; align-items: center; justify-content: space-between; border: 1px solid #e2e8f0; border-radius: 10px; padding: 25px 20px; flex-wrap: wrap;">
                    
                    <div style="display: flex; align-items: center; gap: 15px; flex: 1; min-width: 150px; margin: 10px 0;">
                        <div style="width: 50px; height: 50px; border-radius: 50%; border: 1.5px solid #1e3a8a; color: #1e3a8a; display: flex; align-items: center; justify-content: center; font-size: 20px; flex-shrink: 0;"><i class="fas fa-user-friends"></i></div>
                        <div style="font-size: 13px; color: #0f172a; font-weight: 500; line-height: 1.4;"><?php echo $langs->trans('SpreadNextStepInformOthers'); ?></div>
                    </div>
                    <div style="color: #0f172a; font-size: 16px; margin: 0 10px; font-weight: bold;"><i class="fas fa-chevron-right"></i></div>
                    
                    <div style="display: flex; align-items: center; gap: 15px; flex: 1; min-width: 150px; margin: 10px 0;">
                        <div style="width: 50px; height: 50px; border-radius: 50%; border: 1.5px solid #2563eb; color: #2563eb; display: flex; align-items: center; justify-content: center; font-size: 20px; flex-shrink: 0; background: #eff6ff;"><i class="fas fa-file-alt"></i></div>
                        <div style="font-size: 13px; color: #0f172a; font-weight: 500; line-height: 1.4;"><?php echo $langs->trans('SpreadNextStepFollowObject', $spreadObjectName); ?></div>
                    </div>
                    <div style="color: #0f172a; font-size: 16px; margin: 0 10px; font-weight: bold;"><i class="fas fa-chevron-right"></i></div>
                    
                    <div style="display: flex; align-items: center; gap: 15px; flex: 1; min-width: 150px; margin: 10px 0;">
                        <div style="width: 50px; height: 50px; border-radius: 50%; border: 1.5px solid #1e3a8a; color: #1e3a8a; display: flex; align-items: center; justify-content: center; font-size: 20px; flex-shrink: 0;"><i class="fas fa-shield-alt"></i></div>
                        <div style="font-size: 13px; color: #0f172a; font-weight: 500; line-height: 1.4;"><?php echo $langs->trans('SpreadNextStepApplyMeasures'); ?></div>
                    </div>
                    <div style="color: #0f172a; font-size: 16px; margin: 0 10px; font-weight: bold;"><i class="fas fa-chevron-right"></i></div>
                    
                    <div style="display: flex; align-items: center; gap: 15px; flex: 1; min-width: 150px; margin: 10px 0;">
                        <div style="width: 50px; height: 50px; border-radius: 50%; border: 1.5px solid #1e3a8a; color: #1e3a8a; display: flex; align-items: center; justify-content: center; font-size: 20px; flex-shrink: 0;"><i class="fas fa-clipboard-check"></i></div>
                        <div style="font-size: 13px; color: #0f172a; font-weight: 500; line-height: 1.4;"><?php echo $langs->trans('SpreadNextStepCarryOutActions'); ?></div>
                    </div>
                </div>
            </div>

            <!-- Actions -->
            <div style="display: flex; justify-content: center; gap: 20px; flex-wrap: wrap;">
                <a href="javascript:void(0)" onclick="window.location.href = window.location.href + (window.location.href.indexOf('?') > -1 ? '&' : '?') + 'hide_success=1'; return false;" style="font-size: 15px; padding: 12px 28px; border: 1px solid #1e40af; color: #1e40af; background: white; border-radius: 6px; text-decoration: none; display: inline-flex; align-items: center; font-weight: 600; cursor: pointer;">
                    <i class="far fa-file-alt" style="margin-right: 10px; font-size: 18px;"></i> <?php echo $langs->trans('SpreadSeeObject', $spreadObjectName); ?>
                </a>
                
                <a href="<?php echo $registerUrl; ?>" style="font-size: 15px; padding: 12px 28px; background: #0135b6; border: none; color: white; border-radius: 6px; text-decoration: none; display: inline-flex; align-items: center; font-weight: 600; box-shadow: 0 4px 6px -1px rgba(1, 53, 182, 0.3);">
                    <i class="fas fa-user-plus" style="margin-right: 10px; font-size: 18px;"></i> <?php echo $langs->trans('SpreadAddNewAttendee'); ?>
                </a>
            </div>
            <script>
                if ('scrollRestoration' in history) {
                    history.scrollRestoration = 'manual';
                }
                window.scrollTo(0, 0);
            </script>
        </div>
    <?php } ?>
            <?php
            // Une fois signe, le document reste sous l'ecran de succes. Sinon il ouvre l'etape de
            // lecture, apres la personne qui signe et les documents qu'on lui demande.
            if ($isSignedPreventionPlan && empty(GETPOST('hide_success')) && !empty($linkedFilesFavorite)) {
                require __DIR__ . '/public_spread_featured_documents.tpl.php';
            } ?>
<?php if (!($isSignedPreventionPlan && empty(GETPOST('hide_success')))) { ?>
    <div id="spread-step-who" class="spread-steps__anchor"></div>
    <?php if (!$isLogged) { ?>
        <?php if (!empty($publicRegisterEnabled) && empty($sign)) {
            require __DIR__ . '/public_spread_register.tpl.php';
        } ?>

        <?php if (getDolGlobalInt('DOLILETTER_SPREAD_QUICK_SIGN') && empty($sign)) { ?>
        <div class="quick-sign">
            <h3>
                <i class="fas fa-paper-plane"></i>
                <?php echo $langs->trans('QuickSignature'); ?>
            </h3>
            <p><?php echo $langs->trans('SpreadQuickSignatureInfo') ?></p>
            <div class="quick-sign-form">
                <div class="quick-sign-email-group">
                    <div class="quick-sign-email-field">
                        <label for="quick-sign-email"><?php echo $langs->trans('Email'); ?></label>
                        <input type="email" id="quick-sign-email" class="quick-sign-email-input" placeholder="<?php echo dol_escape_htmltag($langs->transnoentities('SpreadEmailPlaceholder')); ?>" required>
                    </div>
                    <button type="button" class="wpeo-button button-blue quick-sign-send-btn">
                        <i class="fas fa-paper-plane"></i>
                        <?php echo $langs->trans('Send'); ?>
                    </button>
                </div>
            </div>
        </div>
        <?php } ?>
    <?php } ?>
    <?php if (!empty($signSignatory)) { ?>
        <div class="pp-single-person-welcome" style="margin-bottom: 25px; border: 1px solid #e2e8f0; border-radius: 12px; padding: 25px; background: white; box-shadow: 0 2px 8px rgba(0,0,0,0.02);">
            <?php // Registered with an email or a phone only: greet them with it rather than with nothing
            $signSignatoryGreeting = doliletter_spread_get_signatory_name($signSignatory) ?: ($signSignatory->email ?: $signSignatory->phone); ?>
            <p style="font-size: 16px; margin-bottom: 15px;"><?php echo $langs->trans('SpreadHello'); ?> <strong><?php echo dol_escape_htmltag($signSignatoryGreeting); ?></strong></p>
            
            <?php if (empty($signSignatory->signature)) { ?>
            <p style="font-size: 15px; margin-bottom: 15px; line-height: 1.5;">
                <?php echo $langs->trans('SpreadRegisteredOnObject', $spreadObjectName); ?><br>
                <strong><?php echo dol_escape_htmltag($spreadObjectTitle); ?></strong>
            </p>
                <?php if (!empty($ppRisks)) { ?>
                <div class="pp-mandatory-pending pp-risks-pending <?php echo empty($ppPendingRisks) ? 'hidden' : ''; ?>" style="font-size: 15px; color: #b91c1c; background: #fef2f2; padding: 15px; border-radius: 8px; border: 1px solid #fecaca; margin-top: 15px;">
                    <i class="fas fa-exclamation-circle" style="margin-right: 8px;"></i>
                    <?php echo $langs->trans($ppTexts['toRead'], count($ppRisks)); ?><br>
                    <span style="display: block; margin-top: 8px; font-weight: 600;"><?php echo $langs->trans($ppTexts['remaining']); ?> <span class="pp-risks-pending__count"><?php echo count($ppPendingRisks); ?></span>/<?php echo count($ppRisks); ?></span>
                </div>
                <?php } ?>
            <?php } else { ?>
            <p style="font-size: 15px; margin-bottom: 15px; line-height: 1.5;">
                <?php echo $langs->trans('SpreadViewingObject', $spreadObjectName); ?><br>
                <strong><?php echo dol_escape_htmltag($spreadObjectTitle); ?></strong>
            </p>
            <div style="font-size: 15px; color: #166534; background: #f0fdf4; padding: 15px; border-radius: 8px; border: 1px solid #bbf7d0; margin-top: 15px;">
                <i class="fas fa-check-circle" style="margin-right: 8px;"></i>
                <?php echo $langs->trans('SpreadYouSignedOn', dol_print_date($signSignatory->signature_date, 'dayhour', 'tzuserrel')); ?>
            </div>
            <?php } ?>
        </div>
    <?php } ?>
            <?php if (!empty($permissiontoadd) && empty($sign)) {
                $hasUnsigned = false;
                if (!empty($signatories) && is_array($signatories)) {
                    foreach ($signatories as $s) {
                        if (empty($s->signature)) {
                            $hasUnsigned = true;
                            break;
                        }
                    }
                }
                $addBtnClass = $hasUnsigned ? "button-disable" : "";
                $addBtnAttr = $hasUnsigned ? 'disabled="disabled" title="' . dol_escape_htmltag($langs->transnoentities('SpreadValidatePendingSignatureFirst')) . '"' : '';
            ?>
                <div class="add-user-section tabsAction" style="display: flex; gap: 10px; margin-bottom: 15px;">
                    <button type="button" class="wpeo-button button-blue add-user-btn <?php echo $addBtnClass; ?>" data-type="internal" <?php echo $addBtnAttr; ?>>
                        <i class="fas fa-plus"></i> <?php echo $langs->trans('SpreadAddInternalSignatory'); ?>
                    </button>
                    <button type="button" class="wpeo-button button-blue add-user-btn <?php echo $addBtnClass; ?>" data-type="external" <?php echo $addBtnAttr; ?>>
                        <i class="fas fa-plus"></i> <?php echo $langs->trans('SpreadAddExternalSignatory'); ?>
                    </button>
                    <button type="button" class="wpeo-button button-blue copy-link-btn" style="padding: 8px 12px; font-size: 0.9em;" title="<?php echo dol_escape_htmltag($langs->trans('CopyLink')); ?>" onclick="navigator.clipboard.writeText(window.location.href).then(function() { $.jnotify('<?php echo dol_escape_js($langs->trans('LinkCopiedToClipboard')); ?>', 'success'); });">
                        <i class="fas fa-copy"></i>
                    </button>
                </div>
            <?php } ?>


            <?php if (!empty($permissiontoadd) && empty($sign)) { ?>
            <div class="user-list-container">
                <div class="user-signatures-list" id="userSignaturesList">
                    <!-- Utilisateurs pré-signés par défaut -->


                    <?php

                    // If there are already added signatories, display them
                    $signatories = array_reverse($signatories, true);

                    // Rows of a signatory to add, kept as templates: nothing is saved until the person is
                    // chosen (internal) or filled in and validated (external)
                    $newSignatoryRows = [];
                    foreach (['user', DOLILETTER_SPREAD_EXTERNAL_ELEMENT_TYPE] as $newSignatoryElementType) {
                        $newSignatoryRow               = new DoliletterSpreadSignature($db);
                        $newSignatoryRow->id           = 0;
                        $newSignatoryRow->element_type = $newSignatoryElementType;
                        $newSignatoryRows[]            = $newSignatoryRow;
                    }

                    // One person signs at a time: the manager adds someone, has them sign, then adds the
                    // next one. Several people waiting (a safety talk adds all its attendees at once) gave
                    // as many sign buttons, here and at the bottom of the page. Only the first one waiting
                    // shows here; the others stay in the list of signatories below and come up in turn.
                    $currentSignatories = [];
                    foreach ($signatories as $signatoryItem) {
                        if (empty($signatoryItem->signature)) {
                            $currentSignatories[] = $signatoryItem;
                            break;
                        }
                    }

                    foreach (array_merge($newSignatoryRows, $currentSignatories) as $signatoryItem) {
                        $isNewSignatory = empty($signatoryItem->id);
                        // A signatory registered from the public page carries their own identity, no Dolibarr user behind it
                        $isExternalSignatory = ($signatoryItem->element_type == DOLILETTER_SPREAD_EXTERNAL_ELEMENT_TYPE);
                        $isSignatoryReady = false;
                        $isEmailReady = false;
                        if ($isExternalSignatory) {
                            $isSignatoryReady = true;
                            if ($confExtFirstnameMandatory && trim((string) $signatoryItem->firstname) === '') $isSignatoryReady = false;
                            if ($confExtLastnameMandatory && trim((string) $signatoryItem->lastname) === '') $isSignatoryReady = false;
                            if ($confExtEmailMandatory && trim((string) $signatoryItem->email) === '') $isSignatoryReady = false;
                            if ($confExtPhoneMandatory && trim((string) $signatoryItem->phone) === '') $isSignatoryReady = false;
                            if (!doliletter_spread_is_valid_phone((string) $signatoryItem->phone)) $isSignatoryReady = false;
                            $isEmailReady = (trim((string) $signatoryItem->email) !== '');
                        } else {
                            $isSignatoryReady = (!empty($signatoryItem->element_id) && $signatoryItem->element_id != -1);
                            $isEmailReady = $isSignatoryReady;
                        }
                        if (empty($signatoryItem->signature)) {
                        ?>
                        <?php if ($isNewSignatory) { ?>
                        <template id="spread-new-signatory-<?php echo $isExternalSignatory ? 'external' : 'internal'; ?>">
                        <?php } ?>
                        <div class="user-signature-item signature-not-validated<?php echo $isNewSignatory ? ' user-signature-item--new' : ''; ?>" data-user-index="<?php echo $signatoryItem->id; ?>" data-signatory-name="<?php echo dol_escape_htmltag(doliletter_spread_get_signatory_name($signatoryItem) ?: ($signatoryItem->email ?: (string) $signatoryItem->phone)); ?>">
                            <div class="user-info">
                                <div class="form-row">
                                    <div class="form-element">
                                        <label for="attendant_user"><?php echo $langs->trans('User'); ?></label>
                                        <div class="input-with-actions">
                                            <div class="user-status">
                                                <?php if ($isExternalSignatory) { ?>
                                                    <div class="external-signatory">
                                                        <?php if (empty($permissiontoadd)) { ?>
                                                            <span class="external-signatory__name"><?php echo dol_escape_htmltag(doliletter_spread_get_signatory_name($signatoryItem)); ?></span>
                                                            <span class="external-signatory__contact"><?php echo dol_escape_htmltag($signatoryItem->email); ?><?php echo dol_strlen($signatoryItem->phone) ? ' - ' . dol_escape_htmltag($signatoryItem->phone) : ''; ?></span>
                                                        <?php } else { ?>
                                                            <div style="display: flex; flex-direction: column; gap: 8px;">
                                                                <div style="display: flex; gap: 8px;">
                                                                    <?php if ($confExtFirstnameVisible) { ?>
                                                                    <input type="text" class="external-signatory-input" data-field="first_name" <?php echo $confExtFirstnameMandatory ? 'required data-mandatory="1"' : ''; ?> value="<?php echo dol_escape_htmltag($signatoryItem->firstname); ?>" placeholder="<?php echo $langs->trans('Firstname') . ($confExtFirstnameMandatory ? ' *' : ''); ?>" style="width: 50%;">
                                                                    <?php } ?>
                                                                    <?php if ($confExtLastnameVisible) { ?>
                                                                    <input type="text" class="external-signatory-input" data-field="last_name" <?php echo $confExtLastnameMandatory ? 'required data-mandatory="1"' : ''; ?> value="<?php echo dol_escape_htmltag($signatoryItem->lastname); ?>" placeholder="<?php echo $langs->trans('Lastname') . ($confExtLastnameMandatory ? ' *' : ''); ?>" style="width: 50%;">
                                                                    <?php } ?>
                                                                </div>
                                                                <div style="display: flex; gap: 8px;">
                                                                    <?php if ($confExtEmailVisible) { ?>
                                                                    <input type="email" class="external-signatory-input" data-field="email" <?php echo $confExtEmailMandatory ? 'required data-mandatory="1"' : ''; ?> value="<?php echo dol_escape_htmltag($signatoryItem->email); ?>" placeholder="<?php echo $langs->trans('Email') . ($confExtEmailMandatory ? ' *' : ''); ?>" style="width: 50%;">
                                                                    <?php } ?>
                                                                    <?php if ($confExtPhoneVisible) { ?>
                                                                    <input type="tel" class="external-signatory-input<?php echo doliletter_spread_is_valid_phone((string) $signatoryItem->phone) ? '' : ' spread-phone--invalid'; ?>" data-field="phone" <?php echo $confExtPhoneMandatory ? 'required data-mandatory="1"' : ''; ?> value="<?php echo dol_escape_htmltag($signatoryItem->phone); ?>" placeholder="<?php echo $langs->trans('Phone') . ($confExtPhoneMandatory ? ' *' : ''); ?>" style="width: 50%;">
                                                                    <?php } ?>
                                                                </div>
                                                            </div>
                                                        <?php } ?>
                                                    </div>
                                                <?php } else {
                                                    print $form->select_dolusers(empty($signatoryItem->element_id) ? -1 : $signatoryItem->element_id, 'attendant_user_' . $signatoryItem->id, 1, [], 0, '', '', $conf->entity, 0, 0, '', 0, '', 'minwidth150 widthcentpercentminusx user-select-small', 1);
                                                } ?>
                                            </div>
                                            <?php if (!$isNewSignatory) { ?>
                                            <div class="signature-status">
                                                <span class="badge badge-dot badge-status<?php echo $isSignatoryReady ? '1' : '0' ?> badge-status"></span>
                                                <i class="fas fa-signature"></i>
                                                <span>jj/mm/aaaa --:--</span>
                                            </div>
                                            <button type="button" class="wpeo-button button-<?php echo $isSignatoryReady ? 'primary' : 'disable' ?> sign-btn">
                                                <i class="fas fa-signature"></i>
                                            </button>
                                            <?php } ?>
                                            <?php if (!empty($permissiontoadd)) { ?>
                                                <?php if (!$isNewSignatory) { ?>
                                            <button type="button" class="wpeo-button button-<?php echo $isEmailReady ? 'primary' : 'disable' ?> send-email-btn" <?php echo $isEmailReady ? '' : 'disabled'; ?>>
                                                <i class="fas fa-paper-plane"></i>
                                            </button>
                                                <?php } elseif ($isExternalSignatory) { ?>
                                            <button type="button" class="wpeo-button button-disable validate-new-signatory-btn" disabled title="<?php echo dol_escape_htmltag($langs->trans('Validate')); ?>">
                                                <i class="fas fa-check"></i>
                                            </button>
                                                <?php } ?>
                                            <button type="button" class="wpeo-button button-red remove-user-btn">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                            <?php } ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                    <?php
                    // Prevention plan:                    // Prevention plan: one photo per required certification (document) for this signatory
                    if (!$isNewSignatory && !empty($isDigiriskRiskObject) && !empty($ppCertifications)) {
                        print '<div class="pp-signatory-media-row" style="border-top: 1px dashed #e5e5e5; margin-top: 10px; padding-top: 10px;">';
                        print '<div class="pp-signatory-media-row__label"><i class="fas fa-id-badge"></i> ' . $langs->trans('SpreadSendRequestedElements') . '</div>';
                        $certSignatoryId = $signatoryItem->id;
                        require __DIR__ . '/digiriskdolibarr_signatory_certs.tpl.php';
                        print '</div>';
                    }
                    ?>
                        </div> <!-- close user-signature-item -->
                        <?php if ($isNewSignatory) { ?>
                        </template>
                        <?php } ?>
                    <?php
                        } // close if (empty($signatoryItem->signature))
                    } // close foreach
                    ?>

                </div>

                
            </div>
            <?php } ?>
        </div>
    </div>

            <?php if (!empty($signSignatory) && !empty($isDigiriskRiskObject) && !empty($ppCertifications)) { ?>
            <!-- Single-person view: this signatory's certification documents (their signature is at the bottom) -->
            <div class="pp-single-person">
                <?php
                $certSignatoryId = $signSignatory->id;
                require __DIR__ . '/digiriskdolibarr_signatory_certs.tpl.php';
                ?>
            </div>
            <?php } ?>

            <!-- Lecture : le document mis en avant, les liens et fichiers joints, puis les risques a
                 prendre en compte -->
            <div id="spread-step-read" class="spread-steps__anchor"></div>
            <?php if (!empty($linkedFilesFavorite)) {
                require __DIR__ . '/public_spread_featured_documents.tpl.php';
            } ?>

            <?php if (!empty($linkedLinksFavorite)) { ?>
                <div class="linked-links-section">
                    <?php foreach ($linkedLinksFavorite as $link) {
                        $youtubeEmbedUrl = doliletter_spread_get_youtube_embed_url((string) $link->url);
                        if ($youtubeEmbedUrl !== '') {
                            $youtubeLabel = (string) $link->label;
                            require __DIR__ . '/public_spread_youtube_video.tpl.php';
                        } else { ?>
                            <object
                                name="objectpreview"
                                data="<?php echo htmlspecialchars($link->url); ?>"
                                type="<?php echo dol_mimetype($link->url); ?>"
                                width="100%"
                                height="600px"
                                param="noparam">
                            </object>
                        <?php } ?>
                    <?php } ?>
                </div>
            <?php } ?>

            <!-- Linked Files Section -->
            <?php if (!empty($linkedFiles)) { ?>
            <div class="linked-files-section">
                <div class="linked-files-grid">
                    <?php foreach ($linkedFiles as $file) { 
                        $downloadUrl = DOL_URL_ROOT . '/document.php?hashp=' . urlencode($file->share);
                        $fileExtension = strtolower(pathinfo($file->filename, PATHINFO_EXTENSION));
                        $iconClass = doliletter_spread_get_file_icon($fileExtension);
                    ?>
                    <div class="file-box">
                        <div class="file-name" title="<?php echo htmlspecialchars($file->filename); ?>">
                            <?php echo htmlspecialchars($file->filename); ?>
                        </div>
                        <div class="file-actions-container">
                            <div class="file-icon">
                                <i class="<?php echo $iconClass; ?>"></i>
                            </div>
                            <div class="file-content">
                                <a href="<?php echo $downloadUrl; ?>" target="_blank" class="wpeo-button">
                                    <i class="fas fa-download"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                    <?php } ?>
                </div>
            </div>
            <?php } ?>

            <!-- Videos et liens proposes en lien : avec les fichiers a telecharger, avant la signature, pour
                 etre consultes avant de signer et non decouverts sous le bouton -->
            <?php if (!empty($linkedVideos)) { ?>
                <div class="spread-videos">
                    <?php foreach ($linkedVideos as $link) {
                        $youtubeEmbedUrl = doliletter_spread_get_youtube_embed_url((string) $link->url);
                        $youtubeLabel    = (string) $link->label;
                        require __DIR__ . '/public_spread_youtube_video.tpl.php';
                    } ?>
                </div>
            <?php } ?>

            <?php if (!empty($linkedLinks)) { ?>
                <div class="linked-files-section">
                    <div class="linked-files-grid">
                        <?php foreach ($linkedLinks as $link) { ?>
                        <div class="file-box">
                            <div class="file-name" title="<?php echo htmlspecialchars($link->label); ?>">
                                <?php echo htmlspecialchars($link->label); ?>
                            </div>
                            <div class="file-actions-container">
                                <div class="file-icon">
                                    <i class="fas fa-link"></i>
                                </div>
                                <div class="file-content">
                                    <a href="<?php echo htmlspecialchars($link->url); ?>" target="_blank" class="wpeo-button">
                                        <i class="fas fa-external-link-alt" style="text-decoration: none;"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                        <?php } ?>
                    </div>
                </div>
            <?php } ?>

            <?php if (!empty($isDigiriskRiskObject)) {
                require __DIR__ . '/digiriskdolibarr_public_info.tpl.php';
            } ?>

            <?php if ($spreadStepsMode == 'manager') { ?>
            <div id="spread-step-sign" class="spread-steps__anchor"></div>
            <?php } ?>
            <div id="bottomSignBtnPlaceholder" style="text-align: right; margin-top: 15px; margin-bottom: 30px;"></div>

            <?php if (!empty($sign) && empty($signSignatory)) { ?>
            <!-- A sign token was provided but does not resolve: never fall back to the global list -->
            <div class="pp-invalid-link">
                <i class="fas fa-exclamation-triangle"></i>
                <span><?php echo $langs->trans('ErrorInvalidSignatureLink'); ?></span>
            </div>
            <?php } ?>

                <?php
    $hidePublicNote = getDolGlobalInt('DIGIRISKDOLIBARR_SPREAD_HIDE_PUBLIC_NOTE', 1);
    // Editor of the note of the attendance sheet: the users managing the spread only, as its saving
    if (!empty($isSpreadManager) && empty($hidePublicNote)) { ?>
    <!-- Public Note Section moved to bottom -->
    <div class="public-note-section">
        <div class="public-note-header">
            <i class="fas fa-comment-dots"></i>
        </div>
        <div class="public-note-content">
            <textarea class="public-note-textarea" placeholder="<?php echo $langs->trans('EnterNotePublicHere'); ?>"><?php echo htmlspecialchars((string) ($attendanceSheet->note_public ?? ''), ENT_QUOTES, 'UTF-8'); ?></textarea>
            <div class="public-note-actions tabsAction">
                <button type="button" class="wpeo-button button-grey save-public-note-btn">
                    <i class="fas fa-save"></i>
                </button>
            </div>
        </div>
    </div>
    <?php } ?>

    <?php if (!empty($signSignatory) && empty($signSignatory->signature)) { ?>
    <!-- Single-person view: signing is the last step, below the documents and the risks to
         acknowledge, just above the list of signatories -->
    <div id="spread-step-sign" class="spread-steps__anchor"></div>
    <div class="pp-single-person">
        <?php if (!empty($ppPendingCertifications)) { ?>
        <!-- Mandatory documents block signing until they are uploaded or waived -->
        <div class="pp-mandatory-pending">
            <i class="fas fa-exclamation-circle"></i>
            <div>
                <?php echo $langs->trans('SpreadMandatoryCertificationsPending'); ?>
                <ul class="pp-mandatory-pending__list">
                    <?php foreach ($ppPendingCertifications as $pendingCertification) { ?>
                    <li data-cert-code="<?php echo dol_escape_htmltag($pendingCertification['code']); ?>"><?php echo dol_escape_htmltag($pendingCertification['label']); ?></li>
                    <?php } ?>
                </ul>
            </div>
        </div>
        <?php } ?>

        <!-- Inline signature panel: no modal, the person signs directly on the page -->
        <div class="pp-inline-signature">
            <div class="pp-inline-signature__title"><i class="fas fa-signature"></i> <?php echo $langs->trans('Signature'); ?></div>
            <div class="signature-element">
                <canvas id="signatureCanvas" class="canvas-container editable canvas-signature pp-inline-canvas" width="600" height="200"></canvas>
                <div class="signature-erase wpeo-button button-square-40 button-rounded button-red">
                    <span><i class="fas fa-eraser"></i></span>
                </div>
            </div>
            <div class="pp-inline-signature__actions">
                <button type="button" class="wpeo-button button-disable validate-sign-btn" disabled>
                    <i class="fas fa-check"></i> <?php echo $langs->trans('ValidateSignature'); ?>
                </button>
            </div>
        </div>
    </div>
    <?php } ?>

    <?php
    // Signed list configuration
    $showCount   = getDolGlobalInt('DIGIRISKDOLIBARR_SPREAD_SHOW_SIGNATURE_COUNT', 1);
    $showName    = getDolGlobalInt('DIGIRISKDOLIBARR_SPREAD_SHOW_SIGNATORY_NAME', 1);
    // Phone and email shared one setting: it stays the default of each until they are set on their own
    $showContact = getDolGlobalInt('DIGIRISKDOLIBARR_SPREAD_SHOW_SIGNATORY_CONTACT', 0);
    $showPhone   = getDolGlobalInt('DIGIRISKDOLIBARR_SPREAD_SHOW_SIGNATORY_PHONE', $showContact);
    $showEmail   = getDolGlobalInt('DIGIRISKDOLIBARR_SPREAD_SHOW_SIGNATORY_EMAIL', $showContact);

    // Une personne diffusee doit pouvoir voir qui d'autre a pris connaissance du document. La liste
    // modifiable ci-dessus est reservee aux gestionnaires : celle-ci est en lecture seule.
    // L'affichage est conditionn� par les param�tres ou s'il s'agit d'un visiteur public.
    // Hidden list or not, the PDF attendance sheet stays downloadable from it
    if ((!$isLogged && !empty($signSignatory)) || $showCount || $showName || $showPhone || $showEmail || !empty($signinSheetDownloadUrl)) {
        require __DIR__ . '/public_spread_signatories.tpl.php';
    }
    ?>
</div>

<!-- Modal de signature (not rendered when a sign token is used: the signature panel is inline there) -->
<?php if (empty($sign)) { ?>
<div id="signatureModal" class="modal-spread">
    <div class="modal-spread-content">
        <div class="modal-spread-header">
            <h3><?php echo $langs->trans('Signature'); ?></h3>
            <span class="close-modal-spread">&times;</span>
        </div>
        <div class="modal-spread-body">
            <div class="signature-element">
                <canvas id="signatureCanvas" class="canvas-container editable canvas-signature modal-canvas-signature" width="600" height="200" style="touch-action: none;"></canvas>
                <div class="signature-erase wpeo-button button-square-40 button-rounded button-red">
                    <span><i class="fas fa-eraser"></i></span>
                </div>
            </div>
        </div>
        <div class="modal-spread-footer">
            <button type="button" class="wpeo-button button-grey cancel-signature-btn">
                <?php echo $langs->trans('Cancel'); ?>
            </button>
            <button type="button" class="wpeo-button button-disable validate-sign-btn" disabled>
                <i class="fas fa-check"></i> <?php echo $langs->trans('ValidateSignature'); ?>
            </button>
        </div>
    </div>
</div>
<?php } ?>

<?php } ?>


<script>
function updateBottomSignBtn() {
    $('#bottomSignBtnPlaceholder').empty();
    // A single button, for the person signing now: cloning every sign button of the page gave one per person waiting
    let $topSignBtn = $('.user-signature-item.signature-not-validated .sign-btn').first();
    if ($topSignBtn.length > 0) {
        let $bottomBtn = $topSignBtn.clone();
        $bottomBtn.html('<i class="fas fa-signature"></i> <?php echo dol_escape_js($langs->transnoentities('ValidateSignature')); ?>');
        $bottomBtn.data('user-index', $topSignBtn.parents('.user-signature-item').data('user-index'));
        $('#bottomSignBtnPlaceholder').append($bottomBtn);
    }
}

let currentUserIndex = null;

function openSignatureModal(userIndex = null) {
    if (typeof userIndex == 'object') {
        userIndex   = $(this).data('user-index') || $(this).parents('.user-signature-item').eq(0).data('user-index');
    }

    // Chaque signataire acquitte les risques pour lui-meme : la case est remise a zero quand on en
    // ajoute un, ce qui passe inapercu puisqu'on vient de la cocher pour le precedent. Le refus
    // arrivait alors du serveur, une fois la signature tracee, sous forme d'un message en haut
    // d'une page tres longue. On bloque desormais avant d'ouvrir, et on montre le risque en cause.
    if (window.ppRiskAck && window.ppRiskAck.pendingCount() > 0) {
        // The risks only show once the "Who signs" step is done: point at it, not at a hidden block
        if (window.spreadSteps && window.spreadSteps.isReadLocked()) {
            $.jnotify(<?php echo json_encode($langs->transnoentities('SpreadStepWhoFirst')); ?>, {type: 'warning'});
            window.spreadSteps.goTo('who');
            return;
        }

        $.jnotify(<?php echo json_encode($langs->transnoentities('SpreadRiskMustAcknowledgeFirst', '%s')); ?>.replace('%s', window.ppRiskAck.pendingCount()), {type: 'warning'});
        window.ppRiskAck.focusPending();
        return;
    }

    currentUserIndex = userIndex;
    const modal = document.getElementById('signatureModal');
    modal.style.display = 'block';

    // Attendre que le modal soit visible pour calculer les bonnes dimensions
    setTimeout(() => {
        const modalBody = modal.querySelector('.modal-spread-body');
        const containerWidth = modalBody.clientWidth - 40; // 40px pour le padding
        const canvasWidth = Math.min(containerWidth, 600);
        const canvasHeight = 200;

        window.saturne.signature.canvas.width = canvasWidth;
        window.saturne.signature.canvas.height = canvasHeight;

        // Centrer le canvas
        const canvas = document.getElementById('signatureCanvas');
        canvas.style.width = canvasWidth + 'px';
        canvas.style.height = canvasHeight + 'px';
    }, 100);

    // Add event listeners to monitor canvas changes
    const canvas = document.getElementById('signatureCanvas');
    if (canvas) {
        canvas.addEventListener('mouseup', updateValidateButtonState);
        canvas.addEventListener('touchend', updateValidateButtonState);
    }

    // Initial button state
    updateValidateButtonState();
}

function closeSignatureModal() {
    const modal = document.getElementById('signatureModal');
    if (modal) {
        modal.style.display = 'none';
    }
    currentUserIndex = null;

    // Clear the canvas when closing
    clearSignature();
}

function isCanvasEmpty() {
    const canvas = document.getElementById('signatureCanvas');
    if (!canvas) return true;

    const context = canvas.getContext('2d');
    const imageData = context.getImageData(0, 0, canvas.width, canvas.height);

    // Check if all pixels are transparent (alpha = 0) or white
    for (let i = 0; i < imageData.data.length; i += 4) {
        // Check alpha channel (transparency)
        if (imageData.data[i + 3] !== 0) {
            // Check if it's not white (RGB = 255,255,255)
            if (!(imageData.data[i] === 255 && imageData.data[i + 1] === 255 && imageData.data[i + 2] === 255)) {
                return false;
            }
        }
    }
    return true;
}

function updateValidateButtonState() {
    const validateBtn = $('.validate-sign-btn');
    if (validateBtn) {
        const isEmpty = isCanvasEmpty();
        validateBtn.prop('disabled', isEmpty);
        if (isEmpty) {
            validateBtn.addClass('button-disable');
        } else {
            validateBtn.removeClass('button-disable');
        }
    }
}

function clearSignature() {
    const canvas = document.getElementById('signatureCanvas');
    if (canvas) {
        const context = canvas.getContext('2d');
        context.clearRect(0, 0, canvas.width, canvas.height);
    }
    updateValidateButtonState();
}

function getResponseMessage(response, id) {
    return $('<div></div>').append(response).find('#' + id);
}

function validateSignature() {
    if (currentUserIndex !== null && !isCanvasEmpty()) {

        // Framed on the stroke: the whole canvas kept wide empty margins around it in the attendance sheet
        var signatureCanvas = window.saturne.signature.canvas;
        var signature       = typeof window.saturne.signature.getTrimmedDataURL === 'function' ? window.saturne.signature.getTrimmedDataURL(signatureCanvas) : signatureCanvas.toDataURL();

        // Risks read on the page: without a ?sign= link nothing could be recorded while the visitor
        // was ticking them, so they travel with the signature and are saved just before it
        var acknowledgedRisks = window.ppRiskAck ? window.ppRiskAck.getAcknowledgedCategories() : [];

        // csrf-exempt: public page, add_spread.php defines NOCSRFCHECK
        $.ajax({
            method: 'POST',
            url: document.URL + window.saturne.toolbox.getQuerySeparator(document.URL) + 'action=validate_signature&signatory_id=' + currentUserIndex,
            contentType: 'application/json; charset=utf-8',
            data: JSON.stringify({
                signature,
                acknowledged_risks: acknowledgedRisks
            }),
            success: function (response) {
                // Signature refused server-side, typically a mandatory document still waiting for an answer
                const error = getResponseMessage(response, 'error');
                if (error.length) {
                    $.jnotify(error.val(), {type: 'error'});
                    return;
                }

                                // Inline (single-person) mode: refresh the page to show the success screen.
                // The ?sign= token stays valid, so the response already holds the signed state.
                if ($('.pp-inline-signature').length) {
                    window.location.reload();
                    return;
                }

                // The device goes to the next attendee: they have to go through the risks themselves
                if (window.ppRiskAck) {
                    window.ppRiskAck.reset();
                }

                closeSignatureModal();

                // Add success notification
                $.jnotify('<?php echo dol_escape_js($langs->transnoentities('SignatureValidatedSuccessfully')); ?>', {type: 'success'});
                
                setTimeout(function() {
                    window.location.reload();
                }, 500);
            },
        });
    }
}

/**
 * Open a row to fill in for a new signatory. Nothing is saved yet: the signature is created once the
 * person is chosen (internal) or filled in and validated (external), see createSignatory().
 *
 * @return {void}
 */
function addUser() {
    let type = $(this).data('type') || 'internal';

    // A single row to fill in at a time: switching type replaces it, nothing is lost
    $('.user-signatures-list .user-signature-item--new').remove();

    // Parsed from the template markup rather than cloned, so that the select2 script of the user list runs
    $('.user-signatures-list').prepend($($('#spread-new-signatory-' + type).html()));
}

// A signatory being created: no second request until the first one has come back
let isCreatingSignatory = false;

/**
 * Create the signature of a new row, now that its person is known, and put the saved row in its place.
 *
 * @param {jQuery} $row   New row
 * @param {String} type   internal or external
 * @param {Object} fields Person: user_id, or first_name / last_name / email / phone
 * @return {void}
 */
function createSignatory($row, type, fields) {
    // A double click on the validate button created the same person twice
    if (isCreatingSignatory) {
        return;
    }
    isCreatingSignatory = true;

    let token    = window.saturne.toolbox.getToken();
    let knownIds = $('.user-signatures-list .user-signature-item').map(function () {
        return String($(this).data('user-index'));
    }).get();

    $.ajax({
        method: 'POST',
        url: document.URL + window.saturne.toolbox.getQuerySeparator(document.URL) + 'action=add_spread_user&type=' + type + '&token=' + token,
        data: $.param(fields),
        contentType: 'application/x-www-form-urlencoded; charset=UTF-8',
        complete: function () {
            isCreatingSignatory = false;
        },
        success: function (resp) {
            const error = getResponseMessage(resp, 'error');
            if (error.length) {
                $.jnotify(error.val(), {type: 'error'});
                return;
            }

            let $page = $(resp);
            $row.replaceWith($page.find('.user-signatures-list .user-signature-item').filter(function () {
                return !knownIds.includes(String($(this).data('user-index')));
            }));

            let $newAddSection = $page.find('.add-user-section');
            if ($newAddSection.length) {
                $('.add-user-section').replaceWith($newAddSection);
            }
            refreshSignatoriesBlock(resp);
            updateBottomSignBtn();
        }
    });
}

/**
 * Repeindre le recapitulatif des signataires avec celui que le serveur vient de renvoyer.
 * Ajouter ou retirer un signataire ne touchait que la liste du haut : le bloc du bas gardait le
 * compte d'avant et affichait encore "0 signature(s) sur 0" jusqu'a un rechargement complet.
 *
 * @param {String} resp Reponse HTML complete de la page
 * @return {void}
 */
function refreshSignatoriesBlock(resp) {
    let $newSignatories = $(resp).find('.spread-signatories');
    if ($newSignatories.length) {
        $('.spread-signatories').replaceWith($newSignatories);
    }
}

function removeUser() {
    // A new row has no signature behind it yet: giving it up leaves nothing to delete
    const $newRow = $(this).parents('.user-signature-item--new').eq(0);
    if ($newRow.length) {
        $newRow.remove();
        return;
    }

    const userIndex   = $(this).data('user-index') || $(this).parents('.user-signature-item').eq(0).data('user-index');
    const userItem    = document.querySelector(`[data-user-index="${userIndex}"]`);
    const token       = window.saturne.toolbox.getToken();

    if (userItem) {
        $.ajax({
            method: 'POST',
            contentType: 'application/json; charset=utf-8',
            url: document.URL + window.saturne.toolbox.getQuerySeparator(document.URL) + 'action=remove_spread_user&signatory_id=' + userIndex + '&token=' + token,
            success: function (resp) {
                userItem.remove();
                
                let $newAddSection = $(resp).find('.add-user-section');
                if ($newAddSection.length) {
                    $('.add-user-section').replaceWith($newAddSection);
                }
                refreshSignatoriesBlock(resp);
                updateBottomSignBtn();
            },
        });
    }
}

function sendMail() {
    const userIndex   = $(this).data('user-index') || $(this).parents('.user-signature-item').eq(0).data('user-index');

    const token       = window.saturne.toolbox.getToken();

    const button      = $(this);

    window.saturne.loader.display(button);

    $.ajax({
        method: 'POST',
        url: document.URL + window.saturne.toolbox.getQuerySeparator(document.URL) + 'action=send_email&signatory_id=' + userIndex + '&token=' + token,
        contentType: 'application/json charset=utf-8',
        success: function (resp) {

            let message = '<?php echo dol_escape_js($langs->transnoentities('ErrorUnknown')); ?>';
            let isError = true;
            if (typeof resp === "string") {
                const matchSuccess = resp.match(/id="success"[^>]*value="([^"]+)"/i) || resp.match(/value="([^"]+)"[^>]*id="success"/i);
                const matchError = resp.match(/id="error"[^>]*value="([^"]+)"/i) || resp.match(/value="([^"]+)"[^>]*id="error"/i);
                if (matchSuccess) {
                    message = matchSuccess[1];
                    isError = false;
                } else if (matchError) {
                    message = matchError[1];
                } else {
                    message = resp.substring(0, 100);
                }
            } else {
                message = '<?php echo dol_escape_js($langs->transnoentities('SpreadResponseTypeNotHandled')); ?> ' + (typeof resp);
            }

            if (isError) {
                $.jnotify(message, {type: 'error'});
            } else {
                $.jnotify(message, {type: 'success'});
            }

            window.saturne.loader.remove(button);
        }
    })
}

function savePublicNote() {
    const noteContent = $('.public-note-textarea').val();
    const token       = window.saturne.toolbox.getToken();
    const button      = $(this);

    window.saturne.loader.display(button);

    $.ajax({
        method: 'POST',
        url: document.URL + window.saturne.toolbox.getQuerySeparator(document.URL) + 'action=save_public_note&token=' + token,
        data: JSON.stringify({
            note_public: noteContent
        }),
        processData: false,
        contentType: 'application/json; charset=utf-8',
        success: function (resp) {
            window.saturne.loader.remove(button);
            button.addClass('button-disable');
        },
    });
}

function sendQuickSignEmail() {
    const email = $('#quick-sign-email').val();
    const token = window.saturne.toolbox.getToken();
    const button = $(this);

    if (!email || !email.includes('@')) {
        $.jnotify('<?php echo dol_escape_js($langs->transnoentities('PleaseEnterValidEmail')); ?>', {type: 'error'});
        return;
    }

    window.saturne.loader.display(button);

    $.ajax({
        method: 'POST',
        url: document.URL + window.saturne.toolbox.getQuerySeparator(document.URL) + 'action=send_quick_sign_email&token=' + token,
        data: JSON.stringify({
            email: email
        }),
        processData: false,
        contentType: 'application/json; charset=utf-8',
        success: function (resp) {
            let message = '<?php echo dol_escape_js($langs->transnoentities('ErrorUnknown')); ?>';
            let isError = true;
            if (typeof resp === "string") {
                const matchSuccess = resp.match(/id="success"[^>]*value="([^"]+)"/i) || resp.match(/value="([^"]+)"[^>]*id="success"/i);
                const matchError = resp.match(/id="error"[^>]*value="([^"]+)"/i) || resp.match(/value="([^"]+)"[^>]*id="error"/i);
                if (matchSuccess) {
                    message = matchSuccess[1];
                    isError = false;
                } else if (matchError) {
                    message = matchError[1];
                } else {
                    message = resp.substring(0, 100);
                }
            } else {
                message = '<?php echo dol_escape_js($langs->transnoentities('SpreadResponseTypeNotHandled')); ?> ' + (typeof resp);
            }

            if (isError) {
                $.jnotify(message, {type: 'error'});
            } else {
                $.jnotify('<?php echo dol_escape_js($langs->transnoentities('EmailSentSuccessfully')); ?>', {type: 'success'});
                $('#quick-sign-email').val('');
            }

            window.saturne.loader.remove(button);
        },
        error: function() {
            $.jnotify('<?php echo dol_escape_js($langs->transnoentities('ErrorSendingEmail')); ?>', {type: 'error'});
            window.saturne.loader.remove(button);
        }
    });
}

// Same pattern as the server, so a phone number is refused before the round trip
const spreadPhoneRegex = new RegExp(<?php echo json_encode(DOLILETTER_SPREAD_PHONE_PATTERN); ?>);

/**
 * Whether a phone number entered on the spread is valid.
 *
 * @param {String} phone Phone number as typed
 * @return {Boolean} True when empty (the mandatory check is the configuration's business) or valid
 */
function isValidSpreadPhone(phone) {
    phone = (phone || '').trim();
    return phone === '' || spreadPhoneRegex.test(phone);
}

/**
 * Drop what a phone number cannot hold (letters...) as it is typed or pasted, keeping the caret in place.
 *
 * @param {HTMLInputElement} input Phone field
 * @return {void}
 */
function sanitizeSpreadPhone(input) {
    const cleaned = input.value.replace(/[^0-9+ .\-()]/g, '').replace(/(?!^)\+/g, '');
    if (cleaned === input.value) {
        return;
    }

    const caret = Math.max(0, (input.selectionStart || 0) - (input.value.length - cleaned.length));
    input.value = cleaned;
    input.setSelectionRange(caret, caret);
}

function registerPublicSignatory() {
    const button = $(this);
    const token  = window.saturne.toolbox.getToken();
    
    // Check for temporary documents
    let tmpSignatoryId = null;
    let notConcernedCodes = [];
    if ($('#public-register-tmp-id').length) {
        tmpSignatoryId = $('#public-register-tmp-id').val();
        const ncState = JSON.parse($('#public-register-not-concerned').val() || '{}');
        notConcernedCodes = Object.keys(ncState).filter(code => ncState[code]);
    }

    const fields = {
        firstname: $('#public-register-firstname').val(),
        lastname:  $('#public-register-lastname').val(),
        email:     $('#public-register-email').val(),
        phone:     $('#public-register-phone').val(),
        tmp_signatory_id: tmpSignatoryId,
        not_concerned_codes: notConcernedCodes
    };

    let hasError = false;
    <?php if ($confExtFirstnameMandatory) { ?>
    if (!fields.firstname) hasError = true;
    <?php } ?>
    <?php if ($confExtLastnameMandatory) { ?>
    if (!fields.lastname) hasError = true;
    <?php } ?>
    <?php if ($confExtPhoneMandatory) { ?>
    if (!fields.phone) hasError = true;
    <?php } ?>
    <?php if ($confExtEmailMandatory) { ?>
    if (!fields.email) hasError = true;
    <?php } ?>

    if (hasError) {
        $.jnotify('<?php echo dol_escape_js($langs->transnoentities('SpreadPublicRegisterMissingFields')); ?>', {type: 'error'});
        return;
    }

    // With no mandatory field configured, an empty form registered a signatory nobody can identify
    if (!['firstname', 'lastname', 'email', 'phone'].some(key => (fields[key] || '').trim())) {
        $.jnotify('<?php echo dol_escape_js($langs->transnoentities('SpreadPublicRegisterIdentityMissing')); ?>', {type: 'error'});
        return;
    }

    // A single "@" is not a check: the server refuses what it rejects, and the visitor only found
    // out after a round trip with an error naming their own address
    <?php if ($confExtEmailVisible) { ?>
    if (fields.email && !/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(fields.email)) {
        $.jnotify('<?php echo dol_escape_js($langs->transnoentities('PleaseEnterValidEmail')); ?>', {type: 'error'});
        return;
    }
    <?php } ?>

    if (!isValidSpreadPhone(fields.phone)) {
        $('#public-register-phone').addClass('spread-phone--invalid');
        $.jnotify('<?php echo dol_escape_js($langs->transnoentities('ErrorSpreadBadPhone')); ?>', {type: 'error'});
        return;
    }

    window.saturne.loader.display(button);

    $.ajax({
        method: 'POST',
        url: document.URL + window.saturne.toolbox.getQuerySeparator(document.URL) + 'action=register_public_signatory&token=' + token,
        data: JSON.stringify(fields),
        processData: false,
        contentType: 'application/json; charset=utf-8',
        success: function (response) {
            const error = getResponseMessage(response, 'error');
            if (error.length) {
                $.jnotify(error.val(), {type: 'error'});
                window.saturne.loader.remove(button);
                return;
            }

            // Land straight on the personal page: signature and required documents live there
            const redirect = getResponseMessage(response, 'redirect');
            if (redirect.length) {
                window.location.href = redirect.val();
            } else {
                window.saturne.loader.remove(button);
            }
        },
        error: function () {
            $.jnotify('<?php echo dol_escape_js($langs->transnoentities('Error')); ?>', {type: 'error'});
            window.saturne.loader.remove(button);
        }
    });
}

function toggleCertNotConcerned() {
    const button       = $(this);
    const certItem     = button.parents('.pp-cert-upload').eq(0);
    const notConcerned = !certItem.hasClass('pp-cert-upload--not-concerned');
    const token        = window.saturne.toolbox.getToken();
    const sigId        = certItem.data('cert-signatory-id');
    const certCode     = certItem.data('cert-code');

    if (typeof sigId === 'string' && sigId.startsWith('tmp_')) {
        if (notConcerned) {
            certItem.addClass('pp-cert-upload--not-concerned');
            button.addClass('pp-cert-not-concerned-btn--active');
            button.find('i').removeClass('fa-ban').addClass('fa-undo');
            button.find('span').text('<?php echo dol_escape_js($langs->transnoentities('SpreadIAmConcerned')); ?>');
        } else {
            certItem.removeClass('pp-cert-upload--not-concerned');
            button.removeClass('pp-cert-not-concerned-btn--active');
            button.find('i').removeClass('fa-undo').addClass('fa-ban');
            button.find('span').text('<?php echo dol_escape_js($langs->transnoentities('SpreadIAmNotConcerned')); ?>');
        }
        
        const ncInput = $('#public-register-not-concerned');
        if (ncInput.length) {
            const ncState = JSON.parse(ncInput.val() || '{}');
            ncState[certCode] = notConcerned;
            ncInput.val(JSON.stringify(ncState));
        }
        
        updateValidateButtonState();
        return;
    }

    $.ajax({
        method: 'POST',
        url: document.URL + window.saturne.toolbox.getQuerySeparator(document.URL) + 'action=set_cert_not_concerned&token=' + token,
        data: JSON.stringify({
            signatory_id:  certItem.data('cert-signatory-id'),
            cert_code:     certItem.data('cert-code'),
            not_concerned: notConcerned
        }),
        processData: false,
        contentType: 'application/json; charset=utf-8',
        success: function (response) {
            const error = getResponseMessage(response, 'error');
            if (error.length) {
                $.jnotify(error.val(), {type: 'error'});
                return;
            }

            certItem.toggleClass('pp-cert-upload--not-concerned', notConcerned);
            button.toggleClass('pp-cert-not-concerned-btn--active', notConcerned);
            button.find('i').attr('class', notConcerned ? 'fas fa-undo' : 'fas fa-ban');
            button.find('span').text(notConcerned ? '<?php echo dol_escape_js($langs->transnoentities('SpreadIAmConcerned')); ?>' : '<?php echo dol_escape_js($langs->transnoentities('SpreadIAmNotConcerned')); ?>');

            // The pending list is rebuilt server-side on the next load; keep it truthful meanwhile
            $('.pp-mandatory-pending__list li[data-cert-code="' + certItem.data('cert-code') + '"]').toggle(!notConcerned);
            $('.pp-mandatory-pending').toggle($('.pp-mandatory-pending__list li:visible').length > 0);
        }
    });
}

$(document).ready(function () {
    updateBottomSignBtn();

    $(document).on('click', '.public-register-btn', registerPublicSignatory);

    // Bound before the autosave of the external signatories, so it only ever sends a cleaned number
    $(document).on('input', '#public-register-phone, .external-signatory-input[data-field="phone"]', function () {
        sanitizeSpreadPhone(this);
        // The error only shows once the field is left, but goes away as soon as the number is right
        if (isValidSpreadPhone(this.value)) {
            $(this).removeClass('spread-phone--invalid');
        }
    });

    $(document).on('change', '#public-register-phone, .external-signatory-input[data-field="phone"]', function () {
        const isValid = isValidSpreadPhone(this.value);
        $(this).toggleClass('spread-phone--invalid', !isValid);
        // The registration form says it on submit; an external signatory has no submit, the number is saved as typed
        if (!isValid && $(this).hasClass('external-signatory-input')) {
            $.jnotify('<?php echo dol_escape_js($langs->transnoentities('ErrorSpreadBadPhone')); ?>', {type: 'error'});
        }
    });

    $(document).on('click', '.pp-cert-not-concerned-btn', toggleCertNotConcerned);

    $(document).on('change', '.user-select-small', function () {
        let signatoryId = $(this).parents('.user-signature-item').eq(0).data('user-index');
        let val         = $(this).val();
        let token       = window.saturne.toolbox.getToken();

        // Choosing the user of a new row is what validates it
        let $newRow = $(this).parents('.user-signature-item--new').eq(0);
        if ($newRow.length) {
            if (parseInt(val, 10) > 0) {
                createSignatory($newRow, 'internal', {user_id: val});
            }
            return;
        }

        $.ajax({
            method: 'POST',
            url: document.URL + window.saturne.toolbox.getQuerySeparator(document.URL) + 'action=update_spread_user&signatory_id=' + signatoryId + '&user_id=' + val + '&token=' + token,
            contentType: 'application/json; charset=utf-8',
            success: function (resp) {
                $('.user-signature-item[data-user-index="' + signatoryId + '"]').replaceWith($(resp).find('.user-signature-item[data-user-index="' + signatoryId + '"]'));
                updateBottomSignBtn();
            }
        })
    });

    $(document).on('input change', '.external-signatory-input', function () {
        let $container = $(this).parents('.user-signature-item').eq(0);
        let signatoryId = $container.data('user-index');
        let $fn = $container.find('input[data-field="first_name"]');
        let $ln = $container.find('input[data-field="last_name"]');
        let $em = $container.find('input[data-field="email"]');
        let $ph = $container.find('input[data-field="phone"]');
        let first_name = $fn.length ? $fn.val() : '';
        let last_name = $ln.length ? $ln.val() : '';
        let email = $em.length ? $em.val() : '';
        let phone = $ph.length ? $ph.val() : '';
        let token = window.saturne.toolbox.getToken();

        let isReady = true;
        if ($fn.length && $fn.data('mandatory') == '1' && first_name.trim() === '') isReady = false;
        if ($ln.length && $ln.data('mandatory') == '1' && last_name.trim() === '') isReady = false;
        if ($em.length && $em.data('mandatory') == '1' && email.trim() === '') isReady = false;
        if ($ph.length && $ph.data('mandatory') == '1' && phone.trim() === '') isReady = false;
        if (!isValidSpreadPhone(phone)) isReady = false;

        // A new row is only saved by its validate button, once it names someone
        if ($container.hasClass('user-signature-item--new')) {
            let canValidate = isReady && [first_name, last_name, email, phone].some(value => value.trim() !== '');
            $container.find('.validate-new-signatory-btn').toggleClass('button-disable', !canValidate).toggleClass('button-green', canValidate).prop('disabled', !canValidate);
            return;
        }

        let $signBtn = $('.sign-btn');
        let isEmailReady = ($em.length ? email.trim() !== '' : false);
        let $sendEmailBtn = $container.find('.send-email-btn');
        let $badge = $container.find('.badge-status');
        
        if (isReady) {
            $signBtn.removeClass('button-disable').addClass('button-primary').prop('disabled', false);
            $badge.removeClass('badge-status0').addClass('badge-status1');
        } else {
            $signBtn.removeClass('button-primary').addClass('button-disable').prop('disabled', true);
            $badge.removeClass('badge-status1').addClass('badge-status0');
        }
        
        if (isEmailReady) {
            $sendEmailBtn.removeClass('button-disable').addClass('button-primary').prop('disabled', false);
        } else {
            $sendEmailBtn.removeClass('button-primary').addClass('button-disable').prop('disabled', true);
        }


        let data = {
            first_name: first_name,
            last_name: last_name,
            email: email,
            phone: phone
        };

        $.ajax({
            method: 'POST',
            url: document.URL + window.saturne.toolbox.getQuerySeparator(document.URL) + 'action=update_spread_user_external&signatory_id=' + signatoryId + '&token=' + token,
            data: $.param(data),
            contentType: 'application/x-www-form-urlencoded; charset=UTF-8',
            success: function (resp) {
                // Optionally update UI if needed, for now just saved silently
            }
        })
    });

    $(document).on('click', '.close-modal-spread, .cancel-signature-btn', closeSignatureModal);
    $(document).on('click', '.add-user-btn', addUser);
    $(document).on('click', '.remove-user-btn', removeUser);

    $(document).on('click', '.validate-new-signatory-btn:not(.button-disable)', function () {
        let $row   = $(this).parents('.user-signature-item--new').eq(0);
        let fields = {};
        $row.find('.external-signatory-input').each(function () {
            fields[$(this).data('field')] = $(this).val();
        });
        createSignatory($row, 'external', fields);
    });

    $(document).on('click', '.sign-btn:not(.button-disable)', openSignatureModal);

    $(document).on('click', '.signature-erase', clearSignature);

    $(document).on('click', '.validate-sign-btn', validateSignature);

    $(document).on('click', '.save-public-note-btn', savePublicNote);

    $(document).on('input', '.public-note-textarea', function() {
        $('.save-public-note-btn').removeClass('button-disable');
        $('.save-public-note-btn').addClass('button-green');
    })

    $(document).on('click', '.send-email-btn:not(.button-disable)', sendMail);

    $(document).on('click', '.quick-sign-send-btn', sendQuickSignEmail);

    $('object[data-src]').each(function() {
        let $this = $(this);
        let src   = $this.data('src');

         fetch(src)
            .then(res => res.blob())
            .then(blob => {
                const blobUrl = URL.createObjectURL(blob);
                $this.attr('data', blobUrl + '#toolbar=0');
            })
            .catch(err => {
                console.error('Error loading object:', err);
            });
    });

    <?php if (!empty($signSignatory) && empty($signSignatory->signature)) { ?>
    // Single-person view: the signature panel is inline, bind it straight to this signatory (no modal)
    currentUserIndex = <?php echo (int) $signSignatory->id; ?>;
    (function () {
        const inlineCanvas = document.getElementById('signatureCanvas');
        if (inlineCanvas) {
            inlineCanvas.addEventListener('mouseup', updateValidateButtonState);
            inlineCanvas.addEventListener('touchend', updateValidateButtonState);
            <?php if (empty($ppPendingRisks) && empty($ppPendingCertifications)) { ?>
            // The panel is at the bottom of the page: jump to it only when nothing is left to read or provide
            setTimeout(function() {
                inlineCanvas.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }, 500);
            <?php } ?>
        }
        updateValidateButtonState();
    })();
    <?php } elseif (!empty($directSignatoryId)) { ?>
    openSignatureModal(<?php echo (int) $directSignatoryId; ?>);
    <?php } ?>
});

</script>
