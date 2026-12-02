<?php declare(strict_types=1);

namespace Blokbay\Donations\Controller;

use Blokbay\Donations\Service\DonationService;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

/** Administration API of the list of donations. */
#[Route(defaults: ['_routeScope' => ['api']])]
class DonationAdminController
{
    public function __construct(private readonly DonationService $donations)
    {
    }

    #[Route(path: '/api/_action/blokbay-donations/list', name: 'api.action.blokbay_donations.list', defaults: ['_acl' => ['order:read']], methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        return new JsonResponse($this->donations->page((int) $request->query->get('page', '1'), (int) $request->query->get('limit', '25')));
    }
}
