<?php

namespace Tests\Feature\Shipping;

use App\Models\Address;
use App\Services\Shipping\ShippingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsShop;
use Tests\TestCase;

class AddressMatchingTest extends TestCase
{
    use BuildsShop;
    use RefreshDatabase;

    public static function typedAddresses(): array
    {
        return [
            'country code'           => ['SA', 'Riyadh'],
            'lower-case code'        => ['ksa', 'Riyadh'],
            'lower-case names'       => ['saudi arabia', 'riyadh'],
            'Arabic, taa marbuta'    => ['السعوديه', 'الرياض'],
            'Arabic, full name'      => ['المملكة العربية السعودية', 'الرياض'],
            'English, upper case'    => ['SAUDI ARABIA', 'RIYADH'],
        ];
    }

    /** @dataProvider typedAddresses */
    public function test_common_spellings_of_the_country_and_city_find_shipping(string $country, string $city): void
    {
        $rate = $this->shippingRate(20);
        $rate->zone->update(['country' => 'Saudi Arabia', 'is_active' => true]);
        $product = $this->product(100);
        $variant = $this->variant($product);

        $address = Address::factory()->create([
            'user_id' => $this->customer()->id,
            'country' => $country,
            'city'    => $city,
        ]);

        $options = app(ShippingService::class)->availableOptions($address, [$this->cartLine($product, $variant)]);

        $this->assertNotEmpty($options, "No shipping for \"$country / $city\"");
    }
}
