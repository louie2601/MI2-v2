What I converted

- Created Blade layout: `resources/views/layouts/app.blade.php`
- Created partials: `resources/views/partials/header.blade.php`, `resources/views/partials/footer.blade.php`
- Created the main view: `resources/views/welcome.blade.php` (converted from `index.php`)

How to use in a Laravel project

1. Copy the `resources/views/...` files into your Laravel app's `resources/views` directory.
2. Make sure you have `css/app.css` and `js/app.js` or update `layouts/app.blade.php` to point to your assets.
3. Add a route to show the view (e.g. in `routes/web.php`):

   Route::view('/', 'welcome');

4. Add a `login` POST route if you want the form to work (example):

   Route::post('/login', [\App\Http\Controllers\Auth\LoginController::class, 'login'])->name('login');

Notes

- I replaced the PHP includes with Blade `@include` and `@extends` / `@section`.
- The form uses `@csrf` and `route('login')` — create the named route or change the action to the URL you want.
- The templates include small placeholders for header/footer because the original `includes/header.php` and `includes/footer.php` content wasn't provided.

If you'd like, I can:
- Replace placeholders with the exact content from your current `includes/header.php` and `includes/footer.php` (if you provide them).
- Add a sample controller for the login POST handler.
- Move assets to `public/` and wire them into the layout.
