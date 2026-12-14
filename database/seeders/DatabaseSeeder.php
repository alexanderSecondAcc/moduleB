<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Ingredient;
use App\Models\Purchase;
use App\Models\Recipe;
use App\Models\User;
use App\Services\RecipeImageService;
use Illuminate\Database\Seeder;

/**
 * Начальные данные: обязательные пользователи из задания + демо-контент.
 * Запускается автоматически при старте (docker compose), повторно ничего не дублирует.
 */
class DatabaseSeeder extends Seeder
{
    public function run(RecipeImageService $images): void
    {
        // Обязательные учётные записи из задания
        User::updateOrCreate(['email' => 'admin@champ2026.lan'], ['password' => 'champ2026', 'role' => User::ROLE_ADMIN, 'name' => 'Администратор']);
        $user = User::updateOrCreate(['email' => 'user@champ2026.lan'], ['password' => 'Champ2026', 'role' => User::ROLE_USER, 'name' => 'Пользователь']);

        if (Recipe::withTrashed()->exists()) {
            return; // демо-данные уже есть
        }

        $categories = collect(['Русская кухня', 'Татарская кухня', 'Кавказская кухня', 'Якутская кухня', 'Бурятская кухня'])
            ->mapWithKeys(fn ($name) => [$name => Category::create(['name' => $name])]);

        $ingredients = collect([
            ['Свекла', 'шт'], ['Картофель', 'кг'], ['Говядина', 'кг'], ['Баранина', 'кг'], ['Лук', 'шт'],
            ['Мука', 'кг'], ['Мёд', 'ст.л.'], ['Яйцо', 'шт'], ['Вода', 'л'], ['Соль', 'мг'], ['Рыба (муксун)', 'кг'],
        ])->mapWithKeys(fn ($i) => [$i[0] => Ingredient::create(['title' => $i[0], 'unit' => $i[1]])]);

        $recipes = [
            ['Борщ', 'Русская кухня', 'Классический борщ с говядиной, свеклой и капустой. Подаётся со сметаной и чесночными пампушками.', 120, 'средне', 0, [80, 40, 40], ['Свекла' => 2, 'Говядина' => 0.5, 'Картофель' => 0.4, 'Вода' => 3]],
            ['Пельмени', 'Русская кухня', 'Домашние пельмени с сочной начинкой из говядины и лука, тесто на воде и яйце. Мастер-класс по лепке.', 80, 'сложно', 450, [200, 180, 150], ['Мука' => 0.5, 'Говядина' => 0.5, 'Лук' => 2, 'Яйцо' => 1]],
            ['Эчпочмак', 'Татарская кухня', 'Татарские треугольные пирожки с бараниной, картофелем и луком. Сытное национальное блюдо к чаю.', 90, 'средне', 350, [190, 120, 40], ['Мука' => 0.6, 'Баранина' => 0.4, 'Картофель' => 0.4, 'Лук' => 2]],
            ['Чак-чак', 'Татарская кухня', 'Знаменитая татарская сладость из обжаренного теста, залитого горячим мёдом. Праздничный десерт.', 60, 'средне', 0, [230, 170, 60], ['Мука' => 0.3, 'Яйцо' => 4, 'Мёд' => 10]],
            ['Хинкали', 'Кавказская кухня', 'Грузинские хинкали с сочным мясным фаршем и бульоном внутри. Учимся правильно защипывать складки.', 100, 'сложно', 600, [120, 90, 60], ['Мука' => 0.5, 'Говядина' => 0.6, 'Лук' => 1, 'Вода' => 0.2]],
            ['Строганина', 'Якутская кухня', 'Якутская строганина из замороженной северной рыбы, тонко наструганная ножом. Подаётся с солью и перцем.', 15, 'легко', 0, [70, 130, 180], ['Рыба (муксун)' => 1, 'Соль' => 5]],
            ['Буузы', 'Бурятская кухня', 'Бурятские буузы — паровые пирожки с рубленым мясом и отверстием сверху. Готовятся на пару около 20 минут.', 150, 'сложно', 500, [110, 60, 140], ['Мука' => 0.5, 'Баранина' => 0.3, 'Говядина' => 0.3, 'Лук' => 2]],
        ];

        foreach ($recipes as [$title, $category, $description, $time, $difficulty, $price, $color, $ingr]) {
            $recipe = Recipe::create([
                'title' => $title,
                'category_id' => $categories[$category]->id,
                'description' => $description,
                'cooking_time' => $time,
                'difficulty' => $difficulty,
                'price' => $price,
            ]);

            $recipe->ingredients()->sync(collect($ingr)->mapWithKeys(fn ($q, $name) => [$ingredients[$name]->id => ['quantity' => $q]])->all());

            foreach (['Подготовка', 'Приготовление', 'Подача'] as $i => $stepTitle) {
                $recipe->steps()->create(['title' => $stepTitle, 'description' => "{$stepTitle}: шаг " . ($i + 1) . " рецепта «{$title}»", 'order' => $i + 1]);
            }

            // Две сгенерированные картинки 800x600 (первая — по умолчанию)
            foreach ([0, 1] as $n) {
                $file = $this->makeDemoImage($color, $n);
                $images->store($recipe, $file, 'jpg', $n === 0);
                unlink($file);
            }
        }

        // Демо-заказы для админки (по одному каждого статуса)
        foreach ([Purchase::STATUS_PAID, Purchase::STATUS_FAILED, Purchase::STATUS_EXPIRED, Purchase::STATUS_PENDING] as $i => $status) {
            $recipe = Recipe::where('price', '>', 0)->skip($i)->first();
            Purchase::create([
                'user_id' => $user->id,
                'recipe_id' => $recipe->id,
                'total_amount' => $recipe->price,
                'status' => $status,
                'paid_at' => $status === Purchase::STATUS_PAID ? now() : null,
                'expires_at' => $status === Purchase::STATUS_PENDING ? now()->addMinutes(Purchase::PAYMENT_TIME_MINUTES) : now()->subHour(),
            ]);
        }
    }

    /** Генерирует простую картинку-заглушку (градиент) во временный файл */
    private function makeDemoImage(array $rgb, int $variant): string
    {
        $img = imagecreatetruecolor(800, 600);
        for ($y = 0; $y < 600; $y++) {
            $k = $variant ? 1 - $y / 600 : $y / 600;
            $color = imagecolorallocate($img, ...array_map(fn ($c) => (int) min(255, $c + 80 * $k), $rgb));
            imageline($img, 0, $y, 800, $y, $color);
        }
        $path = tempnam(sys_get_temp_dir(), 'demo');
        imagejpeg($img, $path, 90);

        return $path;
    }
}
