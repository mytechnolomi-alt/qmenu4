<?php

namespace App\Controllers\Admin;

use Core\Auth;
use Core\Response;
use Components\Db\DB;

class MenuPageController
{
    private function getRestaurant(int $restaurantId): ?object
    {
        return DB::connection()->findBy('restaurants', [
            'id'       => $restaurantId,
            'owner_id' => Auth::id(),
        ]);
    }

    /**
     * صفحه مدیریت منو — لینک، QR، قالب
     */
    public function index(string $restaurantId): void
    {
        $restaurant = $this->getRestaurant((int) $restaurantId);
        if (!$restaurant) abort(404);

        $db = DB::connection();

        // تعداد آیتم‌ها و دسته‌بندی‌ها
        $categoryCount = $db->count('categories', [
            'restaurant_id' => (int) $restaurantId,
            'is_active'     => 1,
        ]);
        $itemCount = (int) $db->queryValue(
            "SELECT COUNT(*) FROM menu_items WHERE restaurant_id = ? AND is_active = 1",
            [(int) $restaurantId]
        );

        // تنظیمات فعلی
        $settings = json_decode($restaurant->settings ?? '{}', true) ?: [];
        $currentTheme = $settings['menu_theme'] ?? 'starter';

        // لینک منو
        $baseUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http')
            . '://' . $_SERVER['HTTP_HOST'];
        $scriptDir = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
        $menuUrl = $baseUrl . $scriptDir . '/index.php?url=menu/' . $restaurant->slug;

        // قالب‌های موجود
        $themes = self::getThemes();

        Response::render('admin.menu.index', [
            'pageTitle'     => 'منو — ' . $restaurant->name,
            'restaurant'    => $restaurant,
            'categoryCount' => $categoryCount,
            'itemCount'     => $itemCount,
            'currentTheme'  => $currentTheme,
            'menuUrl'       => $menuUrl,
            'themes'        => $themes,
        ]);
    }

    /**
     * ذخیره قالب انتخابی (AJAX)
     */
    public function saveTheme(string $restaurantId): void
    {
        $restaurant = $this->getRestaurant((int) $restaurantId);
        if (!$restaurant) Response::jsonError('رستوران یافت نشد', 404);

        $input = json_decode(file_get_contents('php://input'), true);
        $theme = $input['theme'] ?? 'starter';

        $allowedThemes = array_keys(self::getThemes());
        if (!in_array($theme, $allowedThemes)) {
            Response::jsonError('قالب نامعتبر', 400);
        }

        $db = DB::connection();
        $settings = json_decode($restaurant->settings ?? '{}', true) ?: [];
        $settings['menu_theme'] = $theme;

        $db->update('restaurants', [
            'settings'   => json_encode($settings, JSON_UNESCAPED_UNICODE),
            'updated_at' => now(),
        ], ['id' => (int) $restaurantId]);

        Response::json(['theme' => $theme], 'قالب ذخیره شد');
    }

    /**
     * لیست قالب‌های موجود
     */
    public static function getThemes(): array
    {
        return [
            'starter' => [
                'name'        => 'استارتر',
                'description' => 'قالب شیک و مدرن با طراحی تیره و انیمیشن‌های نرم',
                'preview'     => 'starter',
                'colors'      => ['#0f172a', '#6366f1', '#f8fafc'],
                'icon'        => 'bi-stars',
            ],
            // قالب‌های بعدی اینجا اضافه خواهند شد
        ];
    }
}