<?php

namespace Tests\Feature\Api;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductTest extends TestCase
{
    use RefreshDatabase;

    private const PRODUCTS_ROUTE = '/api/products';
    private const PRODUCT_NAME = 'Dell Notebook';
    private const PRODUCT_VALUE = 2599.90;
    private const PRODUCT_DESCRIPTION = 'Notebook with 16GB RAM and 512GB SSD';
    private const UPDATED_PRODUCT_NAME = 'Updated Notebook';

    private function authenticatedUser(): array
    {
        $user = User::factory()->create();
        $user->assignRole('user');
        $token = $user->createToken('api-token')->plainTextToken;

        return [$user, $token];
    }

    private function validProductData(): array
    {
        return [
            'name' => self::PRODUCT_NAME,
            'value' => self::PRODUCT_VALUE,
            'description' => self::PRODUCT_DESCRIPTION,
        ];
    }

    private function createProduct(User $user, array $overrides = []): Product
    {
        return Product::create(array_merge([
            'name' => self::PRODUCT_NAME,
            'value' => self::PRODUCT_VALUE,
            'description' => self::PRODUCT_DESCRIPTION,
            'user_id' => $user->id,
        ], $overrides));
    }

    public function test_should_list_products_when_authenticated(): void
    {
        [$user, $token] = $this->authenticatedUser();
        $this->createProduct($user);
        $this->createProduct($user, ['name' => 'Keyboard']);

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson(self::PRODUCTS_ROUTE);

        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'name', 'value', 'description', 'user', 'created_at'],
                ],
                'links',
                'meta',
            ])
            ->assertJsonCount(2, 'data');
    }

    public function test_should_filter_products_by_name(): void
    {
        [$user, $token] = $this->authenticatedUser();
        $this->createProduct($user, ['name' => self::PRODUCT_NAME]);
        $this->createProduct($user, ['name' => 'Keyboard']);

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson(self::PRODUCTS_ROUTE . '?name=Dell');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonFragment(['name' => self::PRODUCT_NAME]);
    }

    public function test_should_fail_listing_products_without_auth(): void
    {
        $response = $this->getJson(self::PRODUCTS_ROUTE);

        $response->assertUnauthorized();
    }

    public function test_should_show_product_by_id(): void
    {
        [$user, $token] = $this->authenticatedUser();
        $product = $this->createProduct($user);

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson(self::PRODUCTS_ROUTE . "/{$product->id}");

        $response->assertOk()
            ->assertJsonFragment([
                'id' => $product->id,
                'name' => self::PRODUCT_NAME,
            ]);
    }

    public function test_should_return_404_for_nonexistent_product(): void
    {
        [, $token] = $this->authenticatedUser();

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson(self::PRODUCTS_ROUTE . '/99999');

        $response->assertNotFound();
    }

    public function test_should_create_product_when_authenticated(): void
    {
        [$user, $token] = $this->authenticatedUser();

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson(self::PRODUCTS_ROUTE, $this->validProductData());

        $response->assertCreated()
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'name',
                    'value',
                    'description',
                    'user' => ['id', 'name'],
                    'created_at',
                ],
            ])
            ->assertJsonFragment([
                'name' => self::PRODUCT_NAME,
                'description' => self::PRODUCT_DESCRIPTION,
            ]);

        $this->assertDatabaseHas('products', [
            'name' => self::PRODUCT_NAME,
            'description' => self::PRODUCT_DESCRIPTION,
            'user_id' => $user->id,
        ]);
    }

    public function test_should_associate_product_to_authenticated_user(): void
    {
        [$user, $token] = $this->authenticatedUser();

        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson(self::PRODUCTS_ROUTE, $this->validProductData());

        $product = Product::first();

        $this->assertEquals($user->id, $product->user_id);
    }

    public function test_should_fail_without_authentication(): void
    {
        $response = $this->postJson(self::PRODUCTS_ROUTE, $this->validProductData());

        $response->assertUnauthorized();
    }

    public function test_should_fail_without_name(): void
    {
        [, $token] = $this->authenticatedUser();
        $data = $this->validProductData();
        unset($data['name']);

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson(self::PRODUCTS_ROUTE, $data);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['name']);
    }

    public function test_should_fail_without_value(): void
    {
        [, $token] = $this->authenticatedUser();
        $data = $this->validProductData();
        unset($data['value']);

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson(self::PRODUCTS_ROUTE, $data);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['value']);
    }

    public function test_should_fail_without_description(): void
    {
        [, $token] = $this->authenticatedUser();
        $data = $this->validProductData();
        unset($data['description']);

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson(self::PRODUCTS_ROUTE, $data);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['description']);
    }

    public function test_should_fail_with_negative_value(): void
    {
        [, $token] = $this->authenticatedUser();
        $data = $this->validProductData();
        $data['value'] = -10;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson(self::PRODUCTS_ROUTE, $data);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['value']);
    }

    public function test_should_fail_with_non_numeric_value(): void
    {
        [, $token] = $this->authenticatedUser();
        $data = $this->validProductData();
        $data['value'] = 'abc';

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson(self::PRODUCTS_ROUTE, $data);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['value']);
    }

    public function test_should_fail_with_long_name(): void
    {
        [, $token] = $this->authenticatedUser();
        $data = $this->validProductData();
        $data['name'] = str_repeat('A', 256);

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson(self::PRODUCTS_ROUTE, $data);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['name']);
    }

    public function test_should_fail_with_invalid_token(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer invalid-token')
            ->postJson(self::PRODUCTS_ROUTE, $this->validProductData());

        $response->assertUnauthorized();
    }

    public function test_should_update_own_product(): void
    {
        [$user, $token] = $this->authenticatedUser();
        $product = $this->createProduct($user);

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->putJson(self::PRODUCTS_ROUTE . "/{$product->id}", [
                'name' => self::UPDATED_PRODUCT_NAME,
                'value' => 3999.90,
            ]);

        $response->assertOk()
            ->assertJsonFragment([
                'name' => self::UPDATED_PRODUCT_NAME,
            ]);

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'name' => self::UPDATED_PRODUCT_NAME,
        ]);
    }

    public function test_should_not_update_another_users_product(): void
    {
        [$owner] = $this->authenticatedUser();
        $product = $this->createProduct($owner);

        [, $otherToken] = $this->authenticatedUser();

        $response = $this->withHeader('Authorization', "Bearer {$otherToken}")
            ->putJson(self::PRODUCTS_ROUTE . "/{$product->id}", [
                'name' => 'Hacked Name',
            ]);

        $response->assertForbidden();
    }

    public function test_should_fail_update_with_invalid_data(): void
    {
        [$user, $token] = $this->authenticatedUser();
        $product = $this->createProduct($user);

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->putJson(self::PRODUCTS_ROUTE . "/{$product->id}", [
                'value' => -5,
            ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['value']);
    }

    public function test_should_delete_own_product(): void
    {
        [$user, $token] = $this->authenticatedUser();
        $product = $this->createProduct($user);

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->deleteJson(self::PRODUCTS_ROUTE . "/{$product->id}");

        $response->assertOk()
            ->assertJsonFragment(['message' => 'product-deleted-successfully']);

        $this->assertDatabaseMissing('products', ['id' => $product->id]);
    }

    public function test_should_not_delete_another_users_product(): void
    {
        [$owner] = $this->authenticatedUser();
        $product = $this->createProduct($owner);

        [, $otherToken] = $this->authenticatedUser();

        $response = $this->withHeader('Authorization', "Bearer {$otherToken}")
            ->deleteJson(self::PRODUCTS_ROUTE . "/{$product->id}");

        $response->assertForbidden();
        $this->assertDatabaseHas('products', ['id' => $product->id]);
    }

    public function test_should_return_404_when_deleting_nonexistent_product(): void
    {
        [, $token] = $this->authenticatedUser();

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->deleteJson(self::PRODUCTS_ROUTE . '/99999');

        $response->assertNotFound();
    }
}
