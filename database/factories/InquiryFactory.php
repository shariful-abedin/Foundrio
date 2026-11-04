<?php

namespace Database\Factories;

use App\Enums\ContactMethod;
use App\Enums\InquiryBudget;
use App\Enums\InquiryProjectType;
use App\Enums\InquiryStatus;
use App\Enums\InquiryType;
use App\Models\Inquiry;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Builds project inquiries as the public "Start a project" form stores them.
 *
 * @extends Factory<Inquiry>
 */
class InquiryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => InquiryType::Quote,
            'status' => InquiryStatus::New,
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->numerify('+880 17##-######'),
            'company' => fake()->company(),
            'project_type' => fake()->randomElement(InquiryProjectType::cases()),
            'subject' => fake()->sentence(4),
            'project_location' => fake()->streetAddress().', Dhaka',
            'message' => fake()->paragraphs(2, true),
            'budget' => fake()->randomElement(InquiryBudget::cases()),
            'expected_start_date' => fake()->dateTimeBetween('+1 month', '+1 year'),
            'preferred_contact_method' => ContactMethod::Email,
            'ip_address' => fake()->ipv4(),
            'user_agent' => fake()->userAgent(),
        ];
    }

    public function status(InquiryStatus $status): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => $status,
        ]);
    }

    /**
     * Indicate that an administrator has opened the inquiry.
     */
    public function read(): static
    {
        return $this->state(fn (array $attributes) => [
            'read_at' => now(),
        ]);
    }

    /**
     * A general message from a contact form rather than a project inquiry.
     */
    public function contactMessage(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => InquiryType::Contact,
            'project_type' => null,
            'project_location' => null,
            'budget' => null,
            'expected_start_date' => null,
            'preferred_contact_method' => null,
        ]);
    }
}
