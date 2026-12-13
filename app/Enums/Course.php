<?php

namespace App\Enums;

/**
 * Cookbook chapter a recipe belongs to.
 */
enum Course: string
{
    case Breakfast = 'breakfast';
    case Appetizer = 'appetizer';
    case Main = 'main';
    case Side = 'side';
    case Dessert = 'dessert';
    case Drink = 'drink';
    case Snack = 'snack';

    public function label(): string
    {
        return match ($this) {
            self::Breakfast => 'Breakfast',
            self::Appetizer => 'Appetizer',
            self::Main => 'Main',
            self::Side => 'Side',
            self::Dessert => 'Dessert',
            self::Drink => 'Drink',
            self::Snack => 'Snack',
        };
    }

    /**
     * Chapter heading used in the printed and e-book editions.
     */
    public function chapterTitle(): string
    {
        return match ($this) {
            self::Breakfast => 'Breakfast',
            self::Appetizer => 'Appetizers',
            self::Main => 'Mains',
            self::Side => 'Sides',
            self::Dessert => 'Desserts',
            self::Drink => 'Drinks',
            self::Snack => 'Snacks',
        };
    }
}
