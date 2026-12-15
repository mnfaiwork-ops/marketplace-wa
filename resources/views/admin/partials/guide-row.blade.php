<div class="guide-row" data-row >
  <div class="guide-move">
    <span class="guide-grip" data-grip aria-hidden="true" title="Seret untuk mengubah urutan">&#10303;</span>
    <button type="button" class="ghost-btn" data-up aria-label="Naikkan langkah">&uarr;</button>
    <button type="button" class="ghost-btn" data-down aria-label="Turunkan langkah">&darr;</button>
  </div>
  <div class="guide-fields">
    <input type="hidden" name="steps[{{ $i }}][image]" value="{{ $step?->image }}">
    <label>Judul langkah<input name="steps[{{ $i }}][title]" value="{{ $step?->title }}" maxlength="120"></label>
    <label>Waktu<select name="steps[{{ $i }}][time_of_day]" data-time>@foreach(\App\Models\Bundle::TIMES as $t)<option value="{{ $t }}" @selected($t === $time)>{{ ucfirst($t) }}</option>@endforeach</select></label>
    <label>Produk (untuk foto)<select name="steps[{{ $i }}][product_slug]"><option value="">Tanpa foto</option>@foreach($products as $p)<option value="{{ $p->slug }}" @selected($step?->product_slug === $p->slug)>{{ $p->short }}</option>@endforeach</select></label>
    <label class="span-all">Cara pakai<textarea name="steps[{{ $i }}][how]" rows="2" maxlength="500">{{ $step?->how }}</textarea></label>
  </div>
  <button type="button" class="btn ghost danger" data-del>Hapus</button>
</div>
