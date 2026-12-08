<?php

use App\Domain\Inventory\Services\InventoryService;
use App\Models\Producer;
use App\Models\Resource;
use App\Models\User;

it('redirects guets to the login page', function (){
    $this->get('/factory')->assertRedirect('/login');
});

it('shows only the inventory and producers of the current player', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $ore = Resource::factory()->create(['name' => 'Руда']);
    $wood = Resource::factory()->create(['name' => 'Дерево']);

    app(InventoryService::class)->credit($user->id, $ore->id, 300);
    app(InventoryService::class)->credit($other->id, $wood->id, 999);
    Producer::factory()->create([
        'user_id' => $user->id,
        'resource_id' => $ore->id,
        'production_rate' => 0.5,
    ]);

    $this->actingAs($user)
        ->get('/factory')
        ->assertOk()
        ->assertSee('Руда')
        ->assertDontSee('Дерево');
});
