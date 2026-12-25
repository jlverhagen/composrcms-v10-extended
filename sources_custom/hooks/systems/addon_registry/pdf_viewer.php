<?php /*

 Composr
 Copyright (c) ocProducts, 2004-2016

 See text/EN/licence.txt for full licencing information.

*/

/**
 * @license    http://opensource.org/licenses/cpal_1.0 Common Public Attribution License
 * @copyright  ocProducts Ltd
 * @package    pdf_viewer
 */

/**
 * Hook class.
 */
class Hook_addon_registry_pdf_viewer
{
    /**
     * Get a list of file permissions to set
     *
     * @param  boolean $runtime Whether to include wildcards represented runtime-created chmoddable files
     * @return array File permissions to set
     */
    public function get_chmod_array($runtime = false)
    {
        return array();
    }

    /**
     * Get the version of Composr this addon is for
     *
     * @return float Version number
     */
    public function get_version()
    {
        return cms_version_number();
    }

    /**
     * Get the addon category
     *
     * @return string The category
     */
    public function get_category()
    {
        return 'New Features';
    }

    /**
     * Get the addon author
     *
     * @return string The author
     */
    public function get_author()
    {
        return 'Chris Graham';
    }

    /**
     * Find other authors
     *
     * @return array A list of co-authors that should be attributed
     */
    public function get_copyright_attribution()
    {
        return array();
    }

    /**
     * Get the addon licence (one-line summary only)
     *
     * @return string The licence
     */
    public function get_licence()
    {
        return 'Apache License 2.0 and bundled third-party licences';
    }

    /**
     * Get the description of the addon
     *
     * @return string Description of the addon
     */
    public function get_description()
    {
        return 'PDF media (including the Comcode media tag, Comcode attachments, and in galleries) opens inline for same-origin documents. External PDFs use a link. Hidden download or print controls do not prevent saving or printing the document.';
    }

    /**
     * Get a list of tutorials that apply to this addon
     *
     * @return array List of tutorials
     */
    public function get_applicable_tutorials()
    {
        return array();
    }

    /**
     * Get a mapping of dependency types
     *
     * @return array File permissions to set
     */
    public function get_dependencies()
    {
        return array(
            'requires' => array(),
            'recommends' => array(),
            'conflicts_with' => array()
        );
    }

    /**
     * Explicitly say which icon should be used
     *
     * @return URLPATH Icon
     */
    public function get_default_icon()
    {
        return 'themes/default/images/icons/48x48/menu/_generic_admin/component.png';
    }

    /**
     * Get a list of files that belong to this addon
     *
     * @return array List of files
     */
    public function get_file_list()
    {
        return array(
            'sources_custom/hooks/systems/addon_registry/pdf_viewer.php',
            'data_custom/pdf_viewer/6.5.438/LICENSE',
            'data_custom/pdf_viewer/6.5.438/build/pdf.mjs',
            'data_custom/pdf_viewer/6.5.438/build/pdf.mjs.map',
            'data_custom/pdf_viewer/6.5.438/build/pdf.renderer.mjs',
            'data_custom/pdf_viewer/6.5.438/build/pdf.renderer.mjs.map',
            'data_custom/pdf_viewer/6.5.438/build/pdf.sandbox.mjs',
            'data_custom/pdf_viewer/6.5.438/build/pdf.sandbox.mjs.map',
            'data_custom/pdf_viewer/6.5.438/build/pdf.worker.mjs',
            'data_custom/pdf_viewer/6.5.438/build/pdf.worker.mjs.map',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/78-EUC-H.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/78-EUC-V.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/78-H.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/78-RKSJ-H.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/78-RKSJ-V.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/78-V.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/78ms-RKSJ-H.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/78ms-RKSJ-V.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/83pv-RKSJ-H.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/90ms-RKSJ-H.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/90ms-RKSJ-V.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/90msp-RKSJ-H.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/90msp-RKSJ-V.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/90pv-RKSJ-H.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/90pv-RKSJ-V.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/Add-H.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/Add-RKSJ-H.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/Add-RKSJ-V.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/Add-V.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/Adobe-CNS1-0.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/Adobe-CNS1-1.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/Adobe-CNS1-2.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/Adobe-CNS1-3.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/Adobe-CNS1-4.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/Adobe-CNS1-5.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/Adobe-CNS1-6.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/Adobe-CNS1-UCS2.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/Adobe-GB1-0.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/Adobe-GB1-1.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/Adobe-GB1-2.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/Adobe-GB1-3.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/Adobe-GB1-4.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/Adobe-GB1-5.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/Adobe-GB1-UCS2.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/Adobe-Japan1-0.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/Adobe-Japan1-1.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/Adobe-Japan1-2.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/Adobe-Japan1-3.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/Adobe-Japan1-4.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/Adobe-Japan1-5.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/Adobe-Japan1-6.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/Adobe-Japan1-UCS2.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/Adobe-Korea1-0.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/Adobe-Korea1-1.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/Adobe-Korea1-2.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/Adobe-Korea1-UCS2.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/B5-H.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/B5-V.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/B5pc-H.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/B5pc-V.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/CNS-EUC-H.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/CNS-EUC-V.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/CNS1-H.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/CNS1-V.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/CNS2-H.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/CNS2-V.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/ETHK-B5-H.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/ETHK-B5-V.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/ETen-B5-H.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/ETen-B5-V.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/ETenms-B5-H.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/ETenms-B5-V.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/EUC-H.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/EUC-V.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/Ext-H.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/Ext-RKSJ-H.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/Ext-RKSJ-V.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/Ext-V.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/GB-EUC-H.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/GB-EUC-V.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/GB-H.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/GB-V.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/GBK-EUC-H.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/GBK-EUC-V.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/GBK2K-H.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/GBK2K-V.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/GBKp-EUC-H.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/GBKp-EUC-V.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/GBT-EUC-H.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/GBT-EUC-V.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/GBT-H.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/GBT-V.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/GBTpc-EUC-H.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/GBTpc-EUC-V.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/GBpc-EUC-H.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/GBpc-EUC-V.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/H.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/HKdla-B5-H.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/HKdla-B5-V.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/HKdlb-B5-H.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/HKdlb-B5-V.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/HKgccs-B5-H.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/HKgccs-B5-V.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/HKm314-B5-H.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/HKm314-B5-V.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/HKm471-B5-H.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/HKm471-B5-V.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/HKscs-B5-H.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/HKscs-B5-V.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/Hankaku.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/Hiragana.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/KSC-EUC-H.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/KSC-EUC-V.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/KSC-H.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/KSC-Johab-H.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/KSC-Johab-V.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/KSC-V.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/KSCms-UHC-H.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/KSCms-UHC-HW-H.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/KSCms-UHC-HW-V.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/KSCms-UHC-V.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/KSCpc-EUC-H.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/KSCpc-EUC-V.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/Katakana.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/LICENSE',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/NWP-H.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/NWP-V.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/RKSJ-H.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/RKSJ-V.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/Roman.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/UniCNS-UCS2-H.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/UniCNS-UCS2-V.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/UniCNS-UTF16-H.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/UniCNS-UTF16-V.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/UniCNS-UTF32-H.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/UniCNS-UTF32-V.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/UniCNS-UTF8-H.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/UniCNS-UTF8-V.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/UniGB-UCS2-H.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/UniGB-UCS2-V.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/UniGB-UTF16-H.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/UniGB-UTF16-V.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/UniGB-UTF32-H.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/UniGB-UTF32-V.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/UniGB-UTF8-H.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/UniGB-UTF8-V.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/UniJIS-UCS2-H.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/UniJIS-UCS2-HW-H.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/UniJIS-UCS2-HW-V.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/UniJIS-UCS2-V.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/UniJIS-UTF16-H.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/UniJIS-UTF16-V.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/UniJIS-UTF32-H.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/UniJIS-UTF32-V.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/UniJIS-UTF8-H.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/UniJIS-UTF8-V.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/UniJIS2004-UTF16-H.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/UniJIS2004-UTF16-V.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/UniJIS2004-UTF32-H.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/UniJIS2004-UTF32-V.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/UniJIS2004-UTF8-H.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/UniJIS2004-UTF8-V.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/UniJISPro-UCS2-HW-V.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/UniJISPro-UCS2-V.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/UniJISPro-UTF8-V.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/UniJISX0213-UTF32-H.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/UniJISX0213-UTF32-V.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/UniJISX02132004-UTF32-H.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/UniJISX02132004-UTF32-V.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/UniKS-UCS2-H.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/UniKS-UCS2-V.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/UniKS-UTF16-H.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/UniKS-UTF16-V.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/UniKS-UTF32-H.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/UniKS-UTF32-V.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/UniKS-UTF8-H.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/UniKS-UTF8-V.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/V.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/cmaps/WP-Symbol.bcmap',
            'data_custom/pdf_viewer/6.5.438/web/composr.css',
            'data_custom/pdf_viewer/6.5.438/web/debugger.css',
            'data_custom/pdf_viewer/6.5.438/web/debugger.mjs',
            'data_custom/pdf_viewer/6.5.438/web/iccs/CGATS001Compat-v2-micro.icc',
            'data_custom/pdf_viewer/6.5.438/web/iccs/LICENSE',
            'data_custom/pdf_viewer/6.5.438/web/images/altText_add.svg',
            'data_custom/pdf_viewer/6.5.438/web/images/altText_disclaimer.svg',
            'data_custom/pdf_viewer/6.5.438/web/images/altText_done.svg',
            'data_custom/pdf_viewer/6.5.438/web/images/altText_spinner.svg',
            'data_custom/pdf_viewer/6.5.438/web/images/altText_warning.svg',
            'data_custom/pdf_viewer/6.5.438/web/images/annotation-check.svg',
            'data_custom/pdf_viewer/6.5.438/web/images/annotation-comment.svg',
            'data_custom/pdf_viewer/6.5.438/web/images/annotation-help.svg',
            'data_custom/pdf_viewer/6.5.438/web/images/annotation-insert.svg',
            'data_custom/pdf_viewer/6.5.438/web/images/annotation-key.svg',
            'data_custom/pdf_viewer/6.5.438/web/images/annotation-newparagraph.svg',
            'data_custom/pdf_viewer/6.5.438/web/images/annotation-noicon.svg',
            'data_custom/pdf_viewer/6.5.438/web/images/annotation-note.svg',
            'data_custom/pdf_viewer/6.5.438/web/images/annotation-paperclip.svg',
            'data_custom/pdf_viewer/6.5.438/web/images/annotation-paragraph.svg',
            'data_custom/pdf_viewer/6.5.438/web/images/annotation-pushpin.svg',
            'data_custom/pdf_viewer/6.5.438/web/images/checkmark.svg',
            'data_custom/pdf_viewer/6.5.438/web/images/comment-actionsButton.svg',
            'data_custom/pdf_viewer/6.5.438/web/images/comment-closeButton.svg',
            'data_custom/pdf_viewer/6.5.438/web/images/comment-editButton.svg',
            'data_custom/pdf_viewer/6.5.438/web/images/comment-popup-editButton.svg',
            'data_custom/pdf_viewer/6.5.438/web/images/cursor-editorFreeHighlight.svg',
            'data_custom/pdf_viewer/6.5.438/web/images/cursor-editorFreeText.svg',
            'data_custom/pdf_viewer/6.5.438/web/images/cursor-editorInk.svg',
            'data_custom/pdf_viewer/6.5.438/web/images/cursor-editorTextHighlight.svg',
            'data_custom/pdf_viewer/6.5.438/web/images/editor-toolbar-delete.svg',
            'data_custom/pdf_viewer/6.5.438/web/images/editor-toolbar-edit.svg',
            'data_custom/pdf_viewer/6.5.438/web/images/findbarButton-next.svg',
            'data_custom/pdf_viewer/6.5.438/web/images/findbarButton-previous.svg',
            'data_custom/pdf_viewer/6.5.438/web/images/gv-editor-toolbar-close.svg',
            'data_custom/pdf_viewer/6.5.438/web/images/gv-toolbarButton-download.svg',
            'data_custom/pdf_viewer/6.5.438/web/images/loading-icon.gif',
            'data_custom/pdf_viewer/6.5.438/web/images/loading.svg',
            'data_custom/pdf_viewer/6.5.438/web/images/messageBar_closingButton.svg',
            'data_custom/pdf_viewer/6.5.438/web/images/messageBar_info.svg',
            'data_custom/pdf_viewer/6.5.438/web/images/messageBar_warning.svg',
            'data_custom/pdf_viewer/6.5.438/web/images/pages_closeButton.svg',
            'data_custom/pdf_viewer/6.5.438/web/images/pages_selected.svg',
            'data_custom/pdf_viewer/6.5.438/web/images/pages_viewArrow.svg',
            'data_custom/pdf_viewer/6.5.438/web/images/pages_viewButton.svg',
            'data_custom/pdf_viewer/6.5.438/web/images/secondaryToolbarButton-documentProperties.svg',
            'data_custom/pdf_viewer/6.5.438/web/images/secondaryToolbarButton-firstPage.svg',
            'data_custom/pdf_viewer/6.5.438/web/images/secondaryToolbarButton-handTool.svg',
            'data_custom/pdf_viewer/6.5.438/web/images/secondaryToolbarButton-lastPage.svg',
            'data_custom/pdf_viewer/6.5.438/web/images/secondaryToolbarButton-rotateCcw.svg',
            'data_custom/pdf_viewer/6.5.438/web/images/secondaryToolbarButton-rotateCw.svg',
            'data_custom/pdf_viewer/6.5.438/web/images/secondaryToolbarButton-scrollHorizontal.svg',
            'data_custom/pdf_viewer/6.5.438/web/images/secondaryToolbarButton-scrollPage.svg',
            'data_custom/pdf_viewer/6.5.438/web/images/secondaryToolbarButton-scrollVertical.svg',
            'data_custom/pdf_viewer/6.5.438/web/images/secondaryToolbarButton-scrollWrapped.svg',
            'data_custom/pdf_viewer/6.5.438/web/images/secondaryToolbarButton-selectTool.svg',
            'data_custom/pdf_viewer/6.5.438/web/images/secondaryToolbarButton-spreadEven.svg',
            'data_custom/pdf_viewer/6.5.438/web/images/secondaryToolbarButton-spreadNone.svg',
            'data_custom/pdf_viewer/6.5.438/web/images/secondaryToolbarButton-spreadOdd.svg',
            'data_custom/pdf_viewer/6.5.438/web/images/signature-properties-row-check.svg',
            'data_custom/pdf_viewer/6.5.438/web/images/toolbarButton-bookmark.svg',
            'data_custom/pdf_viewer/6.5.438/web/images/toolbarButton-currentOutlineItem.svg',
            'data_custom/pdf_viewer/6.5.438/web/images/toolbarButton-download.svg',
            'data_custom/pdf_viewer/6.5.438/web/images/toolbarButton-editorFreeText.svg',
            'data_custom/pdf_viewer/6.5.438/web/images/toolbarButton-editorHighlight.svg',
            'data_custom/pdf_viewer/6.5.438/web/images/toolbarButton-editorInk.svg',
            'data_custom/pdf_viewer/6.5.438/web/images/toolbarButton-editorSignature.svg',
            'data_custom/pdf_viewer/6.5.438/web/images/toolbarButton-editorStamp.svg',
            'data_custom/pdf_viewer/6.5.438/web/images/toolbarButton-menuArrow.svg',
            'data_custom/pdf_viewer/6.5.438/web/images/toolbarButton-menuArrowNova.svg',
            'data_custom/pdf_viewer/6.5.438/web/images/toolbarButton-openFile.svg',
            'data_custom/pdf_viewer/6.5.438/web/images/toolbarButton-pageDown.svg',
            'data_custom/pdf_viewer/6.5.438/web/images/toolbarButton-pageUp.svg',
            'data_custom/pdf_viewer/6.5.438/web/images/toolbarButton-presentationMode.svg',
            'data_custom/pdf_viewer/6.5.438/web/images/toolbarButton-print.svg',
            'data_custom/pdf_viewer/6.5.438/web/images/toolbarButton-search.svg',
            'data_custom/pdf_viewer/6.5.438/web/images/toolbarButton-secondaryToolbarToggle.svg',
            'data_custom/pdf_viewer/6.5.438/web/images/toolbarButton-signaturePropertiesError.svg',
            'data_custom/pdf_viewer/6.5.438/web/images/toolbarButton-signaturePropertiesVerified.svg',
            'data_custom/pdf_viewer/6.5.438/web/images/toolbarButton-viewAttachments.svg',
            'data_custom/pdf_viewer/6.5.438/web/images/toolbarButton-viewLayers.svg',
            'data_custom/pdf_viewer/6.5.438/web/images/toolbarButton-viewOutline.svg',
            'data_custom/pdf_viewer/6.5.438/web/images/toolbarButton-viewThumbnail.svg',
            'data_custom/pdf_viewer/6.5.438/web/images/toolbarButton-viewsManagerToggle.svg',
            'data_custom/pdf_viewer/6.5.438/web/images/toolbarButton-zoomIn.svg',
            'data_custom/pdf_viewer/6.5.438/web/images/toolbarButton-zoomOut.svg',
            'data_custom/pdf_viewer/6.5.438/web/images/treeitem-collapsed.svg',
            'data_custom/pdf_viewer/6.5.438/web/images/treeitem-expanded.svg',
            'data_custom/pdf_viewer/6.5.438/web/locale/ach/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/af/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/an/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/ar/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/ast/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/az/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/be/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/bg/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/bn/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/bo/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/bqi/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/br/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/brx/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/bs/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/ca/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/cak/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/ckb/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/cs/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/cy/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/da/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/de/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/dsb/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/el/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/en-CA/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/en-GB/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/en-US/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/eo/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/es-AR/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/es-CL/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/es-ES/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/es-MX/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/et/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/eu/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/fa/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/ff/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/fi/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/fr/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/fur/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/fy-NL/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/ga-IE/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/gd/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/gl/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/gn/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/gu-IN/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/he/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/hi-IN/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/hr/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/hsb/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/hu/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/hy-AM/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/hye/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/ia/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/id/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/is/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/it/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/ja/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/ka/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/kab/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/kk/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/km/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/kn/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/ko/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/lij/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/lo/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/locale.json',
            'data_custom/pdf_viewer/6.5.438/web/locale/lt/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/ltg/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/lv/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/meh/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/mk/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/ml/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/mr/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/ms/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/my/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/nb-NO/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/ne-NP/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/nl/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/nn-NO/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/oc/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/pa-IN/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/pl/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/pt-BR/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/pt-PT/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/rm/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/ro/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/ru/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/sat/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/sc/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/scn/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/sco/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/si/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/sk/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/skr/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/sl/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/son/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/sq/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/sr/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/sv-SE/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/szl/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/ta/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/te/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/tg/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/th/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/tl/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/tr/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/trs/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/uk/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/ur/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/uz/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/vi/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/wo/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/xh/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/zh-CN/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/locale/zh-TW/viewer.ftl',
            'data_custom/pdf_viewer/6.5.438/web/standard_fonts/FoxitDingbats.pfb',
            'data_custom/pdf_viewer/6.5.438/web/standard_fonts/FoxitFixed.pfb',
            'data_custom/pdf_viewer/6.5.438/web/standard_fonts/FoxitFixedBold.pfb',
            'data_custom/pdf_viewer/6.5.438/web/standard_fonts/FoxitFixedBoldItalic.pfb',
            'data_custom/pdf_viewer/6.5.438/web/standard_fonts/FoxitFixedItalic.pfb',
            'data_custom/pdf_viewer/6.5.438/web/standard_fonts/FoxitSerif.pfb',
            'data_custom/pdf_viewer/6.5.438/web/standard_fonts/FoxitSerifBold.pfb',
            'data_custom/pdf_viewer/6.5.438/web/standard_fonts/FoxitSerifBoldItalic.pfb',
            'data_custom/pdf_viewer/6.5.438/web/standard_fonts/FoxitSerifItalic.pfb',
            'data_custom/pdf_viewer/6.5.438/web/standard_fonts/FoxitSymbol.pfb',
            'data_custom/pdf_viewer/6.5.438/web/standard_fonts/LICENSE_FOXIT',
            'data_custom/pdf_viewer/6.5.438/web/standard_fonts/LICENSE_LIBERATION',
            'data_custom/pdf_viewer/6.5.438/web/standard_fonts/LiberationSans-Bold.ttf',
            'data_custom/pdf_viewer/6.5.438/web/standard_fonts/LiberationSans-BoldItalic.ttf',
            'data_custom/pdf_viewer/6.5.438/web/standard_fonts/LiberationSans-Italic.ttf',
            'data_custom/pdf_viewer/6.5.438/web/standard_fonts/LiberationSans-Regular.ttf',
            'data_custom/pdf_viewer/6.5.438/web/viewer.css',
            'data_custom/pdf_viewer/6.5.438/web/viewer.html',
            'data_custom/pdf_viewer/6.5.438/web/viewer.mjs',
            'data_custom/pdf_viewer/6.5.438/web/viewer.mjs.map',
            'data_custom/pdf_viewer/6.5.438/web/wasm/LICENSE_JBIG2',
            'data_custom/pdf_viewer/6.5.438/web/wasm/LICENSE_OPENJPEG',
            'data_custom/pdf_viewer/6.5.438/web/wasm/LICENSE_PDFJS_JBIG2',
            'data_custom/pdf_viewer/6.5.438/web/wasm/LICENSE_PDFJS_OPENJPEG',
            'data_custom/pdf_viewer/6.5.438/web/wasm/LICENSE_PDFJS_QCMS',
            'data_custom/pdf_viewer/6.5.438/web/wasm/LICENSE_PDFJS_QUICKJS',
            'data_custom/pdf_viewer/6.5.438/web/wasm/LICENSE_QCMS',
            'data_custom/pdf_viewer/6.5.438/web/wasm/LICENSE_QUICKJS',
            'data_custom/pdf_viewer/6.5.438/web/wasm/jbig2.wasm',
            'data_custom/pdf_viewer/6.5.438/web/wasm/jbig2_nowasm_fallback.js',
            'data_custom/pdf_viewer/6.5.438/web/wasm/openjpeg.wasm',
            'data_custom/pdf_viewer/6.5.438/web/wasm/openjpeg_nowasm_fallback.js',
            'data_custom/pdf_viewer/6.5.438/web/wasm/qcms_bg.wasm',
            'data_custom/pdf_viewer/6.5.438/web/wasm/quickjs-eval.js',
            'data_custom/pdf_viewer/6.5.438/web/wasm/quickjs-eval.wasm',
            'data_custom/pdf_viewer/web/document-6.5.438.js',
            'data_custom/pdf_viewer/web/viewer.html',
            'themes/default/templates_custom/MEDIA_PDF.tpl',
        );
    }
}
