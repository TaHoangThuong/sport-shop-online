<?php

// Quản lý hình ảnh sản phẩm trong thư mục public/images.
class ProductImage
{
    public static function getImages(?string $sku): array
    {
        // Kiểm tra mã SKU hợp lệ.
        if (!$sku || !preg_match('/^[A-Za-z0-9_-]+$/D', $sku)) {
            return [];
        }

        $root = __DIR__ . '/../../public/images';

        $extensions = ['jpg', 'jpeg', 'png', 'webp'];

        $urls = [];

        // Hỗ trợ hai thư mục lưu ảnh.
        $folders = [
            'images',
            'images/products'
        ];

        foreach ($folders as $folder) {

            $directory = $root . substr($folder, strlen('images'));

            // 1. Ảnh theo mã sản phẩm.
            // Ví dụ: PK-002.png
            foreach ($extensions as $extension) {

                $filename = $sku . '.' . $extension;

                if (is_file($directory . '/' . $filename)) {

                    $urls[] = $folder . '/' . rawurlencode($filename);
                }
            }

            // 2. Ảnh theo mã biến thể.
            // Ví dụ: PK-002-M-DEN.png
            $files = glob($directory . '/' . $sku . '-*') ?: [];

            sort($files, SORT_NATURAL | SORT_FLAG_CASE);

            foreach ($files as $file) {

                $extension = strtolower(
                    pathinfo($file, PATHINFO_EXTENSION)
                );

                if (is_file($file)
                    && in_array($extension, $extensions, true)) {

                    $urls[] = $folder . '/'
                            . rawurlencode(basename($file));
                }
            }

            // 3. Nhiều ảnh trong thư mục riêng của sản phẩm.
            // Ví dụ: images/products/PK-002/01.jpg
            $files = glob($directory . '/' . $sku . '/*') ?: [];

            sort($files, SORT_NATURAL | SORT_FLAG_CASE);

            foreach ($files as $file) {

                $extension = strtolower(
                    pathinfo($file, PATHINFO_EXTENSION)
                );

                if (is_file($file)
                    && in_array($extension, $extensions, true)) {

                    $urls[] = $folder . '/'
                            . rawurlencode($sku) . '/'
                            . rawurlencode(basename($file));
                }
            }
        }

        return array_values(array_unique($urls));
    }
}