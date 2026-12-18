<?php
declare(strict_types=1);

function process_customer_action(): never
{
    require_post();
    $path = '/index.php';
    $parameters = [];
    try {
        $operation = choice($_POST['operation'] ?? null, [
            'register', 'login', 'admin_login', 'account', 'cart_add', 'cart_update', 'cart_remove', 'checkout',
        ], 'action');

        switch ($operation) {
            case 'register':
                $path = '/register.php';
                if (current_user()) {
                    page_error(403, 'Sign out before creating another account.');
                }
                create_user(
                    text_input($_POST, 'display_name', 100, 'Display name'),
                    username_input($_POST),
                    password_input($_POST),
                    'customer'
                );
                flash('success', 'Account created. You can now sign in.');
                redirect('/login.php');

            case 'login':
            case 'admin_login':
                $admin = $operation === 'admin_login';
                $path = $admin ? '/admin/login.php' : '/login.php';
                $next = !$admin
                    ? safe_return_target($_POST['next'] ?? null, ['/menu.php', '/cart.php', '/checkout.php', '/index.php'])
                    : null;
                if ($next !== null) {
                    $parameters['next'] = $next['path'] . ($next['params'] ? '?' . http_build_query($next['params']) : '');
                }
                if (current_user()) {
                    page_error(403, 'Sign out before signing in to another account.');
                }
                sign_in(username_input($_POST), password_input($_POST), $admin ? 'admin' : 'customer');
                flash('success', 'Signed in successfully.');
                if ($admin) {
                    redirect('/admin/index.php');
                }
                if (cart_items()) {
                    redirect('/cart.php');
                }
                if ($next !== null) {
                    redirect($next['path'], $next['params']);
                }
                redirect('/menu.php');

            case 'account':
                $path = '/account.php';
                $user = require_role('customer');
                save_account((int) $user['id'], text_input($_POST, 'display_name', 100, 'Display name'),
                    username_input($_POST));
                flash('success', 'Account updated.');
                break;

            case 'cart_add':
            case 'cart_update':
            case 'cart_remove':
                $path = $operation === 'cart_add' ? '/menu.php' : '/cart.php';
                if ($operation === 'cart_add') {
                    $return = safe_return_target($_POST['return_to'] ?? null, ['/menu.php', '/index.php']);
                    if ($return !== null) {
                        $path = $return['path'];
                        $parameters = $return['params'];
                    }
                }
                if (current_user() === null) {
                    flash('error', 'Sign in or create a customer account before adding items to your cart.');
                    redirect('/login.php');
                }
                require_role('customer');
                $id = positive_int($_POST['id'] ?? null, 'Product');
                $quantity = $operation === 'cart_remove' ? null : positive_int($_POST['quantity'] ?? null, 'Quantity', 99);
                $itemName = change_cart($id, substr($operation, strlen('cart_')), $quantity);
                $cartCount = array_sum(cart_items());
                if ($operation === 'cart_add') {
                    $_SESSION['last_added_item'] = [
                        'id' => $id,
                        'name' => $itemName ?? 'Item',
                        'quantity' => $quantity,
                    ];
                    $label = $itemName !== null
                        ? sprintf('Added %d × %s to your cart.', $quantity, $itemName)
                        : 'Item added to your cart.';
                    flash('success', $label, sprintf('View cart (%d)', $cartCount), url('/cart.php'));
                } elseif ($operation === 'cart_update') {
                    $label = $itemName !== null
                        ? sprintf('Updated %s quantity to %d.', $itemName, $quantity)
                        : 'Cart updated.';
                    flash('success', $label);
                } else {
                    $label = $itemName !== null
                        ? sprintf('Removed %s from your cart.', $itemName)
                        : 'Cart updated.';
                    flash('success', $label);
                }
                break;

            case 'checkout':
                $path = '/checkout.php';
                $user = require_role('customer');
                $id = place_order((int) $user['id'], text_input($_POST, 'checkout_token', 64, 'Checkout token'),
                    text_input($_POST, 'customer_notes', 500, 'Customer notes', false));
                redirect('/order-confirmation.php', ['id' => $id]);
        }
    } catch (ValidationError $error) {
        flash('error', $error->getMessage());
    } catch (PDOException $error) {
        error_log((string) $error);
        flash('error', 'The database operation could not be completed. Please try again.');
    }

    redirect($path, $parameters);
}

