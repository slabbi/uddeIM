<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Site\Service;

defined('_JEXEC') or die;

use Joomla\CMS\Event\PageCache\IsExcludedEvent;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Log\Log;
use Joomla\CMS\Response\JsonResponse;

/**
 * What happens after an unexpected fault: visitors get a short, friendly text, and the technical
 * details are in the log of Joomla (uddeim.errors.php). Modules and plugins can use log() as well.
 */
final class Fault
{
    private const LOG_FILE = 'uddeim.errors.php';

    /** @param string $source part of uddeIM in which the fault occurred */
    public static function log(\Throwable $error, string $source = 'com_uddeim'): void
    {
        static $registered = false;

        // A fault while writing the log, such as a folder without write permission, must not reach the visitor.
        try {
            if (!$registered) {
                Log::addLogger(['text_file' => self::LOG_FILE], Log::ERROR, ['com_uddeim']);
                $registered = true;
            }

            Log::add($source . ': ' . self::describe($error), Log::ERROR, 'com_uddeim');
        } catch (\Throwable $e) {
        }
    }

    /** The page after a fault, in the format of the request. */
    public static function show(\Throwable $error): void
    {
        $app     = Factory::getApplication();
        $code    = \in_array($error->getCode(), [403, 404], true) ? $error->getCode() : 500;
        $unknown = $code === 500;

        if ($unknown) {
            self::log($error);
        }

        $app->getLanguage()->load('com_uddeim', JPATH_SITE . '/components/com_uddeim');
        $app->setHeader('status', (string) $code, true);
        self::keepOutOfPageCache();

        $text = Text::_($unknown ? 'COM_UDDEIM_ERROR_GENERAL' : 'COM_UDDEIM_VIOLATION');
        $type = $app->getDocument()->getType();

        if ($type === 'json') {
            echo new JsonResponse(null, $text, true, true);

            return;
        }

        if ($type !== 'html') {
            echo $text;

            return;
        }

        $input   = $app->getInput();
        $message = $unknown && \in_array($input->getCmd('task'), ['save', 'publicsave'], true) ? $input->post->get('pmessage', '', 'raw') : '';

        echo LayoutHelper::render('notice', [
            'text'    => $text,
            'type'    => 'warning',
            'message' => \is_string($message) ? $message : '',
            'details' => $unknown && $app->getIdentity()?->authorise('core.admin') ? self::describe($error) : '',
        ], null, ['component' => 'com_uddeim', 'client' => 0]);
    }

    /** One line with the fault and its causes. */
    private static function describe(\Throwable $error): string
    {
        $lines = [];

        for ($e = $error; $e; $e = $e->getPrevious()) {
            $lines[] = \get_class($e) . ' "' . mb_substr($e->getMessage(), 0, 500) . '" in ' . $e->getFile() . ':' . $e->getLine();
        }

        return trim(preg_replace('/\s+/', ' ', str_replace(JPATH_ROOT, '', implode(', caused by ', $lines))) ?? $error->getFile() . ':' . $error->getLine());
    }

    /** Joomla's page cache also stores pages with an error, and would keep showing them after the fault is solved. */
    private static function keepOutOfPageCache(): void
    {
        Factory::getApplication()->getDispatcher()->addListener(
            'onPageCacheIsExcluded',
            static fn (IsExcludedEvent $event) => $event->addResult(true)
        );
    }
}
