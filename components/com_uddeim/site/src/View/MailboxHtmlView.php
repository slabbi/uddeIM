<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Site\View;

defined('_JEXEC') or die;

use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;

/**
 * Shared base for the pages of the mailbox. The templates in tmpl/<page> can be
 * overridden in the Joomla template, in html/com_uddeim/<page>.
 */
abstract class MailboxHtmlView extends BaseHtmlView
{
    /** @var object uddeIM configuration */
    public $config;

    /** @var int */
    public $userId = 0;

    /** @var int Itemid for the links on the page */
    public $itemId = 0;

    /** @var string HTML of the title and the uddeIM menu */
    public $menu = '';

    /** @var string HTML of the links and the number of messages at the bottom of the page */
    public $footer = '';

    /** Address of a page or action of uddeIM, ready for use in an attribute. */
    protected function link(string $task, string $query = ''): string
    {
        return \uddeIMsefRelToAbs('index.php?option=com_uddeim&task=' . $task . '&Itemid=' . $this->itemId . $query);
    }

    /** Address of an icon of the uddeIM style. */
    protected function icon(string $file): string
    {
        return \uddeIMgetPath('live_site') . '/components/com_uddeim/templates/' . $this->config->templatedir . '/images/' . $file;
    }

    /** The output of a function that prints its HTML. */
    protected function capture(callable $function, ...$arguments): string
    {
        ob_start();

        try {
            $function(...$arguments);
        } finally {
            $output = ob_get_clean();
        }

        return $output;
    }
}
