<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\View\Import;

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Uddeim\Component\Uddeim\Administrator\View\LegacyHtmlView;

/** Import messages from other PMS components. */
class HtmlView extends LegacyHtmlView
{
    /** @var array<int, int> source type => number of messages */
    public $sources = [];

    /** @var array<int, string> source type => display name */
    public $names = [];

    protected function prepare(array $legacy): void
    {
        // 2 = no other PMS found: the page was hidden as a tab before.
        if ($legacy['config']->pmsimportdone > 1) {
            throw new \Exception($this->getLanguage()->_('JGLOBAL_RESOURCE_NOT_FOUND'), 404);
        }

        /** @var \Uddeim\Component\Uddeim\Administrator\Model\ImportModel $model */
        $model         = $this->getModel();
        $this->sources = $model->getSources();

        foreach (array_keys($this->sources) as $type) {
            $this->names[$type] = $model->getSourceName($type);
        }
    }

    protected function pageTitle(): string
    {
        return Text::_('COM_UDDEIM_ADM_IMPORT');
    }
}
