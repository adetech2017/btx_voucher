<?php

namespace Database\Seeders;

use App\Models\ExpenseType;
use App\Models\ExpenseCategory;
use Illuminate\Database\Seeder;

class ExpenseTypesAndCategoriesSeeder extends Seeder
{
    public function run(): void
    {
        $expenseTypesData = [
            [
                'name' => 'Travel & Transportation',
                'code' => 'travel',
                'description' => 'All travel-related expenses including flights, accommodation, local transport',
                'receipt_threshold' => 25.00,
                'receipt_always_required' => false,
                'approval_threshold' => 2000.00,
                'sort_order' => 1,
                'categories' => [
                    ['name' => 'Airfare', 'code' => 'airfare', 'receipt_always_required' => true],
                    ['name' => 'Train/Bus', 'code' => 'train_bus', 'receipt_threshold' => 20.00],
                    ['name' => 'Taxi/Uber/Bolt', 'code' => 'taxi_ride_share', 'receipt_threshold' => 15.00],
                    ['name' => 'Car Rental', 'code' => 'car_rental', 'receipt_always_required' => true],
                    ['name' => 'Parking', 'code' => 'parking', 'receipt_threshold' => 10.00],
                    ['name' => 'Tolls', 'code' => 'tolls', 'receipt_threshold' => 5.00],
                    ['name' => 'Hotel/Accommodation', 'code' => 'accommodation', 'receipt_always_required' => true],
                    ['name' => 'Fuel/Petrol', 'code' => 'fuel', 'receipt_threshold' => 20.00],
                    ['name' => 'Mileage Reimbursement', 'code' => 'mileage', 'receipt_threshold' => 50.00],
                    ['name' => 'Other Travel', 'code' => 'other_travel', 'receipt_threshold' => 25.00]
                ]
            ],
            [
                'name' => 'Meals & Entertainment',
                'code' => 'meals',
                'description' => 'Business meals, client entertainment, and food expenses',
                'receipt_threshold' => 10.00,
                'receipt_always_required' => false,
                'approval_threshold' => 500.00,
                'sort_order' => 2,
                'categories' => [
                    ['name' => 'Business Meal', 'code' => 'business_meal', 'receipt_threshold' => 15.00],
                    ['name' => 'Client Entertainment', 'code' => 'client_entertainment', 'receipt_always_required' => true],
                    ['name' => 'Conference/Event Meal', 'code' => 'conference_meal', 'receipt_threshold' => 10.00],
                    ['name' => 'Team Lunch/Dinner', 'code' => 'team_meal', 'receipt_threshold' => 20.00],
                    ['name' => 'Travel Meal', 'code' => 'travel_meal', 'receipt_threshold' => 10.00],
                    ['name' => 'Working Meal', 'code' => 'working_meal', 'receipt_threshold' => 15.00],
                    ['name' => 'Refreshments', 'code' => 'refreshments', 'receipt_threshold' => 5.00]
                ]
            ],
            [
                'name' => 'Office Supplies & Equipment',
                'code' => 'office_supplies',
                'description' => 'Office materials, equipment, and supplies',
                'receipt_threshold' => 50.00,
                'receipt_always_required' => false,
                'approval_threshold' => 1000.00,
                'sort_order' => 3,
                'categories' => [
                    ['name' => 'Stationery', 'code' => 'stationery', 'receipt_threshold' => 25.00],
                    ['name' => 'Software License', 'code' => 'software_license', 'receipt_always_required' => true],
                    ['name' => 'Computer Equipment', 'code' => 'computer_equipment', 'receipt_always_required' => true],
                    ['name' => 'Books & Publications', 'code' => 'books_publications', 'receipt_threshold' => 30.00],
                    ['name' => 'Printer Supplies', 'code' => 'printer_supplies', 'receipt_threshold' => 20.00],
                    ['name' => 'Office Furniture', 'code' => 'office_furniture', 'receipt_always_required' => true],
                    ['name' => 'Other Supplies', 'code' => 'other_supplies', 'receipt_threshold' => 50.00]
                ]
            ],
            [
                'name' => 'Training & Development',
                'code' => 'training',
                'description' => 'Professional development, courses, and training expenses',
                'receipt_threshold' => 0.00,
                'receipt_always_required' => true,
                'approval_threshold' => 1500.00,
                'sort_order' => 4,
                'categories' => [
                    ['name' => 'Conference Registration', 'code' => 'conference_registration'],
                    ['name' => 'Course Fee', 'code' => 'course_fee'],
                    ['name' => 'Certification', 'code' => 'certification'],
                    ['name' => 'Workshop', 'code' => 'workshop'],
                    ['name' => 'Online Training', 'code' => 'online_training'],
                    ['name' => 'Training Materials', 'code' => 'training_materials'],
                    ['name' => 'Professional Membership', 'code' => 'professional_membership']
                ]
            ],
            [
                'name' => 'Communication',
                'code' => 'communication',
                'description' => 'Phone, internet, and communication expenses',
                'receipt_threshold' => 100.00,
                'receipt_always_required' => false,
                'approval_threshold' => 500.00,
                'sort_order' => 5,
                'categories' => [
                    ['name' => 'Mobile Phone', 'code' => 'mobile_phone', 'receipt_threshold' => 50.00],
                    ['name' => 'Internet Service', 'code' => 'internet_service', 'receipt_threshold' => 100.00],
                    ['name' => 'Phone Cards', 'code' => 'phone_cards', 'receipt_threshold' => 20.00],
                    ['name' => 'Postal/Courier', 'code' => 'postal_courier', 'receipt_threshold' => 25.00],
                    ['name' => 'Video Conference', 'code' => 'video_conference', 'receipt_threshold' => 50.00],
                    ['name' => 'Other Communication', 'code' => 'other_communication', 'receipt_threshold' => 100.00]
                ]
            ],
            [
                'name' => 'Marketing & Advertising',
                'code' => 'marketing',
                'description' => 'Marketing materials, advertising, and promotional expenses',
                'receipt_threshold' => 25.00,
                'receipt_always_required' => false,
                'approval_threshold' => 2000.00,
                'sort_order' => 6,
                'categories' => [
                    ['name' => 'Online Advertising', 'code' => 'online_advertising', 'receipt_always_required' => true],
                    ['name' => 'Print Advertising', 'code' => 'print_advertising', 'receipt_always_required' => true],
                    ['name' => 'Marketing Materials', 'code' => 'marketing_materials', 'receipt_threshold' => 50.00],
                    ['name' => 'Trade Shows', 'code' => 'trade_shows', 'receipt_always_required' => true],
                    ['name' => 'Promotional Items', 'code' => 'promotional_items', 'receipt_threshold' => 100.00],
                    ['name' => 'Website/Digital', 'code' => 'website_digital', 'receipt_always_required' => true]
                ]
            ],
            [
                'name' => 'Medical & Health',
                'code' => 'medical',
                'description' => 'Health-related expenses and medical costs',
                'receipt_threshold' => 0.00,
                'receipt_always_required' => true,
                'approval_threshold' => 1000.00,
                'sort_order' => 7,
                'categories' => [
                    ['name' => 'Medical Examination', 'code' => 'medical_examination'],
                    ['name' => 'Health Insurance', 'code' => 'health_insurance'],
                    ['name' => 'Medication', 'code' => 'medication'],
                    ['name' => 'First Aid Supplies', 'code' => 'first_aid_supplies'],
                    ['name' => 'Safety Equipment', 'code' => 'safety_equipment']
                ]
            ],
            [
                'name' => 'Utilities & Services',
                'code' => 'utilities',
                'description' => 'Utility bills and service charges',
                'receipt_threshold' => 50.00,
                'receipt_always_required' => false,
                'approval_threshold' => 1000.00,
                'sort_order' => 8,
                'categories' => [
                    ['name' => 'Electricity', 'code' => 'electricity', 'receipt_always_required' => true],
                    ['name' => 'Water', 'code' => 'water', 'receipt_always_required' => true],
                    ['name' => 'Gas', 'code' => 'gas', 'receipt_always_required' => true],
                    ['name' => 'Cleaning Services', 'code' => 'cleaning_services', 'receipt_threshold' => 100.00],
                    ['name' => 'Security Services', 'code' => 'security_services', 'receipt_always_required' => true],
                    ['name' => 'Maintenance & Repairs', 'code' => 'maintenance_repairs', 'receipt_threshold' => 50.00]
                ]
            ],
            [
                'name' => 'Other Business Expenses',
                'code' => 'other',
                'description' => 'Miscellaneous business expenses not covered by other categories',
                'receipt_threshold' => 25.00,
                'receipt_always_required' => false,
                'approval_threshold' => 500.00,
                'sort_order' => 9,
                'categories' => [
                    ['name' => 'Bank Charges', 'code' => 'bank_charges', 'receipt_always_required' => true],
                    ['name' => 'Legal & Professional', 'code' => 'legal_professional', 'receipt_always_required' => true],
                    ['name' => 'Insurance', 'code' => 'insurance', 'receipt_always_required' => true],
                    ['name' => 'Subscriptions', 'code' => 'subscriptions', 'receipt_threshold' => 50.00],
                    ['name' => 'Emergency Expense', 'code' => 'emergency_expense', 'receipt_threshold' => 25.00],
                    ['name' => 'Miscellaneous', 'code' => 'miscellaneous', 'receipt_threshold' => 25.00]
                ]
            ]
        ];

        foreach ($expenseTypesData as $typeData) {
            $categories = $typeData['categories'];
            unset($typeData['categories']);

            $expenseType = ExpenseType::create($typeData);

            foreach ($categories as $index => $categoryData) {
                ExpenseCategory::create([
                    'expense_type_id' => $expenseType->id,
                    'name' => $categoryData['name'],
                    'code' => $categoryData['code'],
                    'description' => $categoryData['description'] ?? null,
                    'receipt_threshold' => $categoryData['receipt_threshold'] ?? null,
                    'receipt_always_required' => $categoryData['receipt_always_required'] ?? null,
                    'approval_threshold' => $categoryData['approval_threshold'] ?? null,
                    'is_active' => true,
                    'sort_order' => $index + 1
                ]);
            }
        }
    }
}