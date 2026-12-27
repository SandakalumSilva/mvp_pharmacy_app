import { defineConfig } from "vite";
import laravel from "laravel-vite-plugin";

export default defineConfig({
    plugins: [
        laravel({
            input: [
                "resources/css/app.css",
                "resources/css/dashboard.css",
                "resources/js/app.js",
                "resources/js/dashboard.js",
                "resources/js/branch.js",
                "resources/js/role.js",
                "resources/js/user.js",
                "resources/js/medicine.js",
                "resources/js/category.js",
                "resources/js/product.js",
                "resources/js/unit.js",
                "resources/js/supplier.js",
                "resources/js/customer.js",
                "resources/js/purchase.js",
                "resources/js/product_batch.js",
            ],
            refresh: true,
        }),
    ],
});
