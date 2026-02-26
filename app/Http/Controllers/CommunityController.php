<?php

namespace App\Http\Controllers;

use App\Http\Resources\CommunityResource;
use App\Http\Resources\FarmerResource;
use App\Models\Community;
use App\Models\Farmer;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class CommunityController extends Controller
{
    public function index(): JsonResponse
    {
        $communities = Community::query()
            ->with('farmers')
            ->paginate(15);

        return $this->success(CommunityResource::collection($communities));
    }

    public function farmers(Request $request): JsonResponse
    {
        $farmers = Farmer::query()
            ->with('community')
            ->paginate(15);

        return $this->success(FarmerResource::collection($farmers));
    }
}
