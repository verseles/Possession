<?php

namespace Verseles\Possession\Tests;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Verseles\Possession\Facades\Possession;
use Verseles\Possession\Traits\ImpersonatesUsers;

class SessionTargetUserStub extends Authenticatable
{
    use ImpersonatesUsers;

    protected $guarded = [];
    protected $table = 'users';
}

class SessionAdminStub extends Authenticatable
{
    use ImpersonatesUsers;

    protected $guarded = [];
    protected $table = 'admins';

    public function canPossess(): bool
    {
        return true;
    }
}

class SessionFlushTest extends TestCase
{
    protected function getEnvironmentSetUp($app)
    {
        $app['config']->set('possession.user_model', SessionTargetUserStub::class);
        $app['config']->set('possession.admin_guard', 'admin');

        $app['config']->set('auth.guards.admin', [
            'driver'   => 'session',
            'provider' => 'admins',
        ]);
        $app['config']->set('auth.providers.admins', [
            'driver' => 'eloquent',
            'model'  => SessionAdminStub::class,
        ]);

        $app['config']->set('auth.guards.web', [
            'driver'   => 'session',
            'provider' => 'users',
        ]);
        $app['config']->set('auth.providers.users', [
            'driver' => 'eloquent',
            'model'  => SessionTargetUserStub::class,
        ]);

        $schema = $app['db']->connection()->getSchemaBuilder();
        $schema->create('admins', function ($table) {
            $table->increments('id');
            $table->string('name');
            $table->string('email');
            $table->string('password');
            $table->timestamps();
        });
        $schema->create('users', function ($table) {
            $table->increments('id');
            $table->string('name');
            $table->string('email');
            $table->string('password');
            $table->timestamps();
        });
    }

    public function test_session_data_is_preserved_during_possess()
    {
        $admin = SessionAdminStub::create(['name' => 'Admin', 'email' => 'admin@example.com', 'password' => 'pass']);
        $user = SessionTargetUserStub::create(['name' => 'User', 'email' => 'user@example.com', 'password' => 'pass']);

        Auth::guard('admin')->login($admin);

        // Put some custom data in session
        Session::put('shopping_cart_id', 12345);

        Possession::possess($user);

        // Does the session still have shopping_cart_id?
        $this->assertTrue(Session::has('shopping_cart_id'), 'Session data was flushed during possess!');
    }
}
