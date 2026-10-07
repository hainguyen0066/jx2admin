<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Deposit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Nạp tay KPoint: chỉ còn loại "Nạp KPoint", bấm/gửi lại cùng form không cộng 2 lần,
 * và markCompleted()/markFailed() chống cộng trùng khi chạy song song (đồng bộ volam-laravel).
 */
class ManualDepositTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): Admin
    {
        return Admin::query()->create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'secret-password']);
    }

    private function payload(User $user, string $token, array $overrides = []): array
    {
        return array_merge([
            'account' => $user->email,
            'type' => 'xu',
            'method' => 'ctv',
            'amount' => 100_000,
            'promotion_percent' => 0,
            'submit_token' => $token,
        ], $overrides);
    }

    public function test_form_has_no_gold_option_and_carries_a_submit_token(): void
    {
        $this->actingAs($this->admin(), 'admin')
            ->get(route('admin.deposits.create'))
            ->assertOk()
            ->assertDontSee('Nạp vàng')
            ->assertSee('name="submit_token"', false)
            ->assertSee('name="type" value="xu"', false);
    }

    public function test_same_form_submitted_twice_credits_once(): void
    {
        $admin = $this->admin();
        $user = User::factory()->create();
        $token = Str::random(40);

        $this->actingAs($admin, 'admin')->post(route('admin.deposits.store'), $this->payload($user, $token))
            ->assertRedirect(route('admin.deposits.index'))->assertSessionHas('status');
        $this->actingAs($admin, 'admin')->post(route('admin.deposits.store'), $this->payload($user, $token))
            ->assertRedirect(route('admin.deposits.index'))->assertSessionHas('error');

        $this->assertSame(1, Deposit::query()->count());
        $this->assertSame(900, $user->fresh()->xu_balance);

        // Mở form mới (token mới) thì nạp tiếp bình thường.
        $this->actingAs($admin, 'admin')->post(route('admin.deposits.store'), $this->payload($user, Str::random(40)));
        $this->assertSame(1_800, $user->fresh()->xu_balance);
    }

    public function test_admin_without_matching_user_id_can_deposit_and_post(): void
    {
        // Lỗi live 1452 deposits_processed_by_foreign: admin #2 không có users.id = 2.
        $this->admin();
        $admin = Admin::query()->create(['name' => 'Ken', 'email' => 'ken@example.test', 'password' => 'secret-password']);
        $user = User::factory()->create();
        $this->assertNull(User::find($admin->id));

        $this->actingAs($admin, 'admin')
            ->post(route('admin.deposits.store'), $this->payload($user, Str::random(40)))
            ->assertRedirect(route('admin.deposits.index'))->assertSessionHas('status');

        $deposit = Deposit::query()->sole();
        $this->assertSame($admin->id, (int) $deposit->processed_by);
        $this->assertSame('Ken', $deposit->processedBy->name);
        $this->assertSame(900, $user->fresh()->xu_balance);

        $post = new \App\Models\Post(['title' => 'Tin', 'slug' => 'tin', 'content' => 'x', 'status' => 'draft']);
        $post->author_id = $admin->id;
        $post->save();
        $this->assertSame('Ken', $post->fresh()->author->name);
    }

    public function test_index_shows_and_searches_username_from_user_id(): void
    {
        $admin = $this->admin();
        $user = User::factory()->create(['phone' => '0907918388']);
        $user->forceFill(['username' => 'thinh138447'])->save();
        $other = User::factory()->create();
        $other->forceFill(['username' => 'nguoikhac'])->save();

        foreach ([$user, $other] as $u) {
            Deposit::query()->create([
                'user_id' => $u->id, 'account' => $u->phone ?? $u->email, 'type' => 'xu', 'method' => 'momo',
                'amount' => 100_000, 'promotion_percent' => 0, 'amount_received' => 900,
                'status' => 'completed', 'source' => 'manual',
            ]);
        }

        $this->actingAs($admin, 'admin')->get(route('admin.deposits.index'))
            ->assertOk()->assertSee('thinh138447')->assertSee('nguoikhac');

        $this->actingAs($admin, 'admin')->get(route('admin.deposits.index', ['q' => 'thinh138']))
            ->assertOk()->assertSee('thinh138447')->assertDontSee('nguoikhac');
    }

    public function test_manual_deposit_is_stored_in_vietnam_time_even_if_server_runs_utc(): void
    {
        // Sự cố #1126: server cms chạy UTC → đơn nạp tay lưu lệch -7h, tụt cuối danh sách.
        $previous = date_default_timezone_get();
        date_default_timezone_set('UTC');
        config(['app.timezone' => 'UTC']);
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-10-07 08:15:00', 'UTC'));

        try {
            $admin = $this->admin();
            $user = User::factory()->create();

            $this->actingAs($admin, 'admin')
                ->post(route('admin.deposits.store'), $this->payload($user, Str::random(40), ['method' => 'momo']));

            $row = \Illuminate\Support\Facades\DB::table('deposits')->sole();
            $this->assertSame('2026-10-07 15:15:00', $row->created_at);
            $this->assertSame('2026-10-07 15:15:00', $row->updated_at);
            $this->assertSame('completed', $row->status);
        } finally {
            $this->travelBack();
            date_default_timezone_set($previous);
        }
    }

    public function test_gold_type_and_missing_token_are_rejected(): void
    {
        $admin = $this->admin();
        $user = User::factory()->create();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.deposits.store'), $this->payload($user, Str::random(40), ['type' => 'gold']))
            ->assertSessionHasErrors('type');
        $this->actingAs($admin, 'admin')
            ->post(route('admin.deposits.store'), $this->payload($user, '', []))
            ->assertSessionHasErrors('submit_token');

        $this->assertSame(0, Deposit::query()->count());
        $this->assertSame(0, $user->fresh()->xu_balance);
    }

    public function test_mark_completed_credits_once_with_stale_instances(): void
    {
        $user = User::factory()->create();
        $deposit = Deposit::query()->create([
            'user_id' => $user->id, 'account' => $user->email, 'type' => 'xu', 'method' => 'vnpay',
            'amount' => 100_000, 'promotion_percent' => 0, 'amount_received' => 900,
            'status' => 'pending', 'source' => 'gateway', 'gateway_transaction_id' => 'VNPAY-TEST',
        ]);
        $a = Deposit::find($deposit->id);
        $b = Deposit::find($deposit->id);

        $this->assertTrue($a->markCompleted());
        $this->assertFalse($b->markCompleted());
        $this->assertFalse($b->markFailed());

        $this->assertSame('completed', $deposit->fresh()->status);
        $this->assertSame(900, $user->fresh()->xu_balance);
    }
}
