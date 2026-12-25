<?php

namespace App\Support;

final class ActivityAudit
{
    private const LABELS = [
        'id' => 'ID', 'mrp' => 'MRP', 'sku' => 'SKU', 'productType' => 'Product Type', 'product_type' => 'Product Type',
        'isReturnable' => 'Return Policy', 'is_returnable' => 'Return Policy', 'returnDays' => 'Return Days', 'return_days' => 'Return Days',
        'returnHours' => 'Return Hours', 'return_hours' => 'Return Hours', 'demoUrls' => 'Demo URLs', 'demo_urls' => 'Demo URLs',
        'additionalInformation' => 'Additional Information', 'additional_information' => 'Additional Information',
        'salePrice' => 'Sale Price', 'sale_price' => 'Sale Price', 'business_id' => 'Business', 'business' => 'Business', 'business_name' => 'Business',
        'category_id' => 'Category', 'category' => 'Category', 'category_name' => 'Category',
        'subcategory_id' => 'Subcategory', 'subcategory' => 'Subcategory', 'subcategory_name' => 'Subcategory',
        'offers' => 'Offers', 'images' => 'Images', 'image' => 'Image', 'title' => 'Banner Title', 'sortOrder' => 'Sort Order', 'sort_order' => 'Sort Order',
        'targetUrl' => 'Target URL', 'target_url' => 'Target URL', 'offer_text' => 'Offer Text', 'status' => 'Status', 'permissions' => 'Permissions',
        'permissions_count' => 'Permissions Count', 'role_name' => 'Role', 'role_id' => 'Role ID', 'user_name' => 'User',
        'password_updated' => 'Password Changed', 'logged_out' => 'Logged Out', 'logged_in' => 'Logged In', 'deleted' => 'Deleted',
        'deletedAt' => 'Deleted At', 'createdAt' => 'Created At', 'updatedAt' => 'Updated At', 'createdCount' => 'Created Sliders',
        'created_count' => 'Created Sliders', 'updatedCount' => 'Updated Sliders', 'updated_count' => 'Updated Sliders',
        'total' => 'Total Images', 'details' => 'Upload Details',
    ];

    private const ORDER = [
        'total' => 1, 'createdCount' => 2, 'created_count' => 2, 'updatedCount' => 3, 'updated_count' => 3, 'details' => 4, 'name' => 5,
        'subtitle' => 6, 'sku' => 7, 'productType' => 4, 'product_type' => 4, 'category' => 5, 'category_id' => 5, 'subcategory' => 6,
        'subcategory_id' => 6, 'brand' => 7, 'business' => 8, 'business_id' => 8, 'mrp' => 9, 'salePrice' => 10, 'sale_price' => 10,
        'status' => 11, 'images' => 12, 'offers' => 13, 'demoUrls' => 14, 'demo_urls' => 14, 'isReturnable' => 15, 'is_returnable' => 15,
        'returnDays' => 16, 'return_days' => 16, 'returnHours' => 17, 'return_hours' => 17, 'description' => 18,
        'additionalInformation' => 19, 'additional_information' => 19, 'permissions' => 20, 'createdAt' => 90, 'updatedAt' => 91,
    ];

    public static function label(string $key): string
    {
        return self::LABELS[$key] ?? ucfirst(trim(str_replace('_', ' ', preg_replace('/([A-Z])/', ' $1', $key))));
    }

    public static function keys(?array $old, ?array $new): array
    {
        $has = fn (string ...$keys) => collect($keys)->contains(fn ($key) => ($old && array_key_exists($key, $old)) || ($new && array_key_exists($key, $new)));
        $hidden = array_filter([
            'permissions_count' => is_array($old['permissions'] ?? null) || is_array($new['permissions'] ?? null),
            'role_id' => $has('role_name'),
            'category_id' => $has('category', 'category_name'),
            'subcategory_id' => $has('subcategory', 'subcategory_name'),
            'business_id' => $has('business', 'business_name'),
            'password_updated' => true,
        ]);
        $keys = array_values(array_filter(array_unique([...array_keys($old ?? []), ...array_keys($new ?? [])]), fn ($key) => ! in_array(strtolower((string) $key), ['deletedat', 'deleted_at', 'id', 'details'], true) && ! isset($hidden[$key])));
        usort($keys, fn ($a, $b) => [self::ORDER[$a] ?? 50, (string) $a] <=> [self::ORDER[$b] ?? 50, (string) $b]);

        return $keys;
    }

    public static function changed(?array $old, ?array $new, string $key): bool
    {
        $side = fn (?array $data) => $data !== null && array_key_exists($key, $data) ? json_encode(self::normalize($data[$key])) : null;

        return $side($old) !== $side($new);
    }

    private static function normalize(mixed $value): mixed
    {
        return match (true) {
            is_float($value) && floor($value) === $value && abs($value) < PHP_INT_MAX => (int) $value,
            is_array($value) => array_map(self::normalize(...), $value),
            default => $value,
        };
    }

    public static function falsy(mixed $value): bool
    {
        return $value === null || $value === false || $value === '' || $value === 0 || $value === 0.0;
    }

    public static function isList(mixed $value): bool
    {
        return is_array($value) && array_is_list($value);
    }

    public static function json(mixed $value): string
    {
        $json = json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        return preg_replace_callback('/^ +/m', fn ($match) => str_repeat(' ', intdiv(strlen($match[0]), 2)), $json);
    }

    public static function permissionGroups(array $permissions): array
    {
        $moduleOrder = ['users' => 1, 'roles' => 2, 'activities' => 3];
        $actionOrder = ['read' => 1, 'view' => 1, 'create' => 2, 'update' => 3, 'edit' => 3, 'delete' => 4, 'change_password' => 5];
        $action = fn (string $permission) => strtolower(str_contains($permission, '.') ? substr($permission, strpos($permission, '.') + 1) : $permission);
        $groups = [];
        foreach ($permissions as $permission) {
            $permission = (string) $permission;
            $dot = strpos($permission, '.');
            $groups[strtolower($dot > 0 ? substr($permission, 0, $dot) : 'other')][] = $permission;
        }
        uksort($groups, fn ($a, $b) => [$moduleOrder[$a] ?? 99, $a] <=> [$moduleOrder[$b] ?? 99, $b]);
        foreach ($groups as &$items) {
            usort($items, fn ($a, $b) => [$actionOrder[$action($a)] ?? 99, $action($a)] <=> [$actionOrder[$action($b)] ?? 99, $action($b)]);
        }

        return $groups;
    }

    public static function permissionLabel(string $permission): string
    {
        $dot = strpos($permission, '.');
        $raw = $dot > 0 ? substr($permission, $dot + 1) : $permission;

        return in_array(strtolower($raw), ['read', 'view'], true) ? 'View' : preg_replace_callback('/\b\w/', fn ($m) => strtoupper($m[0]), str_replace('_', ' ', $raw));
    }

    public static function moduleIcon(string $module): string
    {
        return match (strtolower($module)) {
            'users' => 'User',
            'roles' => 'Shield',
            'activities' => 'Activity',
            'banners' => 'Image',
            'slider', 'top_offers', 'top offers' => 'Tag',
            'businesses' => 'Briefcase',
            'states', 'cities' => 'MapPinned',
            default => 'Layers',
        };
    }

    public static function device(?string $agent): array
    {
        if (! is_string($agent) || trim($agent) === '') {
            return ['browser' => 'Web Browser', 'browserShort' => 'Browser', 'os' => 'Client Device', 'osShort' => 'System', 'deviceType' => 'Desktop'];
        }
        $ua = trim($agent);
        $is = fn (string $pattern) => (bool) preg_match($pattern.'i', $ua);
        [$os, $osShort] = match (true) {
            $is('/windows nt 10\.0/') => ['Windows 10 / 11', 'Windows'],
            $is('/windows nt 6\.3/') => ['Windows 8.1', 'Windows'],
            $is('/windows nt 6\.2/') => ['Windows 8', 'Windows'],
            $is('/windows nt 6\.1/') => ['Windows 7', 'Windows'],
            $is('/windows/') => ['Windows OS', 'Windows'],
            $is('/macintosh|mac os x/') => ['Apple macOS', 'macOS'],
            $is('/iphone/') => ['Apple iOS (iPhone)', 'iOS'],
            $is('/ipad/') => ['Apple iPadOS', 'iPadOS'],
            $is('/android/') => ['Google Android', 'Android'],
            $is('/linux/') => ['Linux OS', 'Linux'],
            $is('/cros/') => ['Chrome OS', 'ChromeOS'],
            default => ['Unknown OS', 'System'],
        };
        $deviceType = match (true) {
            $is('/ipad|tablet|(android(?!.*mobile))/') => 'Tablet',
            $is('/mobile|iphone|ipod|android/') => 'Mobile',
            $is('/curl|postman|insomnia|axios|python|wget/') => 'API Client',
            default => 'Desktop',
        };
        [$browser, $browserShort] = match (true) {
            $is('/edg([ea]|ios)?\//') => ['Microsoft Edge', 'Edge'],
            $is('/opr\/|opera/') => ['Opera Browser', 'Opera'],
            $is('/brave/') => ['Brave Browser', 'Brave'],
            $is('/samsungbrowser/') => ['Samsung Internet', 'Samsung'],
            $is('/ucbrowser/') => ['UC Browser', 'UC Browser'],
            $is('/chrome|crios/') => ['Google Chrome', 'Chrome'],
            $is('/firefox|fxios/') => ['Mozilla Firefox', 'Firefox'],
            $is('/safari/') && ! $is('/chrome|crios|android/') => ['Apple Safari', 'Safari'],
            $is('/msie|trident/') => ['Internet Explorer', 'IE'],
            $is('/postman/') => ['Postman Client', 'Postman'],
            $is('/curl/') => ['cURL CLI', 'cURL'],
            default => ['Web Browser', 'Browser'],
        };

        return compact('browser', 'browserShort', 'os', 'osShort', 'deviceType');
    }

    public static function actionStyle(string $action): array
    {
        return match (strtoupper($action)) {
            'CREATE' => ['#ecfdf5', '#059669', '#a7f3d0'],
            'UPDATE' => ['#eff6ff', '#2563EB', '#bfdbfe'],
            'DELETE' => ['#fef2f2', '#dc2626', '#fecaca'],
            'LOGIN' => ['#eef2ff', '#4f46e5', '#c7d2fe'],
            'LOGOUT' => ['#f8fafc', '#64748b', '#e2e8f0'],
            'STATUS_CHANGE' => ['#fffbeb', '#d97706', '#fde68a'],
            'PASSWORD_CHANGE' => ['#faf5ff', '#9333ea', '#e9d5ff'],
            default => ['#f1f5f9', '#475569', '#e2e8f0'],
        };
    }

    public static function moduleStyle(string $module): array
    {
        return match ($module) {
            'Users' => ['#eff6ff', '#2563EB', '#dbeafe'],
            'Roles', 'Google Drive' => ['#f0fdf4', '#16a34a', '#bbf7d0'],
            'Auth' => ['#faf5ff', '#9333ea', '#f3e8ff'],
            'Banners' => ['#fffbeb', '#d97706', '#fde68a'],
            'Slider', 'Top Offers' => ['#fef3c7', '#b45309', '#fde68a'],
            'Businesses' => ['#eff6ff', '#2563eb', '#bfdbfe'],
            'Categories', 'Subcategories' => ['#fdf2f8', '#db2777', '#fbcfe8'],
            'States', 'Cities' => ['#ecfeff', '#0891b2', '#a5f3fc'],
            default => ['#f8fafc', '#475569', '#e2e8f0'],
        };
    }

    public static function listActionStyle(string $action): array
    {
        return match (strtoupper($action)) {
            'CREATE' => ['#ecfdf5', '#059669', '#a7f3d0'],
            'UPDATE' => ['#eff6ff', '#2563EB', '#bfdbfe'],
            'DELETE' => ['#fef2f2', '#dc2626', '#fecaca'],
            'LOGIN', 'LOGOUT' => ['#f5f3ff', '#7c3aed', '#ddd6fe'],
            'STATUS_CHANGE' => ['#fffbeb', '#d97706', '#fde68a'],
            'PASSWORD_CHANGE' => ['#eef2ff', '#4f46e5', '#c7d2fe'],
            default => ['#f8fafc', '#475569', '#e2e8f0'],
        };
    }

    public static function listModuleStyle(string $module): array
    {
        return match (strtolower($module)) {
            'roles' => ['#eff6ff', '#2563EB', '#dbeafe'],
            'users' => ['#f0fdf4', '#16a34a', '#bbf7d0'],
            'auth' => ['#faf5ff', '#9333ea', '#e9d5ff'],
            default => ['#f1f5f9', '#475569', '#cbd5e1'],
        };
    }
}
