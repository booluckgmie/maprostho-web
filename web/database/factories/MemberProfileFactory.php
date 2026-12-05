<?php

namespace Database\Factories;

use App\Models\MemberProfile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MemberProfile>
 */
class MemberProfileFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $states = ['Selangor', 'Johor', 'Pulau Pinang', 'Perak', 'Kedah', 'Sabah', 'Sarawak', 'Kuala Lumpur'];
        $cities = ['Shah Alam', 'Johor Bahru', 'George Town', 'Ipoh', 'Alor Setar', 'Kota Kinabalu', 'Kuching', 'Petaling Jaya'];
        $i = fake()->numberBetween(0, count($states) - 1);

        return [
            'user_id' => \App\Models\User::factory(),
            'title' => fake()->randomElement(['Dr', 'Dr', 'Prof', 'Datuk Dr']),
            'full_name' => fake()->name(),
            'sex' => fake()->randomElement(['Male', 'Female']),
            'organization' => fake()->randomElement(['Klinik Pergigian Sentosa', 'Hospital Kuala Lumpur', 'Fakulti Pergigian UM', 'Klinik Pergigian Harmoni']),
            'practice' => fake()->randomElement(['Private', 'Government', 'University']),
            'member_type' => fake()->randomElement(['Ordinary', 'Associate', 'Life']),
            'mdc_no' => (string) fake()->numberBetween(1000, 9999),
            'nric' => self::fakeNric(),
            'mobile' => '01'.fake()->numberBetween(0, 9).'-'.fake()->numerify('#######'),
            'office_tel' => '03-'.fake()->numerify('########'),
            'address_line1' => fake()->numerify('No. ##, Jalan ').fake()->randomElement(['Bunga Raya', 'Kenanga', 'Mawar', 'Teratai']),
            'address_line2' => 'Taman '.fake()->randomElement(['Indah', 'Jaya', 'Sentosa', 'Damai']),
            'postcode' => str_pad((string) fake()->numberBetween(1000, 98000), 5, '0', STR_PAD_LEFT),
            'city' => $cities[$i],
            'state' => $states[$i],
            'joined_on' => fake()->dateTimeBetween('-10 years', '-1 year')->format('Y-m-d'),
            'renewal_due_on' => fake()->dateTimeBetween('-1 month', '+1 year')->format('Y-m-d'),
        ];
    }

    /** Synthetic NRIC-shaped number (YYMMDD-PB-####). Not a real identity. */
    public static function fakeNric(): string
    {
        return fake()->date('ymd').'-'.fake()->numerify('##').'-'.fake()->numerify('####');
    }
}
