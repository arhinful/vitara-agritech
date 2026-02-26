<?php

namespace App\Services;

use App\Models\Community;
use App\Models\Farmer;
use Illuminate\Support\Carbon;

class SyncService
{
    public function sync(array $payload): array
    {
        $communitiesResult = $this->syncCommunities($payload['communities'] ?? []);
        $farmersResult = $this->syncFarmers($payload['farmers'] ?? []);

        return [
            'communities' => $communitiesResult['success_count'],
            'farmers' => $farmersResult['success_count'],
            'failures' => array_merge($communitiesResult['failures'], $farmersResult['failures']),
        ];
    }

    protected function syncCommunities(array $communities): array
    {
        $failures = [];
        $toUpsert = [];

        try {
            $incomingIds = collect($communities)->pluck('external_id')->toArray();
            $existing = Community::whereIn('external_id', $incomingIds)
                ->pluck('updated_at', 'external_id');

            foreach ($communities as $community) {
                try {
                    $cid = $community['external_id'];

                    if (isset($existing[$cid])) {
                        $existingDate = Carbon::parse($existing[$cid]);
                        $incomingDate = Carbon::parse($community['updated_at']);

                        // Skip if the incoming record is older than the existing record
                        if ($incomingDate->lessThanOrEqualTo($existingDate)) {
                            continue;
                        }
                    }

                    $toUpsert[] = [
                        'external_id' => $cid,
                        'name' => $community['name'],
                        'metadata' => isset($community['metadata']) ? json_encode($community['metadata']) : null,
                        'updated_at' => Carbon::parse($community['updated_at'])->toDateTimeString(),
                    ];
                } catch (\Exception $e) {
                    $failures[] = [
                        'external_id' => $community['external_id'],
                        'error' => $e->getMessage()
                    ];
                }
            }

            if (!empty($toUpsert)) {
                Community::upsert(
                    $toUpsert,
                    ['external_id'],
                    ['name', 'metadata', 'updated_at']
                );
            }
        } catch (\Exception $e) {
            // Error occured we couldn't process any, so we mark all as failures.
            foreach ($communities as $c) {
                $failures[] = [
                    'external_id' => $c['external_id'],
                    'error' => "Batch update failed: " . $e->getMessage()
                ];
            }
            return ['success_count' => 0, 'failures' => $failures];
        }

        return ['success_count' => count($toUpsert), 'failures' => $failures];
    }

    protected function syncFarmers(array $farmers): array
    {
        $failures = [];
        $toUpsert = [];

        try {
            $communityIds = collect($farmers)->pluck('community_external_id')->unique()->toArray();
            $communityMap = Community::whereIn('external_id', $communityIds)
                ->pluck('id', 'external_id');

            $incomingIds = collect($farmers)->pluck('external_id')->toArray();
            $existingFarmers = Farmer::whereIn('external_id', $incomingIds)
                ->pluck('updated_at', 'external_id');

            foreach ($farmers as $farmer) {
                try {
                    $fid = $farmer['external_id'];
                    $ccid = $farmer['community_external_id'];

                    // If farmer's community passed in the request does not exist in the database, mark as failed.
                    // communities are already synced at this stage, 
                    // so we can assume that if it's not in the map, it's an invalid community.
                    if (!isset($communityMap[$ccid])) {
                        $failures[] = [
                            'external_id' => $fid,
                            'error' => "Community not found for external_id: {$ccid}"
                        ];
                        continue;
                    }

                    if (isset($existingFarmers[$fid])) {
                        $existingDate = Carbon::parse($existingFarmers[$fid]);
                        $incomingDate = Carbon::parse($farmer['updated_at']);

                        // Skip if the incoming record is older than the existing record
                        if ($incomingDate->lessThanOrEqualTo($existingDate))
                            continue;
                    }

                    $toUpsert[] = [
                        'external_id' => $fid,
                        'community_id' => $communityMap[$ccid],
                        'name' => $farmer['name'],
                        'metadata' => isset($farmer['metadata']) ? json_encode($farmer['metadata']) : null,
                        'updated_at' => Carbon::parse($farmer['updated_at'])->toDateTimeString(),
                    ];
                } catch (\Exception $e) {
                    $failures[] = [
                        'external_id' => $farmer['external_id'],
                        'error' => $e->getMessage()
                    ];
                }
            }

            if (!empty($toUpsert)) {
                Farmer::upsert(
                    $toUpsert,
                    ['external_id'],
                    ['name', 'community_id', 'metadata', 'updated_at']
                );
            }
        } catch (\Exception $e) {
            // Error occured and we couldn't process any, so we mark all as failures.
            foreach ($farmers as $f) {
                $failures[] = [
                    'external_id' => $f['external_id'],
                    'error' => "Batch update failed: " . $e->getMessage()
                ];
            }
            return ['success_count' => 0, 'failures' => $failures];
        }

        return ['success_count' => count($toUpsert), 'failures' => $failures];
    }
}
