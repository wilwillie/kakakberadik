<?php

namespace Tests\Feature;

use App\Models\Graduate;
use App\Models\Comment;
use App\Models\Member;
use Carbon\Carbon;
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

    private function makePost(Member $member): \App\Models\Post
    {
        return $member->posts()->create(['image_path' => 'x.webp', 'caption' => null]);
    }

    public function test_comment_author_and_post_owner_can_delete_but_others_and_guests_cannot(): void
    {
        $owner = $this->member();
        $author = $this->member('lene');
        $other = $this->member('willi');
        $post = $this->makePost($owner);
        $comment = $post->comments()->create(['member_id' => $author->id, 'body' => 'Komentar']);

        $this->deleteJson('/comments/'.$comment->id)->assertUnauthorized();
        $this->actingAs($other)->deleteJson('/comments/'.$comment->id)->assertForbidden();
        $this->actingAs($author)->deleteJson('/comments/'.$comment->id)->assertOk();
        $comment->restore();
        $this->actingAs($owner)->deleteJson('/comments/'.$comment->id)->assertOk();
    }

    public function test_deleting_root_deletes_replies_with_one_timestamp_and_reply_delete_keeps_parent(): void
    {
        $member = $this->member();
        $post = $this->makePost($member);
        $root = $post->comments()->create(['member_id' => $member->id, 'body' => 'Root']);
        $reply = $post->comments()->create(['member_id' => $member->id, 'parent_id' => $root->id, 'body' => 'Reply']);

        $this->actingAs($member)->deleteJson('/comments/'.$reply->id)
            ->assertJsonPath('parent_id', $root->id);
        $this->assertSoftDeleted('comments', ['id' => $reply->id]);
        $this->assertDatabaseHas('comments', ['id' => $root->id, 'deleted_at' => null]);

        $reply->restore();
        $response = $this->actingAs($member)->deleteJson('/comments/'.$root->id)->assertOk();
        $this->assertNotNull(Comment::withTrashed()->find($root->id)->deleted_at);
        $this->assertSame(
            Comment::withTrashed()->find($root->id)->deleted_at->toIso8601String(),
            Comment::withTrashed()->find($reply->id)->deleted_at->toIso8601String()
        );
        $this->assertSame(0, $response->json('total'));
    }

    public function test_deleted_comments_are_omitted_from_counts_and_listing(): void
    {
        $member = $this->member();
        $post = $this->makePost($member);
        $comment = $post->comments()->create(['member_id' => $member->id, 'body' => 'Hilang']);
        $this->actingAs($member)->deleteJson('/comments/'.$comment->id)->assertOk();

        $this->assertSame(0, $post->fresh()->comments()->count());
        $this->get('/')->assertDontSee('Hilang');
    }

    public function test_restore_within_ten_seconds_restores_root_and_replies_but_expired_or_unauthorized_restore_is_rejected(): void
    {
        $owner = $this->member();
        $author = $this->member('lene');
        $other = $this->member('willi');
        $post = $this->makePost($owner);
        $root = $post->comments()->create(['member_id' => $author->id, 'body' => 'Root']);
        $reply = $post->comments()->create(['member_id' => $author->id, 'parent_id' => $root->id, 'body' => 'Reply']);

        $deleted = $this->actingAs($owner)->deleteJson('/comments/'.$root->id)->assertOk();
        $this->actingAs($other)->postJson('/comments/'.$root->id.'/restore')->assertForbidden();
        $this->actingAs($owner)->postJson('/comments/'.$root->id.'/restore')->assertOk()->assertSee('Root');
        $this->assertDatabaseHas('comments', ['id' => $root->id, 'deleted_at' => null]);
        $this->assertDatabaseHas('comments', ['id' => $reply->id, 'deleted_at' => null]);

        $this->actingAs($owner)->deleteJson('/comments/'.$root->id)->assertOk();
        Comment::withTrashed()->whereKey([$root->id, $reply->id])->update(['deleted_at' => Carbon::now()->subSeconds(11)]);
        $this->actingAs($owner)->postJson('/comments/'.$root->id.'/restore')->assertStatus(410);
        $this->assertNotEmpty($deleted->json('undo_token'));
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
