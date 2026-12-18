-- Import once after schema.sql in the same selected database.
SET NAMES utf8mb4;
START TRANSACTION;

INSERT INTO categories (menu_group, name) VALUES
('Drinks', 'Coffee'), ('Drinks', 'Frappe'), ('Drinks', 'Fruities'),
('Foods', 'Rice Meal'), ('Foods', 'Sandwiches'), ('Foods', 'Pasta'),
('Pastries and Desserts', 'Pastries');

INSERT INTO menu_items (category_id, name, description, price, is_available, is_featured)
SELECT categories.id, demo.name, demo.description, demo.price, demo.availability, demo.featured
FROM categories
JOIN (
    SELECT 'Coffee' AS category, 'ThirdBrew Latte' AS name, 'Espresso with steamed milk.' AS description,
           125.00 AS price, 1 AS availability, 1 AS featured
    UNION ALL SELECT 'Coffee', 'Brown Sugar Cold Brew', 'Slow-steeped coffee with brown sugar syrup.', 145.00, 1, 0
    UNION ALL SELECT 'Coffee', 'Iced Americano', 'Chilled espresso poured over cold water and ice.', 110.00, 1, 0
    UNION ALL SELECT 'Coffee', 'Caffe Latte', 'Rich espresso balanced with smooth steamed milk.', 125.00, 1, 0
    UNION ALL SELECT 'Coffee', 'Spanish Latte', 'Espresso with creamy milk and sweetened condensed milk.', 140.00, 1, 0
    UNION ALL SELECT 'Coffee', 'Caramel Macchiato', 'Espresso layered with velvety milk and caramel drizzle.', 145.00, 1, 0
    UNION ALL SELECT 'Coffee', 'Matcha Latte', 'Earthy matcha whisked smoothly with creamy milk.', 145.00, 1, 1
    UNION ALL SELECT 'Frappe', 'Mocha Frappe', 'Blended coffee, milk, and chocolate.', 165.00, 1, 0
    UNION ALL SELECT 'Frappe', 'Vanilla Cookie Frappe', 'Blended vanilla milk with cookie crumbs.', 155.00, 1, 0
    UNION ALL SELECT 'Frappe', 'Java Chip', 'Ice-blended coffee and chocolate with crunchy chocolate chips.', 170.00, 1, 0
    UNION ALL SELECT 'Frappe', 'Cookies and Cream', 'Creamy ice-blended milk loaded with crushed chocolate cookies.', 160.00, 1, 0
    UNION ALL SELECT 'Frappe', 'Triple Chocolate', 'Rich ice-blended triple chocolate frappe.', 170.00, 1, 0
    UNION ALL SELECT 'Frappe', 'Salted Caramel', 'Smooth ice-blended caramel frappe finished with a hint of sea salt.', 165.00, 1, 0
    UNION ALL SELECT 'Fruities', 'Calamansi Cooler', 'Calamansi juice served over ice.', 95.00, 1, 0
    UNION ALL SELECT 'Fruities', 'Mango Refresher', 'Mango and sparkling water.', 110.00, 1, 0
    UNION ALL SELECT 'Fruities', 'Lychee Fruit Tea', 'Chilled brewed tea infused with sweet lychee over ice.', 110.00, 1, 0
    UNION ALL SELECT 'Fruities', 'Green Apple Fruit Tea', 'Crisp green apple blended with refreshing iced tea.', 110.00, 1, 0
    UNION ALL SELECT 'Fruities', 'Strawberry Fruit Tea', 'Iced fruit tea swirled with bright strawberry sweetness.', 115.00, 1, 0
    UNION ALL SELECT 'Fruities', 'Lemon', 'Zesty iced lemon fruit refresher served chilled.', 100.00, 1, 0
    UNION ALL SELECT 'Fruities', 'Mixed Berries', 'Refreshing chilled berry blend bursting with sweet-tart fruit flavor.', 120.00, 1, 0
    UNION ALL SELECT 'Rice Meal', 'Garlic Chicken Rice', 'Garlic chicken served with steamed rice.', 185.00, 1, 1
    UNION ALL SELECT 'Rice Meal', 'Mushroom Rice Bowl', 'Sautéed mushrooms, carrots, and rice.', 160.00, 1, 0
    UNION ALL SELECT 'Rice Meal', 'Bacon with Egg', 'Crispy bacon strips and fried egg served over steamed rice.', 165.00, 1, 0
    UNION ALL SELECT 'Rice Meal', 'Hungarian with Egg', 'Grilled Hungarian sausage and fried egg served with steamed rice.', 175.00, 1, 0
    UNION ALL SELECT 'Rice Meal', 'Chicken with Egg', 'Savory pan-seared chicken and fried egg served over steamed rice.', 175.00, 1, 0
    UNION ALL SELECT 'Sandwiches', 'Tomato Cheese Toastie', 'Toasted sandwich with tomato and cheese.', 135.00, 1, 0
    UNION ALL SELECT 'Sandwiches', 'Chicken Pesto Sandwich', 'Chicken and basil pesto on toasted bread.', 155.00, 1, 0
    UNION ALL SELECT 'Sandwiches', 'Grilled Cheese', 'Golden toasted bread filled with warm melted cheese.', 120.00, 1, 0
    UNION ALL SELECT 'Sandwiches', 'Ham and Cheese', 'Savory sliced ham and melted cheese on toasted bread.', 135.00, 1, 0
    UNION ALL SELECT 'Sandwiches', 'Bacon and Cheese', 'Crispy bacon and melted cheese layered on toasted bread.', 150.00, 1, 0
    UNION ALL SELECT 'Pasta', 'Roasted Tomato Pasta', 'Pasta tossed in roasted tomato sauce.', 165.00, 1, 0
    UNION ALL SELECT 'Pasta', 'Creamy Mushroom Pasta', 'Pasta with mushrooms and a cream sauce.', 175.00, 1, 0
    UNION ALL SELECT 'Pasta', 'Tuna Pesto', 'Pasta tossed in fragrant basil pesto with savory flaked tuna.', 175.00, 1, 0
    UNION ALL SELECT 'Pasta', 'Chicken Pesto', 'Pasta coated in basil pesto topped with tender seasoned chicken.', 185.00, 1, 0
    UNION ALL SELECT 'Pasta', 'Bacon Carbonara', 'Creamy parmesan pasta tossed with crisp savory bacon.', 185.00, 1, 0
    UNION ALL SELECT 'Pasta', 'Chicken Alfredo', 'Pasta in a rich garlic cream sauce with tender chicken strips.', 190.00, 1, 0
    UNION ALL SELECT 'Pastries', 'Butter Croissant', 'Flaky laminated pastry.', 95.00, 1, 1
    UNION ALL SELECT 'Pastries', 'Cinnamon Roll', 'Soft cinnamon swirl with sugar glaze.', 105.00, 1, 0
    UNION ALL SELECT 'Pastries', 'Triple Choco Brownies', 'Fudgy chocolate brownies baked with rich triple-chocolate chunks.', 110.00, 1, 0
    UNION ALL SELECT 'Pastries', 'Cookies', 'Freshly baked soft-centered chocolate chip cookies.', 95.00, 1, 0
) AS demo ON demo.category = categories.name;


INSERT INTO users (display_name, username, password_hash, role, is_active) VALUES
('Test_1', 'test_1', '$2y$10$NkOEuikQn4ly5j/Z.FGoSOAGBPdhUwuUgQom/FdzY0uc8s4W5ZJy2', 'customer', 1),
('Demo Administrator', 'demo_admin', '$2y$10$grGvE.fVKgwdZsA6WbCAJeiXc8m9MHPWfOSqbbCm5utFwYCjlK4UK', 'admin', 1);

COMMIT;
