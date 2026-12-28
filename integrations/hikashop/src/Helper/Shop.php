<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Plugin\System\UddeimHikashop\Helper;

defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Language\Language;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

/**
 * What the plugin needs to know from HikaShop: products, customers and the names of the statuses.
 */
final class Shop
{
    public function __construct(private DatabaseInterface $db)
    {
    }

    /** Loads the functions of HikaShop, also outside its own pages. */
    public static function load(): bool
    {
        $helper = JPATH_ADMINISTRATOR . '/components/com_hikashop/helpers/helper.php';

        return ComponentHelper::isEnabled('com_hikashop') && is_file($helper) && (bool) include_once $helper;
    }

    /** The name of a product, or an empty string when the current user may not open its page. The same rules as HikaShop. */
    public function getProductName(int $id): string
    {
        $db      = $this->db;
        $filters = ['p.product_id = ' . $id, 'p.product_published = 1', "p.product_type = 'main'"];
        hikashop_addACLFilters($filters, 'product_access', 'p');
        $product = $db->setQuery(
            $db->getQuery(true)->select('p.*')->from($db->quoteName('#__hikashop_product', 'p'))->where($filters)
        )->loadObject();

        return $product && !hikashop_get('class.product')->isHiddenInLanguage($product) ? (string) hikashop_translate($product->product_name) : '';
    }

    /** The user of Joomla who is the customer, or 0 for a guest. */
    public function getUserId(int $customerId): int
    {
        $db    = $this->db;
        $query = $db->getQuery(true)
            ->select($db->quoteName('user_cms_id'))
            ->from($db->quoteName('#__hikashop_user'))
            ->where($db->quoteName('user_id') . ' = :id')
            ->bind(':id', $customerId, ParameterType::INTEGER);

        return (int) $db->setQuery($query)->loadResult();
    }

    /** The name of a status as HikaShop shows it, in the language of the reader. */
    public function getStatusName(string $status, Language $language): string
    {
        $db    = $this->db;
        $query = $db->getQuery(true)
            ->select($db->quoteName('orderstatus_name'))
            ->from($db->quoteName('#__hikashop_orderstatus'))
            ->where($db->quoteName('orderstatus_namekey') . ' = :status')
            ->bind(':status', $status);
        $name  = (string) ($db->setQuery($query)->loadResult() ?: $status);

        foreach (['ORDER_STATUS_' . mb_strtoupper($name), mb_strtoupper($name)] as $key) {
            if ($language->hasKey($key)) {
                return $language->_($key);
            }
        }

        return $name;
    }
}
