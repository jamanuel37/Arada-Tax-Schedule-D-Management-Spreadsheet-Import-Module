<?php
namespace Database\Factories;
use App\Models\Customers;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
class UserFactory extends Factory
{
    public function definition(): array
    {
        return [
            'customer_id' => fn () => Customers::create(['company_name' => 'Synthetic Company', 'status' => 'active'])->id,
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => Str::random(24),
            'email_verified_at' => now(),
            'status' => 'active',
        ];
    }
}
