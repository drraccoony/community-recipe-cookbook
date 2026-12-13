<?php

namespace Database\Seeders;

use App\Enums\Course;
use App\Enums\DietaryLabel;
use App\Enums\SubmissionStatus;
use App\Models\Recipe;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Seeds 30 sample recipes across every course and review status, with
 * generated placeholder photos, so the review queue and book exports have
 * realistic content. Safe to re-run: recipes that already exist by name are skipped.
 */
class RecipeSeeder extends Seeder
{
    /**
     * Recipes waiting in the review queue, by name.
     */
    private const SUBMITTED = [
        'Cardamom Buns', 'Spinach Artichoke Dip', 'Swedish Meatballs',
        'Roasted Root Vegetables', 'Rhubarb Crisp', 'Puppy Chow',
    ];

    /**
     * Recipes sent back to their contributor, with the reviewer's note.
     */
    private const CHANGES_REQUESTED = [
        'Booyah Stew' => 'Could you add how long to simmer it in total, and roughly how many people a full pot feeds?',
        'Spiced Cider' => 'Please list how many apples or how much cider to start with. The amounts are missing.',
    ];

    /**
     * Recipes left without a photo, to exercise the "missing photos" list.
     */
    private const WITHOUT_PHOTO = [
        'Lefse', 'Juicy Lucy', 'Scotcheroos', 'Spiced Cider', 'Trail Mix Clusters', 'Cucumber Salad',
    ];

    public function run(): void
    {
        $reviewer = User::where('is_admin', true)->first();

        foreach ($this->recipes() as $index => $data) {
            if (Recipe::where('name', $data['name'])->exists()) {
                continue;
            }

            $status = match (true) {
                in_array($data['name'], self::SUBMITTED, true) => SubmissionStatus::Submitted,
                array_key_exists($data['name'], self::CHANGES_REQUESTED) => SubmissionStatus::ChangesRequested,
                default => SubmissionStatus::Approved,
            };

            $submittedAt = now()->subDays(30 - $index)->setTime(12, 0);

            $recipe = new Recipe([
                'name' => $data['name'],
                'course' => $data['course'],
                'description' => $data['description'],
                'servings' => $data['servings'],
                'ingredients' => $data['ingredients'],
                'steps' => $data['steps'],
                'dietary_labels' => $data['labels'],
                'submitter_name' => $data['by'],
                'submitter_email' => Str::slug($data['by']).'@example.com',
            ]);

            $recipe->edit_token = Str::random(48);
            $recipe->status = $status;
            $recipe->submitted_at = $submittedAt;
            $recipe->publishing_consent_at = $submittedAt;

            if ($status !== SubmissionStatus::Submitted) {
                $recipe->reviewed_at = $submittedAt->copy()->addDays(2);
                $recipe->reviewed_by = $reviewer?->id;
                $recipe->review_note = self::CHANGES_REQUESTED[$data['name']] ?? null;
            }

            if (! in_array($data['name'], self::WITHOUT_PHOTO, true)) {
                $recipe->image_path = $this->placeholderPhoto($data['name'], $index);
            }

            $recipe->save();
        }
    }

    /**
     * Draw a simple placeholder "photo": a warm colour field with the dish name.
     */
    private function placeholderPhoto(string $name, int $index): string
    {
        $palette = [[190, 140, 90], [0, 120, 72], [197, 157, 114], [163, 58, 42], [68, 57, 43], [181, 112, 15]];
        [$red, $green, $blue] = $palette[$index % count($palette)];

        $width = 1600;
        $height = 1200;
        $image = imagecreatetruecolor($width, $height);

        for ($y = 0; $y < $height; $y++) {
            $shade = 1 - ($y / $height) * 0.35;
            $color = imagecolorallocate($image, (int) ($red * $shade), (int) ($green * $shade), (int) ($blue * $shade));
            imageline($image, 0, $y, $width, $y, $color);
        }

        $font = resource_path('fonts/Bitter-ExtraBold.ttf');
        $white = imagecolorallocate($image, 255, 255, 255);
        $box = imagettfbbox(72, 0, $font, $name);
        $textWidth = $box[2] - $box[0];
        imagettftext($image, 72, 0, (int) (($width - $textWidth) / 2), (int) ($height / 2), $white, $font, $name);

        $label = 'Placeholder photo';
        $labelBox = imagettfbbox(28, 0, $font, $label);
        imagettftext($image, 28, 0, (int) (($width - ($labelBox[2] - $labelBox[0])) / 2), (int) ($height / 2) + 80, $white, $font, $label);

        ob_start();
        imagejpeg($image, null, 85);
        $jpeg = (string) ob_get_clean();

        $path = 'recipes/seed-'.Str::slug($name).'.jpg';
        Storage::disk('public')->put($path, $jpeg);

        return $path;
    }

    /**
     * @return list<array{name: string, course: Course, servings: ?string, description: ?string, labels: list<DietaryLabel>, ingredients: list<string>, steps: list<string>, by: string}>
     */
    private function recipes(): array
    {
        $vegetarian = DietaryLabel::Vegetarian;
        $vegan = DietaryLabel::Vegan;
        $glutenFree = DietaryLabel::GlutenFree;
        $dairyFree = DietaryLabel::DairyFree;
        $nutFree = DietaryLabel::NutFree;
        $eggFree = DietaryLabel::EggFree;

        return [
            // Breakfast
            [
                'name' => 'Blueberry Wild Rice Pancakes',
                'course' => Course::Breakfast,
                'servings' => '4',
                'description' => 'Leftover wild rice adds a nutty chew. We make these the morning after every con.',
                'labels' => [$vegetarian, $nutFree],
                'ingredients' => ['1 1/2 cups all-purpose flour', '2 tbsp sugar', '2 tsp baking powder', '1/2 tsp salt', '1 1/4 cups milk', '1 egg', '3 tbsp melted butter', '1 cup cooked wild rice', '1 cup fresh blueberries'],
                'steps' => ['Whisk the flour, sugar, baking powder and salt in a large bowl.', 'In another bowl, whisk the milk, egg and melted butter, then stir into the dry ingredients until just combined.', 'Fold in the wild rice and blueberries.', 'Cook 1/4 cup portions on a buttered griddle over medium heat until bubbles form, then flip and cook 1 more minute.'],
                'by' => 'Tundra Fox',
            ],
            [
                'name' => 'Cardamom Buns',
                'course' => Course::Breakfast,
                'servings' => '12 buns',
                'description' => 'My grandmother\'s Swedish recipe, adjusted for a modern oven.',
                'labels' => [$vegetarian, $nutFree],
                'ingredients' => ['1 cup warm milk', '2 1/4 tsp instant yeast', '1/3 cup sugar', '1 egg', '6 tbsp soft butter', '3 1/2 cups flour', '2 tsp ground cardamom', '1/2 tsp salt', 'Filling: 6 tbsp butter, 1/2 cup brown sugar, 1 tbsp cardamom'],
                'steps' => ['Mix the milk, yeast, sugar, egg and butter, then add the flour, cardamom and salt. Knead 8 minutes.', 'Cover and let rise for 1 hour, until doubled.', 'Roll into a 12 x 18 inch rectangle, spread with the filling, fold in thirds and cut into 12 strips.', 'Twist each strip into a knot, let rise 30 minutes, and bake at 375°F for 15 minutes.'],
                'by' => 'Aurora Wolf',
            ],
            [
                'name' => 'Overnight Oats Three Ways',
                'course' => Course::Breakfast,
                'servings' => '1 jar',
                'description' => 'Make a week of breakfasts on Sunday night.',
                'labels' => [$vegan, $dairyFree, $eggFree],
                'ingredients' => ['1/2 cup rolled oats', '1/2 cup oat milk', '1/4 cup plant yogurt', '1 tbsp chia seeds', '1 tbsp maple syrup', 'Toppings: berries, banana and cinnamon, or cocoa and peanut butter'],
                'steps' => ['Stir the oats, milk, yogurt, chia and maple syrup together in a jar.', 'Cover and refrigerate overnight.', 'Add your choice of toppings in the morning.'],
                'by' => 'Pine Otter',
            ],
            [
                'name' => 'Lefse',
                'course' => Course::Breakfast,
                'servings' => '16 rounds',
                'description' => 'Norwegian potato flatbread. Butter and sugar, roll it up, eat it standing at the counter.',
                'labels' => [$vegetarian, $nutFree, $eggFree],
                'ingredients' => ['5 lb russet potatoes', '1/2 cup butter', '1/2 cup heavy cream', '1 tbsp sugar', '2 tsp salt', '2 1/2 cups flour'],
                'steps' => ['Peel, boil and rice the potatoes while hot. Stir in the butter, cream, sugar and salt, then chill overnight.', 'Mix in the flour and form into 16 balls.', 'Roll each ball paper-thin on a floured cloth.', 'Cook on a 500°F griddle about 1 minute per side, until spotted brown. Stack between towels to cool.'],
                'by' => 'Birch Lynx',
            ],

            // Appetizers
            [
                'name' => 'Spinach Artichoke Dip',
                'course' => Course::Appetizer,
                'servings' => '8',
                'description' => 'The first thing to disappear at every game night.',
                'labels' => [$vegetarian, $glutenFree, $nutFree, $eggFree],
                'ingredients' => ['8 oz cream cheese, softened', '1/2 cup sour cream', '1/2 cup mayonnaise', '1 cup grated parmesan', '1 can artichoke hearts, chopped', '10 oz frozen spinach, thawed and squeezed dry', '2 cloves garlic, minced', '1 cup shredded mozzarella'],
                'steps' => ['Heat the oven to 375°F.', 'Mix everything except the mozzarella and spread in a baking dish.', 'Top with the mozzarella and bake 25 minutes, until bubbling. Serve with chips or bread.'],
                'by' => 'Juniper Raccoon',
            ],
            [
                'name' => 'Pickle Roll-Ups',
                'course' => Course::Appetizer,
                'servings' => '24 pieces',
                'description' => 'Known locally as Minnesota sushi. No potluck is complete without them.',
                'labels' => [$glutenFree, $nutFree, $eggFree],
                'ingredients' => ['8 slices deli ham', '8 oz cream cheese, softened', '8 whole dill pickles, patted dry'],
                'steps' => ['Spread each ham slice with cream cheese.', 'Roll a pickle up in each slice.', 'Chill 30 minutes, then slice into 1-inch rounds.'],
                'by' => 'Tundra Fox',
            ],
            [
                'name' => 'Smoked Whitefish Spread',
                'course' => Course::Appetizer,
                'servings' => '6',
                'description' => 'A North Shore favorite. Buy the fish in Duluth if you can.',
                'labels' => [$glutenFree, $nutFree, $eggFree],
                'ingredients' => ['8 oz smoked whitefish, flaked', '4 oz cream cheese', '1/4 cup sour cream', '1 tbsp lemon juice', '1 tbsp fresh dill', '1 tbsp capers', 'Black pepper'],
                'steps' => ['Beat the cream cheese, sour cream and lemon juice until smooth.', 'Fold in the whitefish, dill and capers, and season with pepper.', 'Chill at least an hour and serve with crackers.'],
                'by' => 'Lake Heron',
            ],
            [
                'name' => 'Cucumber Salad',
                'course' => Course::Appetizer,
                'servings' => '6',
                'description' => null,
                'labels' => [$vegan, $glutenFree, $dairyFree, $nutFree, $eggFree],
                'ingredients' => ['2 English cucumbers, thinly sliced', '1/2 red onion, thinly sliced', '1/2 cup white vinegar', '2 tbsp sugar', '1 tsp salt', '2 tbsp fresh dill'],
                'steps' => ['Whisk the vinegar, sugar and salt until dissolved.', 'Toss with the cucumbers, onion and dill.', 'Chill at least 1 hour before serving.'],
                'by' => 'Pine Otter',
            ],

            // Mains
            [
                'name' => 'Wild Rice Hotdish',
                'course' => Course::Main,
                'servings' => '6–8',
                'description' => 'A Minnesota potluck classic, topped with tater tots like it should be.',
                'labels' => [$nutFree],
                'ingredients' => ['1 lb ground beef', '1 onion, diced', '2 cups cooked wild rice', '2 cups mushrooms, sliced', '1 can cream of mushroom soup', '1 cup frozen peas', '1 cup shredded cheddar', '1 bag tater tots'],
                'steps' => ['Brown the beef and onion, then drain.', 'Stir in the wild rice, mushrooms, soup and peas, and spread in a 9 x 13 pan.', 'Sprinkle with cheddar and cover with a single layer of tater tots.', 'Bake at 375°F for 45 minutes, until the tots are crisp.'],
                'by' => 'Tundra Fox',
            ],
            [
                'name' => 'Juicy Lucy',
                'course' => Course::Main,
                'servings' => '4',
                'description' => 'The cheese goes inside the burger. Warn your guests about the first bite.',
                'labels' => [$nutFree, $eggFree],
                'ingredients' => ['1 1/2 lb ground beef', '4 slices American cheese', '1 tsp salt', '1/2 tsp pepper', '4 burger buns', 'Pickles and onions to serve'],
                'steps' => ['Divide the beef into 8 thin patties.', 'Fold a slice of cheese into a square on 4 of the patties, top with the rest and pinch the edges to seal.', 'Season and cook in a hot cast-iron pan for 5 minutes per side.', 'Rest 2 minutes before serving. The cheese will be molten.'],
                'by' => 'Copper Coyote',
            ],
            [
                'name' => 'Chicken Wild Rice Soup',
                'course' => Course::Main,
                'servings' => '8',
                'description' => 'Creamy and filling. Better on the second day.',
                'labels' => [$nutFree, $eggFree],
                'ingredients' => ['4 tbsp butter', '1 onion, diced', '2 carrots, diced', '2 celery stalks, diced', '1/3 cup flour', '6 cups chicken broth', '2 cups cooked wild rice', '3 cups cooked shredded chicken', '1 cup heavy cream', 'Salt, pepper and thyme'],
                'steps' => ['Melt the butter and soften the onion, carrot and celery for 8 minutes.', 'Stir in the flour and cook 1 minute, then slowly whisk in the broth.', 'Add the wild rice and chicken and simmer 20 minutes.', 'Stir in the cream and season to taste.'],
                'by' => 'Aurora Wolf',
            ],
            [
                'name' => 'Swedish Meatballs',
                'course' => Course::Main,
                'servings' => '6',
                'description' => 'Serve over egg noodles or mashed potatoes, with lingonberry jam on the side.',
                'labels' => [$nutFree],
                'ingredients' => ['1 lb ground beef', '1/2 lb ground pork', '1/2 cup breadcrumbs', '1/3 cup milk', '1 egg', '1/2 onion, grated', '1/4 tsp allspice', '1/4 tsp nutmeg', 'Gravy: 3 tbsp butter, 3 tbsp flour, 2 cups beef broth, 1/2 cup sour cream'],
                'steps' => ['Soak the breadcrumbs in the milk, then mix with the meats, egg, onion and spices.', 'Roll into 1-inch balls and brown in batches. Set aside.', 'Make a roux with the butter and flour, whisk in the broth and simmer until thick.', 'Stir in the sour cream, return the meatballs and simmer 10 minutes.'],
                'by' => 'Birch Lynx',
            ],
            [
                'name' => 'Walleye Tacos',
                'course' => Course::Main,
                'servings' => '4',
                'description' => 'For the day after a good fishing trip.',
                'labels' => [$dairyFree, $nutFree],
                'ingredients' => ['1 lb walleye fillets', '1/2 cup cornmeal', '1 tsp chili powder', '1/2 tsp salt', '1 egg, beaten', 'Oil for frying', '8 corn tortillas', '2 cups shredded cabbage', 'Lime wedges and salsa'],
                'steps' => ['Cut the walleye into strips.', 'Dip in egg, then in the cornmeal mixed with chili powder and salt.', 'Fry in 1/4 inch of oil for 2 minutes per side.', 'Serve in warm tortillas with cabbage, salsa and lime.'],
                'by' => 'Lake Heron',
            ],
            [
                'name' => 'Lentil Shepherd\'s Pie',
                'course' => Course::Main,
                'servings' => '6',
                'description' => 'Hearty enough that nobody misses the meat.',
                'labels' => [$vegan, $glutenFree, $dairyFree, $nutFree, $eggFree],
                'ingredients' => ['1 cup brown lentils', '1 onion, diced', '2 carrots, diced', '2 cloves garlic', '2 tbsp tomato paste', '2 cups vegetable broth', '1 cup frozen peas', '3 lb potatoes', '1/4 cup olive oil', 'Salt, pepper and thyme'],
                'steps' => ['Simmer the lentils with the onion, carrots, garlic, tomato paste and broth for 30 minutes.', 'Meanwhile boil the potatoes and mash with olive oil and salt.', 'Stir the peas into the lentils and spread in a baking dish. Top with the potatoes.', 'Bake at 400°F for 25 minutes, until golden on top.'],
                'by' => 'Juniper Raccoon',
            ],
            [
                'name' => 'Booyah Stew',
                'course' => Course::Main,
                'servings' => null,
                'description' => 'Made in a giant kettle for the fall party. Everyone brings a vegetable.',
                'labels' => [$dairyFree, $nutFree, $eggFree],
                'ingredients' => ['1 whole chicken', '1 lb beef stew meat', '1 onion', '4 potatoes', '3 carrots', '2 cups cabbage', '1 can tomatoes', '1 cup green beans', 'Salt and pepper'],
                'steps' => ['Simmer the chicken and beef in a large pot of water until tender.', 'Shred the meat and return it to the broth.', 'Add the chopped vegetables and tomatoes and simmer until soft.'],
                'by' => 'Copper Coyote',
            ],
            [
                'name' => 'Sheet Pan Gnocchi',
                'course' => Course::Main,
                'servings' => '4',
                'description' => 'Weeknight dinner in one pan, with no boiling.',
                'labels' => [$vegetarian, $nutFree, $eggFree],
                'ingredients' => ['1 lb shelf-stable gnocchi', '1 pint cherry tomatoes', '1 red onion, cut in wedges', '1 zucchini, chopped', '3 tbsp olive oil', '1 tsp Italian seasoning', '1/2 cup fresh mozzarella', 'Fresh basil'],
                'steps' => ['Heat the oven to 425°F.', 'Toss the gnocchi and vegetables with the oil and seasoning on a sheet pan.', 'Roast 25 minutes, stirring halfway.', 'Top with torn mozzarella and basil.'],
                'by' => 'Pine Otter',
            ],

            // Sides
            [
                'name' => 'Roasted Root Vegetables',
                'course' => Course::Side,
                'servings' => '6',
                'description' => 'Whatever the farmers market has in October.',
                'labels' => [$vegan, $glutenFree, $dairyFree, $nutFree, $eggFree],
                'ingredients' => ['2 carrots', '2 parsnips', '1 sweet potato', '2 beets', '1 red onion', '3 tbsp olive oil', '1 tbsp maple syrup', 'Fresh rosemary, salt and pepper'],
                'steps' => ['Heat the oven to 425°F.', 'Cut the vegetables into 1-inch pieces and toss with the oil, maple syrup, rosemary, salt and pepper.', 'Roast 35–40 minutes, turning once, until caramelized.'],
                'by' => 'Birch Lynx',
            ],
            [
                'name' => 'Grandma\'s Scalloped Corn',
                'course' => Course::Side,
                'servings' => '8',
                'description' => 'A holiday side that tastes like home.',
                'labels' => [$vegetarian, $nutFree],
                'ingredients' => ['1 can creamed corn', '1 can whole kernel corn, drained', '2 eggs', '1/2 cup milk', '1 cup crushed saltine crackers', '4 tbsp melted butter', '1/2 tsp salt'],
                'steps' => ['Heat the oven to 350°F and butter a casserole dish.', 'Whisk the eggs and milk, then stir in everything else.', 'Bake uncovered for 50 minutes, until set and golden.'],
                'by' => 'Aurora Wolf',
            ],
            [
                'name' => 'Maple Glazed Carrots',
                'course' => Course::Side,
                'servings' => '4',
                'description' => null,
                'labels' => [$vegetarian, $glutenFree, $nutFree, $eggFree],
                'ingredients' => ['1 lb carrots, sliced', '2 tbsp butter', '2 tbsp maple syrup', 'Pinch of salt', 'Fresh parsley'],
                'steps' => ['Simmer the carrots in salted water for 6 minutes, then drain.', 'Return to the pan with the butter and maple syrup and cook until glossy.', 'Sprinkle with parsley.'],
                'by' => 'Juniper Raccoon',
            ],
            [
                'name' => 'Garlic Mashed Potatoes',
                'course' => Course::Side,
                'servings' => '6',
                'description' => 'Roasting the garlic first makes it sweet instead of sharp.',
                'labels' => [$vegetarian, $glutenFree, $nutFree, $eggFree],
                'ingredients' => ['3 lb Yukon gold potatoes', '1 head garlic', '1/2 cup butter', '3/4 cup warm milk', 'Salt and pepper'],
                'steps' => ['Wrap the garlic in foil and roast at 400°F for 40 minutes.', 'Boil the peeled potatoes until tender, then drain.', 'Mash with the butter, milk and squeezed-out roasted garlic. Season well.'],
                'by' => 'Copper Coyote',
            ],

            // Desserts
            [
                'name' => 'Scotcheroos',
                'course' => Course::Dessert,
                'servings' => '24 bars',
                'description' => 'Peanut butter rice cereal bars with a chocolate-butterscotch top. A bake sale legend.',
                'labels' => [$vegetarian, $glutenFree, $eggFree],
                'ingredients' => ['1 cup sugar', '1 cup light corn syrup', '1 cup peanut butter', '6 cups crisp rice cereal', '1 cup chocolate chips', '1 cup butterscotch chips'],
                'steps' => ['Heat the sugar and corn syrup until just boiling, then stir in the peanut butter.', 'Pour over the cereal, mix and press into a buttered 9 x 13 pan.', 'Melt the chips together and spread over the top.', 'Cool completely before cutting.'],
                'by' => 'Tundra Fox',
            ],
            [
                'name' => 'Lingonberry Bars',
                'course' => Course::Dessert,
                'servings' => '16 bars',
                'description' => 'Tart jam with a buttery oat crumble.',
                'labels' => [$vegetarian, $eggFree],
                'ingredients' => ['1 1/2 cups flour', '1 1/2 cups rolled oats', '1 cup brown sugar', '1/2 tsp baking soda', '3/4 cup butter, melted', '1 jar (14 oz) lingonberry jam', '1/2 cup chopped almonds'],
                'steps' => ['Heat the oven to 350°F.', 'Mix the flour, oats, sugar, baking soda and butter. Press two-thirds into a 9 x 9 pan.', 'Spread with jam, then crumble the rest mixed with the almonds over the top.', 'Bake 35 minutes and cool before cutting.'],
                'by' => 'Aurora Wolf',
            ],
            [
                'name' => 'Rhubarb Crisp',
                'course' => Course::Dessert,
                'servings' => '8',
                'description' => 'Everyone in Minnesota has a rhubarb patch, or a neighbor with one.',
                'labels' => [$vegetarian, $nutFree, $eggFree],
                'ingredients' => ['6 cups chopped rhubarb', '3/4 cup sugar', '2 tbsp flour', 'Topping: 1 cup oats, 3/4 cup flour, 3/4 cup brown sugar, 1/2 cup cold butter, 1 tsp cinnamon'],
                'steps' => ['Heat the oven to 375°F.', 'Toss the rhubarb with the sugar and flour and spread in a baking dish.', 'Rub the topping ingredients together until crumbly and scatter over the fruit.', 'Bake 45 minutes. Serve warm with ice cream.'],
                'by' => 'Pine Otter',
            ],
            [
                'name' => 'Vegan Chocolate Cake',
                'course' => Course::Dessert,
                'servings' => '12',
                'description' => 'Moist, rich, and no one at the party could tell.',
                'labels' => [$vegan, $dairyFree, $eggFree, $nutFree],
                'ingredients' => ['1 1/2 cups flour', '1 cup sugar', '1/3 cup cocoa powder', '1 tsp baking soda', '1/2 tsp salt', '1 cup cold coffee', '1/3 cup vegetable oil', '1 tbsp vinegar', '1 tsp vanilla'],
                'steps' => ['Heat the oven to 350°F and grease an 8-inch pan.', 'Whisk the dry ingredients together.', 'Stir in the wet ingredients until smooth.', 'Bake 30–35 minutes. Frost once cool.'],
                'by' => 'Juniper Raccoon',
            ],
            [
                'name' => 'Krumkake',
                'course' => Course::Dessert,
                'servings' => '36 cookies',
                'description' => 'Delicate Norwegian waffle cones. You need a krumkake iron, but it\'s worth it.',
                'labels' => [$vegetarian, $nutFree],
                'ingredients' => ['3 eggs', '1 cup sugar', '1/2 cup melted butter', '1/2 cup heavy cream', '1 1/2 cups flour', '1 tsp ground cardamom'],
                'steps' => ['Beat the eggs and sugar until pale, then mix in the butter and cream.', 'Stir in the flour and cardamom.', 'Cook a tablespoon at a time on a hot krumkake iron, about 30 seconds.', 'Roll immediately around the cone while still warm.'],
                'by' => 'Birch Lynx',
            ],

            // Drinks
            [
                'name' => 'Spiced Cider',
                'course' => Course::Drink,
                'servings' => '8',
                'description' => 'Keeps everyone warm at the winter bonfire.',
                'labels' => [$vegan, $glutenFree, $dairyFree, $nutFree, $eggFree],
                'ingredients' => ['Apple cider', 'Cinnamon sticks', 'Whole cloves', 'Orange slices', 'Star anise'],
                'steps' => ['Combine everything in a slow cooker.', 'Heat on low for 2 hours.', 'Ladle into mugs.'],
                'by' => 'Copper Coyote',
            ],
            [
                'name' => 'Lingonberry Lemonade',
                'course' => Course::Drink,
                'servings' => '6',
                'description' => 'Bright pink and tart. A summer picnic favorite.',
                'labels' => [$vegan, $glutenFree, $dairyFree, $nutFree, $eggFree],
                'ingredients' => ['1 cup fresh lemon juice', '3/4 cup sugar', '1/2 cup lingonberry syrup', '5 cups cold water', 'Ice and lemon slices'],
                'steps' => ['Stir the lemon juice and sugar until dissolved.', 'Add the lingonberry syrup and water.', 'Serve over ice with lemon slices.'],
                'by' => 'Lake Heron',
            ],
            [
                'name' => 'Hot Cocoa Mix',
                'course' => Course::Drink,
                'servings' => '20 mugs',
                'description' => 'Makes a great gift in a mason jar.',
                'labels' => [$vegetarian, $glutenFree, $nutFree, $eggFree],
                'ingredients' => ['2 cups powdered milk', '1 cup powdered sugar', '3/4 cup cocoa powder', '1/2 cup mini marshmallows', '1/2 tsp salt'],
                'steps' => ['Whisk everything together and store in an airtight jar.', 'For each mug, stir 1/3 cup of mix into 1 cup of hot water.'],
                'by' => 'Tundra Fox',
            ],

            // Snacks
            [
                'name' => 'Puppy Chow',
                'course' => Course::Snack,
                'servings' => '12 cups',
                'description' => 'Also called muddy buddies. Shake it in a paper bag.',
                'labels' => [$vegetarian, $glutenFree, $eggFree],
                'ingredients' => ['9 cups rice square cereal', '1 cup chocolate chips', '1/2 cup peanut butter', '1/4 cup butter', '1 tsp vanilla', '1 1/2 cups powdered sugar'],
                'steps' => ['Melt the chocolate chips, peanut butter and butter together, then stir in the vanilla.', 'Pour over the cereal and stir gently to coat.', 'Shake in a large bag with the powdered sugar until coated. Spread out to cool.'],
                'by' => 'Juniper Raccoon',
            ],
            [
                'name' => 'Trail Mix Clusters',
                'course' => Course::Snack,
                'servings' => '24 clusters',
                'description' => 'Fuel for hiking at Gooseberry Falls.',
                'labels' => [$vegan, $glutenFree, $dairyFree, $eggFree],
                'ingredients' => ['2 cups mixed nuts', '1 cup pumpkin seeds', '1/2 cup dried cranberries', '1/2 cup dark chocolate chips (dairy-free)', '1/3 cup maple syrup', '1/2 tsp sea salt'],
                'steps' => ['Heat the oven to 325°F and line a sheet pan.', 'Toss the nuts and seeds with the maple syrup and salt.', 'Scoop into small mounds and bake 15 minutes.', 'Press cranberries and chocolate into each cluster while warm, then cool.'],
                'by' => 'Lake Heron',
            ],
        ];
    }
}
