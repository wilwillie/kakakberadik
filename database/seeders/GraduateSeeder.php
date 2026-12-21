<?php

namespace Database\Seeders;

use App\Models\Graduate;
use App\Models\Member;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class GraduateSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([['jela', 'Angela Meifanny', 'pinkblue.png', 'https://youtu.be/NYDvhG4ob4Q?si=HO6q7NiNnsV2YTfO', 'jela'], ['lene', 'Earlene Jovanka Telambanua', 'blackwhite.png', 'https://youtu.be/ChLypDCzFrA?si=dizBwg32y940l9vE', 'lene']] as [$slug,$name,$flower,$video,$theme]) {
            $answer = env('GRAD_ANSWER_'.strtoupper($slug));
            $member = Member::where('nickname', $slug)->first();
            $graduate = Graduate::firstOrNew(['slug' => $slug]);
            $graduate->fill(['member_id' => $member?->id, 'display_name' => $name, 'degree' => 'S.Kom', 'theme' => $theme, 'flower_image' => $flower, 'video_url' => $video, 'message' => 'TODO: edit pesan ini. Selamat lulus sidang akhir! Semoga langkah berikutnya terasa seru dan penuh cerita baik.']);
            if (! $graduate->exists && $answer) {
                $graduate->answer_hash = Hash::make(preg_replace('/[^a-z0-9]/', '', strtolower($answer)));
            }$graduate->save();
        }
    }
}
