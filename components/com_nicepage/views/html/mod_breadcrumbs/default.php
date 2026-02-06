<?php
use Joomla\CMS\Language\Text;

$separator = $breadcrumbsOptions['separator'];
?>
<ul itemscope itemtype="https://schema.org/BreadcrumbList" class="<?php echo $breadcrumbsOptions['class']; ?>">
    <?php if ($params->get('showHere', 1)) : ?>
        <li class="<?php echo $breadcrumbsOptions['itemClass']; ?>">
            <a href="#" class="<?php echo $breadcrumbsOptions['linkClass']; ?>" style="pointer-events: none;<?php echo $breadcrumbsOptions['linkStyle']; ?>">
                <?php echo Text::_('MOD_BREADCRUMBS_HERE'); ?>&#160;
            </a>
        </li>
    <?php endif; ?>

    <?php
    // Get rid of duplicated entries on trail including home page when using multilanguage
    for ($i = 0; $i < $count; $i++) {
        if ($i === 1 && !empty($list[$i]->link) && !empty($list[$i - 1]->link) && $list[$i]->link === $list[$i - 1]->link) {
            unset($list[$i]);
        }
    }

    // Find last and penultimate items in breadcrumbs list
    end($list);
    $last_item_key   = key($list);
    prev($list);
    $penult_item_key = key($list);

    // Make a link if not the last item in the breadcrumbs
    $show_last = $params->get('showLast', 1);

    // Generate the trail
    foreach ($list as $key => $item) :
        if ($key !== $last_item_key) :
            // Render all but last item - along with separator ?>
            <li itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem" class="<?php echo $breadcrumbsOptions['itemClass']; ?>">
                <?php if (!empty($item->link)) : ?>
                    <a itemprop="item" href="<?php echo $item->link; ?>" class="<?php echo $breadcrumbsOptions['linkClass']; ?>" style=""><span itemprop="name"><?php echo $item->name; ?></span></a>
                <?php else : ?>
                    <a itemprop="item" href="#" class="<?php echo $breadcrumbsOptions['linkClass']; ?>" style="pointer-events: none;<?php echo $breadcrumbsOptions['linkStyle']; ?>">
                        <?php echo $item->name; ?>
                    </a>
                <?php endif; ?>
                <meta itemprop="position" content="<?php echo $key + 1; ?>">
            </li>
            <?php if (($key !== $penult_item_key) || $show_last) : ?>
                <?php echo $separator; ?>
            <?php endif; ?>
        <?php elseif ($show_last) :
            // Render last item if reqd. ?>
            <li itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem" class="<?php echo $breadcrumbsOptions['itemClass']; ?>">
                <a itemprop="item" href="#" class="<?php echo $breadcrumbsOptions['linkClass']; ?>" style="pointer-events: none;<?php echo $breadcrumbsOptions['linkStyle']; ?>">
                    <?php echo $item->name; ?>
                </a>
                <meta itemprop="position" content="<?php echo $key + 1; ?>">
            </li>
        <?php endif;
    endforeach; ?>
    <?php echo $breadcrumbsOptions['separatorIcon']; ?>
</ul>
