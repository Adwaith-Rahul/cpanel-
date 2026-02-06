<?php
/**
 * @package   Nicepage Website Builder
 * @author    Nicepage https://www.nicepage.com
 * @copyright Copyright (c) 2016 - 2019 Nicepage
 * @license   http://www.gnu.org/licenses/gpl-2.0.html GNU/GPLv2 or later
 */

namespace NP\Builder;

defined('_JEXEC') or die;

use Joomla\CMS\Router\Route;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\String\StringHelper;
use Joomla\Component\Finder\Administrator\Indexer\Helper;

/**
 * Class SearchDataBuilder
 */
class SearchDataBuilder extends DataBuilder
{
    private $_item;
    private $_data;

    /**
     * SearchDataBuilder constructor.
     *
     * @param object $item    Article object
     * @param array  $options Search options
     */
    public function __construct($item, $options)
    {
        $this->_item = $item;
        $this->_options = $options;
        $this->_data = array(
            'post-header' => $this->title(),
            'post-header-link' => $this->titleLink(),
            'post-content' => $this->content(),
            'post-image' => '',
            'post-alt-image' => '',
            'post-readmore-text' => '',
            'post-readmore-link' => '',
            'post-metadata-author' => '',
            'post-metadata-date' => '',
            'post-metadata-category' => '',
            'post-metadata-edit' => '',
            'post-tags' => '',
            'post-type' => '',
        );
    }

    /**
     * Get post data
     *
     * @return array
     */
    public function getData()
    {
        return $this->_data;
    }

    /**
     * Get search item title
     *
     * @return mixed
     */
    public function title()
    {
        return $this->_item->title;
    }

    /**
     * Get search item content
     *
     * @return false|string|string[]|null
     */
    public function content()
    {
        $description = '';
        $show_description = $this->_options['params']->get('show_description', 1);
        if ($show_description) {
            // Calculate number of characters to display around the result
            $term_length = StringHelper::strlen($this->_options['query']->input);
            $desc_length = $this->_options['params']->get('description_length', 255);
            $pad_length = $term_length < $desc_length ? (int)floor(($desc_length - $term_length) / 2) : 0;

            // Make sure we highlight term both in introtext and fulltext
            $full_description = $this->_item->description;
            if (!empty($this->_item->summary) && !empty($this->_item->body)) {
                $full_description = Helper::parse($this->_item->summary . $this->_item->body);
            }

            // Find the position of the search term
            $pos = $term_length ? StringHelper::strpos(StringHelper::strtolower($full_description), StringHelper::strtolower($this->_options['query']->input)) : false;

            // Find a potential start point
            $start = ($pos && $pos > $pad_length) ? $pos - $pad_length : 0;

            // Find a space between $start and $pos, start right after it.
            $space = StringHelper::strpos($full_description, ' ', $start > 0 ? $start - 1 : 0);
            $start = ($space && $space < $pos) ? $space + 1 : $start;

            $description = HTMLHelper::_('string.truncate', StringHelper::substr($full_description, $start), $desc_length, true);
        }
        return $description;
    }

    /**
     * Get search item title link
     *
     * @return string
     */
    public function titleLink()
    {
        return Route::_($this->_item->route);
    }
}
