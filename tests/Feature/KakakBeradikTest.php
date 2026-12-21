<?php

namespace Tests\Feature;

use App\Models\Graduate;
use App\Models\Member;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class KakakBeradikTest extends TestCase
{
    use RefreshDatabase;

    private function member(string $nickname = 'jela'): Member
    {
        return Member::create(['nickname' => $nickname, 'full_name' => ucfirst($nickname).' Test', 'password' => Hash::make('test-password')]);
    }

    public function test_public_profile_hides_empty_facts(): void
    {
        $member = $this->member();
        $this->get('/anggota/jela')->assertOk()->assertSee('Belum ada cerita')->assertDontSee('Hobi');
        $member->facts()->create(['label' => 'Hobi', 'value' => 'Membaca', 'position' => 0]);
        $this->get('/anggota/jela')->assertSee('Hobi')->assertSee('Membaca');
    }

    public function test_login_is_case_insensitive_and_dashboard_is_protected(): void
    {
        $this->member();
        $this->get('/dashboard')->assertRedirect('/login');
        $this->post('/login', ['nickname' => 'JELA', 'password' => 'test-password'])->assertRedirect('/dashboard');
        $this->assertAuthenticated();
    }

    public function test_member_cannot_delete_another_members_post(): void
    {
        $one = $this->member();
        $two = $this->member('lene');
        $post = $two->posts()->create(['image_path' => 'x.webp', 'caption' => null]);
        $this->actingAs($one)->delete('/dashboard/posts/'.$post->id)->assertForbidden();
        $this->assertDatabaseHas('posts', ['id' => $post->id]);
    }

    public function test_member_can_change_password(): void
    {
        $member = $this->member();

        $this->actingAs($member)
            ->from('/dashboard')
            ->put('/dashboard/password', [
                'current_password' => 'test-password',
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ])
            ->assertRedirect('/dashboard')
            ->assertSessionHas('success', 'Password sudah diganti.');

        $this->assertTrue(Hash::check('new-password', $member->fresh()->password));
    }

    public function test_member_can_edit_own_fact(): void
    {
        $member = $this->member();
        $fact = $member->facts()->create([
            'label' => 'Hobi',
            'value' => 'Membaca',
            'position' => 0,
        ]);

        $this->actingAs($member)
            ->from('/dashboard')
            ->put('/dashboard/facts/'.$fact->id, [
                'label' => 'Kesukaan',
                'value' => 'Fotografi',
            ])
            ->assertRedirect('/dashboard')
            ->assertSessionHas('success', 'Info berhasil diperbarui.');

        $this->assertDatabaseHas('member_facts', [
            'id' => $fact->id,
            'member_id' => $member->id,
            'label' => 'Kesukaan',
            'value' => 'Fotografi',
        ]);
    }

    public function test_member_can_edit_own_post_caption(): void
    {
        $member = $this->member();
        $post = $member->posts()->create([
            'image_path' => 'members/1/post.webp',
            'caption' => 'Caption lama',
        ]);

        $this->actingAs($member)
            ->from('/dashboard/posts')
            ->put('/dashboard/posts/'.$post->id, [
                'caption' => 'Caption baru',
            ])
            ->assertRedirect('/dashboard/posts')
            ->assertSessionHas('success', 'Postingan berhasil diperbarui.');

        $this->assertDatabaseHas('posts', [
            'id' => $post->id,
            'member_id' => $member->id,
            'caption' => 'Caption baru',
        ]);
    }

    public function test_graduate_gate_does_not_leak_content_before_unlock(): void
    {
        $member = $this->member();
        Graduate::create(['slug' => 'jela', 'member_id' => $member->id, 'display_name' => 'Jela Test', 'answer_hash' => Hash::make('pinkbiru'), 'theme' => 'jela', 'flower_image' => 'pinkblue.png', 'video_url' => null, 'message' => 'Pesan rahasia']);
        $this->get('/skomuo-jela')->assertSee('Suka warna apa')->assertDontSee('Pesan rahasia');
        $this->post('/skomuo-jela', ['answer' => 'Pink-Biru'])->assertRedirect('/skomuo-jela');
        $this->get('/skomuo-jela')->assertSee('Pesan rahasia');
    }
}
