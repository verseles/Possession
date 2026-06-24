<?php

namespace Verseles\Possession\Tests;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Verseles\Possession\Facades\Possession;
use Verseles\Possession\Traits\ImpersonatesUsers;

class FlushUserStub extends Authenticatable
{
    use ImpersonatesUsers;

    protected $guarded = [];
    protected $table = 'users';

    public function canPossess(): bool
    {
        return true;
    }
}

class SessionFlushTest extends TestCase
{
    protected function getEnvironmentSetUp($app)
    {
        $app['config']->set('possession.user_model', FlushUserStub::class);
        $app['config']->set('possession.admin_guard', 'web');
        $app['config']->set('possession.session_keys.original_user', 'possession_original_user');

        $app['config']->set('auth.guards.web', [
            'driver'   => 'session',
            'provider' => 'users',
        ]);

        $app['config']->set('auth.providers.users', [
            'driver' => 'eloquent',
            'model'  => FlushUserStub::class,
        ]);

        $app['db']->connection()->getSchemaBuilder()->create('users', function ($table) {
            $table->increments('id');
            $table->string('name');
            $table->string('email');
            $table->string('password');
            $table->timestamps();
        });
    }

    public function test_it_preserves_unrelated_session_data_when_impersonating()
    {
        $admin = FlushUserStub::create(['name' => 'Admin', 'email' => 'admin@example.com', 'password' => 'password']);
        $user = FlushUserStub::create(['name' => 'User', 'email' => 'user@example.com', 'password' => 'password']);

        Auth::login($admin);

        // Set unrelated session data
        Session::put('shopping_cart', ['item1', 'item2']);

        Possession::possess($user);

        // Check if session data is preserved
        $this->assertTrue(Session::has('shopping_cart'), 'Session data should be preserved after possessing.');
        $this->assertEquals(['item1', 'item2'], Session::get('shopping_cart'));

        // Now test unpossess
        Possession::unpossess();

        // Check if session data is preserved
        $this->assertTrue(Session::has('shopping_cart'), 'Session data should be preserved after unpossessing.');
        $this->assertEquals(['item1', 'item2'], Session::get('shopping_cart'));
    }
}
