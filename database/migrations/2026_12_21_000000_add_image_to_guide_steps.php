<?php

use App\Models\Bundle;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('guide_steps', function (Blueprint $t) {
            $t->string('image', 120)->nullable();
        });

        // Facial wash is not a catalogue product, so its step carries its own photo.
        if (is_file(public_path('img/amura/produk-cleanser.webp'))) {
            \App\Models\GuideStep::whereNull('product_slug')->whereNull('image')->where('title', 'ilike', 'cuci muka')
                ->update(['image' => 'produk-cleanser.webp']);
        }

        // Layout approved in the mockup: a midday touch-up step and four question cards for Spot & Sun.
        $bundle = Bundle::where('slug', 'spot-and-sun')->first();
        if ($bundle && config('brand.key') === 'amura') {
            if (! $bundle->guideSteps()->where('time_of_day', 'siang')->exists() && $bundle->guideSteps()->exists()) {
                $bundle->guideSteps()->create([
                    'time_of_day' => 'siang', 'position' => 1, 'title' => 'CeraBright Sunscreen',
                    'how' => 'Oles ulang di siang hari, terutama kalau banyak di luar ruangan.', 'product_slug' => 'cerabright',
                ]);
            }
            $old = $bundle->guideTips()->pluck('title')->all();
            if ($old === ['Hasil Dark Spot', 'Lagi hamil atau menyusui?']) {
                $bundle->guideTips()->delete();
                $tips = [
                    ['Kapan hasilnya terlihat?', 'Menurut uji tim produk, flek mulai terlihat memudar setelah 14 hari pemakaian rutin pagi dan malam.'],
                    ['Boleh dipakai bersamaan dengan produk lain?', 'Pakai urutan di panduan ini dulu. Tambah produk lain, tanya CS dulu.'],
                    ['Lagi hamil atau menyusui?', 'New Gold Serum aman dipakai. Untuk produk lain, tanya CS dulu.'],
                    ['Kulit terasa perih?', 'Berhenti dulu dan hubungi CS kami.'],
                ];
                foreach ($tips as $i => [$title, $body]) {
                    $bundle->guideTips()->create(['title' => $title, 'body' => $body, 'position' => $i + 1]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::table('guide_steps', function (Blueprint $t) {
            $t->dropColumn('image');
        });
    }
};
