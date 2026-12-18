<?php
declare(strict_types=1);

function process_admin_action(): never
{
    require_post();
    require_role('admin');
    $path = '/admin/index.php';
    $parameters = [];

    try {
        $operation = choice($_POST['operation'] ?? null, [
            'category_create', 'category_update', 'category_delete',
            'menu_create', 'menu_update', 'menu_delete', 'menu_toggle_availability',
            'order_status', 'customer_active',
        ], 'action');

        switch ($operation) {
            case 'category_create':
            case 'category_update':
            case 'category_delete':
                $path = '/admin/categories.php';
                $id = $operation === 'category_create' ? null : positive_int($_POST['id'] ?? null, 'Category');
                if ($operation === 'category_delete') {
                    delete_category($id);
                    flash('success', 'Category deleted.');
                    break;
                }
                $parameters = $id === null ? [] : ['edit' => $id];
                save_category($id, text_input($_POST, 'name', 80, 'Category name'),
                    choice($_POST['menu_group'] ?? null, MENU_GROUPS, 'menu group'));
                $parameters = [];
                flash('success', 'Category saved.');
                break;

            case 'menu_create':
            case 'menu_update':
            case 'menu_delete':
                $path = '/admin/menu.php';
                $id = $operation === 'menu_create' ? null : positive_int($_POST['id'] ?? null, 'Menu item');
                if ($operation === 'menu_delete') {
                    delete_menu_item($id);
                    flash('success', 'Menu item deleted.');
                    break;
                }
                $path = '/admin/menu-edit.php';
                $parameters = $id === null ? [] : ['id' => $id];
                $fields = [
                    positive_int($_POST['category_id'] ?? null, 'Category'),
                    text_input($_POST, 'name', 120, 'Product name'),
                    text_input($_POST, 'description', 500, 'Description'),
                    price_input($_POST),
                    choice($_POST['is_available'] ?? '0', ['0', '1'], 'availability'),
                    choice($_POST['is_featured'] ?? '0', ['0', '1'], 'featured setting'),
                ];
                save_menu_item($id, $fields, $_FILES['image'] ?? null);
                $path = '/admin/menu.php';
                $parameters = [];
                flash('success', 'Menu item saved.');
                break;

            case 'menu_toggle_availability':
                $path = '/admin/menu.php';
                $return = safe_return_target($_POST['return_to'] ?? null, ['/admin/menu.php']);
                if ($return !== null) {
                    $parameters = $return['params'];
                }
                $id = positive_int($_POST['id'] ?? null, 'Menu item');
                $available = choice($_POST['is_available'] ?? null, ['0', '1'], 'availability');
                $updated = set_menu_item_availability($id, $available);
                flash('success', sprintf(
                    '%s is now marked %s.',
                    $updated['name'],
                    $available === '1' ? 'Available' : 'Unavailable'
                ));
                break;

            case 'order_status':
                $path = '/admin/orders.php';
                $id = positive_int($_POST['id'] ?? null, 'Order');
                $path = '/admin/order-details.php';
                $parameters = ['id' => $id];
                $nextStatus = choice($_POST['status'] ?? null, array_keys(ORDER_TRANSITIONS), 'order status');
                change_order_status($id, $nextStatus);
                flash('success', 'Order status updated to ' . $nextStatus . '.');
                break;

            case 'customer_active':
                $path = '/admin/customers.php';
                $customerId = positive_int($_POST['id'] ?? null, 'Customer');
                $active = choice($_POST['is_active'] ?? null, ['0', '1'], 'account status');
                $return = safe_return_target($_POST['return_to'] ?? null, ['/admin/customers.php', '/admin/customer-details.php']);
                if ($return !== null) {
                    $path = $return['path'];
                    $parameters = $path === '/admin/customer-details.php' ? ['id' => $customerId] : $return['params'];
                }
                set_customer_active($customerId, $active);
                flash('success', $active === '1'
                    ? 'Customer account activated.'
                    : 'Customer account deactivated.');
                break;
        }
    } catch (ValidationError $error) {
        flash('error', $error->getMessage());
    } catch (PDOException $error) {
        error_log((string) $error);
        flash('error', 'The database operation could not be completed. Please try again.');
    }

    redirect($path, $parameters);
}

