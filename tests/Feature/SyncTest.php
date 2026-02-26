<?php

use App\Models\Community;
use App\Models\AuditLog;
use App\Models\Farmer;
use Illuminate\Support\Str;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('sync community and farmers together', function () {
    $communityId = Str::uuid()->toString();
    $farmerId = Str::uuid()->toString();

    $payload = [
        'communities' => [
            [
                'external_id' => $communityId,
                'name' => 'Test Community',
                'metadata' => ['region' => 'North'],
                'updated_at' => now()->subDay()->toDateTimeString(),
            ]
        ],
        'farmers' => [
            [
                'external_id' => $farmerId,
                'community_external_id' => $communityId,
                'name' => 'John Doe',
                'metadata' => ['age' => 45],
                'updated_at' => now()->subDay()->toDateTimeString(),
            ]
        ]
    ];

    $response = $this->postJson('/api/v1/sync', $payload);

    $response->assertStatus(207)
        ->assertJson([
            'success' => true,
            'data' => [
                'communities' => 1,
                'farmers' => 1,
                'failures' => []
            ]
        ]);

    $this->assertDatabaseHas('communities', [
        'external_id' => $communityId,
        'name' => 'Test Community',
    ]);

    $community = Community::where('external_id', $communityId)->first();

    $this->assertDatabaseHas('farmers', [
        'external_id' => $farmerId,
        'community_id' => $community->id,
        'name' => 'John Doe',
    ]);
});

test('repeated payload submission', function () {
    $communityId = Str::uuid()->toString();

    $payload = [
        'communities' => [
            [
                'external_id' => $communityId,
                'name' => 'Idempotent Community',
                'updated_at' => now()->subDay()->toDateTimeString(),
            ]
        ],
    ];

    $this->postJson('/api/v1/sync', $payload)->assertStatus(207);
    $this->assertDatabaseCount('communities', 1);

    // Second submission
    $this->postJson('/api/v1/sync', $payload)->assertStatus(207);

    // Assert still only 1 record
    $this->assertDatabaseCount('communities', 1);
});

test('farmer sync after community already exists', function () {
    $community = Community::create([
        'external_id' => Str::uuid()->toString(),
        'name' => 'Existing Community',
        'updated_at' => now()->subDays(2)->toDateTimeString(),
    ]);

    $farmerId = Str::uuid()->toString();
    $payload = [
        'farmers' => [
            [
                'external_id' => $farmerId,
                'community_external_id' => $community->external_id,
                'name' => 'Jane Smith',
                'updated_at' => now()->subDay()->toDateTimeString(),
            ]
        ]
    ];

    $this->postJson('/api/v1/sync', $payload)->assertStatus(207);

    $this->assertDatabaseHas('farmers', [
        'external_id' => $farmerId,
        'community_id' => $community->id,
        'name' => 'Jane Smith',
    ]);
});

test('missing community reference results in failure report', function () {
    $farmerId = Str::uuid()->toString();
    $invalidCommunityId = Str::uuid()->toString();

    $payload = [
        'farmers' => [
            [
                'external_id' => $farmerId,
                'community_external_id' => $invalidCommunityId,
                'name' => 'Lost Farmer',
                'updated_at' => now()->subDay()->toDateTimeString(),
            ]
        ]
    ];

    $response = $this->postJson('/api/v1/sync', $payload);

    // Should return 207 with a failure report instead of failing the whole batch
    $response->assertStatus(207)
        ->assertJson([
            'success' => true,
            'data' => [
                'farmers' => 0,
                'failures' => [
                    [
                        'external_id' => $farmerId,
                        'error' => "Community not found for external_id: {$invalidCommunityId}"
                    ]
                ]
            ]
        ]);

    $this->assertDatabaseMissing('farmers', [
        'external_id' => $farmerId,
    ]);
});

test('partial success sync', function () {
    $communityId = Str::uuid()->toString();
    $validFarmerId = Str::uuid()->toString();
    $invalidFarmerId = Str::uuid()->toString();
    $invalidCommunityId = Str::uuid()->toString();

    $payload = [
        'communities' => [
            [
                'external_id' => $communityId,
                'name' => 'Mixed Results Community',
                'updated_at' => now()->toDateTimeString(),
            ]
        ],
        'farmers' => [
            [
                'external_id' => $validFarmerId,
                'community_external_id' => $communityId,
                'name' => 'Valid Farmer',
                'updated_at' => now()->toDateTimeString(),
            ],
            [
                'external_id' => $invalidFarmerId,
                'community_external_id' => $invalidCommunityId,
                'name' => 'Invalid Farmer',
                'updated_at' => now()->toDateTimeString(),
            ]
        ]
    ];

    $response = $this->postJson('/api/v1/sync', $payload);

    $response->assertStatus(207)
        ->assertJsonPath('data.communities', 1)
        ->assertJsonPath('data.farmers', 1)
        ->assertJsonCount(1, 'data.failures')
        ->assertJsonPath('data.failures.0.external_id', $invalidFarmerId);

    $this->assertDatabaseHas('farmers', ['external_id' => $validFarmerId]);
    $this->assertDatabaseMissing('farmers', ['external_id' => $invalidFarmerId]);
});

test('conflict resolution - last write wins', function () {
    $communityId = Str::uuid()->toString();

    // 1. Initial sync
    $payloadV1 = [
        'communities' => [
            [
                'external_id' => $communityId,
                'name' => 'Version 1',
                'updated_at' => now()->subDays(10)->toDateTimeString(),
            ]
        ],
    ];
    $this->postJson('/api/v1/sync', $payloadV1)->assertStatus(207);
    $this->assertDatabaseHas('communities', ['name' => 'Version 1']);

    // 2. Newer payload (should update)
    $payloadV2 = [
        'communities' => [
            [
                'external_id' => $communityId,
                'name' => 'Version 2',
                'updated_at' => now()->subDays(5)->toDateTimeString(),
            ]
        ],
    ];
    $this->postJson('/api/v1/sync', $payloadV2)->assertStatus(207);
    $this->assertDatabaseHas('communities', ['name' => 'Version 2']);

    // 3. Older payload (should be ignored)
    $payloadV3 = [
        'communities' => [
            [
                'external_id' => $communityId,
                'name' => 'Version 3 (Old)',
                'updated_at' => now()->subDays(8)->toDateTimeString(),
            ]
        ],
    ];
    // Sync claims 0 communities updated since it is older
    $response = $this->postJson('/api/v1/sync', $payloadV3);
    $response->assertStatus(207)->assertJsonPath('data.communities', 0);

    // Validate DB remains at V2
    $this->assertDatabaseHas('communities', ['name' => 'Version 2']);
    $this->assertDatabaseMissing('communities', ['name' => 'Version 3 (Old)']);
});

test('audit logging captures sync operations with failures', function () {
    $payload = [
        'farmers' => [
            [
                'external_id' => Str::uuid()->toString(),
                'community_external_id' => Str::uuid()->toString(),
                'name' => 'Failed Farmer',
                'updated_at' => now()->toDateTimeString(),
            ]
        ],
    ];

    $response = $this->postJson('/api/v1/sync', $payload);
    $response->assertStatus(207);

    $requestId = $response->headers->get('X-Request-ID');
    expect($requestId)->not->toBeNull();

    $this->assertDatabaseHas('audit_logs', [
        'request_id' => $requestId,
        'status' => 'success',
        'message' => 'Sync processed: 0 communities, 0 farmers, 1 failures',
    ]);

    // Verify all logs from this request share the same ID
    $logs = AuditLog::where('request_id', $requestId)->get();
    expect($logs)->toHaveCount(2); // 1 from middleware (REQUEST), 1 from controller (ACTION)

    $log = $logs->where('log_type', \App\Enums\AuditLogType::ACTION)->first();
    expect($log->metadata['failures'])->toHaveCount(1);
});

test('can list audit logs', function () {
    AuditLog::factory()->count(5)->create();

    $response = $this->getJson('/api/v1/audit-logs');

    $response->assertStatus(200)
        ->assertJsonCount(6, 'data')
        ->assertJsonStructure([
            'success',
            'data' => [
                '*' => [
                    'id',
                    'request_id',
                    'ip_address',
                    'url',
                    'log_type',
                    'status',
                    'message',
                    'created_at',
                ]
            ],
            'meta',
            'links'
        ]);
});
