<span class="price">@if($bundle->strikePrice())<s>{{ rupiah($bundle->strikePrice()) }}</s>@endif<b>{{ rupiah($bundle->currentPrice()) }}</b></span>
