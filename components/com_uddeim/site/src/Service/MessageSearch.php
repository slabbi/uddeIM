<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Site\Service;

defined('_JEXEC') or die;

use Joomla\Database\DatabaseInterface;

/**
 * Text search for the message lists.
 *
 * It only supplies an extra condition for the existing list queries. Those
 * queries already limit the result to the messages the user can see.
 *
 * What can be searched depends on how each message was stored (cryptmode):
 * 0 is plain text and is searched by the database, 1, 3 and 5 are decoded here,
 * 2 and 4 need the password of the message and are only found by name.
 */
class MessageSearch
{
    public const MIN_LENGTH = 2;
    public const MAX_LENGTH = 100;

    /** At most this many encoded messages are decoded for one list, newest first. */
    public const DECODE_LIMIT = 2000;

    private const MAX_WORDS = 10;

    private string $term;

    /** @var string[] */
    private array $words = [];

    /** @var array<string, string> Conditions that were already built in this request */
    private array $conditions = [];

    private bool $limited = false;

    public function __construct(
        private DatabaseInterface $db,
        private int $userId,
        private object $config,
        string $term
    ) {
        $this->term = self::cleanTerm($term);

        if (mb_strlen($this->term) >= self::MIN_LENGTH) {
            $this->words = \array_slice(array_values(array_unique(explode(' ', $this->term))), 0, self::MAX_WORDS);
        }
    }

    /** Remove surplus spaces and limit the length. */
    public static function cleanTerm(string $term): string
    {
        $term = trim((string) preg_replace('/\s+/u', ' ', $term));

        return trim(mb_substr($term, 0, self::MAX_LENGTH));
    }

    public function getTerm(): string
    {
        return $this->term;
    }

    public function isActive(): bool
    {
        return $this->words !== [];
    }

    /** Were there more encoded messages than one search decodes? */
    public function isLimited(): bool
    {
        return $this->limited;
    }

    /**
     * Condition for a query on #__uddeim with the alias "a".
     *
     * @param string   $box     inbox, outbox or archive
     * @param int|null $partner Only messages with this user (0 = public users)
     */
    public function condition(string $box, ?int $partner = null): string
    {
        if (!$this->isActive()) {
            return '';
        }

        $key = $box . ':' . $partner;

        if (!isset($this->conditions[$key])) {
            $names = array_map(fn ($word) => $this->nameCondition($box, $word), $this->words);
            $words = [];

            foreach ($this->words as $i => $word) {
                $words[] = '((a.cryptmode = 0 AND ' . $this->textCondition($word) . ') OR ' . $names[$i] . ')';
            }

            $ids = $this->findDecoded($box, $partner, $names);

            $this->conditions[$key] = ' AND ((' . implode(' AND ', $words) . ')'
                . ($ids ? ' OR a.id IN (' . implode(',', $ids) . ')' : '') . ')';
        }

        return $this->conditions[$key];
    }

    /** Number of messages in the boxes whose text cannot be searched without their password. */
    public function countLocked(array $boxes, ?int $partner = null): int
    {
        $scopes = array_map(fn ($box) => '(' . $this->scope($box, $partner) . ')', $boxes);

        return (int) $this->db->setQuery(
            'SELECT COUNT(*) FROM ' . $this->db->quoteName('#__uddeim', 'a')
            . ' WHERE a.cryptmode IN (2, 4) AND (' . implode(' OR ', $scopes) . ')'
        )->loadResult();
    }

    private function like(string $word): string
    {
        // A backslash is an escape character for LIKE as well.
        $word = $this->db->escape(str_replace('\\', '\\\\', $word), true);

        return ' LIKE ' . $this->db->quote('%' . $word . '%', false);
    }

    /**
     * A text column of the messages. On a site that was updated and whose tables are not converted
     * for emoji yet, the database refuses to compare such a column with an emoji.
     */
    private function column(string $name, string $word): string
    {
        $column = 'a.' . $name;

        return preg_match('/[\x{10000}-\x{10FFFF}]/u', $word) ? 'CONVERT(' . $column . ' USING utf8mb4)' : $column;
    }

    /** Messages are stored with double backslashes, messages of older versions with single ones. */
    private function textCondition(string $word): string
    {
        $forms = array_unique([$word, str_replace('\\', '\\\\', $word)]);

        return '(' . implode(' OR ', array_map(fn ($form) => $this->column('message', $form) . $this->like($form), $forms)) . ')';
    }

    /** The name of the other user, as the lists show it. */
    private function nameCondition(string $box, string $word): string
    {
        $like   = $this->like($word);
        $column = $this->db->quoteName('u.' . ($this->config->realnames ? 'name' : 'username'));
        $other  = $box === 'outbox' ? 'a.toid' : 'a.fromid';
        $user   = 'SELECT 1 FROM ' . $this->db->quoteName('#__users', 'u') . ' WHERE u.id = ' . $other;

        // The name of a guest or deleted user is stored in the message.
        $name = '(EXISTS (' . $user . ' AND ' . $column . $like . ')'
            . ' OR (' . $this->column('publicname', $word) . $like . ' AND NOT EXISTS (' . $user . ')))';

        if ($box === 'outbox') {
            return $name;
        }

        // System messages show their own sender name, only the postbox lists them under the user.
        $grouped = $box === 'inbox' && $this->config->enablepostbox;

        return '((a.systemflag <> 0 AND ' . $this->column('systemmessage', $word) . $like . ')'
            . ' OR ' . ($grouped ? $name : '(a.systemflag = 0 AND ' . $name . ')') . ')';
    }

    /** The messages of a box, only used to decide which messages have to be decoded or counted. */
    private function scope(string $box, ?int $partner): string
    {
        if ($box === 'outbox') {
            return 'a.fromid = ' . $this->userId . ' AND a.totrashoutbox = 0'
                . ($this->config->enablepostbox ? '' : ' AND a.systemflag = 0')
                . ($partner === null ? '' : ' AND a.toid = ' . $partner);
        }

        return 'a.toid = ' . $this->userId . ' AND a.totrash = 0 AND a.delayed = 0'
            . ' AND a.archived = ' . ($box === 'archive' ? 1 : 0)
            . ($partner === null ? '' : ' AND a.fromid = ' . $partner);
    }

    /**
     * Search the messages that are stored encoded, but without a password of their own.
     *
     * @param string[] $names Name condition for each word
     *
     * @return int[] Message ids
     */
    private function findDecoded(string $box, ?int $partner, array $names): array
    {
        $select = '';

        foreach ($names as $i => $name) {
            $select .= ', ' . $name . ' AS n' . $i;
        }

        $rows = $this->db->setQuery(
            'SELECT a.id, a.message, a.cryptmode, a.crypthash' . $select
            . ' FROM ' . $this->db->quoteName('#__uddeim', 'a')
            . ' WHERE ' . $this->scope($box, $partner) . ' AND a.cryptmode IN (1, 3, 5)'
            . ' ORDER BY a.datum DESC, a.id DESC LIMIT ' . (self::DECODE_LIMIT + 1)
        )->loadObjectList() ?: [];

        if (\count($rows) > self::DECODE_LIMIT) {
            $this->limited = true;
            array_pop($rows);
        }

        $words = array_map([self::class, 'fold'], $this->words);
        $ids   = [];

        foreach ($rows as $row) {
            $text = (string) \uddeIMgetMessage($row->message, '', $row->cryptmode, $row->crypthash, $this->config->cryptkey, $success);
            $text = $success ? self::fold($text) : '';

            foreach ($words as $i => $word) {
                if (!$row->{'n' . $i} && !str_contains($text, $word) && !str_contains($text, str_replace('\\', '\\\\', $word))) {
                    continue 2;
                }
            }

            $ids[] = (int) $row->id;
        }

        return $ids;
    }

    /** Ignore case and accents, as the database does. */
    private static function fold(string $text): string
    {
        $text = mb_scrub($text, 'UTF-8');
        $text = (string) preg_replace('/\p{Mn}+/u', '', \Normalizer::normalize($text, \Normalizer::FORM_D) ?: $text);

        return mb_strtolower($text, 'UTF-8');
    }
}
