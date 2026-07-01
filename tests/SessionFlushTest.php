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
    public function canPossess(): bool { return true; }
    public function canBePossessed(): bool { return true; }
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

    public function test_it_preserves_unrelated_session_data_during_possession()
    {
        $admin = SessionUserStub::create(['name' => 'Admin', 'email' => 'admin@test.com', 'password' => 'secret']);
        $user = SessionUserStub::create(['name' => 'User', 'email' => 'user@test.com', 'password' => 'secret']);

        Auth::login($admin);
        Session::put('cart_items', 5);

        Possession::possess($user);

        $this->assertEquals(5, Session::get('cart_items'), 'Unrelated session data should be preserved during possess');
    }

    public function test_it_preserves_unrelated_session_data_during_unpossession()
    {
        $admin = SessionUserStub::create(['name' => 'Admin', 'email' => 'admin@test.com', 'password' => 'secret']);
        $user = SessionUserStub::create(['name' => 'User', 'email' => 'user@test.com', 'password' => 'secret']);

        Auth::login($admin);
        Possession::possess($user);

        Session::put('cart_items', 5);
        Possession::unpossess();

        $this->assertEquals(5, Session::get('cart_items'), 'Unrelated session data should be preserved during unpossess');
    }
}
