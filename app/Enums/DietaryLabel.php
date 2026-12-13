<?php

namespace App\Enums;

/**
 * Diet labels a submitter can mark on a recipe. Self-reported by the cook.
 */
enum DietaryLabel: string
{
    case Vegetarian = 'vegetarian';
    case Vegan = 'vegan';
    case GlutenFree = 'gluten_free';
    case DairyFree = 'dairy_free';
    case NutFree = 'nut_free';
    case EggFree = 'egg_free';
    case Halal = 'halal';
    case Kosher = 'kosher';

    public function label(): string
    {
        return match ($this) {
            self::Vegetarian => 'Vegetarian',
            self::Vegan => 'Vegan',
            self::GlutenFree => 'Gluten-free',
            self::DairyFree => 'Dairy-free',
            self::NutFree => 'Nut-free',
            self::EggFree => 'Egg-free',
            self::Halal => 'Halal',
            self::Kosher => 'Kosher',
        };
    }

    /**
     * Short definition shown next to the checkbox so labels are applied consistently.
     */
    public function description(): string
    {
        return match ($this) {
            self::Vegetarian => 'No meat, poultry or fish.',
            self::Vegan => 'No animal products, including dairy, eggs and honey.',
            self::GlutenFree => 'No wheat, barley or rye.',
            self::DairyFree => 'No milk, butter, cheese or cream.',
            self::NutFree => 'No peanuts or tree nuts.',
            self::EggFree => 'No eggs.',
            self::Halal => 'Prepared following halal dietary law.',
            self::Kosher => 'Prepared following kosher dietary law.',
        };
    }
}
