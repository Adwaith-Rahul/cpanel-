<?php
/**
 * @package   Nicepage Website Builder
 * @author    Nicepage https://www.nicepage.com
 * @copyright Copyright (c) 2016 - 2019 Nicepage
 * @license   http://www.gnu.org/licenses/gpl-2.0.html GNU/GPLv2 or later
 */
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Uri\Uri;

// Load translations
$lang = Factory::getLanguage()->load('com_nicepage.sys', JPATH_ADMINISTRATOR);

/**
 * Get css for menu
 *
 * @return false|mixed|string
 */
function getNpMenuCss() {
    $nicepageIcon = Uri::getInstance(Uri::root())->toString() . '/components/com_nicepage/assets/images/button-icon.png?r=' . md5(mt_rand(1, 100000));
    ob_start();
    ?>
    <style>
        .np-icon {
            background: url('<?php echo $nicepageIcon; ?>') no-repeat;
            float: left;
            width: 18px;
            height: 18px;
            background-size: 18px;
            margin: 0 0.85rem;
        }
    </style>
    <?php
    return ob_get_clean();
}

/**
 * Get js for menu
 *
 * @return false|mixed|string
 */
function getNpMenuJs() {
    ob_start();
    ?>
    <script>
        // build np menu for main section
        var npMenuItem = document.querySelector('#np-menu>li'),
            mainMenuItems = document.querySelectorAll('.main-nav-container>ul>li'),
            contentMenuItem = mainMenuItems && mainMenuItems[1];
        if (contentMenuItem && npMenuItem) {
            contentMenuItem.parentNode.insertBefore(npMenuItem, contentMenuItem.nextSibling);
            var npMenuContainer = document.getElementById("np-menu-container");
            npMenuContainer.parentNode.removeChild(npMenuContainer);
        }
        // build np menu for components section
        var npComponentMenuItem = document.querySelector('#np-component-menu>li'),
            componentMenuItemLink = document.querySelector('.main-nav-container>ul>li>ul>li>a[href*="nicepage.start"][class*="has-arrow"]');
        if (componentMenuItemLink && npComponentMenuItem) {
            var componentMenuItem = componentMenuItemLink.parentNode;
            componentMenuItem.parentNode.insertBefore(npComponentMenuItem, componentMenuItem.nextSibling);
            componentMenuItem.parentNode.removeChild(componentMenuItem);
            var npComponentMenuContainer = document.getElementById("np-component-menu-container");
            npComponentMenuContainer.parentNode.removeChild(npComponentMenuContainer);
        }
    </script>
    <?php
    return ob_get_clean();
}

/**
 * Get menu
 *
 * @param object  $nicepageComponentItems Component menu items
 * @param boolean $isMainMenu             Flag for menu type
 *
 * @return string
 */
function getNpMenu($nicepageComponentItems, $isMainMenu = true) {
    $startIndex = $isMainMenu ? 1 : 2;
    $containerId = $isMainMenu ? 'np-menu-container' : 'np-component-menu-container';
    $menuId = $isMainMenu ? 'np-menu' : 'np-component-menu';
    $dashboardHtml = '';
    if ($isMainMenu) {
        $dashboardHtml = <<<HTML
<span class="menu-dashboard">
    <a href="#">
        <span class="icon-th-large" title="Nicepage Dashboard" aria-hidden="true"></span>
        <span class="visually-hidden">Nicepage Dashboard</span>
    </a>
</span>
HTML;
    }

    $nicepageMenu = '<div id="' . $containerId . '" style="display:none"><ul id="' . $menuId . '" class="nav flex-column main-nav" >';
    $nicepageMenu .= '<li class="item parent item-level-' . $startIndex . '" ><a class="has-arrow" data-toggle="dropdown" href="#">';
    if ($isMainMenu) {
        $nicepageMenu .= '<span class="np-icon">&nbsp;</span>';
    }
    $nicepageMenu .= '<span class="sidebar-item-title">' . Text::_($nicepageComponentItems->title) . '</strong>';
    $nicepageMenu .= '</a>' . $dashboardHtml;
    $nicepageMenu .= '<ul class="collapse-level-1 mm-collapse">';
    $ulIterator = $startIndex + 1;
    $liIterator = $startIndex + 1;
    foreach ($nicepageComponentItems->submenu as $key => $sub) {
        $liClass = 'item item-level-' . $liIterator;
        $title = '<span class="sidebar-item-title">' . Text::_($sub->title) . '</span>';
        if (strpos($sub->link, 'view=theme') !== false) {
            $needCloseThemeItems = true;
            if (array_key_exists($key + 1, $nicepageComponentItems->submenu)
                && strpos($nicepageComponentItems->submenu[$key + 1]->link, 'view=theme') !== false
            ) {
                $needCloseThemeItems = false;
            }
            if (strpos($sub->link, 'element=') !== false) {
                if (strpos($sub->link, 'element=Header') !== false) {
                    $nicepageMenu .= '<li class="divider"><span></span></li>';
                }
                $nicepageMenu .= '<li class="' . $liClass . '"><a class="' . $sub->class . '" href="' . $sub->link . '">' . $title . '</a></li>';
                if ($needCloseThemeItems) {
                    $nicepageMenu .= '</ul></li>'; // Close Theme
                    $ulIterator = $startIndex + 1;
                    $liIterator = $startIndex + 1;
                }
            } else {
                $nicepageMenu .= '<li class="parent ' . $liClass . '"><a class="has-arrow ' . $sub->class . '" href="' . $sub->link . '">' . $title . '</a>' . $dashboardHtml;
                $nicepageMenu .= '<ul class="collapse-level-' . $ulIterator . ' mm-collapse">';
                if ($ulIterator < 3) {
                    $ulIterator++;
                    $liIterator++;
                }
            }
        } else if (strpos($sub->link, 'view=templates') !== false) {
            $needCloseTemplatesItems = true;
            if (array_key_exists($key+1, $nicepageComponentItems->submenu)
                && strpos($nicepageComponentItems->submenu[$key + 1]->link, 'view=templates') !== false
            ) {
                $needCloseTemplatesItems = false;
            }
            if (strpos($sub->link, 'key=') !== false) {
                $nicepageMenu .= '<li class="' . $liClass . '"><a class="' . $sub->class . '" href="' . $sub->link . '">' . $title . '</a></li>';
                if ($needCloseTemplatesItems) {
                    $nicepageMenu .= '</ul></li>'; // Close Templates
                    $ulIterator = $startIndex + 1;
                    $liIterator = $startIndex + 1;
                }
            } else {
                $nicepageMenu .= '<li class="parent ' . $liClass . '"><a class="has-arrow ' . $sub->class . '" href="' . $sub->link . '">' . $title . '</a>' . $dashboardHtml;
                $nicepageMenu .= '<ul class="collapse-level-' . $ulIterator . ' mm-collapse">';
                if ($ulIterator < 3) {
                    $ulIterator++;
                    $liIterator++;
                }
            }
        } else {
            $nicepageMenu .= '<li class="' . $liClass . '"><a class="' . $sub->class . '" href="' . $sub->link . '">' . $title . '</a></li>';
        }
    }
    $nicepageMenu .= '</ul>';
    $nicepageMenu .= '</li></ul></div>';
    return $nicepageMenu;
}

if ($nicepageComponentItems && !empty($nicepageComponentItems->submenu)) {
    echo getNpMenu($nicepageComponentItems, false);
    echo getNpMenu($nicepageComponentItems);
    echo getNpMenuCss();
    echo getNpMenuJs();
}
