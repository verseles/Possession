<?php

namespace Verseles\Possession\Tests;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Verseles\Possession\Facades\Possession;
use Verseles\Possession\Traits\ImpersonatesUsers;

class SessionUserStub extends Authenticatable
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
        $app['config']->set('possession.user_model', SessionUserStub::class);
        $app['config']->set('possession.admin_guard', 'web');
        $app['config']->set('possession.session_keys.original_user', 'possession_original_user');

        $app['config']->set('auth.providers.users.model', SessionUserStub::class);

        $app['db']->connection()->getSchemaBuilder()->create('users', function ($table) {
            $table->increments('id');
            $table->string('name');
            $table->string('email');
            $table->string('password');
            $table->timestamps();
        });
    }

    public function test_impersonation_does_not_flush_unrelated_session_data()
    {
        $admin = SessionUserStub::create(['name' => 'Admin', 'email' => 'admin@example.com', 'password' => 'password']);
        $user = SessionUserStub::create(['name' => 'User', 'email' => 'user@example.com', 'password' => 'password']);

        Auth::login($admin);

        // Set unrelated session data
        Session::put('cart_items', ['apple', 'banana']);

        Possession::possess($user);

        // Verify user is impersonated
        $this->assertEquals($user->id, Auth::id());

        // Verify unrelated session data is still there
        $this->assertTrue(Session::has('cart_items'), 'Unrelated session data was flushed during possess!');
        $this->assertEquals(['apple', 'banana'], Session::get('cart_items'));

        Possession::unpossess();

        $this->assertEquals($admin->id, Auth::id());
        $this->assertTrue(Session::has('cart_items'), 'Unrelated session data was flushed during unpossess!');
    }
}
