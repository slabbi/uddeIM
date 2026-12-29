<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Plugin\Content\UddeimContentlink\Helper;

defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Language;
use Joomla\CMS\Language\LanguageFactoryInterface;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\User\User;
use Joomla\CMS\User\UserFactoryInterface;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

/**
 * Tells authors in the inbox of uddeIM that someone else published their article.
 */
final class ArticleNotice
{
    /** @param int $actorId the user who publishes the article, or 0 */
    public function __construct(private \uddeIMAPI $api, private DatabaseInterface $db, private int $actorId)
    {
    }

    public function send(int $articleId): void
    {
        $article  = $this->getArticle($articleId);
        $authorId = (int) ($article->created_by ?? 0);

        if (!$authorId || $authorId === $this->actorId) {
            return;
        }

        $author = Factory::getContainer()->get(UserFactoryInterface::class)->loadUserById($authorId);
        $start  = $article->publish_up ? Factory::getDate($article->publish_up) : null;
        $end    = $article->publish_down ? Factory::getDate($article->publish_down) : null;
        $now    = Factory::getDate();

        if (!$author->id || ($end && $end <= $now)) {
            return;
        }

        $language = $this->getLanguage($author);
        $prefix   = 'PLG_CONTENT_UDDEIM_CONTENTLINK_';
        $title    = '[b]' . trim((string) preg_replace('/\s+/u', ' ', strtr((string) $article->title, '[]', '()'))) . '[/b]';

        if ($start && $start > $now) {
            $start->setTimezone(new \DateTimeZone(
                $author->getParam('timezone') ?: Factory::getApplication()->get('offset', 'UTC')
            ));
            $text = \sprintf(
                $language->_($prefix . 'APPROVED'),
                $title,
                $start->format($language->_('DATE_FORMAT_LC4') . ' H:i', true, false)
            );
        } else {
            $text = \sprintf($language->_($prefix . 'PUBLISHED'), $title);

            if ($this->canOpen($author, $article)) {
                $text .= "\n\n[topurl=" . Uri::root() . 'index.php?option=com_content&view=article&id=' . (int) $article->id
                    . '&catid=' . (int) $article->catid . ']' . $language->_($prefix . 'OPEN') . '[/topurl]';
            }
        }

        // uddeIM does not store the same text twice, so an article that is published again gives no second notice.
        $this->api->sendNotice($authorId, (string) $this->api->getConfiguration()->sysm_username, $text);
    }

    private function getArticle(int $id): ?object
    {
        $db    = $this->db;
        $query = $db->getQuery(true)
            ->select($db->quoteName(['a.id', 'a.title', 'a.catid', 'a.created_by', 'a.access', 'a.publish_up', 'a.publish_down']))
            ->select($db->quoteName(['c.access', 'c.published'], ['category_access', 'category_published']))
            ->from($db->quoteName('#__content', 'a'))
            ->join('LEFT', $db->quoteName('#__categories', 'c'), $db->quoteName('c.id') . ' = ' . $db->quoteName('a.catid'))
            ->where($db->quoteName('a.id') . ' = :id')
            ->where($db->quoteName('a.state') . ' = 1')
            ->bind(':id', $id, ParameterType::INTEGER);

        return $db->setQuery($query)->loadObject();
    }

    private function canOpen(User $author, object $article): bool
    {
        return (int) $article->category_published === 1
            && !array_diff([(int) $article->access, (int) $article->category_access], $author->getAuthorisedViewLevels());
    }

    /** The language of the author, not of the user who publishes the article. */
    private function getLanguage(User $user): Language
    {
        $tag      = $user->getParam('language') ?: ComponentHelper::getParams('com_languages')->get('site', 'en-GB');
        $language = Factory::getContainer()->get(LanguageFactoryInterface::class)->createLanguage($tag);

        // English first, for a language without a translation.
        foreach (array_unique(['en-GB', $tag]) as $name) {
            $language->load('plg_content_uddeim_contentlink', \dirname(__DIR__, 2), $name, true, false);
        }

        return $language;
    }
}
