<?php

/**
 * @package   Nicepage Website Builder
 * @author    Nicepage https://www.nicepage.com
 * @copyright Copyright (c) 2016 - 2019 Nicepage
 * @license   http://www.gnu.org/licenses/gpl-2.0.html GNU/GPLv2 or later
 */

namespace NP\Plugins;

defined('_JEXEC') or die;

require_once JPATH_ADMINISTRATOR . '/components/com_nicepage/helpers/nicepage.php';

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Uri\Uri;
use NP\Editor\Editor;
use NP\Factory as NpFactory;

class EditorXtdPlugin extends CMSPlugin {

    protected $autoloadLanguage = true;

    /**
     * @param string $name Name
     */
    public function onDisplay($name)
    {
        /**
         * Load the language file on instantiation.
         */
        if (!$this->isDisplayed()) {
            return;
        }

        HTMLHelper::_('jquery.framework');

        $this->updateDuplicatedPageId();

        $editor = new Editor();
        $editor->addCommonScript();
        $editor->addLinkDialogScript();
        $editor->addDataBridgeScript();
        $editor->addMainScript();
        $editor->includeScripts();
        $editor->includeStyles();

        $this->displayScreenshots();
    }

    /**
     * Check editor button displaying
     *
     * @return bool
     */
    public function isDisplayed()
    {
        $app = Factory::getApplication();
        $option = $app->input->get('option');
        $aid = $app->input->get('id', '');

        if (!in_array($option, array('com_content')) || '' == $aid || !$app->isClient('administrator')) {
            return false;
        }

        if (!$this->_npInstalled()) {
            return false;
        }

        return true;
    }

    /**
     * Update nicepage id after duplicating
     */
    public function updateDuplicatedPageId()
    {
        $id = Factory::getApplication()->input->get('id', '');
        \NicepageHelpersNicepage::getSectionsTable()->updateDuplicatedPageId($id);
    }

    /**
     * Display screenshot of article, created from sections
     */
    public function displayScreenshots()
    {
        $aid = Factory::getApplication()->input->get('id', '');

        if (!$aid) {
            return;
        }

        $page = NpFactory::getPage($aid);

        if (!$page) {
            return;
        }

        $page->setPageView('thumbnail');
        $page->buildPageElements();
        $content = $page->get();

        $content = str_replace('[[site_path_live]]', dirname(dirname((Uri::current()))) . '/', $content);
        $content = call_user_func('base' . '64_encode', $content);
        $css = <<<EOF
fieldset.adminform {
    display:none;
}
.nicepage-button {
    margin: 20px;
}
#preview-container {
    overflow: hidden;
}
#preview-frame {
    transform: scale(0.3);
    transform-origin: 0 0;
    height: 333.333%;
    max-width: 100%;
}
EOF;
        $js = <<<EOF
function renderScreenshots()
{
    (function($){
        var previewContainer = $('<div>', {
            id: 'preview-container'
        }),
        previewFrame = $('<iframe>', {
            id: 'preview-frame',
            frameborder: 0,
            scrolling: 'no',
            width: '9999px'
        });

        $('.adminform').before(previewContainer);
        previewContainer.append(previewFrame);
        
        var doc = previewFrame[0].contentDocument;
        doc.open();
        doc.write(decodeURIComponent(Array.prototype.map.call(atob('$content'), function(c) {
            return '%' + ('00' + c.charCodeAt(0).toString(16)).slice(-2)
        }).join('')));
        doc.close();
        
        previewFrame.on("load", function() {
            var containerHeight = 0;
            $('section', previewFrame.contents()).each(function(i, el) {
                containerHeight += $(el).height();
            });
            
            previewContainer.height(containerHeight * 0.3);
        });
        
        $('body', previewFrame.contents()).click(function(e) {
            runNicepage();
        });
    })(jQuery);
}

jQuery(function($) {
    renderScreenshots();
});
EOF;
        $doc = Factory::getDocument();
        $doc->addScriptDeclaration($js);
        $doc->addStyleDeclaration($css);
    }

    /**
     * Check on exist nicepage plugin
     *
     * @return bool
     */
    public function _npInstalled()
    {
        if (!file_exists(dirname(JPATH_ADMINISTRATOR) . '/components/com_nicepage')) {
            return false;
        }

        if (!ComponentHelper::getComponent('com_nicepage', true)->enabled) {
            return false;
        }
        return true;
    }
}
