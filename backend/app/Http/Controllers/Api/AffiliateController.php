<?php

declare(strict_types=1);


namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Repositories\OrderRepository;
use Illuminate\Http\JsonResponse;

class AffiliateController extends Controller
{
    public function __construct(protected OrderRepository $orderRepository) {}

    public function summary(int $id): JsonResponse
    {
        try {
            $summary = $this->orderRepository->getAffiliateSummary($id);
            return $this->successResponse($summary);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return $this->errorResponse(['message' => 'Affiliate not found.'], 404);
        }
    }
}
