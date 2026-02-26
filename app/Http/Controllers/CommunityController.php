<?php

namespace App\Http\Controllers;

use App\Http\Resources\CommunityResource;
use App\Http\Resources\FarmerResource;
use App\Models\Community;
use App\Models\Farmer;
use Illuminate\Http\JsonResponse;
use Dedoc\Scramble\Attributes\Response;

class CommunityController extends Controller
{
    /**
     * List all communities.
     * 
     * Returns a paginated list of communities with their associated farmers.
     */
    #[Response(
        type: 'array{success: bool, message: string, data: \App\Http\Resources\CommunityResource[], meta: array{current_page: int, from: int, last_page: int, path: string, per_page: int, to: int, total: int}, links: array{first: string, last: string, prev: ?string, next: ?string}}'
    )]
    public function index(): JsonResponse
    {
        $communities = Community::query()
            ->with('farmers')
            ->paginate(15);

        return $this->success(CommunityResource::collection($communities));
    }

    /**
     * List all farmers.
     * 
     * Returns a paginated list of farmers with their parent community.
     */
    #[Response(
        type: 'array{success: bool, message: string, data: \App\Http\Resources\FarmerResource[], meta: array{current_page: int, from: int, last_page: int, path: string, per_page: int, to: int, total: int}, links: array{first: string, last: string, prev: ?string, next: ?string}}'
    )]
    public function farmers(): JsonResponse
    {
        $farmers = Farmer::query()
            ->with('community')
            ->paginate(15);

        return $this->success(FarmerResource::collection($farmers));
    }
}
