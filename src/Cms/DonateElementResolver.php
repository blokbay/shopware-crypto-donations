<?php declare(strict_types=1);

namespace Blokbay\Donations\Cms;

use Blokbay\Donations\Service\DonationRules;
use Blokbay\Donations\Service\DonationService;
use Shopware\Core\Content\Cms\Aggregate\CmsSlot\CmsSlotEntity;
use Shopware\Core\Content\Cms\DataResolver\CriteriaCollection;
use Shopware\Core\Content\Cms\DataResolver\Element\AbstractCmsElementResolver;
use Shopware\Core\Content\Cms\DataResolver\Element\ElementDataCollection;
use Shopware\Core\Content\Cms\DataResolver\ResolverContext\ResolverContext;
use Shopware\Core\Framework\Struct\ArrayStruct;

/** Element "blokbay-donate" (Crypto donate button) of the Shopping Experiences: settings of the form for the storefront. */
class DonateElementResolver extends AbstractCmsElementResolver
{
    public const TYPE = 'blokbay-donate';
    public const FIELDS = ['title', 'amounts', 'currency', 'allowCustom', 'min', 'max', 'purpose', 'button', 'askEmail', 'thanks'];

    public function __construct(private readonly DonationService $donations)
    {
    }

    public function getType(): string
    {
        return self::TYPE;
    }

    public function collect(CmsSlotEntity $slot, ResolverContext $resolverContext): ?CriteriaCollection
    {
        return null;
    }

    public function enrich(CmsSlotEntity $slot, ResolverContext $resolverContext, ElementDataCollection $result): void
    {
        $values = [];
        foreach (self::FIELDS as $k) {
            $values[$k] = $slot->getFieldConfig()->get($k)?->getValue();
        }
        $sc = $resolverContext->getSalesChannelContext()->getSalesChannelId();
        $slot->setData(new ArrayStruct([
            'form' => DonationRules::form($values, $this->donations->settings($sc)),
            'slotId' => $slot->getId(),
            'connected' => $this->donations->connected($sc),
        ]));
    }

    /**
     * Values of a saved element (translated config of the slot) as plain values.
     *
     * @param array<string, mixed>|null $config
     * @return array<string, mixed>
     */
    public static function values(?array $config): array
    {
        $out = [];
        foreach (self::FIELDS as $k) {
            $v = $config[$k] ?? null;
            $out[$k] = \is_array($v) ? ($v['value'] ?? null) : null;
        }

        return $out;
    }
}
