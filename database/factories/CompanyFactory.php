<?php

namespace Database\Factories;

use App\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Company>
 */
class CompanyFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->company();

        return [
            'name'                => $name,
            'slug'                => Str::slug($name) . '-' . fake()->unique()->numberBetween(100, 999999),
            'email'               => fake()->companyEmail(),
            'currency'            => 'XOF',
            'status'              => Company::STATUS_ACTIVE,
            'plan_code'           => 'free',
            'default_stock_alert' => 5,
        ];
    }
}
