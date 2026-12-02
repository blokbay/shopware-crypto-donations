<?php declare(strict_types=1);

namespace Blokbay\Donations\Controller;

use Blokbay\Donations\Cms\DonateElementResolver;
use Blokbay\Donations\Service\DonationRules;
use Blokbay\Donations\Service\DonationService;
use Shopware\Core\Content\Cms\Aggregate\CmsSlot\CmsSlotCollection;
use Shopware\Core\Content\Cms\Aggregate\CmsSlot\CmsSlotEntity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\Uuid\Uuid;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Shopware\Storefront\Controller\StorefrontController;
use Shopware\Storefront\Page\GenericPageLoaderInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Donation page (/blokbay/donate), form submit of the page and of the "Crypto donate button" element, thank-you page.
 * The form settings are always read again on the server (element saved in the Shopping Experiences, or plugin settings): the page
 * only sends which suggested amount was chosen, or the custom amount, which is checked against the minimum and maximum.
 */
#[Route(defaults: ['_routeScope' => ['storefront']])]
class DonationStorefrontController extends StorefrontController
{
    /**
     * @param EntityRepository<CmsSlotCollection> $slotRepository
     */
    public function __construct(
        private readonly DonationService $donations,
        private readonly EntityRepository $slotRepository,
        private readonly GenericPageLoaderInterface $pageLoader,
    ) {
    }

    #[Route(path: '/blokbay/donate', name: 'frontend.blokbay.donate.page', methods: ['GET'])]
    public function page(Request $request, SalesChannelContext $context): Response
    {
        $sc = $context->getSalesChannelId();

        return $this->renderStorefront('@BlokbayDonations/storefront/page/blokbay-donate.html.twig', [
            'page' => $this->pageLoader->load($request, $context),
            'blokbayDonate' => ['form' => DonationRules::form([], $this->donations->settings($sc)), 'slotId' => '', 'connected' => $this->donations->connected($sc)],
        ]);
    }

    #[Route(path: '/blokbay/donate', name: 'frontend.blokbay.donate.submit', defaults: ['_noStore' => true], methods: ['POST'])]
    public function submit(Request $request, SalesChannelContext $context): Response
    {
        $sc = $context->getSalesChannelId();
        $back = self::backPath($request->request->get('back'));
        $slotId = (string) $request->request->get('slot', '');
        $element = [];
        if ($slotId !== '') {
            $slot = Uuid::isValid($slotId) ? $this->slotRepository->search(new Criteria([$slotId]), $context->getContext())->getEntities()->first() : null;
            if (!$slot instanceof CmsSlotEntity || $slot->getType() !== DonateElementResolver::TYPE) {
                $this->addFlash(self::DANGER, $this->trans('blokbayDonations.errExpired'));

                return $this->back($back);
            }
            $config = $slot->getTranslated()['config'] ?? null;
            $element = DonateElementResolver::values(\is_array($config) ? $config : $slot->getConfig());
        }
        $form = DonationRules::form($element, $this->donations->settings($sc));
        if (!$this->donations->allow((string) $request->getClientIp())) {
            $this->addFlash(self::DANGER, $this->trans('blokbayDonations.errLimit'));

            return $this->back($back);
        }
        $chosen = DonationRules::choose($form, $request->request->get('choice'), $request->request->get('custom'));
        if (!isset($chosen['amount'])) {
            $this->addFlash(self::DANGER, $this->trans('blokbayDonations.errRange', ['%min%' => $form['min'] . ' ' . $form['currency'], '%max%' => $form['max'] . ' ' . $form['currency']]));

            return $this->back($back);
        }
        $purpose = '';
        if ($form['purposes'] !== []) {
            $i = (int) $request->request->get('purpose', '0');
            $purpose = $form['purposes'][\count($form['purposes']) === 1 ? 0 : $i] ?? $form['purposes'][0];
        }
        $email = $form['askEmail'] ? trim((string) $request->request->get('email', '')) : '';
        $name = (string) ($context->getSalesChannel()->getTranslation('name') ?? $context->getSalesChannel()->getName() ?? '');
        $res = $this->donations->create(
            $form,
            $chosen['amount'],
            $purpose,
            $email,
            $sc,
            $context->getLanguageId(),
            $this->trans('blokbayDonations.description', ['%name%' => $name]),
            $slotId !== '' ? 'slot:' . $slotId : 'page',
            fn (string $id, string $key): string => $this->generateUrl('frontend.blokbay.donate.thanks', ['id' => $id, 'key' => $key], 0),
        );
        if (!isset($res['url'])) {
            $this->addFlash(self::DANGER, $this->trans('blokbayDonations.errCreate'));

            return $this->back($back);
        }

        return new RedirectResponse($res['url']);
    }

    #[Route(path: '/blokbay/donate/thanks/{id}/{key}', name: 'frontend.blokbay.donate.thanks', defaults: ['_noStore' => true], methods: ['GET'])]
    public function thanks(string $id, string $key, Request $request, SalesChannelContext $context): Response
    {
        $d = $this->donations->get($id);
        if ($d === null || !hash_equals((string) $d['access_key'], $key)) {
            return $this->redirectToRoute('frontend.blokbay.donate.page');
        }
        $d = $this->donations->refresh($d);
        $state = $d['status'] === 'paid' ? 'received' : ($request->query->getBoolean('cancel') ? 'cancelled' : ($d['status'] === 'expired' ? 'cancelled' : 'pending'));

        return $this->renderStorefront('@BlokbayDonations/storefront/page/blokbay-donate-thanks.html.twig', [
            'page' => $this->pageLoader->load($request, $context),
            'blokbayDonation' => ['state' => $state, 'amount' => (float) $d['amount'], 'currency' => $d['currency'], 'purpose' => $d['purpose'], 'thanks' => $d['thanks']],
        ]);
    }

    private function back(string $path): Response
    {
        return $path !== '' ? new RedirectResponse($path) : $this->redirectToRoute('frontend.blokbay.donate.page');
    }

    /** Only a path of this shop ("/..." but not "//..."), never another site. */
    private static function backPath(mixed $v): string
    {
        $s = \is_string($v) ? trim($v) : '';

        return preg_match('#^/(?![/\\\\])[^\s]*$#', $s) ? mb_substr($s, 0, 500) : '';
    }
}
